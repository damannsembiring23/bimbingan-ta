<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun contoh (mode contoh saja). Semua kata sandi "password".
 * Instalasi bersih: admin pertama dibuat dengan php artisan kampus:admin
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        self::make('admin@kampus.test', 'Administrator Sistem', 'super-admin');
    }

    public static function make(string $email, string $name, string $role): User
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'password', 'is_active' => true],
        );
        $user->forceFill(['email_verified_at' => now()])->saveQuietly();
        $user->syncRoles([$role]);

        return $user;
    }
}
