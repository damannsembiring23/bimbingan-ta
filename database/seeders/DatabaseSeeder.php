<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Selalu: peran & izin.
        $this->call(RolePermissionSeeder::class);

        // Mode contoh (KAMPUS_DEMO=true): akun per peran, profil kampus, prodi, dan data contoh aplikasi — semuanya fiktif.
        // Instalasi bersih: buat admin pertama dengan `php artisan kampus:admin`.
        if (config('kampus.demo')) {
            $this->call([UserSeeder::class, CampusSeeder::class, DemoSeeder::class]);
        }
    }
}
