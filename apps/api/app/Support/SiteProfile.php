<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\SiteSetting;

final readonly class SiteProfile
{
    /**
     * @return array{
     *     company_name: string|null,
     *     logo_path: string|null,
     *     whatsapp_number: string|null,
     *     whatsapp_url: string|null,
     *     phone: string|null,
     *     email: string|null,
     *     address: string|null,
     *     city: string|null,
     *     opening_hours: array<string, string>|null,
     *     social_links: array<string, string>,
     *     hero_title: string|null,
     *     hero_image_path: string|null,
     *     about_content: string|null,
     *     legal_cgu: string|null,
     *     legal_privacy: string|null
     * }
     */
    public static function current(): array
    {
        $whatsapp = self::string('whatsapp_number');
        $digits = $whatsapp !== null ? (preg_replace('/\D+/', '', $whatsapp) ?? '') : '';

        $hours = SiteSetting::getValue('opening_hours');
        $socials = SiteSetting::getValue('social_links');

        return [
            'company_name' => self::string('company_name'),
            'logo_path' => self::string('logo_path'),
            'whatsapp_number' => $whatsapp,
            'whatsapp_url' => $digits !== '' ? 'https://wa.me/'.$digits : null,
            'phone' => self::string('phone'),
            'email' => self::string('email'),
            'address' => self::string('address'),
            'city' => self::string('city'),
            'opening_hours' => is_array($hours) ? $hours : null,
            'social_links' => is_array($socials) ? array_filter($socials, fn ($url) => is_string($url) && $url !== '') : [],
            'hero_title' => self::string('hero_title'),
            'hero_image_path' => self::string('hero_image_path'),
            'about_content' => self::string('about_content'),
            'legal_cgu' => self::string('legal_cgu'),
            'legal_privacy' => self::string('legal_privacy'),
        ];
    }

    public static function displayName(): string
    {
        return self::string('company_name') ?? 'Plateforme véhicules';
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
