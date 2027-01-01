<?php

namespace Database\Seeders;

use App\Models\Bagian;
use App\Models\Kegiatan;
use Illuminate\Database\Seeder;

class KegiatanSeeder extends Seeder
{
    public function run(): void
    {
        $kegiatan = [
            ['kode' => 'PD-2025-001', 'nama' => 'Perjalanan Dinas Tata Usaha', 'bagian' => 'TU', 'pagu' => 50000000],
            ['kode' => 'PD-2025-002', 'nama' => 'Perjalanan Dinas Keuangan', 'bagian' => 'KEU', 'pagu' => 75000000],
            ['kode' => 'PD-2025-003', 'nama' => 'Perjalanan Dinas Perencanaan', 'bagian' => 'PRC', 'pagu' => 60000000],
            ['kode' => 'PD-2025-004', 'nama' => 'Perjalanan Dinas Program', 'bagian' => 'PRG', 'pagu' => 80000000],
            ['kode' => 'PD-2025-005', 'nama' => 'Perjalanan Dinas Umum', 'bagian' => 'UMM', 'pagu' => 45000000],
        ];

        foreach ($kegiatan as $attributes) {
            $bagian = Bagian::query()->where('kode', $attributes['bagian'])->firstOrFail();

            Kegiatan::firstOrCreate(
                ['kode' => $attributes['kode']],
                [
                    'nama' => $attributes['nama'],
                    'tahun' => 2025,
                    'bagian_id' => $bagian->getKey(),
                    'pagu' => $attributes['pagu'],
                    'keterangan' => 'Contoh kegiatan perjadin tahun 2025',
                ],
            );
        }
    }
}
