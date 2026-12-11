<?php

namespace App\Support;

/**
 * Folder sementara milik aplikasi (storage/app/tmp).
 *
 * Jangan memakai sys_get_temp_dir() untuk PDF/Excel: di Windows, server dari
 * `php artisan serve` sering berjalan tanpa variabel TEMP/TMP sehingga folder
 * sementara sistem menunjuk ke C:\Windows yang tidak bisa ditulisi.
 */
class TempDir
{
    public static function path(string $sub = ''): string
    {
        $dir = storage_path('app'.DIRECTORY_SEPARATOR.'tmp'.($sub !== '' ? DIRECTORY_SEPARATOR.$sub : ''));

        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return $dir;
    }
}
