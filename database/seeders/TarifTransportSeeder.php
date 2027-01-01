<?php

namespace Database\Seeders;

use App\Models\TarifTransport;
use Illuminate\Database\Seeder;

class TarifTransportSeeder extends Seeder
{
    public function run(): void
    {
        $rute = [
            ['jenis' => 'darat', 'rute' => 'Kantor - Terminal', 'tarif' => 100000],
            ['jenis' => 'darat', 'rute' => 'Kantor - Stasiun', 'tarif' => 150000],
            ['jenis' => 'bandara', 'rute' => 'Kantor - Bandara', 'tarif' => 250000],
            ['jenis' => 'bandara', 'rute' => 'Bandara - Kantor', 'tarif' => 250000],
        ];

        foreach ($rute as $attributes) {
            TarifTransport::firstOrCreate(
                ['jenis' => $attributes['jenis'], 'rute' => $attributes['rute']],
                ['tarif' => $attributes['tarif'], 'keterangan' => 'Contoh tarif awal'],
            );
        }
    }
}
