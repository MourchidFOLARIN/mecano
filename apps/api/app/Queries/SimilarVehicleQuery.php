<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Collection;

final readonly class SimilarVehicleQuery
{
    /**
     * @return Collection<int, Vehicle>
     */
    public function for(Vehicle $vehicle, int $limit = 3): Collection
    {
        $price = $vehicle->displayPriceFcfa();
        $min = (int) floor($price * 0.8);
        $max = (int) ceil($price * 1.2);

        return Vehicle::query()
            ->with(['brand', 'category', 'mainImage'])
            ->whereKeyNot($vehicle->id)
            ->whereIn('status', [VehicleStatus::Published->value, VehicleStatus::Reserved->value])
            ->whereNotNull('published_at')
            ->where(function ($query) use ($vehicle, $min, $max): void {
                $query->where('brand_id', $vehicle->brand_id)
                    ->orWhere('category_id', $vehicle->category_id)
                    ->orWhereRaw('COALESCE(promo_price_fcfa, price_fcfa) between ? and ?', [$min, $max]);
            })
            ->orderByRaw('CASE WHEN brand_id = ? THEN 0 WHEN category_id = ? THEN 1 ELSE 2 END', [
                $vehicle->brand_id,
                $vehicle->category_id,
            ])
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }
}
