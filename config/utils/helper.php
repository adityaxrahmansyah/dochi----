<?php

/**
 * Fungsi untuk mencatat pesan kesalahan ke file log.
 *
 * @param string $message Pesan kesalahan yang akan dicatat.
 * @return void
 */
if (!function_exists('logError')) {
    function logError(string $message): void
    {
        $logFile = 'error.log'; // Nama file log
        $timestamp = date('Y-m-d H:i:s'); // Format timestamp
        error_log("[$timestamp] " . $message . PHP_EOL, 3, $logFile);
    }
}

/**
 * Memvalidasi apakah sebuah array valid (adalah array dan tidak kosong).
 *
 * @param mixed $arr Variabel yang akan divalidasi.
 * @return bool True jika array valid, false jika tidak.
 */
if (!function_exists('isValidArray')) {
    function isValidArray(mixed $arr): bool
    {
        return is_array($arr) && !empty($arr);
    }
}

/**
 * Memvalidasi apakah sebuah string valid (adalah string, tidak kosong, dan tidak hanya spasi).
 *
 * @param mixed $str Variabel yang akan divalidasi.
 * @return bool True jika string valid, false jika tidak.
 */
if (!function_exists('isValidString')) {
    function isValidString(mixed $str): bool
    {
        return is_string($str) && !empty(trim($str));
    }
}

?>
