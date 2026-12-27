<?php

declare(strict_types=1);

return [
    'disk' => env('VEHICLE_MEDIA_DISK', 'public'),
    'max_kilobytes' => (int) env('VEHICLE_MEDIA_MAX_KB', 5120),
    'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
];
