<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * Application settings, cached until one of them is saved (HARD-27). A secret
 * value is stored encrypted, also in the cache, and is never serialized (HARD-26).
 */
class Setting extends Model
{
    use HasFactory;

    private const CACHE_KEY = 'settings';

    protected $primaryKey = 'key';
    protected $keyType    = 'string';
    public    $incrementing = false;

    protected $fillable = ['key', 'value', 'is_secret'];

    protected $casts = ['is_secret' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(function (self $setting) {
            // The value is encrypted here so that the order of assignment does not matter.
            if ($setting->is_secret && $setting->value !== null && $setting->isDirty(['value', 'is_secret'])) {
                $setting->value = Crypt::encryptString((string) $setting->value);
            }
        });

        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public function toArray(): array
    {
        $attributes = parent::toArray();

        if ($this->is_secret) {
            unset($attributes['value']);
        }

        return $attributes;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $rows = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->toBase()
            ->get(['key', 'value', 'is_secret'])
            ->mapWithKeys(fn (object $row) => [$row->key => [$row->value, (bool) $row->is_secret]])
            ->all());

        [$value, $secret] = $rows[$key] ?? [null, false];

        if ($value === null) {
            return $default;
        }

        return $secret ? Crypt::decryptString($value) : $value;
    }

    /** A setting that is already secret stays secret. */
    public static function set(string $key, mixed $value, bool $secret = false): void
    {
        $setting = static::firstOrNew(['key' => $key]);
        $setting->is_secret = $setting->is_secret || $secret;
        $setting->value = $value;
        $setting->save();
    }
}
