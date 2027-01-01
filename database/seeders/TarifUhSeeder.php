<?php

namespace Database\Seeders;

use App\Models\TarifUh;
use Illuminate\Database\Seeder;

class TarifUhSeeder extends Seeder
{
    public function run(): void
    {
        // Application sample values; the PMK 2025 daily allowance table is
        // province-based and does not define these four columns by golongan.
        $tarif = [
            'I' => [140000, 360000, 110000, 150000],
            'II' => [150000, 370000, 110000, 150000],
            'III' => [170000, 430000, 130000, 170000],
            'IV' => [210000, 530000, 160000, 210000],
        ];

        foreach ($tarif as $golongan => [$dalamDaerah, $luarDaerah, $tujuan1, $tujuan2]) {
            TarifUh::firstOrCreate(
                ['golongan' => $golongan],
                [
                    'dalam_daerah' => $dalamDaerah,
                    'luar_daerah' => $luarDaerah,
                    'tujuan_1' => $tujuan1,
                    'tujuan_2' => $tujuan2,
                    'keterangan' => 'Contoh tarif awal aplikasi; sesuaikan dengan ketentuan instansi',
                ],
            );
        }
    }
}
