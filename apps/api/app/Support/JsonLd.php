<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;

final class JsonLd
{
    private const ENCODE_FLAGS = JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT;

    /**
     * @param  array<string, mixed>  $data
     */
    public static function encode(array $data): string
    {
        return (string) json_encode($data, self::ENCODE_FLAGS);
    }

    /**
     * Construit le schéma AutoDealer uniquement à partir des paramètres configurés.
     * Retourne null si aucun nom d'entreprise n'est défini (aucune donnée inventée).
     *
     * @param  array<string, mixed>  $profile
     * @return array<string, mixed>|null
     */
    public static function organization(array $profile): ?array
    {
        $name = is_string($profile['company_name'] ?? null) ? trim($profile['company_name']) : '';
        if ($name === '') {
            return null;
        }

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'AutoDealer',
            'name' => $name,
            'url' => route('home'),
        ];

        if (! empty($profile['logo_path']) && is_string($profile['logo_path'])) {
            $data['logo'] = asset($profile['logo_path']);
        }

        if (! empty($profile['phone']) && is_string($profile['phone'])) {
            $data['telephone'] = $profile['phone'];
        }

        if (! empty($profile['email']) && is_string($profile['email'])) {
            $data['email'] = $profile['email'];
        }

        $address = array_filter([
            'streetAddress' => is_string($profile['address'] ?? null) ? $profile['address'] : null,
            'addressLocality' => is_string($profile['city'] ?? null) ? $profile['city'] : null,
        ], static fn ($value): bool => is_string($value) && $value !== '');

        if ($address !== []) {
            $data['address'] = array_merge(['@type' => 'PostalAddress'], $address);
        }

        if (! empty($profile['social_links']) && is_array($profile['social_links'])) {
            $sameAs = array_values(array_filter(
                $profile['social_links'],
                static fn ($url): bool => is_string($url) && $url !== '',
            ));
            if ($sameAs !== []) {
                $data['sameAs'] = $sameAs;
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return array<string, mixed>
     */
    public static function vehicle(Vehicle $vehicle, array $profile, string $imageUrl): array
    {
        $availability = match ($vehicle->status) {
            VehicleStatus::Published => 'https://schema.org/InStock',
            VehicleStatus::Reserved => 'https://schema.org/LimitedAvailability',
            default => 'https://schema.org/SoldOut',
        };

        $itemCondition = $vehicle->condition->value === 'neuf'
            ? 'https://schema.org/NewCondition'
            : 'https://schema.org/UsedCondition';

        $offer = [
            '@type' => 'Offer',
            'price' => $vehicle->displayPriceFcfa(),
            'priceCurrency' => 'XOF',
            'availability' => $availability,
            'itemCondition' => $itemCondition,
            'url' => route('vehicles.show', $vehicle->slug),
        ];

        $seller = self::organization($profile);
        if ($seller !== null) {
            unset($seller['@context']);
            $offer['seller'] = $seller;
        }

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Car',
            'name' => trim(($vehicle->brand !== null ? $vehicle->brand->name : '').' '.$vehicle->model.($vehicle->version ? ' '.$vehicle->version : '').' '.$vehicle->year),
            'sku' => $vehicle->reference,
            'model' => $vehicle->model,
            'vehicleModelDate' => (string) $vehicle->year,
            'mileageFromOdometer' => [
                '@type' => 'QuantitativeValue',
                'value' => $vehicle->mileage_km,
                'unitCode' => 'KMT',
            ],
            'fuelType' => $vehicle->fuel->label(),
            'vehicleTransmission' => $vehicle->transmission->label(),
            'itemCondition' => $itemCondition,
            'image' => $imageUrl,
            'url' => route('vehicles.show', $vehicle->slug),
            'offers' => $offer,
        ];

        if ($vehicle->brand?->name) {
            $data['brand'] = [
                '@type' => 'Brand',
                'name' => $vehicle->brand->name,
            ];
        }

        if ($vehicle->color) {
            $data['color'] = $vehicle->color;
        }

        if ($vehicle->doors !== null) {
            $data['numberOfDoors'] = $vehicle->doors;
        }

        if ($vehicle->seats !== null) {
            $data['vehicleSeatingCapacity'] = $vehicle->seats;
        }

        if ($vehicle->description) {
            $data['description'] = trim(strip_tags($vehicle->description));
        }

        return $data;
    }

    /**
     * @param  array<int, array{label: string, href?: string|null}>  $items
     * @return array<string, mixed>|null
     */
    public static function breadcrumbs(array $items): ?array
    {
        if ($items === []) {
            return null;
        }

        $elements = [];
        foreach (array_values($items) as $index => $item) {
            $element = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['label'],
            ];

            if (! empty($item['href'])) {
                $element['item'] = $item['href'];
            }

            $elements[] = $element;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $elements,
        ];
    }
}
