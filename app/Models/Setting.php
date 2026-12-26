<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Simple key/value store for settings, which can be changed by admins at runtime.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    protected $casts = [
        'value' => 'array',
    ];

    private static ?array $cache = null;

    public static function get(string $key, mixed $default = null): mixed
    {
        if (self::$cache === null) {
            self::$cache = self::query()->get()->mapWithKeys(fn (Setting $setting) => [
                $setting->key => $setting->value,
            ])->toArray();
        }

        return self::$cache[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => $value]);
        self::flushCache();
    }

    public static function flushCache(): void
    {
        self::$cache = null;
    }
}
