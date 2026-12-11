<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Format tampilan yang dipakai di Blade, PDF, dan ekspor Excel.
 */
class Format
{
    public static function rupiah(int|float|string|null $amount, bool $withSymbol = true): string
    {
        $formatted = number_format((float) ($amount ?? 0), 0, ',', '.');

        return $withSymbol ? 'Rp '.$formatted : $formatted;
    }

    public static function date(CarbonInterface|string|null $date, string $format = 'd/m/Y'): string
    {
        if (! $date) {
            return '-';
        }

        return ($date instanceof CarbonInterface ? $date : \Illuminate\Support\Carbon::parse($date))->format($format);
    }

    public static function dateTime(CarbonInterface|string|null $date): string
    {
        return self::date($date, 'd/m/Y H:i');
    }

    /** Tanggal panjang Indonesia, mis. "5 Desember 2026". */
    public static function longDate(CarbonInterface|string|null $date): string
    {
        if (! $date) {
            return '-';
        }

        $date = $date instanceof CarbonInterface ? $date : \Illuminate\Support\Carbon::parse($date);

        return $date->locale('id')->translatedFormat('j F Y');
    }

    /** Umur dalam tahun dan bulan, mis. "34 th 2 bl". */
    public static function age(CarbonInterface|string|null $birthDate): string
    {
        if (! $birthDate) {
            return '-';
        }

        $birthDate = $birthDate instanceof CarbonInterface ? $birthDate : \Illuminate\Support\Carbon::parse($birthDate);
        $diff = $birthDate->diff(now());

        return $diff->y > 0 ? "{$diff->y} th {$diff->m} bl" : "{$diff->m} bl {$diff->d} hr";
    }

    public static function gender(?string $gender): string
    {
        return match ($gender) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => '-',
        };
    }

    /** Jam "08:00:00" → "08.00". */
    public static function time(?string $time): string
    {
        return $time ? str_replace(':', '.', substr($time, 0, 5)) : '-';
    }

    /** Angka dua desimal dengan koma, mis. IPK 3,45. */
    public static function decimal(int|float|string|null $value, int $decimals = 2): string
    {
        return $value === null || $value === '' ? '-' : number_format((float) $value, $decimals, ',', '.');
    }
}
