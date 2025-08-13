<?php
session_start();

class Auth {
    private static $admins = [
        '$2y$10$A7RX15aP88BX6Kais4c9jOxYs/sHvDFkIIJpYEoedIR4Zyc1J94U.' => true, // celengan dochi (hashed)
        '$2y$10$Q7mQxWCldPeAClbO4i9qq.vXw3E9dL.Wb96NjzJBIPwaMT9ed7Vwm' => true, // tanggal lahir (hashed)
        '$2y$10$ogw.TnqGbFI9Vw7XzzGUGulDNLr1SD4hTMYaXoOd.4cw5w071dLnO' => true // pass global
    ];

    // Metode untuk cek status login
    public static function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    // Metode logout
    public static function logout() {
        $_SESSION = [];
        session_destroy();
        session_start(); // Mulai sesi baru untuk pesan flash jika diperlukan
    }

    // Metode verifyPin (tanpa username)
    public static function verifyPin($inputPin) {
        foreach (self::$admins as $hashedPin => $value) { // Iterate through hashed PINs
            if (password_verify(trim($inputPin), $hashedPin)) {
                return true; // PIN cocok
            }
        }
        return false; // Tidak ada PIN yang cocok
    }

    // Generate CSRF Token
    public static function generateCSRFToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    // Validasi CSRF Token
    public static function validateCSRF($token) {
        return hash_equals($_SESSION['csrf_token'] ?? '', $token);
    }
    
}
?>
