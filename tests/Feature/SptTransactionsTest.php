<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Jabatan;
use App\Models\Kegiatan;
use App\Models\Pegawai;
use App\Models\Spt;
use App\Models\SptPegawai;
use App\Models\SptRealisasi;
use App\Models\TarifHotel;
use App\Models\TarifLain;
use App\Models\TarifTransport;
use App\Models\TarifUh;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SptTransactionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_generates_an_spt_number_and_calculates_inclusive_trip_days(): void
    {
        $user = $this->userWithRole('admin');
        $kegiatan = $this->kegiatan();

        $this->actingAs($user)->post(route('spt.store'), [
            'kegiatan_id' => $kegiatan->getKey(),
            'kategori_dinas' => 'luar_daerah',
            'tujuan_1' => 'Bandung',
            'dari_tanggal' => '2027-02-10',
            'sampai_tanggal' => '2027-02-12',
        ])->assertRedirect();

        $spt = Spt::query()->firstOrFail();
        $this->assertMatchesRegularExpression('/^\d{14}$/', $spt->no_spt);
        $this->assertSame(2027, $spt->tahun);
        $this->assertSame(3, $spt->lama);
        $this->assertSame('panjar', $spt->status_spt);
    }

    public function test_it_snapshots_tariff_calculations_when_adding_an_employee(): void
    {
        $user = $this->userWithRole('admin');
        $spt = $this->spt($user);
        $jabatan = Jabatan::query()->create([
            'nama' => 'Analis',
            'golongan' => 'III',
            'is_active' => true,
        ]);
        $pegawai = Pegawai::query()->create([
            'nip' => '19870001',
            'nama' => 'Pegawai Uji',
            'golongan' => 'III/a',
            'jabatan_id' => $jabatan->getKey(),
            'email' => 'pegawai-uji@example.test',
            'is_active' => true,
        ]);

        TarifUh::query()->create([
            'golongan' => 'III',
            'dalam_daerah' => 10,
            'luar_daerah' => 20,
            'tujuan_1' => 5,
            'tujuan_2' => 7,
        ]);
        TarifLain::query()->create(['jenis' => 'diklat', 'golongan' => 'III', 'tarif' => 3]);
        TarifHotel::query()->create(['provinsi' => 'BALI', 'gol_3' => 100]);
        $ticket = TarifTransport::query()->create(['jenis' => 'pesawat', 'rute' => 'Jakarta - Bali', 'tarif' => 50]);
        $land = TarifTransport::query()->create(['jenis' => 'darat', 'rute' => 'Kantor - Terminal', 'tarif' => 30]);
        $airport = TarifTransport::query()->create(['jenis' => 'bandara', 'rute' => 'Bandara - Kantor', 'tarif' => 40]);

        $this->actingAs($user)->post(route('spt-pegawai.store'), [
            'spt_id' => $spt->getKey(),
            'pegawai_id' => $pegawai->getKey(),
            'hari_tujuan_1' => 2,
            'hari_tujuan_2' => 2,
            'provinsi_tujuan' => 'BALI',
            'tarif_tiket_id' => $ticket->getKey(),
            'tarif_darat_id' => $land->getKey(),
            'tarif_bandara_id' => $airport->getKey(),
        ])->assertRedirect(route('spt.show', $spt));

        $assigned = SptPegawai::query()->firstOrFail();
        $this->assertSame('0.00', $assigned->acuan_uh);
        $this->assertSame('10.00', $assigned->acuan_uh_tujuan_1);
        $this->assertSame('14.00', $assigned->acuan_uh_tujuan_2);
        $this->assertSame('12.00', $assigned->acuan_diklat);
        $this->assertSame('100.00', $assigned->acuan_hotel_per_malam);
        $this->assertSame('256.00', $assigned->acuan_total);
    }

    public function test_it_requires_an_over_standard_reason_and_updates_budget_once_on_approval(): void
    {
        $pegawaiUser = $this->userWithRole('pegawai');
        $keuanganUser = $this->userWithRole('keuangan');
        $kegiatan = $this->kegiatan();
        $spt = $this->spt($pegawaiUser, $kegiatan);
        $pegawai = Pegawai::query()->create([
            'nip' => '19870002',
            'nama' => 'Pegawai Realisasi',
            'golongan' => 'III',
            'email' => $pegawaiUser->email,
            'is_active' => true,
        ]);
        $assigned = SptPegawai::query()->create([
            'spt_id' => $spt->getKey(),
            'pegawai_id' => $pegawai->getKey(),
            'nomor_urut' => 1,
            'golongan' => 'III',
            'jabatan' => 'Analis',
            'acuan_tiket_pesawat' => 100,
            'acuan_total' => 100,
        ]);

        $payload = [
            'spt_pegawai_id' => $assigned->getKey(),
            'real_tiket_pesawat' => '125.50',
        ];
        $this->assertTrue($pegawaiUser->hasRole('pegawai'));
        $this->assertSame($pegawaiUser->email, $assigned->pegawai->email);
        $this->actingAs($pegawaiUser)->get(route('spt-realisasi.index'))->assertOk();
        $response = $this->post(route('spt-realisasi.store'), $payload);
        $response->assertRedirect();
        $response->assertSessionHasErrors('alasan_melebihi_standar');

        $this->post(route('spt-realisasi.store'), $payload + [
            'alasan_melebihi_standar' => 'Harga tiket berubah.',
        ])->assertRedirect();

        $realisasi = SptRealisasi::query()->firstOrFail();
        $this->assertSame('125.50', $realisasi->real_total);
        $this->assertSame('25.50', $realisasi->selisih_total);
        $this->assertSame('pending', $realisasi->status_verifikasi);

        $anggaran = Anggaran::query()->create([
            'tahun' => $spt->tahun,
            'version_type' => 'murni',
            'kegiatan_id' => $kegiatan->getKey(),
            'kode_pok' => '524119',
            'pagu' => 1000,
            'realisasi' => 0,
        ]);

        $this->actingAs($keuanganUser)->post(route('spt-realisasi.approve', $realisasi), [
            'anggaran_id' => $anggaran->getKey(),
        ])->assertRedirect();

        $this->assertSame('approved', $realisasi->fresh()->status_verifikasi);
        $this->assertSame('125.50', $anggaran->fresh()->realisasi);
        $this->assertDatabaseHas('activity_logs', ['type' => 'approval']);

        $this->post(route('spt-realisasi.approve', $realisasi), [
            'anggaran_id' => $anggaran->getKey(),
        ])->assertSessionHasErrors('status_verifikasi');
        $this->assertSame('125.50', $anggaran->fresh()->realisasi);
    }

    private function userWithRole(string $roleName): User
    {
        $role = Role::query()->firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        $user = User::query()->forceCreate([
            'name' => ucfirst($roleName).' Test',
            'email' => $roleName.'-test@example.test',
            'password' => Hash::make('password'),
            'role_id' => $role->getKey(),
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function kegiatan(): Kegiatan
    {
        return Kegiatan::query()->create([
            'kode' => 'TEST-2027',
            'nama' => 'Kegiatan Pengujian',
            'tahun' => 2027,
            'pagu' => 1000,
        ]);
    }

    private function spt(User $creator, ?Kegiatan $kegiatan = null): Spt
    {
        $kegiatan ??= $this->kegiatan();

        return Spt::query()->create([
            'no_spt' => '20270210123456',
            'tahun' => 2027,
            'kegiatan_id' => $kegiatan->getKey(),
            'kategori_dinas' => 'luar_daerah',
            'tujuan_1' => 'Bali',
            'tujuan_2' => 'Lombok',
            'dari_tanggal' => '2027-02-10',
            'sampai_tanggal' => '2027-02-13',
            'lama' => 4,
            'status_spt' => 'panjar',
            'created_by' => $creator->getKey(),
        ]);
    }
}
