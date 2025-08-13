<?php
/**
 * File Konfigurasi Utama Aplikasi Dochi.co
 *
 * File ini bertanggung jawab untuk:
 * 1. Mendefinisikan konstanta konfigurasi (Database, Redis, Path Aplikasi).
 * 2. Membuat koneksi ke database (PDO).
 * 3. Menyediakan fungsi logging error dasar.
 */

// =================================================================
// PENGATURAN DASAR & ERROR LOGGING
// =================================================================

// Fungsi untuk mencatat error ke dalam file 'error.log'
if (!function_exists('logError')) {
    function logError($message) {
        $logFile = __DIR__ . '/../error.log'; // Simpan log di root folder
        $timestamp = date('Y-m-d H:i:s');
        error_log("[$timestamp] " . $message . PHP_EOL, 3, $logFile);
    }
}


// =================================================================
// DEFINISI KONSTANTA KONFIGURASI
// =================================================================

// --- Pengaturan Database (dari db_config.php) ---
define('DB_HOST', 'localhost');
define('DB_NAME', 'sql_dochi_co');
define('DB_USER', 'sql_dochi_co');
define('DB_PASS', 'Gunungsari46!!');

// --- Pengaturan Aplikasi (dari app_config.php) ---
// Pastikan URL dan Domain sesuai dengan environment Anda
define('BASE_URL', 'https://dochi.co'); // URL lengkap dengan https
define('BASE_DOMAIN', 'dochi.co');    // Hanya nama domain

// --- Pengaturan Redis Server ---
define('REDIS_HOST', '127.0.0.1');
define('REDIS_PORT', 6379);
// Jika Redis Anda memiliki password, hapus tanda komentar di bawah dan isi nilainya
define('REDIS_PASSWORD', '##2jandamuda!!@@');


// =================================================================
// KONEKSI DATABASE (PDO)
// =================================================================

try {
    // Membuat koneksi database menggunakan konstanta yang sudah didefinisikan
    $db = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Aktifkan exception untuk error
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Set fetch mode default ke associative array
            PDO::ATTR_EMULATE_PREPARES   => false,                  // Nonaktifkan emulated prepares untuk keamanan (mencegah SQL injection)
        ]
    );
} catch (PDOException $e) {
    // Jika koneksi gagal, catat error dan hentikan eksekusi
    logError("Koneksi database gagal: " . $e->getMessage());
    // Pesan 'die' harus umum untuk keamanan
    die("Koneksi ke server gagal. Silakan periksa log untuk detail.");
}

?>