<?php

declare(strict_types=1);

namespace App\Enums;

enum LeadStatus: string
{
    case New = 'new';
    case InProgress = 'in_progress';
    case Contacted = 'contacted';
    case Converted = 'converted';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nouvelle',
            self::InProgress => 'En cours',
            self::Contacted => 'Traitée',
            self::Converted => 'Traitée',
            self::Closed => 'Archivée',
        };
    }

    /**
     * @return list<self>
     */
    public static function workflow(): array
    {
        return [self::New, self::InProgress, self::Contacted, self::Closed];
    }
}
