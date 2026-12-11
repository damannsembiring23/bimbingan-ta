<?php

namespace App\Support;

use App\Models\User;

/**
 * Satu sumber daftar menu: dipakai sidebar, breadcrumb, dan pencarian cepat.
 * Tambah menu baru cukup di sections().
 *
 * Kunci item: label, route, match (pola nama route, pisahkan dengan |), can (izin),
 * icon (nama di components/icon), badge (kunci WorkCounts, opsional), blank (buka tab baru).
 */
class Navigation
{
    public static function sections(): array
    {
        return array_merge(
            ['Utama' => [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'match' => 'dashboard', 'can' => 'dashboard.view', 'icon' => 'home'],
            ]],
            AppMenu::sections(),
            [
                'Master Data' => [
                    ['label' => 'Fakultas', 'route' => 'master.faculties', 'match' => 'master.faculties', 'can' => 'master.manage', 'icon' => 'building'],
                    ['label' => 'Program Studi', 'route' => 'master.programs', 'match' => 'master.programs', 'can' => 'master.manage', 'icon' => 'cap'],
                ],
                'Website' => [
                    ['label' => 'Pengumuman', 'route' => 'admin.announcements', 'match' => 'admin.announcements', 'can' => 'announcements.manage', 'icon' => 'megaphone'],
                ],
                'Administrasi' => [
                    ['label' => 'Pengguna', 'route' => 'admin.users', 'match' => 'admin.users', 'can' => 'users.manage', 'icon' => 'user-cog'],
                    ['label' => 'Peran & Izin', 'route' => 'admin.roles', 'match' => 'admin.roles', 'can' => 'roles.manage', 'icon' => 'shield'],
                    ['label' => 'Audit Log', 'route' => 'admin.audit', 'match' => 'admin.audit', 'can' => 'audit.view', 'icon' => 'history'],
                    ['label' => 'Profil Kampus', 'route' => 'admin.settings', 'match' => 'admin.settings', 'can' => 'settings.manage', 'icon' => 'building'],
                ],
            ],
        );
    }

    /** Menu yang boleh dilihat pengguna, bagian kosong dibuang. */
    public static function visibleFor(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $result = [];
        foreach (self::sections() as $section => $items) {
            $visible = array_values(array_filter($items, fn ($item) => $user->canAny(explode('|', $item['can'])) && self::hasProfile($user, $item['requires'] ?? null)));
            if ($visible) {
                $result[$section] = $visible;
            }
        }

        return $result;
    }

    /** Menu portal mahasiswa/dosen hanya muncul bila akun terhubung ke data mahasiswa/dosen. */
    private static function hasProfile(User $user, ?string $requires): bool
    {
        return $requires === null || AppMenu::hasProfile($user, $requires);
    }

    public static function isActive(array $item): bool
    {
        return request()->routeIs(...explode('|', $item['match']));
    }

    /** [nama bagian, item] dari menu yang sedang dibuka, untuk breadcrumb. */
    public static function current(): ?array
    {
        // Utamakan menu yang memang terlihat oleh pengguna (satu halaman bisa dicapai dari beberapa menu).
        $sections = self::visibleFor(auth()->user()) ?: self::sections();
        foreach ($sections as $section => $items) {
            foreach ($items as $item) {
                if (self::isActive($item)) {
                    return [$section, $item];
                }
            }
        }

        return null;
    }
}
