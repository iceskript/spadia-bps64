<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\Spt;
use App\Models\SptPegawai;
use App\Models\TarifHotel;
use App\Models\TarifLain;
use App\Models\TarifTransport;
use App\Models\TarifUh;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SptPegawaiController extends Controller
{
    private const ACUAN_FIELDS = [
        'acuan_tiket_pesawat',
        'acuan_uh',
        'acuan_uh_tujuan_1',
        'acuan_uh_tujuan_2',
        'acuan_diklat',
        'acuan_hotel_per_malam',
        'acuan_transport_darat',
        'acuan_transport_bandara',
    ];

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'spt_id' => ['required', 'integer', 'exists:spt,id'],
            'pegawai_id' => ['required', 'integer', 'exists:pegawai,id'],
            'hari_tujuan_1' => ['nullable', 'integer', 'min:0'],
            'hari_tujuan_2' => ['nullable', 'integer', 'min:0'],
            'provinsi_tujuan' => ['nullable', 'string', 'exists:tarif_hotel,provinsi'],
            'tarif_tiket_id' => ['nullable', 'integer', 'exists:tarif_transport,id'],
            'tarif_darat_id' => ['nullable', 'integer', 'exists:tarif_transport,id'],
            'tarif_bandara_id' => ['nullable', 'integer', 'exists:tarif_transport,id'],
        ]);

        $spt = Spt::query()->findOrFail($data['spt_id']);
        $pegawai = Pegawai::query()->with('jabatan')->where('is_active', true)->findOrFail($data['pegawai_id']);

        if (! $pegawai->jabatan?->nama) {
            throw ValidationException::withMessages([
                'pegawai_id' => 'Jabatan pegawai belum diatur pada master pegawai.',
            ]);
        }

        $duaTujuan = filled($spt->tujuan_2);
        $hariTujuan1 = (int) ($data['hari_tujuan_1'] ?? 0);
        $hariTujuan2 = (int) ($data['hari_tujuan_2'] ?? 0);

        if ($duaTujuan && ($hariTujuan1 + $hariTujuan2 !== (int) $spt->lama)) {
            throw ValidationException::withMessages([
                'hari_tujuan_1' => 'Jumlah hari untuk kedua tujuan harus sama dengan lama perjalanan ('.$spt->lama.' hari).',
            ]);
        }

        $tarifUh = TarifUh::query()->where('golongan', $this->tariffGrade($pegawai->golongan))->first();
        $values = array_fill_keys(self::ACUAN_FIELDS, 0);
        $values['acuan_tiket_pesawat'] = $this->transportCents($data['tarif_tiket_id'] ?? null, ['pesawat', 'tiket_pesawat', 'tiket']);
        $values['acuan_transport_darat'] = $this->transportCents($data['tarif_darat_id'] ?? null, ['darat']);
        $values['acuan_transport_bandara'] = $this->transportCents($data['tarif_bandara_id'] ?? null, ['bandara']);

        if ($tarifUh) {
            if ($duaTujuan) {
                $values['acuan_uh_tujuan_1'] = Money::toCents($tarifUh->tujuan_1) * $hariTujuan1;
                $values['acuan_uh_tujuan_2'] = Money::toCents($tarifUh->tujuan_2) * $hariTujuan2;
            } else {
                $uhField = str_contains(mb_strtolower($spt->kategori_dinas), 'dalam') ? 'dalam_daerah' : 'luar_daerah';
                $values['acuan_uh'] = Money::toCents($tarifUh->{$uhField}) * (int) $spt->lama;
            }
        }

        $diklatTariff = TarifLain::query()
            ->where('jenis', 'diklat')
            ->where('golongan', $this->tariffGrade($pegawai->golongan))
            ->value('tarif');
        $values['acuan_diklat'] = Money::toCents($diklatTariff) * (int) $spt->lama;

        $hotel = filled($data['provinsi_tujuan'] ?? null)
            ? TarifHotel::query()->where('provinsi', $data['provinsi_tujuan'])->first()
            : null;
        $hotelColumn = $this->hotelRateColumn($pegawai->golongan);
        $values['acuan_hotel_per_malam'] = $hotel && $hotelColumn
            ? Money::toCents($hotel->{$hotelColumn})
            : 0;

        $totalCents = array_sum($values);
        if ($totalCents > 999999999999999) {
            throw ValidationException::withMessages([
                'pegawai_id' => 'Total acuan melebihi batas maksimum nilai uang.',
            ]);
        }

        $record = DB::transaction(function () use ($spt, $pegawai, $values) {
            Spt::query()->lockForUpdate()->findOrFail($spt->getKey());
            if (SptPegawai::query()->where('spt_id', $spt->getKey())->where('pegawai_id', $pegawai->getKey())->exists()) {
                throw ValidationException::withMessages([
                    'pegawai_id' => 'Pegawai ini sudah terdaftar pada SPT tersebut.',
                ]);
            }

            $nomorUrut = (int) $spt->sptPegawai()->max('nomor_urut') + 1;
            $total = Money::fromCents(array_sum($values));

            return $spt->sptPegawai()->create([
                'pegawai_id' => $pegawai->getKey(),
                'nomor_urut' => $nomorUrut,
                'golongan' => $pegawai->golongan,
                'jabatan' => $pegawai->jabatan->nama,
                'acuan_total' => $total,
                ...array_map([Money::class, 'fromCents'], array_intersect_key($values, array_flip(self::ACUAN_FIELDS))),
            ]);
        });

        return $request->expectsJson()
            ? response()->json($record->load('pegawai'), 201)
            : redirect()->route('spt.show', $spt)->with('status', 'Pegawai berhasil ditambahkan ke SPT.');
    }

    public function update(Request $request, SptPegawai $sptPegawai): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'acuan_tiket_pesawat' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'acuan_uh' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'acuan_uh_tujuan_1' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'acuan_uh_tujuan_2' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'acuan_diklat' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'acuan_hotel_per_malam' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'acuan_transport_darat' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'acuan_transport_bandara' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'keterangan' => ['sometimes', 'nullable', 'string'],
        ]);

        $amounts = [];
        foreach (self::ACUAN_FIELDS as $field) {
            $amounts[$field] = Money::toCents($data[$field] ?? $sptPegawai->{$field});
        }
        $data['acuan_total'] = Money::fromCents(array_sum($amounts));
        if (Money::toCents($data['acuan_total']) > 999999999999999) {
            throw ValidationException::withMessages([
                'acuan_total' => 'Total acuan melebihi batas maksimum nilai uang.',
            ]);
        }
        $sptPegawai->update($data);

        return $request->expectsJson()
            ? response()->json($sptPegawai->fresh())
            : redirect()->route('spt.show', $sptPegawai->spt_id)->with('status', 'Acuan biaya pegawai berhasil diperbarui.');
    }

    public function destroy(Request $request, SptPegawai $sptPegawai): JsonResponse|RedirectResponse
    {
        $sptId = $sptPegawai->spt_id;
        $sptPegawai->delete();

        return $request->expectsJson()
            ? response()->json(['message' => 'Pegawai berhasil dihapus dari SPT.'])
            : redirect()->route('spt.show', $sptId)->with('status', 'Pegawai berhasil dihapus dari SPT.');
    }

    private function transportCents(?int $tariffId, array $allowedTypes): int
    {
        if (! $tariffId) {
            return 0;
        }

        $tariff = TarifTransport::query()->findOrFail($tariffId);
        if (! in_array(mb_strtolower($tariff->jenis), $allowedTypes, true)) {
            throw ValidationException::withMessages([
                'tarif_transport' => 'Jenis tarif transport yang dipilih tidak sesuai.',
            ]);
        }

        return Money::toCents($tariff->tarif);
    }

    private function tariffGrade(string $golongan): string
    {
        preg_match('/^(IV|III|II|I)/i', trim($golongan), $matches);

        return strtoupper($matches[1] ?? $golongan);
    }

    private function hotelRateColumn(string $golongan): ?string
    {
        return match ($this->tariffGrade($golongan)) {
            'IV' => 'gol_4',
            'III' => 'gol_3',
            'II', 'I' => 'gol_2_1',
            default => null,
        };
    }
}
