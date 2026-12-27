<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\VehicleStatus;
use App\Models\SiteSetting;
use App\Models\Vehicle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final readonly class VehicleCatalogQuery
{
    /**
     * @param  array{
     *     marque?: string|null,
     *     modele?: string|null,
     *     categorie?: string|null,
     *     q?: string|null,
     *     prix_min?: int|null,
     *     prix_max?: int|null,
     *     annee_min?: int|null,
     *     annee_max?: int|null,
     *     km_max?: int|null,
     *     carburant?: string|null,
     *     transmission?: string|null,
     *     etat?: string|null,
     *     disponibilite?: string|null,
     *     inclure_vendus?: bool,
     *     tri?: string|null,
     *     per_page?: int
     * }  $filters
     * @return LengthAwarePaginator<int, Vehicle>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = $this->baseQuery($filters);

        match ($filters['tri'] ?? 'recent') {
            'prix_asc' => $query->orderByRaw('COALESCE(promo_price_fcfa, price_fcfa) asc')->orderByDesc('id'),
            'prix_desc' => $query->orderByRaw('COALESCE(promo_price_fcfa, price_fcfa) desc')->orderByDesc('id'),
            'annee_desc' => $query->orderByDesc('year')->orderByDesc('id'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        $perPage = min(48, max(1, (int) ($filters['per_page'] ?? 12)));

        return $query->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Vehicle>
     */
    public function baseQuery(array $filters): Builder
    {
        $query = Vehicle::query()->with(['brand', 'category', 'mainImage']);

        $statuses = [VehicleStatus::Published->value, VehicleStatus::Reserved->value];
        if ($this->includesSold($filters)) {
            $statuses[] = VehicleStatus::Sold->value;
        }

        $query->whereIn('status', $statuses)->whereNotNull('published_at');

        if (! empty($filters['marque'])) {
            $query->whereHas('brand', fn (Builder $brand) => $brand->where('slug', $filters['marque']));
        }

        if (! empty($filters['modele'])) {
            $query->where('model', $filters['modele']);
        }

        if (! empty($filters['categorie'])) {
            $query->whereHas('category', fn (Builder $category) => $category->where('slug', $filters['categorie']));
        }

        if (! empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('model', 'like', $term)
                    ->orWhere('version', 'like', $term)
                    ->orWhere('reference', 'like', $term)
                    ->orWhereHas('brand', fn (Builder $brand) => $brand->where('name', 'like', $term));
            });
        }

        if (isset($filters['prix_min'])) {
            $query->whereRaw('COALESCE(promo_price_fcfa, price_fcfa) >= ?', [$filters['prix_min']]);
        }

        if (isset($filters['prix_max'])) {
            $query->whereRaw('COALESCE(promo_price_fcfa, price_fcfa) <= ?', [$filters['prix_max']]);
        }

        if (isset($filters['annee_min'])) {
            $query->where('year', '>=', $filters['annee_min']);
        }

        if (isset($filters['annee_max'])) {
            $query->where('year', '<=', $filters['annee_max']);
        }

        if (isset($filters['km_max'])) {
            $query->where('mileage_km', '<=', $filters['km_max']);
        }

        if (! empty($filters['carburant'])) {
            $query->where('fuel', $filters['carburant']);
        }

        if (! empty($filters['transmission'])) {
            $query->where('transmission', $filters['transmission']);
        }

        if (! empty($filters['etat'])) {
            $query->where('condition', $filters['etat']);
        }

        if (! empty($filters['disponibilite'])) {
            $query->where('status', $filters['disponibilite']);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function includesSold(array $filters): bool
    {
        if (($filters['disponibilite'] ?? null) === VehicleStatus::Sold->value) {
            return true;
        }

        if (($filters['inclure_vendus'] ?? false) === true) {
            return true;
        }

        return SiteSetting::getValue('show_sold_vehicles') === true;
    }
}
