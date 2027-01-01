<?php

namespace Database\Seeders;

use App\Models\TarifHotel;
use Illuminate\Database\Seeder;

class TarifHotelSeeder extends Seeder
{
    public function run(): void
    {
        // PMK 39/2024, SBM Tahun Anggaran 2025. The schema's seven groups map
        // onto the four PMK columns: walkot/KDPRD, Eselon II, Eselon III/Gol IV,
        // and Eselon IV/Gol III-II-I.
        $tarif = [
            'ACEH' => [4774000, 3526000, 1578000, 770000],
            'BALI' => [6848000, 2433000, 1685000, 1138000],
            'BANTEN' => [5725000, 2373000, 1301000, 724000],
            'BENGKULU' => [2140000, 1628000, 1546000, 692000],
            'DI YOGYAKARTA' => [5017000, 2695000, 1495000, 845000],
            'DKI JAKARTA' => [8720000, 2063000, 992000, 730000],
            'GORONTALO' => [4168000, 3107000, 1606000, 955000],
            'JAMBI' => [5004000, 4102000, 1225000, 580000],
            'JAWA BARAT' => [5812000, 2755000, 1298000, 686000],
            'JAWA TENGAH' => [5728000, 1998000, 1201000, 810000],
        ];

        foreach ($tarif as $provinsi => [$walkotKdprd, $eselon2, $eselon3Gol4, $eselon4Gol321]) {
            TarifHotel::firstOrCreate(
                ['provinsi' => $provinsi],
                [
                    'walkot_kdprd' => $walkotKdprd,
                    'eselon_2' => $eselon2,
                    'eselon_3' => $eselon3Gol4,
                    'eselon_4' => $eselon4Gol321,
                    'gol_4' => $eselon3Gol4,
                    'gol_3' => $eselon4Gol321,
                    'gol_2_1' => $eselon4Gol321,
                    'keterangan' => 'PMK 39 Tahun 2024 - SBM TA 2025',
                ],
            );
        }
    }
}
