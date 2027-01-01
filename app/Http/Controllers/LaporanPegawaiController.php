<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\Pegawai;
use App\Models\SptPegawai;
use App\Services\AiService;
use App\Services\DocxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LaporanPegawaiController extends Controller
{
    public function store(Request $request, SptPegawai $sptPegawai): RedirectResponse
    {
        $this->authorizeAssignment($request, $sptPegawai);
        $validated = $request->validate([
            'konten' => ['required', 'string', 'min:50'],
            'ai_generated' => ['nullable', 'boolean'],
        ]);

        Laporan::query()->updateOrCreate(
            [
                'spt_id' => $sptPegawai->spt_id,
                'pegawai_id' => $sptPegawai->pegawai_id,
            ],
            [
                'konten' => $validated['konten'],
                'ai_generated' => $request->boolean('ai_generated'),
            ]
        );

        return back()->with('success', 'Laporan disimpan');
    }

    public function generateAi(Request $request, AiService $aiService): JsonResponse
    {
        $validated = $request->validate([
            'spt_pegawai_id' => ['required', 'integer', 'exists:spt_pegawai,id'],
        ]);
        $sptPegawai = SptPegawai::query()
            ->with(['spt.kegiatan', 'pegawai'])
            ->findOrFail($validated['spt_pegawai_id']);
        $this->authorizeAssignment($request, $sptPegawai);

        $spt = $sptPegawai->spt;
        $pegawai = $sptPegawai->pegawai;
        $kegiatan = $spt?->kegiatan;
        abort_unless($spt && $pegawai && $kegiatan, 404);

        $tujuan = implode(', ', array_unique(array_filter([
            $spt->tujuan_1,
            $spt->tujuan_2,
            $spt->tujuan_dalam_daerah,
        ])));

        try {
            $content = $aiService->generateLaporan(
                $tujuan,
                (int) $spt->lama,
                $kegiatan->nama,
                $pegawai->nama
            );
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json(['error' => 'Bantuan AI gagal membuat draf laporan.'], 500);
        }

        return response()->json(['konten' => $content]);
    }

    public function generateLaporanDocx(
        Request $request,
        SptPegawai $sptPegawai,
        DocxService $docxService
    ): BinaryFileResponse {
        $this->authorizeAssignment($request, $sptPegawai);
        $path = $docxService->generateLaporanDocx((int) $sptPegawai->getKey());

        return response()->download($path, basename($path));
    }

    private function authorizeAssignment(Request $request, SptPegawai $sptPegawai): void
    {
        $email = mb_strtolower($request->user()->email);
        $pegawai = Pegawai::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->firstOrFail();

        abort_unless((int) $sptPegawai->pegawai_id === (int) $pegawai->getKey(), 404);
        abort_if(! $sptPegawai->spt()->exists(), 404);
    }
}
