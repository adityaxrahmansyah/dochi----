<?php

// config/config_ads.php

/**
 * File ini berisi semua konfigurasi link iklan.
 * Menggunakan 'return' adalah praktik terbaik untuk file konfigurasi,
 * karena ini mencegah variabel bocor ke scope global dan membuat
 * pemuatan konfigurasi menjadi lebih jelas.
 */

return [
    // Kumpulan link untuk traffic normal (Chrome, Firefox, dll.)
    'primary' => [
        'https://gangconditionssidewalk.com/w9e5qjt13j?key=fc14a8c4ef34025aa10e8792db17908d',
    ],

    // Kumpulan link untuk traffic fallback (Telegram, dll.)
    'fallback' => [
        'https://youtube.com',
    ],
];