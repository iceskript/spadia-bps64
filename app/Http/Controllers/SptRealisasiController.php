<?php

namespace App\Http\Controllers;

use App\Models\Anggaran;
use App\Models\SptPegawai;
use App\Models\SptRealisasi;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SptRealisasiController extends Controller
{
    private const REAL_TO_ACUAN = [
        'real_tiket_pesawat' => 'acuan_tiket_pesawat',
        'real_uh' => 'acuan_uh',
        'real_uh_tujuan_1' => 'acuan_uh_tujuan_1',
        'real_uh_tujuan_2' => 'acuan_uh_tujuan_2',
        'real_diklat' => 'acuan_diklat',
        'real_hotel_per_malam' => 'acuan_hotel_per_malam',
        'real_transport_darat' => 'acuan_transport_darat',
        'real_transport_bandara' => 'acuan_transport_bandara',
    ];

    public function index(Request $request): View|JsonResponse
    {
        $query = SptPegawai::query()->with(['spt', 'pegawai', 'realisasi']);
        $this->scopeToUser($query, $request);

        $items = $query->orderByDesc('id')->paginate(15)->withQueryString();

        return $request->expectsJson()
            ? response()->json($items)
            : view('spt-realisasi.index', compact('items'));
    }

    public function create(Request $request): View
    {
        $query = SptPegawai::query()->with(['spt', 'pegawai', 'realisasi']);
        $this->scopeToUser($query, $request);
        $items = $query->orderByDesc('id')->get();
        $selected = $request->integer('spt_pegawai_id');

        if ($selected && ! $items->contains('id', $selected)) {
            abort(403);
        }

        return view('spt-realisasi.create', [
            'items' => $items,
            'selectedId' => $selected,
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'spt_pegawai_id' => ['required', 'integer', 'exists:spt_pegawai,id'],
            'real_tiket_pesawat' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'real_uh' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'real_uh_tujuan_1' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'real_uh_tujuan_2' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'real_diklat' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'real_hotel_per_malam' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'real_transport_darat' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'real_transport_bandara' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'alasan_melebihi_standar' => ['nullable', 'string'],
        ]);

        $sptPegawai = SptPegawai::query()->with(['spt', 'pegawai'])->findOrFail($data['spt_pegawai_id']);
        $this->authorizeSptPegawai($request, $sptPegawai);
        if (! $sptPegawai->spt) {
            abort(404);
        }

        $amounts = [];
        $overStandard = false;
        foreach (self::REAL_TO_ACUAN as $realField => $acuanField) {
            $amounts[$realField] = Money::toCents($data[$realField] ?? $sptPegawai->{$acuanField});
            $overStandard = $overStandard || $amounts[$realField] > Money::toCents($sptPegawai->{$acuanField});
        }

        if ($overStandard && blank($data['alasan_melebihi_standar'] ?? null)) {
            throw ValidationException::withMessages([
                'alasan_melebihi_standar' => 'Alasan wajib diisi jika realisasi melebihi acuan.',
            ]);
        }

        $total = array_sum($amounts);
        $acuanTotal = Money::toCents($sptPegawai->acuan_total);
        if ($total > 999999999999999) {
            throw ValidationException::withMessages([
                'real_tiket_pesawat' => 'Total realisasi melebihi batas maksimum nilai uang.',
            ]);
        }
        $result = DB::transaction(function () use ($data, $sptPegawai, $amounts, $total, $acuanTotal) {
            SptPegawai::query()->lockForUpdate()->findOrFail($sptPegawai->getKey());
            $record = SptRealisasi::query()
                ->where('spt_pegawai_id', $sptPegawai->getKey())
                ->lockForUpdate()
                ->first();

            if ($record?->status_verifikasi === 'approved') {
                throw ValidationException::withMessages([
                    'spt_pegawai_id' => 'Realisasi yang sudah disetujui tidak dapat diubah.',
                ]);
            }

            $attributes = [
                ...array_map([Money::class, 'fromCents'], $amounts),
                'real_total' => Money::fromCents($total),
                'selisih_total' => Money::fromCents($total - $acuanTotal),
                'alasan_melebihi_standar' => $data['alasan_melebihi_standar'] ?? null,
                'status_verifikasi' => 'pending',
                'verified_by' => null,
                'verified_at' => null,
                'catatan_verifikasi' => null,
            ];

            if ($record) {
                $record->update($attributes);

                return $record->fresh();
            }

            return $sptPegawai->realisasi()->create($attributes);
        });

        return $request->expectsJson()
            ? response()->json($result->load('sptPegawai.pegawai', 'sptPegawai.spt'), $result->wasRecentlyCreated ? 201 : 200)
            : redirect()->route('spt-realisasi.show', $result)->with('status', 'Realisasi berhasil dikirim untuk verifikasi.');
    }

    public function show(Request $request, SptRealisasi $sptRealisasi): View|JsonResponse
    {
        $sptRealisasi->load(['sptPegawai.spt.kegiatan', 'sptPegawai.pegawai', 'verifiedBy']);
        $this->authorizeSptPegawai($request, $sptRealisasi->sptPegawai);
        if (! $sptRealisasi->sptPegawai->spt) {
            abort(404);
        }

        return $request->expectsJson()
            ? response()->json($sptRealisasi)
            : view('spt-realisasi.show', [
                'realisasi' => $sptRealisasi,
                'anggarans' => Anggaran::query()
                    ->where('tahun', $sptRealisasi->sptPegawai->spt->tahun)
                    ->where('kegiatan_id', $sptRealisasi->sptPegawai->spt->kegiatan_id)
                    ->orderByRaw("CASE WHEN version_type = 'perubahan' THEN 0 ELSE 1 END")
                    ->orderBy('kode_pok')
                    ->get(),
            ]);
    }

    public function approve(Request $request, SptRealisasi $sptRealisasi): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()->hasRole('keuangan'), 403);

        $data = $request->validate([
            'anggaran_id' => ['required', 'integer', 'exists:anggaran,id'],
            'catatan_verifikasi' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($request, $sptRealisasi, $data) {
            $record = SptRealisasi::query()->lockForUpdate()->findOrFail($sptRealisasi->getKey());
            if ($record->status_verifikasi !== 'pending') {
                throw ValidationException::withMessages([
                    'status_verifikasi' => 'Hanya realisasi berstatus pending yang dapat disetujui.',
                ]);
            }

            $sptPegawai = SptPegawai::query()->with('spt')->findOrFail($record->spt_pegawai_id);
            $spt = $sptPegawai->spt;
            if (! $spt) {
                abort(404);
            }

            $anggaran = Anggaran::query()
                ->whereKey($data['anggaran_id'])
                ->where('tahun', $spt->tahun)
                ->where('kegiatan_id', $spt->kegiatan_id)
                ->lockForUpdate()
                ->firstOrFail();
            $realisasiAnggaran = Money::toCents($anggaran->realisasi) + Money::toCents($record->real_total);
            if ($realisasiAnggaran > 999999999999999) {
                throw ValidationException::withMessages([
                    'anggaran_id' => 'Realisasi anggaran melebihi batas maksimum nilai uang.',
                ]);
            }
            $anggaran->realisasi = Money::fromCents($realisasiAnggaran);
            $anggaran->save();

            $record->update([
                'status_verifikasi' => 'approved',
                'verified_by' => $request->user()->getKey(),
                'verified_at' => now(),
                'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
            ]);

            $this->logApproval($request, $record, 'approved');
        });

        return $request->expectsJson()
            ? response()->json($sptRealisasi->fresh()->load('verifiedBy'))
            : redirect()->route('spt-realisasi.show', $sptRealisasi)->with('status', 'Realisasi disetujui dan anggaran diperbarui.');
    }

    public function reject(Request $request, SptRealisasi $sptRealisasi): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()->hasRole('keuangan'), 403);

        $data = $request->validate([
            'catatan_verifikasi' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($request, $sptRealisasi, $data) {
            $record = SptRealisasi::query()->lockForUpdate()->findOrFail($sptRealisasi->getKey());
            if ($record->status_verifikasi !== 'pending') {
                throw ValidationException::withMessages([
                    'status_verifikasi' => 'Hanya realisasi berstatus pending yang dapat ditolak.',
                ]);
            }

            $record->update([
                'status_verifikasi' => 'rejected',
                'verified_by' => $request->user()->getKey(),
                'verified_at' => now(),
                'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
            ]);

            $this->logApproval($request, $record, 'rejected');
        });

        return $request->expectsJson()
            ? response()->json($sptRealisasi->fresh()->load('verifiedBy'))
            : redirect()->route('spt-realisasi.show', $sptRealisasi)->with('status', 'Realisasi ditolak.');
    }

    private function scopeToUser($query, Request $request): void
    {
        $query->whereHas('spt');
        if ($request->user()->hasRole('pegawai')) {
            $email = mb_strtolower($request->user()->email);
            $query->whereHas('pegawai', fn ($pegawai) => $pegawai->whereRaw('LOWER(email) = ?', [$email]));
        }
    }

    private function authorizeSptPegawai(Request $request, ?SptPegawai $sptPegawai): void
    {
        abort_if(! $sptPegawai, 404);
        if (! $request->user()->hasRole('pegawai')) {
            return;
        }

        abort_unless(
            $sptPegawai->pegawai?->email
                && mb_strtolower($sptPegawai->pegawai->email) === mb_strtolower($request->user()->email),
            403
        );
    }

    private function logApproval(Request $request, SptRealisasi $record, string $action): void
    {
        DB::table('activity_logs')->insert([
            'type' => 'approval',
            'action' => "SPT realisasi {$action}: {$record->getKey()}",
            'user_id' => $request->user()->getKey(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
