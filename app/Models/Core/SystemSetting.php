<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class SystemSetting extends Model
{
    protected $guarded = [];

    // Ambil nilai setting (otomatis dekripsi jika rahasia & fallback ke .env)
    public static function getValue(string $key, ?string $default = null, bool $encrypted = false): ?string
    {
        $val = Cache::rememberForever("sys_setting_{$key}", function () use ($key) {
            return static::where('key', $key)->value('value');
        });

        if ($val === null || $val === '') {
            return $default;
        }

        if ($encrypted) {
            try {
                return Crypt::decryptString($val);
            } catch (\Throwable $e) {
                return $val;
            }
        }

        return $val;
    }

    // Simpan nilai setting & hapus cache lama
    public static function setValue(string $key, ?string $value, bool $encrypted = false): void
    {
        $storedValue = ($encrypted && filled($value)) ? Crypt::encryptString($value) : $value;

        static::updateOrCreate(
            ['key' => $key],
            ['value' => $storedValue]
        );

        Cache::forget("sys_setting_{$key}");
    }
}
