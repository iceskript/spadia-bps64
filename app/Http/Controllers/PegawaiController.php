<?php

namespace App\Http\Controllers;

use App\Models\Bagian;
use App\Models\Jabatan;
use App\Models\Pegawai;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PegawaiController extends Controller
{
    public function index(Request $request): View
    {
        $pegawai = Pegawai::query()->with(['jabatan', 'bagian'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(fn ($q) => $q->where('nip', 'ilike', "%{$search}%")
                    ->orWhere('nama', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%"));
            })
            ->when($request->filled('bagian_id'), fn ($query) => $query->where('bagian_id', $request->input('bagian_id')))
            ->when($request->filled('golongan'), fn ($query) => $query->where('golongan', $request->input('golongan')))
            ->when($request->filled('is_active'), fn ($query) => $query->where('is_active', $request->input('is_active')))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        $bagians = Bagian::query()->orderBy('nama')->get(['id', 'nama']);
        $golongans = Pegawai::query()->whereNotNull('golongan')->distinct()->orderBy('golongan')->pluck('golongan');

        return view('master.pegawai.index', compact('pegawai', 'bagians', 'golongans'));
    }

    public function create(): View
    {
        return view('master.pegawai.create', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');
        Pegawai::create($data);

        return redirect()->route('master.pegawai.index')->with('status', 'Pegawai berhasil ditambahkan.');
    }

    public function edit(Pegawai $pegawai): View
    {
        return view('master.pegawai.edit', [...$this->formOptions(), 'pegawai' => $pegawai]);
    }

    public function update(Request $request, Pegawai $pegawai): RedirectResponse
    {
        $data = $this->validated($request, $pegawai);
        $data['is_active'] = $request->boolean('is_active');
        $pegawai->update($data);

        return redirect()->route('master.pegawai.index')->with('status', 'Pegawai berhasil diperbarui.');
    }

    public function destroy(Pegawai $pegawai): RedirectResponse
    {
        $pegawai->delete();

        return redirect()->route('master.pegawai.index')->with('status', 'Pegawai berhasil dihapus.');
    }

    private function formOptions(): array
    {
        return [
            'bagians' => Bagian::query()->where('is_active', true)->orderBy('nama')->get(['id', 'nama']),
            'jabatans' => Jabatan::query()->where('is_active', true)->orderBy('nama')->get(['id', 'nama']),
        ];
    }

    private function validated(Request $request, ?Pegawai $pegawai = null): array
    {
        return $request->validate([
            'nip' => ['required', 'string', 'max:30', Rule::unique('pegawai', 'nip')->ignore($pegawai?->getKey())],
            'nama' => ['required', 'string', 'max:255'],
            'golongan' => ['required', 'string', 'max:20'],
            'jabatan_id' => ['nullable', 'integer', 'exists:jabatan,id'],
            'bagian_id' => ['nullable', 'integer', 'exists:bagian,id'],
            'eselon' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
