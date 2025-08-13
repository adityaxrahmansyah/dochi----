<?php
// logout.php
declare(strict_types=1);

// --------- Keamanan dasar header ---------
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

// --------- Bootstrap ---------
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php'; // pastikan berisi $db (PDO)

// Helper cookie param konsisten
function cookie_params(): array {
    return [
        'expires'  => time() - 3600,       // default: hapus
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Strict',
    ];
}

// --------- Ambil konteks user/token ---------
$userId         = $_SESSION['user_id']   ?? null;
$rememberCookie = $_COOKIE['remember_token'] ?? null;

// --------- Hapus token remember di DB ---------
// 1) Jika ada cookie, hapus yang cocok dengan hash(cookie) → sign-out perangkat ini
if ($rememberCookie) {
    try {
        $stmt = $db->prepare("UPDATE users 
                              SET remember_token = NULL 
                              WHERE remember_token = :token_hash");
        $stmt->execute([':token_hash' => hash('sha256', $rememberCookie)]);
    } catch (Throwable $e) {
        // Logging non-fatal, tetap lanjutkan proses logout
        error_log('Logout: clear remember by cookie failed: '.$e->getMessage());
    }
}

// 2) (Opsional) jika ingin *global sign-out* untuk akun ini di semua perangkat,
//    uncomment blok berikut agar semua perangkat logout.
// if ($userId) {
//     try {
//         $stmt = $db->prepare("UPDATE users SET remember_token = NULL WHERE id = :id");
//         $stmt->execute([':id' => $userId]);
//     } catch (Throwable $e) {
//         error_log('Logout: clear remember by user failed: '.$e->getMessage());
//     }
// }

// --------- Hapus cookie remember_token di browser ---------
$params = cookie_params();
setcookie('remember_token', '', $params);

// --------- Hapus cookie sesi (PHPSESSID) ---------
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    // gunakan atribut yang sama saat set
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $p['path'] ?? '/',
        'domain'   => $p['domain'] ?? '',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// --------- Hapus data session di server ---------
$_SESSION = [];
if (session_status() === PHP_SESSION_ACTIVE) {
    @session_unset();
    @session_destroy();
}
// Ganti ID sesi untuk mencegah fixation bila sesi baru dibuat sesudahnya
@session_start();
@session_regenerate_id(true);
$_SESSION = []; // pastikan kosong

// --------- Redirect aman ---------
$redirect = '/'; // default
if (!empty($_GET['redirect'])) {
    $url = filter_var($_GET['redirect'], FILTER_SANITIZE_URL);
    // izinkan hanya URL relative atau absolute yang valid
    if ((substr($url, 0, 1) === '/') || filter_var($url, FILTER_VALIDATE_URL)) {
        $redirect = $url;
    }
}
header('Location: ' . $redirect, true, 302);
exit;
