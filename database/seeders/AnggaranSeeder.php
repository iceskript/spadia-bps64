<?php

namespace Database\Seeders;

use App\Models\Anggaran;
use App\Models\Kegiatan;
use Illuminate\Database\Seeder;

class AnggaranSeeder extends Seeder
{
    public function run(): void
    {
        $paguPerKegiatan = [
            'PD-2025-001' => 50000000,
            'PD-2025-002' => 75000000,
            'PD-2025-003' => 60000000,
            'PD-2025-004' => 80000000,
            'PD-2025-005' => 45000000,
        ];

        foreach ($paguPerKegiatan as $kodeKegiatan => $paguMurni) {
            $kegiatan = Kegiatan::query()->where('kode', $kodeKegiatan)->firstOrFail();

            foreach ([
                ['version_type' => 'murni', 'pagu' => $paguMurni, 'kode_pok' => '524119'],
                ['version_type' => 'perubahan', 'pagu' => (int) ($paguMurni * 1.1), 'kode_pok' => '524119'],
            ] as $version) {
                Anggaran::firstOrCreate(
                    [
                        'tahun' => 2025,
                        'version_type' => $version['version_type'],
                        'kegiatan_id' => $kegiatan->getKey(),
                        'kode_pok' => $version['kode_pok'],
                    ],
                    [
                        'pagu' => $version['pagu'],
                        'realisasi' => 0,
                        'keterangan' => 'Contoh anggaran perjadin tahun 2025',
                    ],
                );
            }
        }
    }
}
