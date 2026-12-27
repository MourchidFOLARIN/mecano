<?php

declare(strict_types=1);

return [
    'path' => trim((string) env('ADMIN_PATH', 'admin'), '/'),
    'session_timeout' => (int) env('ADMIN_SESSION_TIMEOUT', 30),
    'login_max_attempts' => (int) env('ADMIN_LOGIN_MAX_ATTEMPTS', 5),
    'login_decay_seconds' => (int) env('ADMIN_LOGIN_DECAY_SECONDS', 60),
];
