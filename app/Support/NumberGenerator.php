<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Penghasil nomor berurutan yang aman dipakai bersamaan oleh banyak petugas.
 *
 * Baris penghitung di tabel number_sequences dikunci (SELECT ... FOR UPDATE)
 * selama transaksi, sehingga dua request yang datang bersamaan tidak pernah
 * mendapat nomor yang sama. Periode (mis. tanggal) membuat nomor mulai dari 1 lagi.
 */
class NumberGenerator
{
    public static function next(string $key, string $period = ''): int
    {
        return DB::transaction(function () use ($key, $period) {
            $now = now();

            DB::table('number_sequences')->insertOrIgnore([
                'key' => $key,
                'period' => $period,
                'last_number' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $row = DB::table('number_sequences')
                ->where('key', $key)
                ->where('period', $period)
                ->lockForUpdate()
                ->first();

            $next = ((int) $row->last_number) + 1;

            DB::table('number_sequences')
                ->where('id', $row->id)
                ->update(['last_number' => $next, 'updated_at' => $now]);

            return $next;
        });
    }

    /**
     * NIM = 2 digit tahun masuk + kode prodi + 3 digit urut per prodi per angkatan.
     * Contoh: 26 + 55201 + 007 = 2655201007.
     */
    /** Nomor dengan awalan + tahun + urutan, mis. ('PMB', 2026, 4) -> PMB2026-0001. */
    public static function yearly(string $prefix, int $year, int $digits = 4): string
    {
        return $prefix.$year.'-'.sprintf('%0'.$digits.'d', self::next('yearly:'.$prefix, (string) $year));
    }

    /** NIM = 2 digit tahun masuk + kode prodi + 3 digit urut. */
    public static function nim(string $studyProgramCode, int $entryYear): string
    {
        $yy = substr((string) $entryYear, -2);

        return $yy.$studyProgramCode.sprintf('%03d', self::next('nim:'.$studyProgramCode, (string) $entryYear));
    }

    /** Nomor pembayaran harian, mis. PAY2612080001. */
    public static function paymentNumber(): string
    {
        return 'PAY'.now()->format('ymd').sprintf('%04d', self::next('payment', now()->format('Ymd')));
    }
}
