<?php

namespace Database\Seeders;

use App\Support\AppAccess;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Matriks hak akses = izin bersama + izin khusus aplikasi (App\Support\AppAccess).
 * Isinya sama dengan tabel matriks hak akses di dokumen proyek.
 */
class RolePermissionSeeder extends Seeder
{
    public const CORE_PERMISSIONS = [
        'dashboard.view' => 'Melihat dashboard',
        'master.manage' => 'Mengelola master data (fakultas, program studi)',
        'announcements.manage' => 'Mengelola pengumuman di website',
        'reports.view' => 'Melihat & mengekspor laporan',
        'audit.view' => 'Melihat audit log',
        'users.manage' => 'Mengelola pengguna',
        'roles.manage' => 'Mengelola peran & izin',
        'settings.manage' => 'Mengubah profil kampus',
    ];

    public static function permissions(): array
    {
        return self::CORE_PERMISSIONS + AppAccess::PERMISSIONS;
    }

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(self::permissions()) as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // super-admin tidak diberi izin satu per satu: Gate::before di AppServiceProvider meloloskan semuanya.
        Role::findOrCreate('super-admin', 'web');

        foreach (AppAccess::ROLES as $role => $permissions) {
            Role::findOrCreate($role, 'web')->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
