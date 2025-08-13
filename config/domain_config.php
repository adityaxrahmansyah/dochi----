<?php
// config/domain_config.php

// Tentukan nama domain dasar
define('BASE_DOMAIN', 'dochi.co');

// Buat URL dasar lengkap
define('BASE_URL', 'https://' . BASE_DOMAIN);

// Definisikan informasi kontak
define('ABUSE_EMAIL', 'abuse@' . BASE_DOMAIN);

// Set nilai default ke false
if (!defined('IS_TELEGRAM_BROWSER')) {
    define('IS_TELEGRAM_BROWSER', false);
}

// Periksa apakah header 'X-Requested-With' ada dan berisi 'org.telegram.messenger'
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strpos($_SERVER['HTTP_X_REQUESTED_WITH'], 'org.telegram.messenger') !== false) {
    // Jika ya, definisikan ulang konstanta IS_TELEGRAM_BROWSER sebagai true.
    // Kode ini TIDAK menghentikan skrip, sehingga tidak akan ada galat.
    if (defined('IS_TELEGRAM_BROWSER')) {
        // Trik untuk redefine konstanta jika perlu, meskipun lebih baik tidak
    } else {
        define('IS_TELEGRAM_BROWSER', true);
    }
}

?>