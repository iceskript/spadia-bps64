<?php

namespace App\Services;

use App\Models\Anggaran;
use App\Models\Laporan;
use App\Models\Setting;
use App\Models\Spt;
use App\Models\SptPegawai;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\TemplateProcessor;
use RuntimeException;
use Throwable;

class DocxService
{
    private const TEMPLATE_VARIABLES = [
        'nomor_spt',
        'nama_kegiatan',
        'tujuan',
        'tanggal_range',
        'kode_pok',
        'kota',
        'tanggal_cetak',
        'nama_pegawai',
        'nip_pegawai',
        'golongan',
        'jabatan',
        'nama_kepala',
        'nip_kepala',
        'anggota_nama',
        'anggota_nip',
        'laporan_kegiatan',
        'foto_kegiatan',
    ];

    public function generateSptDocx(int $sptId): string
    {
        $spt = $this->loadSpt($sptId);
        $template = $this->loadTemplate();
        $this->fillTemplate($template, $spt, '');

        return $this->saveTemplate($template, 'spt_'.$this->safeFilename($spt->no_spt).'.docx');
    }

    public function generateLaporanDocx(int $sptPegawaiId): string
    {
        $sptPegawai = SptPegawai::query()
            ->with([
                'spt.kegiatan',
                'spt.sptPegawai' => fn ($query) => $query->orderBy('nomor_urut'),
                'spt.sptPegawai.pegawai' => fn ($query) => $query->withTrashed(),
                'spt.sptPejabat' => fn ($query) => $query->orderBy('urutan'),
                'spt.sptPejabat.pejabatTtd.pegawai' => fn ($query) => $query->withTrashed(),
                'pegawai' => fn ($query) => $query->withTrashed(),
                'attachments' => fn ($query) => $query->where('file_type', 'foto_kegiatan'),
            ])
            ->findOrFail($sptPegawaiId);
        $spt = $sptPegawai->spt;
        abort_unless($spt && $sptPegawai->pegawai && $spt->kegiatan, 404);

        $laporan = Laporan::query()
            ->where('spt_id', $spt->getKey())
            ->where('pegawai_id', $sptPegawai->pegawai_id)
            ->latest('id')
            ->firstOrFail();

        $template = $this->loadTemplate();
        $photo = $sptPegawai->attachments->first();
        $this->fillTemplate($template, $spt, $laporan->konten, $photo === null, $sptPegawai);

        if ($photo) {
            if (! in_array($photo->mime_type, ['image/jpeg', 'image/png'], true)) {
                throw new RuntimeException('Lampiran foto kegiatan harus berupa JPG, JPEG, atau PNG.');
            }

            $photoPath = Storage::disk('local')->path($photo->file_path);
            if (! is_file($photoPath)) {
                throw new RuntimeException('File foto kegiatan tidak ditemukan di penyimpanan privat.');
            }

            $template->setImageValue('foto_kegiatan', [
                'path' => $photoPath,
                'width' => 480,
                'height' => 320,
                'ratio' => true,
            ]);
        }

        return $this->saveTemplate(
            $template,
            'laporan_'.$this->safeFilename($spt->no_spt).'_'.$this->safeFilename($sptPegawai->pegawai->nama).'.docx'
        );
    }

    private function loadSpt(int $sptId): Spt
    {
        $spt = Spt::query()
            ->with([
                'kegiatan',
                'sptPegawai' => fn ($query) => $query->orderBy('nomor_urut'),
                'sptPegawai.pegawai' => fn ($query) => $query->withTrashed(),
                'sptPejabat' => fn ($query) => $query->orderBy('urutan'),
                'sptPejabat.pejabatTtd.pegawai' => fn ($query) => $query->withTrashed(),
            ])
            ->findOrFail($sptId);

        abort_unless($spt->kegiatan, 404);

        return $spt;
    }

    private function loadTemplate(): TemplateProcessor
    {
        $path = storage_path('app/templates/spt_template_php.docx');
        if (! is_file($path)) {
            throw new RuntimeException('Template DOCX SPT tidak ditemukan.');
        }

        $template = new TemplateProcessor($path);
        $missingVariables = array_diff(self::TEMPLATE_VARIABLES, $template->getVariables());
        if ($missingVariables !== []) {
            throw new RuntimeException('Template DOCX tidak memiliki placeholder: '.implode(', ', $missingVariables));
        }

        return $template;
    }

