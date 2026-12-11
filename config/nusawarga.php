<?php

return [
    'rt_label' => env('NUSAWARGA_RT_LABEL', 'RT 66 Sangatta Utara'),

    'auth' => [
        'pengurus_idle_timeout_minutes' => (int) env('PENGURUS_IDLE_TIMEOUT_MINUTES', 480),
    ],

    'crypto' => [
        'data_encryption_key' => env('DATA_ENCRYPTION_KEY'),
        'data_encryption_key_previous' => env('DATA_ENCRYPTION_KEY_PREVIOUS'),
        'blind_index_key' => env('BLIND_INDEX_KEY'),
    ],
];
