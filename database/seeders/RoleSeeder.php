<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            1 => 'admin',
            2 => 'pimpinan',
            3 => 'keuangan',
            4 => 'pegawai',
        ];

        foreach ($roles as $id => $name) {
            $role = Role::firstOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['id' => $id],
            );

            if ((int) $role->id !== $id) {
                throw new \RuntimeException("Role [{$name}] must have ID {$id}; found ID {$role->id}.");
            }
        }

        DB::statement("SELECT setval(pg_get_serial_sequence('roles', 'id'), (SELECT MAX(id) FROM roles), true)");
    }
}
