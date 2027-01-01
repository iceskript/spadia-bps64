<?php

namespace App\Http\Controllers;

use App\Models\TarifLain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TarifLainController extends Controller
{
    public function index(): View
    {
        $items = TarifLain::query()->orderBy('jenis')->orderBy('golongan')->paginate(15);

        return view('master.tarif-lain.index', compact('items'));
    }

    public function create(): JsonResponse
    {
        return response()->json(['fields' => ['jenis', 'golongan', 'tarif', 'keterangan']]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $item = TarifLain::create($this->validated($request));

        return $request->expectsJson()
            ? response()->json($item, 201)
            : redirect()->route('master.tarif-lain.index')->with('status', 'Tarif lainnya berhasil ditambahkan.');
    }

    public function show(TarifLain $tarifLain): JsonResponse
    {
        return response()->json($tarifLain);
    }

    public function edit(TarifLain $tarifLain): JsonResponse
    {
        return response()->json($tarifLain);
    }

    public function update(Request $request, TarifLain $tarifLain): JsonResponse|RedirectResponse
    {
        $tarifLain->update($this->validated($request));

        return $request->expectsJson()
            ? response()->json($tarifLain->fresh())
            : redirect()->route('master.tarif-lain.index')->with('status', 'Tarif lainnya berhasil diperbarui.');
    }

    public function destroy(Request $request, TarifLain $tarifLain): JsonResponse|RedirectResponse
    {
        $tarifLain->delete();

        return $request->expectsJson()
            ? response()->json(['message' => 'Tarif lainnya berhasil dihapus.'])
            : redirect()->route('master.tarif-lain.index')->with('status', 'Tarif lainnya berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'jenis' => ['required', Rule::in(['diklat', 'representasi'])],
            'golongan' => ['required', 'string', 'max:20'],
            'tarif' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
