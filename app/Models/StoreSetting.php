<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['key', 'value', 'label', 'group'])]
class StoreSetting extends Model
{
    public static function getValue(string $key, ?string $default = null): ?string
    {
        $settings = self::allMap();

        return $settings[$key] ?? $default;
    }

    /**
     * @return array<string, string|null>
     */
    public static function allMap(): array
    {
        return Cache::remember('neuron_store_settings', 300, function (): array {
            return self::query()->pluck('value', 'key')->all();
        });
    }

    public static function setValue(string $key, ?string $value): void
    {
        self::query()->where('key', $key)->update(['value' => $value]);
        Cache::forget('neuron_store_settings');
    }

    public static function clearCache(): void
    {
        Cache::forget('neuron_store_settings');
    }
}
