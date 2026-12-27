<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class InvalidStatusTransitionException extends RuntimeException
{
    public function __construct(
        public readonly string $from,
        public readonly string $to,
    ) {
        parent::__construct("Transition de statut interdite : {$from} → {$to}.");
    }
}
