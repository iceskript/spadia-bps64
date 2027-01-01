<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JabatanController extends Controller
{
    public function index(Request $request): View
    {
        $jabatan = Jabatan::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(fn ($q) => $q->where('nama', 'ilike', "%{$search}%")
                    ->orWhere('golongan', 'ilike', "%{$search}%")
                    ->orWhere('eselon', 'ilike', "%{$search}%"));
            })
            ->when($request->filled('is_active'), fn ($query) => $query->where('is_active', $request->input('is_active')))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('master.jabatan.index', compact('jabatan'));
    }

    public function create(): View
    {
        return view('master.jabatan.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');
        Jabatan::create($data);

        return redirect()->route('master.jabatan.index')->with('status', 'Jabatan berhasil ditambahkan.');
    }

    public function edit(Jabatan $jabatan): View
    {
        return view('master.jabatan.edit', compact('jabatan'));
    }

    public function update(Request $request, Jabatan $jabatan): RedirectResponse
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');
        $jabatan->update($data);

        return redirect()->route('master.jabatan.index')->with('status', 'Jabatan berhasil diperbarui.');
    }

    public function destroy(Jabatan $jabatan): RedirectResponse
    {
        $jabatan->delete();

        return redirect()->route('master.jabatan.index')->with('status', 'Jabatan berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'golongan' => ['nullable', 'string', 'max:20'],
            'eselon' => ['nullable', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
