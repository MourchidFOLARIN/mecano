<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\SiteSetting;
use App\Models\Vehicle;

final readonly class WhatsAppUrlBuilder
{
    public const DEFAULT_TEMPLATE = 'Bonjour, je suis intéressé par votre véhicule {marque} {modèle} {année} (réf. {reference}) affiché à {prix} FCFA. Est-il toujours disponible ? Pourrions-nous discuter des modalités d\'achat ?';

    public static function generalUrl(?string $message = null): ?string
    {
        $cleanPhone = self::phone();
        if ($cleanPhone === null) {
            return null;
        }

        $text = $message ?? 'Bonjour, je souhaite obtenir des informations sur vos véhicules disponibles.';

        return sprintf('https://wa.me/%s?text=%s', $cleanPhone, rawurlencode($text));
    }

    public static function build(Vehicle $vehicle): ?string
    {
        $cleanPhone = self::phone();
        if ($cleanPhone === null) {
            return null;
        }

        return sprintf(
            'https://wa.me/%s?text=%s',
            $cleanPhone,
            rawurlencode(self::message($vehicle)),
        );
    }

    public static function message(Vehicle $vehicle): string
    {
        $vehicle->loadMissing('brand');
        $template = SiteSetting::getValue('whatsapp_message');
        if (! is_string($template) || trim($template) === '') {
            $template = self::DEFAULT_TEMPLATE;
        }

        $price = number_format($vehicle->displayPriceFcfa(), 0, ',', ' ');

        return trim(strtr($template, [
            '{marque}' => (string) ($vehicle->brand !== null ? $vehicle->brand->name : ''),
            '{modèle}' => $vehicle->model,
            '{modele}' => $vehicle->model,
            '{année}' => (string) $vehicle->year,
            '{annee}' => (string) $vehicle->year,
            '{prix}' => $price,
            '{reference}' => $vehicle->reference,
        ]));
    }

    public static function phone(): ?string
    {
        $rawPhone = SiteSetting::getValue('whatsapp_number', '');
        $cleanPhone = preg_replace('/\D+/', '', is_string($rawPhone) ? $rawPhone : '') ?? '';

        return $cleanPhone !== '' ? $cleanPhone : null;
    }
}
