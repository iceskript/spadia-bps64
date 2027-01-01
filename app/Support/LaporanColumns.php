<?php

namespace App\Support;

class LaporanColumns
{
    public static function types(): array
    {
        return [
            'per_orang' => 'Rekap Biaya Pegawai',
            'per_bagian' => 'Rekap Biaya Unit Kerja',
            'per_bagian_bulan' => 'Rekap Unit Kerja per Bulan',
            'per_bagian_tahun' => 'Rekap Unit Kerja per Tahun',
            'per_golongan' => 'Rekap Biaya Golongan/Ruang',
            'per_golongan_bulan' => 'Rekap Golongan per Bulan',
            'per_golongan_tahun' => 'Rekap Golongan per Tahun',
            'per_jenis_perjalanan' => 'Rekap per Jenis Perjalanan',
            'per_bulan_perjalanan' => 'Rekap per Bulan',
            'per_dalam_daerah' => 'Rekap Dalam Daerah',
            'per_luar_daerah' => 'Rekap Luar Daerah',
            'per_jabatan_bulan' => 'Rekap Jabatan per Bulan',
            'per_jabatan_tahun' => 'Rekap Jabatan per Tahun',
            'per_pegawai' => 'Detail SPT Pegawai',
        ];
    }

    public static function for(string $jenis): array
    {
        $summary = [
            'jml_spt' => 'Jml SPT',
            'total_acuan' => 'Total acuan',
            'total_realisasi' => 'Total realisasi',
            'selisih' => 'Selisih',
        ];

        $detail = [
            'no_spt' => 'Nomor SPT',
            'dari_tanggal' => 'Dari tanggal',
            'sampai_tanggal' => 'Sampai tanggal',
            'nama' => 'Nama pegawai',
            'nip' => 'NIP',
            'bagian_nama' => 'Bagian',
            'jabatan_nama' => 'Jabatan',
            'kategori_dinas' => 'Jenis perjalanan',
            'tujuan_1' => 'Tujuan 1',
            'tujuan_2' => 'Tujuan 2',
            'tujuan_dalam_daerah' => 'Tujuan dalam daerah',
            'jml_spt' => 'Jml SPT',
            'total_acuan' => 'Total acuan',
            'total_realisasi' => 'Total realisasi',
            'selisih' => 'Selisih',
        ];

        return match ($jenis) {
            'per_orang' => [
                'nama' => 'Nama pegawai',
                'nip' => 'NIP',
                ...$summary,
            ],
            'per_bagian' => [
                'bagian_nama' => 'Bagian',
                ...$summary,
            ],
            'per_bagian_bulan' => [
                'bagian_nama' => 'Bagian',
                'bulan_perjalanan' => 'Bulan perjalanan',
                ...$summary,
            ],
            'per_bagian_tahun' => [
                'bagian_nama' => 'Bagian',
                'tahun_perjalanan' => 'Tahun perjalanan',
                ...$summary,
            ],
            'per_golongan' => [
                'golongan' => 'Golongan',
                ...$summary,
            ],
            'per_golongan_bulan' => [
                'golongan' => 'Golongan',
                'bulan_perjalanan' => 'Bulan perjalanan',
                ...$summary,
            ],
            'per_golongan_tahun' => [
                'golongan' => 'Golongan',
                'tahun_perjalanan' => 'Tahun perjalanan',
                ...$summary,
            ],
            'per_jenis_perjalanan' => [
                'kategori_dinas' => 'Jenis perjalanan',
                ...$summary,
            ],
            'per_bulan_perjalanan' => [
                'bulan_perjalanan' => 'Bulan perjalanan',
                ...$summary,
            ],
            'per_dalam_daerah', 'per_luar_daerah', 'per_pegawai' => $detail,
            'per_jabatan_bulan' => [
                'jabatan_nama' => 'Jabatan',
                'bulan_perjalanan' => 'Bulan perjalanan',
                ...$summary,
            ],
            'per_jabatan_tahun' => [
                'jabatan_nama' => 'Jabatan',
                'tahun_perjalanan' => 'Tahun perjalanan',
                ...$summary,
            ],
            default => throw new \InvalidArgumentException('Jenis laporan tidak dikenal.'),
        };
    }
}
