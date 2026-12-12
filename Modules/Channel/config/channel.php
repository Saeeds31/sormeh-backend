<?php

return [
    'torob' => [
        'expected_audience' => env('TOROB_EXPECTED_AUDIENCE', 'api.sormeh-online.com'),
        'enabled'           => env('TOROB_ENABLED', true),
        'per_page'          => 100,
    ],

    // آدرس base فرانت برای ساخت page_url
    'front_url' => env('FRONT_URL', 'https://sormeh-online.com'),

    // آدرس base فایل‌های storage_public
    'storage_public_url' => env('STORAGE_PUBLIC_URL', 'https://api.sormeh-online.com/storage_public'),
];
