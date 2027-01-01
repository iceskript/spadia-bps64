<?php

namespace Database\Seeders;

use App\Models\Bagian;
use Illuminate\Database\Seeder;

class BagianSeeder extends Seeder
{
    public function run(): void
    {
        $bagian = [
            ['kode' => 'TU', 'nama' => 'TU'],
            ['kode' => 'KEU', 'nama' => 'Keuangan'],
            ['kode' => 'PRC', 'nama' => 'Perencanaan'],
            ['kode' => 'PRG', 'nama' => 'Program'],
            ['kode' => 'UMM', 'nama' => 'Umum'],
        ];

        foreach ($bagian as $attributes) {
            Bagian::firstOrCreate(
                ['kode' => $attributes['kode']],
                ['nama' => $attributes['nama'], 'is_active' => true],
            );
        }
    }
}
