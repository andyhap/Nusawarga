<?php

return [
    // Label wilayah di header, teks halaman, dan pesan WA. Atur per instalasi lewat .env.
    'rt_label' => env('NUSAWARGA_RT_LABEL', 'RT'),

    // Bawaan alamat KK untuk impor warga dan form tambah KK. Wajib diisi per instalasi.
    'household_defaults' => [
        'rt' => env('NUSAWARGA_DEFAULT_RT'),
        'rw' => env('NUSAWARGA_DEFAULT_RW'),
        'village' => env('NUSAWARGA_DEFAULT_VILLAGE'),
        'district' => env('NUSAWARGA_DEFAULT_DISTRICT'),
        'regency' => env('NUSAWARGA_DEFAULT_REGENCY'),
        'province' => env('NUSAWARGA_DEFAULT_PROVINCE'),
        'postal_code' => env('NUSAWARGA_DEFAULT_POSTAL_CODE'),
    ],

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
