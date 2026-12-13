<?php

return [
    // Label wilayah di header, teks halaman, dan pesan WA. Atur per instalasi lewat .env.
    'rt_label' => env('NUSAWARGA_RT_LABEL', 'RT'),

    'auth' => [
        'pengurus_idle_timeout_minutes' => (int) env('PENGURUS_IDLE_TIMEOUT_MINUTES', 480),
    ],

    'crypto' => [
        'data_encryption_key' => env('DATA_ENCRYPTION_KEY'),
        'data_encryption_key_previous' => env('DATA_ENCRYPTION_KEY_PREVIOUS'),
        'blind_index_key' => env('BLIND_INDEX_KEY'),
    ],

    'whatsapp' => [
        'driver' => env('WHATSAPP_DRIVER', 'log'),
        'api_url' => env('WHATSAPP_API_URL'),
        'api_token' => env('WHATSAPP_API_TOKEN'),
        'sender' => env('WHATSAPP_SENDER'),
        'timeout_seconds' => 10,
        'log_channel' => env('WHATSAPP_LOG_CHANNEL', 'whatsapp'),
    ],
];
