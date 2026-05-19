<?php

declare(strict_types=1);

return [
    'disk' => env('MEDIA_DISK', 'r2'),

    'max_size_kb' => 10240,

    'max_per_parent' => 20,

    'allowed_mime_types' => [
        'image/jpeg',
        'image/png',
        'image/webp',
    ],

    'allowed_extensions' => [
        'jpg',
        'jpeg',
        'png',
        'webp',
    ],

    'signed_url_ttl_minutes' => 60,
];
