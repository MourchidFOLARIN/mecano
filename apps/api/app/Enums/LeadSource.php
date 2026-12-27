<?php

declare(strict_types=1);

namespace App\Enums;

enum LeadSource: string
{
    case Form = 'form';
    case ContactPage = 'contact_page';
    case VehicleForm = 'formulaire_fiche';

    public function label(): string
    {
        return match ($this) {
            self::Form => 'Formulaire',
            self::ContactPage => 'Page contact',
            self::VehicleForm => 'Formulaire fiche',
        };
    }
}
