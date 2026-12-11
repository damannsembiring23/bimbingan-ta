<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Pengaturan key-value (profil kampus, rekening, dll).
 */
class Setting extends Model
{
    use Auditable;

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        // Diisi admin lewat menu Administrasi → Profil Kampus saat pertama kali dipakai.
        'campus_name' => 'Universitas Cendekia Nusantara',
        'campus_address' => '',
        'campus_phone' => '',
        'campus_email' => '',
        'campus_license' => '',
        'campus_rector' => '',
        'campus_hours' => '',
        'campus_about' => '',
        'campus_bank_name' => '',
        'campus_bank_account' => '',
        'campus_bank_holder' => '',
    ];

    public static function valueOf(string $key, ?string $default = null): ?string
    {
        $all = Cache::rememberForever('settings.all', fn () => static::query()->pluck('value', 'key')->all());

        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('settings.all');
    }

    /** Rekening resmi kampus untuk pembayaran transfer. */
    public static function bank(): array
    {
        return [
            'name' => self::valueOf('campus_bank_name'),
            'account' => self::valueOf('campus_bank_account'),
            'holder' => self::valueOf('campus_bank_holder'),
        ];
    }
}
