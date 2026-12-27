<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\CatalogCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    public const CACHE_KEY = 'site_settings.all';

    private const CACHE_TTL_SECONDS = 3600;

    protected $table = 'site_settings';

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
        'updated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'json',
            'updated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        $invalidate = static function (): void {
            self::clearCache();
            CatalogCache::forgetAll();
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    /**
     * @return array<string, mixed>
     */
    public static function allCached(): array
    {
        if (app()->bound(self::CACHE_KEY)) {
            /** @var array<string, mixed> $memo */
            $memo = app(self::CACHE_KEY);

            return $memo;
        }

        /** @var array<string, mixed> $values */
        $values = Cache::remember(
            self::CACHE_KEY,
            self::CACHE_TTL_SECONDS,
            static fn (): array => self::query()
                ->get(['key', 'value'])
                ->mapWithKeys(static fn (self $setting): array => [$setting->key => $setting->value])
                ->all(),
        );

        app()->instance(self::CACHE_KEY, $values);

        return $values;
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = self::allCached();

        return array_key_exists($key, $all) && $all[$key] !== null
            ? $all[$key]
            : $default;
    }

    public static function setValue(string $key, mixed $value): void
    {
        self::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'updated_at' => now(),
            ],
        );

        self::clearCache();
        CatalogCache::forgetAll();
    }

    public static function clearCache(): void
    {
        app()->forgetInstance(self::CACHE_KEY);
        Cache::forget(self::CACHE_KEY);
    }
}
