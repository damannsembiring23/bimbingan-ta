<?php

namespace App\Support;

use App\Models\Setting;

/** Profil kampus untuk website publik, kop dokumen, dan struk: satu tempat agar semua halaman konsisten. */
class CampusInfo
{
    public static function get(): array
    {
        $info = [
            'name' => Setting::valueOf('campus_name'),
            'address' => Setting::valueOf('campus_address'),
            'phone' => Setting::valueOf('campus_phone'),
            'email' => Setting::valueOf('campus_email'),
            'license' => Setting::valueOf('campus_license'),
            'hours' => Setting::valueOf('campus_hours'),
            'about' => Setting::valueOf('campus_about'),
            'rector' => Setting::valueOf('campus_rector'),
        ];

        $info['phone_href'] = filled($info['phone']) ? 'tel:'.preg_replace('/[^0-9+]/', '', $info['phone']) : null;
        $info['maps_url'] = filled($info['address'])
            ? 'https://www.google.com/maps/search/?api=1&query='.urlencode($info['name'].', '.$info['address'])
            : null;

        return $info;
    }
}
