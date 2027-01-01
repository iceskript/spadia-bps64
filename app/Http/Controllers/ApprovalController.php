<?php

namespace App\Http\Controllers;

use App\Models\Anggaran;
use App\Models\SptRealisasi;
use App\Services\SptApprovalWorkflow;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    private const COMPONENTS = [
        'Tiket pesawat' => ['acuan_tiket_pesawat', 'real_tiket_pesawat'],
        'Uang harian' => ['acuan_uh', 'real_uh'],
        'Uang harian tujuan 1' => ['acuan_uh_tujuan_1', 'real_uh_tujuan_1'],
        'Uang harian tujuan 2' => ['acuan_uh_tujuan_2', 'real_uh_tujuan_2'],
        'Diklat' => ['acuan_diklat', 'real_diklat'],
        'Hotel per malam' => ['acuan_hotel_per_malam', 'real_hotel_per_malam'],
        'Transport darat' => ['acuan_transport_darat', 'real_transport_darat'],
        'Transport bandara' => ['acuan_transport_bandara', 'real_transport_bandara'],
    ];

    public function index(Request $request): View|JsonResponse
    {
        $items = SptRealisasi::query()
            ->where('status_verifikasi', 'pending')
            ->whereHas('sptPegawai.spt')
            ->with(['sptPegawai.spt', 'sptPegawai.pegawai'])
            ->orderBy('created_at')
            ->paginate(15)
            ->withQueryString();

        return $request->expectsJson()
            ? response()->json($items)
            : view('approval.index', compact('items'));
    }

    public function show(Request $request, SptRealisasi $sptRealisasi): View|JsonResponse
    {
        $sptRealisasi->load([
            'sptPegawai.spt.kegiatan',
            'sptPegawai.pegawai',
            'sptPegawai.attachments',
            'sptPegawai.spt.attachments',
            'verifiedBy',
        ]);
        $sptPegawai = $sptRealisasi->sptPegawai;
        if (! $sptPegawai?->spt) {
            abort(404);
        }

        if ($request->expectsJson()) {
            return response()->json($sptRealisasi);
        }

        $attachments = $sptPegawai->attachments
            ->concat($sptPegawai->spt->attachments)
            ->unique('id')
            ->values();
        $anggarans = Anggaran::query()
            ->where('tahun', $sptPegawai->spt->tahun)
            ->where('kegiatan_id', $sptPegawai->spt->kegiatan_id)
            ->orderByRaw("CASE WHEN version_type = 'perubahan' THEN 0 ELSE 1 END")
            ->orderBy('kode_pok')
            ->get()
            ->map(function (Anggaran $anggaran) {
                $anggaran->setAttribute(
                    'sisa_pagu',
                    Money::fromCents(Money::toCents($anggaran->pagu) - Money::toCents($anggaran->realisasi))
                );

                return $anggaran;
            });
        $components = [];
        foreach (self::COMPONENTS as $label => [$acuanField, $realField]) {
            $acuan = Money::toCents($sptPegawai->{$acuanField});
            $real = Money::toCents($sptRealisasi->{$realField});
            $components[] = [
                'label' => $label,
                'acuan' => Money::fromCents($acuan),
                'realisasi' => Money::fromCents($real),
                'selisih' => Money::fromCents($real - $acuan),
            ];
        }
        $pendingCount = SptRealisasi::query()
            ->where('status_verifikasi', 'pending')
            ->whereHas('sptPegawai', fn ($query) => $query->where('spt_id', $sptPegawai->spt_id))
            ->count();

        return view('approval.show', [
            'realisasi' => $sptRealisasi,
            'components' => $components,
            'attachments' => $attachments,
            'anggarans' => $anggarans,
            'pendingCount' => $pendingCount,
        ]);
    }

    public function approve(Request $request, SptRealisasi $sptRealisasi, SptApprovalWorkflow $workflow): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()->hasRole('keuangan'), 403);
        $request->merge([
            'scope' => $request->input('scope', 'pegawai'),
            'catatan' => $request->input('catatan', $request->input('catatan_verifikasi')),
        ]);
        $data = $request->validate([
            'anggaran_id' => ['required', 'integer', 'exists:anggaran,id'],
            'scope' => ['required', Rule::in(['pegawai', 'spt'])],
            'catatan' => ['nullable', 'string'],
        ]);

        $result = $workflow->approve(
            $sptRealisasi,
            (int) $data['anggaran_id'],
            $data['scope'],
            $request->user(),
            $data['catatan'] ?? null,
            $request->ip(),
            $request->userAgent(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'records' => $result['records'],
                'warnings' => $result['warnings'],
            ]);
        }

        $redirect = redirect()->route('approval.show', $sptRealisasi)->with('status', 'Realisasi berhasil disetujui.');

        return $result['warnings']
            ? $redirect->with('warning', implode(' ', $result['warnings']))
            : $redirect;
    }

    public function reject(Request $request, SptRealisasi $sptRealisasi, SptApprovalWorkflow $workflow): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()->hasRole('keuangan'), 403);
        $request->merge([
            'scope' => $request->input('scope', 'pegawai'),
            'catatan' => $request->input('catatan', $request->input('catatan_verifikasi')),
        ]);
        $data = $request->validate([
            'scope' => ['required', Rule::in(['pegawai', 'spt'])],
            'catatan' => ['required', 'string', 'min:10'],
        ]);

        $result = $workflow->reject(
            $sptRealisasi,
            $data['scope'],
            $request->user(),
            $data['catatan'],
            $request->ip(),
            $request->userAgent(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'records' => $result['records'],
                'warnings' => $result['warnings'],
            ]);
        }

        $redirect = redirect()->route('approval.show', $sptRealisasi)->with('status', 'Realisasi berhasil ditolak.');

        return $result['warnings']
            ? $redirect->with('warning', implode(' ', $result['warnings']))
            : $redirect;
    }

    public function riwayat(Request $request): View|JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(['approved', 'rejected'])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $query = SptRealisasi::query()
            ->where('status_verifikasi', '!=', 'pending')
            ->with(['sptPegawai.spt', 'sptPegawai.pegawai', 'verifiedBy']);

        if (! empty($data['status'])) {
            $query->where('status_verifikasi', $data['status']);
        }
        if (! empty($data['from'])) {
            $query->whereDate('verified_at', '>=', $data['from']);
        }
        if (! empty($data['to'])) {
            $query->whereDate('verified_at', '<=', $data['to']);
        }

        $items = $query->orderByDesc('verified_at')->paginate(15)->withQueryString();

        return $request->expectsJson()
            ? response()->json($items)
            : view('approval.riwayat', compact('items'));
    }
}
