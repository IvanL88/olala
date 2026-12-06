<?php

return [
    'free_postal_code' => '8000',
    'micorreo' => [
        'base_url' => rtrim((string) env('MICORREO_BASE_URL', 'https://api.correoargentino.com.ar/micorreo/v1'), '/'),
        'user' => env('MICORREO_USER'),
        'password' => env('MICORREO_PASSWORD'),
        'customer_id' => env('MICORREO_CUSTOMER_ID'),
        'origin_postal_code' => env('MICORREO_ORIGIN_CP', '8000'),
    ],
    'paqar' => [
        'base_url' => rtrim((string) env('PAQAR_BASE_URL', 'https://api.correoargentino.com.ar/paqar/v1'), '/'),
        'agreement' => env('PAQAR_AGREEMENT'),
        'api_key' => env('PAQAR_API_KEY'),
    ],
];
