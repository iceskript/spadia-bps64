<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'kelola_master',
            'kelola_akun',
            'buat_spt',
            'set_pegawai_spt',
            'verifikasi_spd',
            'approve_pegawai',
            'upload_bukti',
            'generate_laporan',
            'lihat_dashboard',
            'kelola_pejabat_ttd',
            'lihat_audit_trail',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }
    }
}
