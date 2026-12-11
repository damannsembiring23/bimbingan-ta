<?php

namespace App\Support;

class PublicNav
{
    public static function items(): array
    {
        return [
            ['label' => 'Alur', 'href' => route('public.home').'#alur', 'active' => false],
            ['label' => 'Jadwal ujian', 'href' => route('public.schedule'), 'active' => request()->routeIs('public.schedule')],
            ['label' => 'Pengumuman', 'href' => route('public.announcements'), 'active' => request()->routeIs('public.announcements', 'public.announcement')],
        ];
    }

    public static function sitemap(): array
    {
        return [route('public.schedule')];
    }

    public static function cta(): array
    {
        return [['Masuk', route('login')], ['Lihat jadwal ujian', route('public.schedule')]];
    }
}
