<?php

namespace App\Http\Controllers;

use App\Models\TarifUh;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TarifUhController extends Controller
{
    private const UANG = ['dalam_daerah', 'luar_daerah', 'tujuan_1', 'tujuan_2'];

    public function index(): View
    {
        $items = TarifUh::query()->orderBy('golongan')->paginate(15);

        return view('master.tarif-uh.index', compact('items'));
    }

    public function create(): JsonResponse
    {
        return response()->json(['fields' => ['golongan', ...self::UANG, 'keterangan']]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $item = TarifUh::create($this->validated($request));

        return $request->expectsJson()
            ? response()->json($item, 201)
            : redirect()->route('master.tarif-uh.index')->with('status', 'Tarif UH berhasil ditambahkan.');
    }

    public function show(TarifUh $tarifUh): JsonResponse
    {
        return response()->json($tarifUh);
    }

    public function edit(TarifUh $tarifUh): JsonResponse
    {
        return response()->json($tarifUh);
    }

    public function update(Request $request, TarifUh $tarifUh): JsonResponse|RedirectResponse
    {
        $tarifUh->update($this->validated($request, $tarifUh));

        return $request->expectsJson()
            ? response()->json($tarifUh->fresh())
            : redirect()->route('master.tarif-uh.index')->with('status', 'Tarif UH berhasil diperbarui.');
    }

    public function destroy(Request $request, TarifUh $tarifUh): JsonResponse|RedirectResponse
    {
        $tarifUh->delete();

        return $request->expectsJson()
            ? response()->json(['message' => 'Tarif UH berhasil dihapus.'])
            : redirect()->route('master.tarif-uh.index')->with('status', 'Tarif UH berhasil dihapus.');
    }

    private function validated(Request $request, ?TarifUh $tarifUh = null): array
    {
        $rules = [
            'golongan' => ['required', 'string', 'max:20', Rule::unique('tarif_uh', 'golongan')->ignore($tarifUh?->getKey())],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
        foreach (self::UANG as $field) {
            $rules[$field] = ['required', 'numeric', 'min:0', 'max:9999999999999.99'];
        }

        return $request->validate($rules);
    }
}
