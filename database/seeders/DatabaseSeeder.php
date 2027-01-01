<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
            UserSeeder::class,
            BagianSeeder::class,
            JabatanSeeder::class,
            TarifHotelSeeder::class,
            TarifUhSeeder::class,
            TarifTransportSeeder::class,
            TarifLainSeeder::class,
            KegiatanSeeder::class,
            AnggaranSeeder::class,
        ]);
    }
}
