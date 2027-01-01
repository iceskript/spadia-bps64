<?php

namespace App\Http\Controllers;

use App\Models\Bagian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BagianController extends Controller
{
    public function index(Request $request): View
    {
        $bagian = Bagian::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(fn ($q) => $q->where('nama', 'ilike', "%{$search}%")
                    ->orWhere('kode', 'ilike', "%{$search}%"));
            })
            ->when($request->filled('is_active'), fn ($query) => $query->where('is_active', $request->input('is_active')))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('master.bagian.index', compact('bagian'));
    }

    public function create(): View
    {
        return view('master.bagian.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');
        Bagian::create($data);

        return redirect()->route('master.bagian.index')->with('status', 'Bagian berhasil ditambahkan.');
    }

    public function edit(Bagian $bagian): View
    {
        return view('master.bagian.edit', compact('bagian'));
    }

    public function update(Request $request, Bagian $bagian): RedirectResponse
    {
        $data = $this->validated($request, $bagian);
        $data['is_active'] = $request->boolean('is_active');
        $bagian->update($data);

        return redirect()->route('master.bagian.index')->with('status', 'Bagian berhasil diperbarui.');
    }

    public function destroy(Bagian $bagian): RedirectResponse
    {
        $bagian->delete();

        return redirect()->route('master.bagian.index')->with('status', 'Bagian berhasil dihapus.');
    }

    private function validated(Request $request, ?Bagian $bagian = null): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'kode' => ['required', 'string', 'max:50', Rule::unique('bagian', 'kode')->ignore($bagian?->getKey())],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
