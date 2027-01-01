<?php

namespace App\Http\Controllers;

use App\Models\Kegiatan;
use App\Models\Pegawai;
use App\Models\PejabatTtd;
use App\Models\Spt;
use App\Models\TarifHotel;
use App\Models\TarifTransport;
use App\Services\DocxService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SptController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Spt::query()->with('kegiatan');

        if ($request->filled('tahun')) {
            $query->byTahun((int) $request->input('tahun'));
        }

        if ($request->filled('status')) {
            $query->byStatus((string) $request->input('status'));
        }

        if ($request->filled('kegiatan_id')) {
            $query->where('kegiatan_id', $request->integer('kegiatan_id'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($query) use ($search) {
                $query->where('no_spt', 'like', "%{$search}%")
                    ->orWhere('tujuan_1', 'like', "%{$search}%")
                    ->orWhere('tujuan_2', 'like', "%{$search}%")
                    ->orWhere('tujuan_dalam_daerah', 'like', "%{$search}%");
            });
        }

        $items = $query->orderByDesc('dari_tanggal')->orderByDesc('id')->paginate(15)->withQueryString();

        if ($request->expectsJson()) {
            return response()->json($items);
        }

        return view('spt.index', [
            'items' => $items,
            'kegiatans' => Kegiatan::query()->orderBy('nama')->get(['id', 'kode', 'nama']),
            'years' => Spt::query()->select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun'),
        ]);
    }

    public function create(): View
    {
        return view('spt.create', [
            'kegiatans' => Kegiatan::query()->orderByDesc('tahun')->orderBy('nama')->get(),
            'spt' => new Spt,
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $request->merge(['status_spt' => $request->input('status_spt', 'panjar')]);
        $data = $this->validated($request);
        $mulai = CarbonImmutable::parse($data['dari_tanggal']);
        $data['tahun'] = $mulai->year;
        $data['lama'] = (int) $mulai->diffInDays(CarbonImmutable::parse($data['sampai_tanggal'])) + 1;
        $data['created_by'] = $request->user()->getKey();
        $data['status_spt'] = $data['status_spt'] ?? 'panjar';

        [$spt, $missingRoles] = DB::transaction(function () use ($data) {
            $candidate = CarbonImmutable::now();
            do {
                $data['no_spt'] = $candidate->format('YmdHis');
                $candidate = $candidate->addSecond();
            } while (Spt::query()->where('no_spt', $data['no_spt'])->exists());

            $spt = Spt::create($data);
            $tanggal = $spt->dari_tanggal->toDateString();
            $activeOfficials = PejabatTtd::query()
                ->whereDate('dari_tanggal', '<=', $tanggal)
                ->whereDate('sampai_tanggal', '>=', $tanggal)
                ->orderBy('sebagai')
                ->orderBy('id')
                ->get();

            $roleNumbers = [];
            foreach ($activeOfficials as $official) {
                $roleNumbers[$official->sebagai] = ($roleNumbers[$official->sebagai] ?? 0) + 1;
                $spt->sptPejabat()->create([
                    'pejabat_ttd_id' => $official->getKey(),
                    'sebagai' => $official->sebagai,
                    'urutan' => $roleNumbers[$official->sebagai],
                ]);
            }

            $requiredRoles = PejabatTtd::query()
                ->select('sebagai')
                ->distinct()
                ->orderBy('sebagai')
                ->pluck('sebagai');
            $activeRoles = $activeOfficials->pluck('sebagai')->unique();
            $missingRoles = $requiredRoles->diff($activeRoles)->values()->all();

            if ($activeOfficials->isEmpty() && $missingRoles === []) {
                $missingRoles[] = 'data pejabat TTD aktif';
            }

            return [$spt, $missingRoles];
        });

        if ($request->expectsJson()) {
            return response()->json([
                'spt' => $spt->load('sptPejabat'),
                'warning' => $missingRoles ? 'Tidak ada pejabat TTD aktif untuk: '.implode(', ', $missingRoles) : null,
            ], 201);
        }

        $redirect = redirect()->route('spt.show', $spt)->with('status', 'SPT berhasil dibuat.');

        return $missingRoles
            ? $redirect->with('warning', 'Tidak ada pejabat TTD aktif untuk: '.implode(', ', $missingRoles))
            : $redirect;
    }

    public function show(Request $request, Spt $spt): View|JsonResponse
    {
        $spt->load([
            'kegiatan',
            'createdBy',
            'approvedBy',
            'sptPejabat.pejabatTtd',
            'sptPegawai.pegawai',
            'sptPegawai.realisasi',
        ]);

        if ($request->expectsJson()) {
            return response()->json($spt);
        }

        $tarifTransport = TarifTransport::query()->orderBy('jenis')->orderBy('rute')->get();

        return view('spt.show', [
            'spt' => $spt,
            'pegawais' => Pegawai::query()->where('is_active', true)->orderBy('nama')->get(),
            'tarifTiket' => $tarifTransport->filter(fn ($tarif) => in_array(mb_strtolower($tarif->jenis), ['pesawat', 'tiket_pesawat', 'tiket'], true)),
            'tarifDarat' => $tarifTransport->filter(fn ($tarif) => mb_strtolower($tarif->jenis) === 'darat'),
            'tarifBandara' => $tarifTransport->filter(fn ($tarif) => mb_strtolower($tarif->jenis) === 'bandara'),
            'provinces' => TarifHotel::query()->orderBy('provinsi')->pluck('provinsi'),
        ]);
    }

    public function generateSptDocx(Spt $spt, DocxService $docxService): BinaryFileResponse
    {
        $path = $docxService->generateSptDocx((int) $spt->getKey());

        return response()->download($path, basename($path));
    }

    public function edit(Spt $spt): View|JsonResponse
    {
        if (request()->expectsJson()) {
            return response()->json($spt);
        }

        return view('spt.edit', [
            'spt' => $spt,
            'kegiatans' => Kegiatan::query()->orderByDesc('tahun')->orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, Spt $spt): JsonResponse|RedirectResponse
    {
        $data = $this->validated($request);
        $mulai = CarbonImmutable::parse($data['dari_tanggal']);
        $data['tahun'] = $mulai->year;
        $data['lama'] = (int) $mulai->diffInDays(CarbonImmutable::parse($data['sampai_tanggal'])) + 1;
        $spt->update($data);

        return $request->expectsJson()
            ? response()->json($spt->fresh()->load('kegiatan'))
            : redirect()->route('spt.show', $spt)->with('status', 'SPT berhasil diperbarui.');
    }

    public function destroy(Request $request, Spt $spt): JsonResponse|RedirectResponse
    {
        $spt->delete();

        return $request->expectsJson()
            ? response()->json(['message' => 'SPT berhasil dihapus.'])
            : redirect()->route('spt.index')->with('status', 'SPT berhasil dihapus.');
    }

    public function setStatus(Request $request, Spt $spt): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'status_spt' => ['required', Rule::in(['panjar', 'rampung'])],
        ]);
        $spt->update(['status_spt' => $data['status_spt']]);

        return $request->expectsJson()
            ? response()->json($spt->fresh())
            : redirect()->route('spt.show', $spt)->with('status', 'Status SPT berhasil diperbarui.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'kegiatan_id' => ['required', 'integer', 'exists:kegiatan,id'],
            'kategori_dinas' => ['required', 'string', 'max:50'],
            'tujuan_1' => ['required', 'string', 'max:255'],
            'tujuan_2' => ['nullable', 'string', 'max:255'],
            'tujuan_dalam_daerah' => ['nullable', 'string', 'max:255'],
            'dari_tanggal' => ['required', 'date'],
            'sampai_tanggal' => ['required', 'date', 'after_or_equal:dari_tanggal'],
            'status_spt' => ['required', Rule::in(['panjar', 'rampung'])],
        ]);
    }
}
