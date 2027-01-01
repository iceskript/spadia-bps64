<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissionsByRole = [
            'admin' => [
                'kelola_master',
                'kelola_akun',
                'buat_spt',
                'set_pegawai_spt',
                'upload_bukti',
                'generate_laporan',
                'lihat_dashboard',
                'kelola_pejabat_ttd',
                'lihat_audit_trail',
            ],
            'pimpinan' => [
                'kelola_master',
                'buat_spt',
                'set_pegawai_spt',
                'lihat_dashboard',
                'upload_bukti',
                'generate_laporan',
                'kelola_pejabat_ttd',
            ],
            'keuangan' => [
                'buat_spt',
                'set_pegawai_spt',
                'verifikasi_spd',
                'approve_pegawai',
                'lihat_dashboard',
                'upload_bukti',
                'generate_laporan',
            ],
            'pegawai' => [
                'upload_bukti',
                'generate_laporan',
            ],
        ];

        foreach ($permissionsByRole as $roleName => $permissions) {
            Role::findByName($roleName, 'web')->syncPermissions($permissions);
        }
    }
}
