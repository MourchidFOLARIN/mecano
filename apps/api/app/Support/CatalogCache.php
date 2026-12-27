<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\VehicleStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

final class CatalogCache
{
    public const KEY_BRANDS = 'catalog.brands.active.v1';

    public const KEY_CATEGORIES = 'catalog.categories.active.v1';

    public const KEY_HOME_FEATURED_IDS = 'home.featured_vehicle_ids.v1';

    public const KEY_HOME_RECENT_IDS = 'home.recent_vehicle_ids.v1';

    public const KEY_SITEMAP = 'seo.sitemap.xml.v1';

    private const TTL_SECONDS = 900;

    /**
     * Stocke uniquement des tableaux scalaires (compatible avec serializable_classes=false de Laravel 13).
     *
     * @return Collection<int, Brand>
     */
    public static function activeBrands(): Collection
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = Cache::remember(
            self::KEY_BRANDS,
            self::TTL_SECONDS,
            static fn (): array => Brand::query()
                ->where('is_active', true)
                ->orderBy('position')
                ->orderBy('name')
                ->get(['id', 'slug', 'name', 'logo_path', 'position', 'is_active'])
                ->map(static fn (Brand $brand): array => $brand->getAttributes())
                ->all(),
        );

        return Brand::hydrate($rows);
    }

    /**
     * @return Collection<int, Category>
     */
    public static function activeCategories(): Collection
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = Cache::remember(
            self::KEY_CATEGORIES,
            self::TTL_SECONDS,
            static fn (): array => Category::query()
                ->where('is_active', true)
                ->orderBy('position')
                ->orderBy('name')
                ->get(['id', 'slug', 'name', 'position', 'is_active'])
                ->map(static fn (Category $category): array => $category->getAttributes())
                ->all(),
        );

        return Category::hydrate($rows);
    }

    /**
     * @return Collection<int, Vehicle>
     */
    public static function homeFeaturedVehicles(): Collection
    {
        /** @var list<int> $ids */
        $ids = Cache::remember(
            self::KEY_HOME_FEATURED_IDS,
            self::TTL_SECONDS,
            static fn (): array => Vehicle::query()
                ->whereIn('status', [VehicleStatus::Published, VehicleStatus::Reserved])
                ->whereNotNull('published_at')
                ->where('is_featured', true)
                ->orderByDesc('published_at')
                ->limit(6)
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all(),
        );

        return self::hydrateVehiclesByIds($ids);
    }

    /**
     * @return Collection<int, Vehicle>
     */
    public static function homeRecentVehicles(): Collection
    {
        /** @var list<int> $ids */
        $ids = Cache::remember(
            self::KEY_HOME_RECENT_IDS,
            self::TTL_SECONDS,
            static fn (): array => Vehicle::query()
                ->whereIn('status', [VehicleStatus::Published, VehicleStatus::Reserved])
                ->whereNotNull('published_at')
                ->orderByDesc('published_at')
                ->limit(6)
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all(),
        );

        return self::hydrateVehiclesByIds($ids);
    }

    public static function forgetVehicles(): void
    {
        Cache::forget(self::KEY_HOME_FEATURED_IDS);
        Cache::forget(self::KEY_HOME_RECENT_IDS);
        Cache::forget(self::KEY_SITEMAP);
    }

    public static function forgetTaxonomy(): void
    {
        Cache::forget(self::KEY_BRANDS);
        Cache::forget(self::KEY_CATEGORIES);
        self::forgetVehicles();
    }

    public static function forgetAll(): void
    {
        self::forgetTaxonomy();
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Vehicle>
     */
    private static function hydrateVehiclesByIds(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        $byId = Vehicle::query()
            ->with(['brand', 'category', 'mainImage'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        /** @var Collection<int, Vehicle> $ordered */
        $ordered = new Collection;
        foreach ($ids as $id) {
            $vehicle = $byId->get($id);
            if ($vehicle instanceof Vehicle) {
                $ordered->push($vehicle);
            }
        }

        return $ordered;
    }
}
