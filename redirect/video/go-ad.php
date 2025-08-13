<?php
// File: /redirect/video/go-ad.php

// 1. Muat konfigurasi link dari file eksternal dengan path yang sudah benar.
$ads_config = require_once __DIR__ . '/../../config/config_ads.php';

// Ambil daftar link dari konfigurasi yang sudah dimuat
$primary_ad_links = $ads_config['primary'];
$fallback_ad_links = $ads_config['fallback'];


// 2. Dapatkan User-Agent dari pengunjung untuk dianalisis
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';


// 3. Pilih URL tujuan berdasarkan logika
$destination_url = '';

// Periksa apakah ada link yang tersedia sebelum melanjutkan
if (stripos($user_agent, 'Telegram') !== false) {
    // Jika DARI Telegram dan ada link fallback, pilih salah satu
    if (!empty($fallback_ad_links)) {
        $destination_url = $fallback_ad_links[array_rand($fallback_ad_links)];
    }
} else {
    // Jika BUKAN dari Telegram dan ada link utama, pilih salah satu
    if (!empty($primary_ad_links)) {
        $destination_url = $primary_ad_links[array_rand($primary_ad_links)];
    }
}


// 4. Lakukan redirect HANYA JIKA URL tujuan berhasil ditentukan
if (!empty($destination_url)) {
    header("Location: " . $destination_url, true, 302);
    exit;
}

// Fallback jika tidak ada link yang cocok atau tersedia
// http_response_code(404);
// echo "No valid ad link available.";
exit;