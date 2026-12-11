<?php

namespace App\Support;

use App\Models\User;

/**
 * Jumlah pekerjaan yang menunggu, per peran. Dipakai angka penanda di sidebar,
 * lonceng di navbar, dan panel "Tugas Anda" di dashboard.
 * Dihitung sekali per request dan hanya untuk menu yang boleh dilihat pengguna.
 */
class WorkCounts
{
    /** @return array<string, int> */
    public static function for(?User $user): array
    {
        if (! $user) {
            return [];
        }

        // Disimpan di request yang sedang berjalan supaya sidebar, navbar, dan dashboard
        // tidak menghitung ulang.
        $key = 'work_counts.'.$user->id;
        if (! request()->attributes->has($key)) {
            request()->attributes->set($key, self::compute($user));
        }

        return request()->attributes->get($key);
    }

    /**
     * Daftar tugas yang jumlahnya > 0, siap ditampilkan.
     *
     * @return list<array{key: string, count: int, label: string, route: string}>
     */
    public static function tasks(?User $user): array
    {
        $labels = AppTasks::labels();

        $tasks = [];
        foreach (self::for($user) as $key => $count) {
            if ($count > 0 && isset($labels[$key])) {
                $tasks[] = ['key' => $key, 'count' => $count, 'label' => $labels[$key][0], 'route' => $labels[$key][1]];
            }
        }

        return $tasks;
    }

    private static function compute(User $user): array
    {
        return AppTasks::counts($user);
    }
}
