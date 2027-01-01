<?php

namespace Database\Seeders;

use App\Models\TarifLain;
use Illuminate\Database\Seeder;

class TarifLainSeeder extends Seeder
{
    public function run(): void
    {
        // Sample values only. PMK representation rates are specified by office
        // (state official/Echelon I/Echelon II), not by civil-service grade.
        $tarif = [
            ['jenis' => 'diklat', 'golongan' => 'I', 'tarif' => 110000],
            ['jenis' => 'diklat', 'golongan' => 'II', 'tarif' => 110000],
            ['jenis' => 'diklat', 'golongan' => 'III', 'tarif' => 130000],
            ['jenis' => 'diklat', 'golongan' => 'IV', 'tarif' => 160000],
            ['jenis' => 'representasi', 'golongan' => 'I', 'tarif' => 0],
            ['jenis' => 'representasi', 'golongan' => 'II', 'tarif' => 0],
            ['jenis' => 'representasi', 'golongan' => 'III', 'tarif' => 75000],
            ['jenis' => 'representasi', 'golongan' => 'IV', 'tarif' => 150000],
        ];

        foreach ($tarif as $attributes) {
            TarifLain::firstOrCreate(
                ['jenis' => $attributes['jenis'], 'golongan' => $attributes['golongan']],
                [
                    'tarif' => $attributes['tarif'],
                    'keterangan' => 'Contoh tarif awal aplikasi; sesuaikan dengan ketentuan instansi',
                ],
            );
        }
    }
}
