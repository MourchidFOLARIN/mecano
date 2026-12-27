<?php

declare(strict_types=1);

namespace App\Enums;

enum TransmissionType: string
{
    case Manuelle = 'manuelle';
    case Automatique = 'automatique';

    public function label(): string
    {
        return match ($this) {
            self::Manuelle => 'Manuelle',
            self::Automatique => 'Automatique',
        };
    }
}