    private function fillTemplate(
        TemplateProcessor $template,
        Spt $spt,
        string $laporan,
        bool $withoutPhoto = true,
        ?SptPegawai $primaryMember = null,
    ): void {
        $members = $spt->sptPegawai;
        $leadOfficial = $spt->sptPejabat->first(
            fn ($official) => str_contains(mb_strtolower($official->sebagai), 'kepala')
        );
        $firstMember = $primaryMember ?? $members->first();
        $destination = implode(', ', array_filter([
            $spt->tujuan_1,
            $spt->tujuan_2,
            $spt->tujuan_dalam_daerah,
        ]));
        $values = [
            'nomor_spt' => (string) $spt->no_spt,
            'nama_kegiatan' => (string) $spt->kegiatan->nama,
            'tujuan' => $destination,
            'tanggal_range' => $spt->dari_tanggal->format('d-m-Y').' s.d. '.$spt->sampai_tanggal->format('d-m-Y'),
            'kode_pok' => $this->kodePok($spt),
            'kota' => (string) Setting::get('kota', config('app.kota', '')),
            'tanggal_cetak' => now()->format('d-m-Y'),
            'nama_pegawai' => (string) ($firstMember?->pegawai?->nama ?? ''),
            'nip_pegawai' => (string) ($firstMember?->pegawai?->nip ?? ''),
            'golongan' => (string) ($firstMember?->golongan ?? ''),
            'jabatan' => (string) ($firstMember?->jabatan ?? ''),
            'nama_kepala' => (string) ($leadOfficial?->pejabatTtd?->pegawai?->nama ?? ''),
            'nip_kepala' => (string) ($leadOfficial?->pejabatTtd?->pegawai?->nip ?? ''),
            'laporan_kegiatan' => $laporan,
        ];
        if ($withoutPhoto) {
            $values['foto_kegiatan'] = '(Tidak ada foto)';
        }

        $previousEscaping = Settings::isOutputEscapingEnabled();
        Settings::setOutputEscapingEnabled(true);
        try {
            if ($members->isEmpty()) {
                $template->setValue('anggota_nama', '');
                $template->setValue('anggota_nip', '');
            } else {
                $template->cloneRow('anggota_nama', $members->count());
                foreach ($members as $index => $member) {
                    $row = $index + 1;
                    $template->setValue("anggota_nama#{$row}", (string) ($member->pegawai?->nama ?? ''));
                    $template->setValue("anggota_nip#{$row}", (string) ($member->pegawai?->nip ?? ''));
                }
            }
            $template->setValues($values);
        } finally {
            Settings::setOutputEscapingEnabled($previousEscaping);
        }
    }

    private function kodePok(Spt $spt): string
    {
        $anggaran = Anggaran::query()
            ->where('kegiatan_id', $spt->kegiatan_id)
            ->where('tahun', $spt->tahun)
            ->where('version_type', 'perubahan')
            ->orderBy('id')
            ->pluck('kode_pok');

        if ($anggaran->isEmpty()) {
            $anggaran = Anggaran::query()
                ->where('kegiatan_id', $spt->kegiatan_id)
                ->where('tahun', $spt->tahun)
                ->where('version_type', 'murni')
                ->orderBy('id')
                ->pluck('kode_pok');
        }

        return $anggaran->unique()->implode(', ');
    }

    private function saveTemplate(TemplateProcessor $template, string $filename): string
    {
        $disk = Storage::disk('public');
        $directory = $disk->path('generated');
        if (! is_dir($directory) && ! $disk->makeDirectory('generated')) {
            throw new RuntimeException('Folder dokumen hasil gagal dibuat.');
        }
        if (! is_dir($directory)) {
            throw new RuntimeException('Folder dokumen hasil tidak tersedia.');
        }

        $path = $disk->path('generated/'.$filename);
        try {
            $template->saveAs($path);
        } catch (Throwable $exception) {
            if (is_file($path) && ! unlink($path)) {
                report(new RuntimeException('File DOCX sementara gagal dibersihkan.'));
            }

            throw $exception;
        }

        if (! is_file($path) || filesize($path) === 0) {
            throw new RuntimeException('Dokumen DOCX gagal dibuat.');
        }

        return $path;
    }

    private function safeFilename(string $value): string
    {
        return Str::slug($value, '_') ?: 'dokumen';
    }
}
