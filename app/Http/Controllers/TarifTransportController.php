<?php

namespace App\Http\Controllers;

use App\Models\TarifTransport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TarifTransportController extends Controller
{
    public function index(): View
    {
        $items = TarifTransport::query()->orderBy('jenis')->orderBy('rute')->paginate(15);

        return view('master.tarif-transport.index', compact('items'));
    }

    public function create(): JsonResponse
    {
        return response()->json(['fields' => ['jenis', 'rute', 'tarif', 'keterangan']]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $item = TarifTransport::create($this->validated($request));

        return $request->expectsJson()
            ? response()->json($item, 201)
            : redirect()->route('master.tarif-transport.index')->with('status', 'Tarif transport berhasil ditambahkan.');
    }

    public function show(TarifTransport $tarifTransport): JsonResponse
    {
        return response()->json($tarifTransport);
    }

    public function edit(TarifTransport $tarifTransport): JsonResponse
    {
        return response()->json($tarifTransport);
    }

    public function update(Request $request, TarifTransport $tarifTransport): JsonResponse|RedirectResponse
    {
        $tarifTransport->update($this->validated($request));

        return $request->expectsJson()
            ? response()->json($tarifTransport->fresh())
            : redirect()->route('master.tarif-transport.index')->with('status', 'Tarif transport berhasil diperbarui.');
    }

    public function destroy(Request $request, TarifTransport $tarifTransport): JsonResponse|RedirectResponse
    {
        $tarifTransport->delete();

        return $request->expectsJson()
            ? response()->json(['message' => 'Tarif transport berhasil dihapus.'])
            : redirect()->route('master.tarif-transport.index')->with('status', 'Tarif transport berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'jenis' => ['required', Rule::in(['darat', 'bandara'])],
            'rute' => ['required', 'string', 'max:255'],
            'tarif' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
