<?php
return [
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'broadcasting/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'http://localhost',
        'http://localhost:3000',
        'https://courtside.my.id',
        'http://courtside.my.id',
    ],

    'allowed_origins_patterns' => [
        '#^https?://([a-z0-9-]+\.)?courtside\.my\.id$#', # Mengizinkan semua subdomain courtside.my.id
    ],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,
];