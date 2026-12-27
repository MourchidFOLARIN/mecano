<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class VehicleNotPublishableException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Une photo principale est requise pour publier ce véhicule.');
    }
}
