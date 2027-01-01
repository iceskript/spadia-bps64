<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\Pegawai;
use App\Models\SptPegawai;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PegawaiSptController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in(['panjar', 'rampung'])],
            'tahun' => ['nullable', 'integer', 'between:1900,9999'],
        ]);
        $pegawai = $this->pegawaiForUser($request);
        $query = $pegawai->sptPegawai()
            ->whereHas('spt')
            ->with(['spt', 'realisasi']);

        if (! empty($filters['status'])) {
            $query->whereHas('spt', fn (Builder $spt) => $spt->where('status_spt', $filters['status']));
        }
        if (! empty($filters['tahun'])) {
            $query->whereHas('spt', fn (Builder $spt) => $spt->where('tahun', $filters['tahun']));
        }

        $data = $query->orderByDesc('id')->paginate(15)->withQueryString();

        return view('pegawai.spt.index', compact('data'));
    }

    public function show(Request $request, SptPegawai $sptPegawai): View
    {
        $sptPegawai = $this->ownedAssignment($request, $sptPegawai);
        $laporan = Laporan::query()
            ->where('spt_id', $sptPegawai->spt_id)
            ->where('pegawai_id', $sptPegawai->pegawai_id)
            ->latest('id')
            ->first();

        return view('pegawai.spt.show', compact('sptPegawai', 'laporan'));
    }

    public function downloadDocx(Request $request, SptPegawai $sptPegawai): BinaryFileResponse
    {
        $sptPegawai = $this->ownedAssignment($request, $sptPegawai);
        $spt = $sptPegawai->spt;
        $realisasi = $sptPegawai->realisasi;
        $components = [
            'Tiket pesawat' => ['acuan_tiket_pesawat', 'real_tiket_pesawat'],
            'Uang harian' => ['acuan_uh', 'real_uh'],
            'Uang harian tujuan 1' => ['acuan_uh_tujuan_1', 'real_uh_tujuan_1'],
            'Uang harian tujuan 2' => ['acuan_uh_tujuan_2', 'real_uh_tujuan_2'],
            'Diklat' => ['acuan_diklat', 'real_diklat'],
            'Hotel per malam' => ['acuan_hotel_per_malam', 'real_hotel_per_malam'],
            'Transport darat' => ['acuan_transport_darat', 'real_transport_darat'],
            'Transport bandara' => ['acuan_transport_bandara', 'real_transport_bandara'],
        ];

        $document = new PhpWord;
        $document->setDefaultFontName('Arial');
        $document->setDefaultFontSize(10);
        $section = $document->addSection();
        $section->addText(
            'LAPORAN PERJALANAN DINAS',
            ['bold' => true, 'size' => 16],
            ['alignment' => Jc::CENTER]
        );
        $section->addTextBreak();
        $section->addText('Nomor SPT: '.$spt->no_spt);
        $section->addText('Nama pegawai: '.$sptPegawai->pegawai->nama);
        $section->addText('NIP: '.$sptPegawai->pegawai->nip);
        $section->addText('Kategori dinas: '.$spt->kategori_dinas);
        $section->addText('Tanggal: '.$spt->dari_tanggal->format('d-m-Y').' sampai '.$spt->sampai_tanggal->format('d-m-Y'));
        $section->addText('Tujuan 1: '.$spt->tujuan_1);
        $section->addText('Tujuan 2: '.($spt->tujuan_2 ?: '—'));
        $section->addText('Tujuan dalam daerah: '.($spt->tujuan_dalam_daerah ?: '—'));
        $section->addText('Status verifikasi: '.($realisasi ? ucfirst($realisasi->status_verifikasi) : 'Belum diisi'));
        $section->addTextBreak();

        $table = $section->addTable([
            'borderSize' => 6,
            'borderColor' => '777777',
            'cellMargin' => 80,
        ]);
        $table->addRow();
        foreach (['Komponen', 'Acuan', 'Realisasi'] as $heading) {
            $table->addCell(4000, ['bgColor' => 'E7E7E7'])->addText($heading, ['bold' => true]);
        }
        foreach ($components as $label => [$acuanField, $realField]) {
            $table->addRow();
            $table->addCell(4000)->addText($label);
            $table->addCell(4000)->addText((string) $sptPegawai->{$acuanField});
            $table->addCell(4000)->addText((string) ($realisasi?->{$realField} ?? '—'));
        }
        $table->addRow();
        $table->addCell(4000, ['bgColor' => 'E7E7E7'])->addText('Total', ['bold' => true]);
        $table->addCell(4000)->addText((string) $sptPegawai->acuan_total);
        $table->addCell(4000)->addText((string) ($realisasi?->real_total ?? '—'));

        if ($realisasi?->alasan_melebihi_standar) {
            $section->addTextBreak();
            $section->addText('Alasan melebihi acuan: '.$realisasi->alasan_melebihi_standar);
        }
        if ($realisasi?->catatan_verifikasi) {
            $section->addText('Catatan verifikasi: '.$realisasi->catatan_verifikasi);
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'spt-laporan-');
        if ($temporaryPath === false) {
            throw new \RuntimeException('Tidak dapat menyiapkan file DOCX sementara.');
        }

        try {
            IOFactory::createWriter($document, 'Word2007')->save($temporaryPath);
        } catch (\Throwable $exception) {
            if (is_file($temporaryPath) && ! unlink($temporaryPath)) {
                report(new \RuntimeException('File DOCX sementara gagal dibersihkan.'));
            }

            throw $exception;
        }

        return response()->download(
            $temporaryPath,
            'laporan-spt-'.$sptPegawai->getKey().'.docx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
        )->deleteFileAfterSend(true);
    }

    private function pegawaiForUser(Request $request): Pegawai
    {
        $email = mb_strtolower($request->user()->email);

        return Pegawai::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->firstOrFail();
    }

    private function ownedAssignment(Request $request, SptPegawai $sptPegawai): SptPegawai
    {
        $pegawai = $this->pegawaiForUser($request);
        abort_unless((int) $sptPegawai->pegawai_id === (int) $pegawai->getKey(), 404);

        $sptPegawai->load(['spt', 'pegawai', 'realisasi', 'attachments', 'spt.attachments']);
        abort_if(! $sptPegawai->spt, 404);

        return $sptPegawai;
    }
}
