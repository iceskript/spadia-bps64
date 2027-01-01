<?php

namespace Tests\Feature;

use App\Exports\LaporanExport;
use App\Models\Bagian;
use App\Models\Jabatan;
use App\Models\Kegiatan;
use App\Models\Pegawai;
use App\Models\Spt;
use App\Models\SptPegawai;
use App\Models\User;
use App\Support\LaporanColumns;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_report_types_only_query_approved_realisations(): void
    {
        $user = $this->userWithRole('admin');
        $bagian = Bagian::query()->create([
            'nama' => 'Bagian Uji',
            'kode' => 'BAG-UJI',
            'is_active' => true,
        ]);
        $jabatan = Jabatan::query()->create([
            'nama' => 'Analis Uji',
            'is_active' => true,
        ]);
        $kegiatan = Kegiatan::query()->create([
            'kode' => 'LAPORAN-2027',
            'nama' => 'Kegiatan Laporan',
            'tahun' => 2027,
            'pagu' => 10000,
        ]);

        $this->createAssignment($user, $kegiatan, $bagian, $jabatan, 'dalam', 'approved', 100, 125);
        $this->createAssignment($user, $kegiatan, $bagian, $jabatan, 'luar', 'approved', 200, 190);
        $this->createAssignment($user, $kegiatan, $bagian, $jabatan, 'pending', 'pending', 900, 900);

        foreach (array_keys(LaporanColumns::types()) as $jenis) {
            $query = ['jenis_laporan' => $jenis];
            if ($jenis === 'per_pegawai') {
                $query['pegawai_id'] = Pegawai::query()->where('nip', 'NIP-dalam')->value('id');
            }

            $response = $this->actingAs($user)->get(route('laporan.index', $query));
            $response->assertOk();

            $reportRows = $response->viewData('data')->getCollection();
            $this->assertNotEmpty($reportRows, "Laporan {$jenis} tidak menghasilkan baris approved.");
            foreach ($reportRows as $row) {
                $this->assertNotSame('NIP-pending', $row->nip ?? null);
            }
        }

        $summary = $this->get(route('laporan.index', ['jenis_laporan' => 'per_orang']))
            ->viewData('data')
            ->getCollection();
        $this->assertSame(2, $summary->count());
        $this->assertSame(2, (int) $summary->sum('jml_spt'));
    }

    public function test_per_pegawai_report_requires_an_employee_and_applies_filters(): void
    {
        $user = $this->userWithRole('keuangan');
        $bagian = Bagian::query()->create([
            'nama' => 'Bagian Filter',
            'kode' => 'BAG-FILTER',
            'is_active' => true,
        ]);
        $jabatan = Jabatan::query()->create([
            'nama' => 'Jabatan Filter',
            'is_active' => true,
        ]);
        $kegiatan = Kegiatan::query()->create([
            'kode' => 'LAPORAN-FILTER',
            'nama' => 'Kegiatan Filter',
            'tahun' => 2027,
            'pagu' => 10000,
        ]);
        $this->createAssignment($user, $kegiatan, $bagian, $jabatan, 'filter', 'approved', 100, 125);

        $this->actingAs($user)
            ->get(route('laporan.index', ['jenis_laporan' => 'per_pegawai']))
            ->assertSessionHasErrors('pegawai_id');

        $pegawai = Pegawai::query()->where('nip', 'NIP-filter')->firstOrFail();
        $response = $this->get(route('laporan.index', [
            'jenis_laporan' => 'per_pegawai',
            'pegawai_id' => $pegawai->getKey(),
            'tahun' => 2027,
            'bagian_id' => $bagian->getKey(),
        ]))->assertOk();

        $this->assertCount(1, $response->viewData('data')->getCollection());
    }

    public function test_it_exports_the_approved_report_to_pdf_and_excel(): void
    {
        $user = $this->userWithRole('pimpinan');
        $bagian = Bagian::query()->create([
            'nama' => 'Bagian Export',
            'kode' => 'BAG-EXPORT',
            'is_active' => true,
        ]);
        $jabatan = Jabatan::query()->create([
            'nama' => 'Jabatan Export',
            'is_active' => true,
        ]);
        $kegiatan = Kegiatan::query()->create([
            'kode' => 'LAPORAN-EXPORT',
            'nama' => 'Kegiatan Export',
            'tahun' => 2027,
            'pagu' => 10000,
        ]);
        $this->createAssignment($user, $kegiatan, $bagian, $jabatan, 'export', 'approved', 100, 125);

        $this->actingAs($user)
            ->get(route('laporan.pdf', ['jenis_laporan' => 'per_orang']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('laporan.xls', ['jenis_laporan' => 'per_orang']))
            ->assertDownload('laporan.xlsx');
    }

    public function test_empty_pdf_and_excel_exports_redirect_with_an_error(): void
    {
        $user = $this->userWithRole('admin');
        $this->actingAs($user);

        $this->get(route('laporan.pdf'))
            ->assertRedirect()
            ->assertSessionHas('error', 'Tidak ada data untuk filter tersebut');

        $this->get(route('laporan.xls'))
            ->assertRedirect()
            ->assertSessionHas('error', 'Tidak ada data untuk filter tersebut');
    }

    public function test_export_supports_array_rows_and_uses_report_headings(): void
    {
        $export = new LaporanExport([[
            'nama' => 'Pegawai Uji',
            'nip' => 'NIP-1',
            'jml_spt' => 1,
            'total_acuan' => '100.00',
            'total_realisasi' => '125.00',
            'selisih' => '25.00',
        ]], 'per_orang');

        $this->assertSame(
            ['Nama pegawai', 'NIP', 'Jml SPT', 'Total acuan', 'Total realisasi', 'Selisih'],
            $export->headings()
        );
        $this->assertSame(
            ['Pegawai Uji', 'NIP-1', 1, '100.00', '125.00', '25.00'],
            $export->collection()->first()->all()
        );
    }

    private function userWithRole(string $roleName): User
    {
        $role = Role::query()->firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        $user = User::query()->forceCreate([
            'name' => ucfirst($roleName).' Laporan',
            'email' => $roleName.'-laporan@example.test',
            'password' => Hash::make('password'),
            'role_id' => $role->getKey(),
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function createAssignment(
        User $creator,
        Kegiatan $kegiatan,
        Bagian $bagian,
        Jabatan $jabatan,
        string $suffix,
        string $status,
        int $acuan,
        int $realisasi,
    ): void {
        $pegawai = Pegawai::query()->create([
            'nip' => 'NIP-'.$suffix,
            'nama' => 'Pegawai '.ucfirst($suffix),
            'golongan' => 'III/a',
            'jabatan_id' => $jabatan->getKey(),
            'bagian_id' => $bagian->getKey(),
            'is_active' => true,
        ]);
        $tanggal = $suffix === 'luar' ? '2027-02-01' : '2027-01-15';
        $spt = Spt::query()->create([
            'no_spt' => 'LAPORAN-'.$suffix,
            'tahun' => 2027,
            'kegiatan_id' => $kegiatan->getKey(),
            'kategori_dinas' => $suffix === 'luar' ? 'Luar Daerah' : 'Dalam Daerah',
            'tujuan_1' => 'Tujuan Uji',
            'tujuan_dalam_daerah' => $suffix === 'dalam' ? 'Kota Uji' : null,
            'dari_tanggal' => $tanggal,
            'sampai_tanggal' => $tanggal,
            'lama' => 1,
            'created_by' => $creator->getKey(),
        ]);
        $assigned = SptPegawai::query()->create([
            'spt_id' => $spt->getKey(),
            'pegawai_id' => $pegawai->getKey(),
            'nomor_urut' => 1,
            'golongan' => 'III/a',
            'jabatan' => $jabatan->nama,
            'acuan_total' => $acuan,
        ]);
        $assigned->realisasi()->create([
            'real_total' => $realisasi,
            'selisih_total' => $realisasi - $acuan,
            'status_verifikasi' => $status,
        ]);
    }
}
