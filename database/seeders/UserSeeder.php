<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Admin', 'email' => 'admin@perjadin.local', 'role_id' => 1, 'role' => 'admin'],
            ['name' => 'Pimpinan', 'email' => 'pimpinan@perjadin.local', 'role_id' => 2, 'role' => 'pimpinan'],
            ['name' => 'Keuangan', 'email' => 'keuangan@perjadin.local', 'role_id' => 3, 'role' => 'keuangan'],
            ['name' => 'Pegawai', 'email' => 'pegawai@perjadin.local', 'role_id' => 4, 'role' => 'pegawai'],
        ];

        foreach ($users as $attributes) {
            $user = User::firstOrCreate(
                ['email' => $attributes['email']],
                [
                    'name' => $attributes['name'],
                    'password' => Hash::make('password'),
                    'role_id' => $attributes['role_id'],
                    'is_active' => true,
                ],
            );

            $user->forceFill([
                'role_id' => $attributes['role_id'],
                'is_active' => true,
            ])->save();

            $user->assignRole($attributes['role']);
        }
    }
}
