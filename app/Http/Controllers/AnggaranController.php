<?php

namespace App\Http\Controllers;

use App\Models\Anggaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnggaranController extends Controller
{
    public function index(): View
    {
        $items = Anggaran::query()->with('kegiatan')->orderByDesc('tahun')->orderBy('version_type')->paginate(15);

        return view('master.anggaran.index', compact('items'));
    }

    public function create(): JsonResponse
    {
        return response()->json(['fields' => ['tahun', 'version_type', 'kegiatan_id', 'kode_pok', 'pagu', 'realisasi', 'keterangan']]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $item = Anggaran::create($this->validated($request));

        return $request->expectsJson()
            ? response()->json($item->load('kegiatan'), 201)
            : redirect()->route('master.anggaran.index')->with('status', 'Anggaran berhasil ditambahkan.');
    }

    public function show(Anggaran $anggaran): JsonResponse
    {
        return response()->json($anggaran->load('kegiatan'));
    }

    public function edit(Anggaran $anggaran): JsonResponse
    {
        return response()->json($anggaran->load('kegiatan'));
    }

    public function update(Request $request, Anggaran $anggaran): JsonResponse|RedirectResponse
    {
        $anggaran->update($this->validated($request));

        return $request->expectsJson()
            ? response()->json($anggaran->fresh()->load('kegiatan'))
            : redirect()->route('master.anggaran.index')->with('status', 'Anggaran berhasil diperbarui.');
    }

    public function destroy(Request $request, Anggaran $anggaran): JsonResponse|RedirectResponse
    {
        $anggaran->delete();

        return $request->expectsJson()
            ? response()->json(['message' => 'Anggaran berhasil dihapus.'])
            : redirect()->route('master.anggaran.index')->with('status', 'Anggaran berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'version_type' => ['required', Rule::in(['murni', 'perubahan'])],
            'kegiatan_id' => ['required', 'integer', 'exists:kegiatan,id'],
            'kode_pok' => ['required', 'string', 'max:50'],
            'pagu' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'realisasi' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'keterangan' => ['nullable', 'string'],
        ]);
    }
}
