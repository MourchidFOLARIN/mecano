<?php

declare(strict_types=1);

namespace App\Support;

final readonly class PriceFormatter
{
    public static function fcfa(int $amount): string
    {
        return number_format($amount, 0, ',', ' ').' FCFA';
    }
}
