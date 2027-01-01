<?php

namespace App\Http\Controllers;

use App\Models\Bagian;
use App\Models\Kegiatan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KegiatanController extends Controller
{
    public function index(): View
    {
        $items = Kegiatan::query()->with('bagian')->orderByDesc('tahun')->orderBy('nama')->paginate(15);

        return view('master.kegiatan.index', compact('items'));
    }

    public function create(): JsonResponse
    {
        return response()->json(['fields' => ['kode', 'nama', 'tahun', 'bagian_id', 'pagu', 'keterangan']]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $this->validated($request);
        $item = Kegiatan::create($data);

        return $request->expectsJson()
            ? response()->json($item->load('bagian'), 201)
            : redirect()->route('master.kegiatan.index')->with('status', 'Kegiatan berhasil ditambahkan.');
    }

    public function show(Kegiatan $kegiatan): JsonResponse
    {
        return response()->json($kegiatan->load(['bagian', 'anggaran']));
    }

    public function edit(Kegiatan $kegiatan): JsonResponse
    {
        return response()->json($kegiatan->load('bagian'));
    }

    public function update(Request $request, Kegiatan $kegiatan): JsonResponse|RedirectResponse
    {
        $kegiatan->update($this->validated($request, $kegiatan));

        return $request->expectsJson()
            ? response()->json($kegiatan->fresh()->load('bagian'))
            : redirect()->route('master.kegiatan.index')->with('status', 'Kegiatan berhasil diperbarui.');
    }

    public function destroy(Request $request, Kegiatan $kegiatan): JsonResponse|RedirectResponse
    {
        $kegiatan->delete();

        return $request->expectsJson()
            ? response()->json(['message' => 'Kegiatan berhasil dihapus.'])
            : redirect()->route('master.kegiatan.index')->with('status', 'Kegiatan berhasil dihapus.');
    }

    private function validated(Request $request, ?Kegiatan $kegiatan = null): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:50', Rule::unique('kegiatan', 'kode')->ignore($kegiatan?->getKey())],
            'nama' => ['required', 'string', 'max:255'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bagian_id' => ['nullable', 'integer', 'exists:bagian,id'],
            'pagu' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'keterangan' => ['nullable', 'string'],
        ]);
    }
}
