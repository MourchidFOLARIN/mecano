<?php

declare(strict_types=1);

namespace App\Enums;

enum VehicleStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Reserved = 'reserved';
    case Sold = 'sold';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Published => 'Disponible',
            self::Reserved => 'Réservé',
            self::Sold => 'Vendu',
        };
    }

    public function isPublic(): bool
    {
        return $this !== self::Draft;
    }

    public function allowsContact(): bool
    {
        return $this === self::Published || $this === self::Reserved;
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Published],
            self::Published => [self::Reserved, self::Sold],
            self::Reserved => [self::Published, self::Sold],
            self::Sold => [self::Published],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }
}
