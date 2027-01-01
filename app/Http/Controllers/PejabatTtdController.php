<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\PejabatTtd;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PejabatTtdController extends Controller
{
    private const PERAN = [
        'bendahara_pengeluaran',
        'kabag_tu',
        'kpa',
        'pptk',
        'ppk',
    ];

    public function index(Request $request): View
    {
        $pejabatTtd = PejabatTtd::query()->with('pegawai')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->whereHas('pegawai', fn ($q) => $q->where('nama', 'ilike', "%{$search}%")
                    ->orWhere('nip', 'ilike', "%{$search}%"));
            })
            ->when($request->filled('sebagai'), fn ($query) => $query->where('sebagai', $request->input('sebagai')))
            ->orderByDesc('dari_tanggal')
            ->paginate(15)
            ->withQueryString();

        $pegawais = Pegawai::query()->where('is_active', true)->orderBy('nama')->get(['id', 'nip', 'nama']);
        $editPejabatTtd = $request->filled('edit')
            ? PejabatTtd::query()->findOrFail($request->integer('edit'))
            : null;
        $peran = self::PERAN;

        return view('master.pejabat-ttd.index', compact('pejabatTtd', 'pegawais', 'editPejabatTtd', 'peran'));
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('master.pejabat-ttd.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->ensureNoOverlap($data);
        PejabatTtd::create($data);

        return redirect()->route('master.pejabat-ttd.index')->with('status', 'Pejabat penandatangan berhasil ditambahkan.');
    }

    public function edit(PejabatTtd $pejabatTtd): RedirectResponse
    {
        return redirect()->route('master.pejabat-ttd.index', ['edit' => $pejabatTtd->getKey()]);
    }

    public function update(Request $request, PejabatTtd $pejabatTtd): RedirectResponse
    {
        $data = $this->validated($request);
        $this->ensureNoOverlap($data, $pejabatTtd);
        $pejabatTtd->update($data);

        return redirect()->route('master.pejabat-ttd.index')->with('status', 'Pejabat penandatangan berhasil diperbarui.');
    }

    public function destroy(PejabatTtd $pejabatTtd): RedirectResponse
    {
        $pejabatTtd->delete();

        return redirect()->route('master.pejabat-ttd.index')->with('status', 'Pejabat penandatangan berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'pegawai_id' => ['required', 'integer', 'exists:pegawai,id'],
            'sebagai' => ['required', 'string', 'in:'.implode(',', self::PERAN)],
            'dari_tanggal' => ['required', 'date'],
            'sampai_tanggal' => ['required', 'date', 'after_or_equal:dari_tanggal'],
            'ket' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function ensureNoOverlap(array $data, ?PejabatTtd $pejabatTtd = null): void
    {
        $overlap = PejabatTtd::query()
            ->where('sebagai', $data['sebagai'])
            ->when($pejabatTtd, fn ($query) => $query->where('id', '!=', $pejabatTtd->getKey()))
            ->where(function ($query) use ($data) {
                $query->whereBetween('dari_tanggal', [$data['dari_tanggal'], $data['sampai_tanggal']])
                    ->orWhereBetween('sampai_tanggal', [$data['dari_tanggal'], $data['sampai_tanggal']])
                    ->orWhere(function ($q) use ($data) {
                        $q->where('dari_tanggal', '<=', $data['dari_tanggal'])
                            ->where('sampai_tanggal', '>=', $data['sampai_tanggal']);
                    });
            })
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'sebagai' => 'Peran ini sudah ada di periode tersebut',
            ]);
        }
    }
}
