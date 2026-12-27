<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\SiteSetting;
use App\Models\Vehicle;

final readonly class WhatsAppUrlBuilder
{
    public static function generalUrl(?string $message = null): ?string
    {
        $rawPhone = (string) SiteSetting::getValue('whatsapp_number', '');
        $cleanPhone = preg_replace('/\D+/', '', $rawPhone) ?? '';

        if ($cleanPhone === '') {
            return null;
        }

        $text = $message ?? 'Bonjour, je souhaite obtenir des informations sur vos véhicules disponibles.';

        return sprintf('https://wa.me/%s?text=%s', $cleanPhone, rawurlencode($text));
    }

    public static function build(Vehicle $vehicle): ?string
    {
        $rawPhone = (string) SiteSetting::getValue('whatsapp_number', '');
        $cleanPhone = preg_replace('/\D+/', '', $rawPhone) ?? '';

        if ($cleanPhone === '') {
            return null;
        }

        $vehicle->loadMissing('brand');

        $price = number_format($vehicle->displayPriceFcfa(), 0, ',', ' ');
        $message = sprintf(
            'Bonjour, je suis intéressé par votre véhicule %s %s %d (réf. %s) affiché à %s FCFA. Est-il toujours disponible ? Pourrions-nous discuter des modalités d\'achat ?',
            $vehicle->brand?->name ?? '',
            $vehicle->model,
            $vehicle->year,
            $vehicle->reference,
            $price,
        );

        return sprintf(
            'https://wa.me/%s?text=%s',
            $cleanPhone,
            rawurlencode(trim($message)),
        );
    }
}
