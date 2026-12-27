<?php

declare(strict_types=1);

namespace App\Services;

use App\Actions\Vehicles\ChangeVehicleStatus;
use App\Enums\VehicleStatus;
use App\Models\Brand;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class VehicleWriter
{
    public function __construct(
        private readonly ActivityLogger $activity,
        private readonly ChangeVehicleStatus $statuses,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): Vehicle
    {
        $vehicle = Vehicle::query()->create($this->payload($data, null));
        $this->activity->log('vehicle.created', $actor, $vehicle, ['reference' => $vehicle->reference]);

        return $vehicle;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Vehicle $vehicle, array $data): Vehicle
    {
        $vehicle->fill($this->payload($data, $vehicle))->save();
        $this->activity->log('vehicle.updated', $actor, $vehicle);

        return $vehicle->refresh();
    }

    public function changeStatus(User $actor, Vehicle $vehicle, VehicleStatus $status): Vehicle
    {
        try {
            $updated = $this->statuses->handle($vehicle, $status);
        } catch (\Throwable $exception) {
            throw ValidationException::withMessages(['status' => $exception->getMessage()]);
        }

        $this->activity->log('vehicle.status_changed', $actor, $updated, ['status' => $status->value]);

        return $updated;
    }

    public function duplicate(User $actor, Vehicle $vehicle): Vehicle
    {
        return DB::transaction(function () use ($actor, $vehicle): Vehicle {
            $vehicle->load(['images', 'features', 'brand']);
            $copy = $vehicle->replicate([
                'slug',
                'reference',
                'status',
                'published_at',
                'sold_at',
                'views_count',
                'whatsapp_clicks_count',
            ]);
            $copy->reference = $this->uniqueReference();
            $copy->slug = $this->uniqueSlug($vehicle->brand?->name.' '.$vehicle->model.' '.$vehicle->year.' '.$copy->reference);
            $copy->status = VehicleStatus::Draft;
            $copy->published_at = null;
            $copy->sold_at = null;
            $copy->views_count = 0;
            $copy->whatsapp_clicks_count = 0;
            $copy->is_featured = false;
            $copy->save();

            $copy->features()->sync($vehicle->features->pluck('id'));

            foreach ($vehicle->images as $image) {
                $newPath = 'vehicles/'.$copy->id.'/'.Str::uuid().'-'.basename($image->path);
                if (Storage::disk($image->disk)->exists($image->path)) {
                    Storage::disk($image->disk)->copy($image->path, $newPath);
                }
                $copy->images()->create([
                    'disk' => $image->disk,
                    'path' => Storage::disk($image->disk)->exists($newPath) ? $newPath : $image->path,
                    'thumb_path' => $image->thumb_path,
                    'webp_path' => $image->webp_path,
                    'mime' => $image->mime,
                    'bytes' => $image->bytes,
                    'width' => $image->width,
                    'height' => $image->height,
                    'alt' => $image->alt,
                    'position' => $image->position,
                    'is_main' => $image->is_main,
                ]);
            }

            $this->activity->log('vehicle.duplicated', $actor, $copy, ['from' => $vehicle->id]);

            return $copy;
        });
    }

    public function delete(User $actor, Vehicle $vehicle): void
    {
        $vehicle->delete();
        $this->activity->log('vehicle.deleted', $actor, $vehicle, ['reference' => $vehicle->reference]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data, ?Vehicle $vehicle): array
    {
        $reference = trim((string) ($data['reference'] ?? '')) ?: ($vehicle !== null ? $vehicle->reference : $this->uniqueReference());
        $brandName = Brand::query()->whereKey($data['brand_id'])->value('name');
        $slug = $vehicle !== null ? $vehicle->slug : $this->uniqueSlug($brandName.' '.($data['model'] ?? '').' '.($data['year'] ?? '').' '.$reference);

        return [
            'reference' => $reference,
            'slug' => $slug,
            'brand_id' => $data['brand_id'],
            'category_id' => $data['category_id'] ?: null,
            'model' => $data['model'],
            'version' => $data['version'] ?: null,
            'year' => (int) $data['year'],
            'mileage_km' => (int) $data['mileage_km'],
            'price_fcfa' => (int) $data['price_fcfa'],
            'promo_price_fcfa' => $data['promo_price_fcfa'] !== null && $data['promo_price_fcfa'] !== '' ? (int) $data['promo_price_fcfa'] : null,
            'promo_starts_at' => $data['promo_starts_at'] ?: null,
            'promo_ends_at' => $data['promo_ends_at'] ?: null,
            'fuel' => $data['fuel'],
            'transmission' => $data['transmission'],
            'condition' => $data['condition'],
            'color' => $data['color'] ?: null,
            'engine_cc' => $data['engine_cc'] !== '' && $data['engine_cc'] !== null ? (int) $data['engine_cc'] : null,
            'power_hp' => $data['power_hp'] !== '' && $data['power_hp'] !== null ? (int) $data['power_hp'] : null,
            'doors' => $data['doors'] !== '' && $data['doors'] !== null ? (int) $data['doors'] : null,
            'seats' => $data['seats'] !== '' && $data['seats'] !== null ? (int) $data['seats'] : null,
            'description' => $data['description'] ?: null,
            'meta_title' => $data['meta_title'] ?: null,
            'meta_description' => $data['meta_description'] ?: null,
            'location' => $data['location'] ?: null,
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'status' => $vehicle !== null ? $vehicle->status : VehicleStatus::Draft,
        ];
    }

    private function uniqueReference(): string
    {
        do {
            $reference = 'VH-'.Str::upper(Str::random(6));
        } while (Vehicle::withTrashed()->where('reference', $reference)->exists());

        return $reference;
    }

    private function uniqueSlug(string $source): string
    {
        $base = Str::slug($source) ?: 'vehicule';
        $slug = $base;
        $i = 2;
        while (Vehicle::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }
}
