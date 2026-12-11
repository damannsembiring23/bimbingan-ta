<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CampusSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dasar test: database bersih + peran, akun contoh, profil kampus & prodi. Data aplikasi dibuat per test. */
abstract class KampusTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed([RolePermissionSeeder::class, UserSeeder::class, CampusSeeder::class]);
    }

    protected function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }
}
