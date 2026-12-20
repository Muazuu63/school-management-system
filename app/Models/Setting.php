<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $all = self::allMap();

        return $all[$key] ?? $default;
    }

    public static function allMap(): array
    {
        return Cache::remember('school_settings_map', 300, function () {
            try {
                return self::query()->pluck('value', 'key')->all();
            } catch (\Throwable) {
                return [];
            }
        });
    }

    public static function setValue(string $key, ?string $value): void
    {
        self::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('school_settings_map');
    }

    public static function clearCache(): void
    {
        Cache::forget('school_settings_map');
    }
}
