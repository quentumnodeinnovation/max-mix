<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $fillable = ['key', 'value', 'description'];

    public static function get(string $key, ?string $default = null): ?string
    {
        $record = static::where('key', $key)->first();
        return ($record && $record->value !== null && $record->value !== '') ? (string) $record->value : $default;
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $val = static::get($key);
        if ($val === null) {
            return $default;
        }

        return in_array(strtolower((string) $val), ['1', 'true', 'yes', 'on'], true);
    }

    public static function getInt(string $key, int $default = 0): int
    {
        $record = static::where('key', $key)->first();
        if (! $record || $record->value === null) {
            return $default;
        }

        return max(10, (int) $record->value);
    }

    public static function setValue(string $key, string $value, ?string $description = null): self
    {
        return static::updateOrCreate(
            ['key' => $key],
            array_filter([
                'value' => $value,
                'description' => $description,
            ], static fn ($v) => $v !== null)
        );
    }
}
