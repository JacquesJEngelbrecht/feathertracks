<?php

declare(strict_types=1);

return [
    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin'),
        'email' => env('ADMIN_EMAIL', 'admin@feathertracks.test'),
        'password' => env('ADMIN_PASSWORD', 'password'),
    ],
];
