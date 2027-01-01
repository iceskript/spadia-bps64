<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use Illuminate\Database\Seeder;

class JabatanSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Kepala Bagian',
            'Kepala Sub Bagian',
            'Staf',
            'Bendahara',
            'PPTK',
            'KPA',
        ] as $nama) {
            Jabatan::firstOrCreate(
                ['nama' => $nama],
                ['is_active' => true],
            );
        }
    }
}
