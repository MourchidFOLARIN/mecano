<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\SiteSetting;

final readonly class SiteProfile
{
    public const HERO_TITLE = 'Trouvez votre prochain véhicule en toute confiance';

    public const HERO_SUBTITLE = 'Véhicules contrôlés, prix transparents, contact direct sur WhatsApp.';

    public const HERO_CTA = 'Voir les véhicules';

    public const HERO_IMAGE = 'images/hero-placeholder.jpg';

    /**
     * @return array<string, mixed>
     */
    public static function current(): array
    {
        $whatsapp = self::string('whatsapp_number');
        $digits = $whatsapp !== null ? (preg_replace('/\D+/', '', $whatsapp) ?? '') : '';

        $hours = SiteSetting::getValue('opening_hours');
        $socials = SiteSetting::getValue('social_links');

        return [
            'company_name' => self::string('company_name'),
            'logo_path' => self::safeAssetPath('logo_path'),
            'whatsapp_number' => $whatsapp,
            'whatsapp_url' => $digits !== '' ? 'https://wa.me/'.$digits : null,
            'phone' => self::string('phone'),
            'email' => self::string('email'),
            'address' => self::string('address'),
            'city' => self::string('city'),
            'opening_hours' => is_array($hours) ? $hours : null,
            'social_links' => is_array($socials) ? array_filter($socials, fn ($url) => self::isSafeHttpUrl($url)) : [],
            'hero_title' => self::string('hero_title') ?? self::HERO_TITLE,
            'hero_subtitle' => self::string('hero_subtitle') ?? self::HERO_SUBTITLE,
            'hero_cta_label' => self::string('hero_cta_label') ?? self::HERO_CTA,
            'hero_image_path' => self::safeAssetPath('hero_image_path') ?? self::HERO_IMAGE,
            'about_content' => self::string('about_content'),
            'legal_cgu' => self::string('legal_cgu'),
            'legal_privacy' => self::string('legal_privacy'),
            'show_sold_vehicles' => SiteSetting::getValue('show_sold_vehicles') === true,
        ];
    }

    public static function displayName(): string
    {
        return self::string('company_name') ?? 'Plateforme véhicules';
    }

    private static function isSafeHttpUrl(mixed $url): bool
    {
        if (! is_string($url)) {
            return false;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }

    private static function safeAssetPath(string $key): ?string
    {
        $path = self::string($key);
        if ($path === null) {
            return null;
        }

        if (str_contains($path, '..') || preg_match('/^[a-z]+:/i', $path) === 1) {
            return null;
        }

        return ltrim($path, '/');
    }

    private static function string(string $key): ?string
    {
        $value = SiteSetting::getValue($key);

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' ? $value : null;
    }
}
