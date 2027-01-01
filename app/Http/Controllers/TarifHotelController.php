<?php

namespace App\Http\Controllers;

use App\Models\TarifHotel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TarifHotelController extends Controller
{
    private const UANG = ['walkot_kdprd', 'eselon_2', 'eselon_3', 'eselon_4', 'gol_4', 'gol_3', 'gol_2_1'];

    public function index(): View
    {
        $items = TarifHotel::query()->orderBy('provinsi')->paginate(15);

        return view('master.tarif-hotel.index', compact('items'));
    }

    public function create(): JsonResponse
    {
        return response()->json(['fields' => ['provinsi', ...self::UANG, 'keterangan']]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $item = TarifHotel::create($this->validated($request));

        return $request->expectsJson()
            ? response()->json($item, 201)
            : redirect()->route('master.tarif-hotel.index')->with('status', 'Tarif hotel berhasil ditambahkan.');
    }

    public function show(TarifHotel $tarifHotel): JsonResponse
    {
        return response()->json($tarifHotel);
    }

    public function edit(TarifHotel $tarifHotel): JsonResponse
    {
        return response()->json($tarifHotel);
    }

    public function update(Request $request, TarifHotel $tarifHotel): JsonResponse|RedirectResponse
    {
        $tarifHotel->update($this->validated($request));

        return $request->expectsJson()
            ? response()->json($tarifHotel->fresh())
            : redirect()->route('master.tarif-hotel.index')->with('status', 'Tarif hotel berhasil diperbarui.');
    }

    public function destroy(Request $request, TarifHotel $tarifHotel): JsonResponse|RedirectResponse
    {
        $tarifHotel->delete();

        return $request->expectsJson()
            ? response()->json(['message' => 'Tarif hotel berhasil dihapus.'])
            : redirect()->route('master.tarif-hotel.index')->with('status', 'Tarif hotel berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        $rules = ['provinsi' => ['required', 'string', 'max:100'], 'keterangan' => ['nullable', 'string', 'max:255']];
        foreach (self::UANG as $field) {
            $rules[$field] = ['required', 'numeric', 'min:0', 'max:9999999999999.99'];
        }

        return $request->validate($rules);
    }
}
