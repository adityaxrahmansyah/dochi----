<?php
// PERBAIKAN: Memulai sesi di baris paling atas untuk mendukung pola Post/Redirect/Get (PRG).
session_start();

// PERBAIKAN: Error reporting dinonaktifkan untuk keamanan di lingkungan produksi.
// Hapus komentar hanya saat debugging di lingkungan pengembangan.
/*
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
*/

require_once __DIR__ . '/include/auth.php';

// Konfigurasi Cloudflare Turnstile
$turnstileSiteKey = '0x4AAAAAAA9wNspt29o2QkM5';
$turnstileSecretKey = '0x4AAAAAAA9wNkuHUP6E4TBhpYmaYFMARCA';

function verifyTurnstile($response, $secretKey, $ipAddress) {
    $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    $data = ['secret' => $secretKey, 'response' => $response, 'remoteip' => $ipAddress];
    $options = ['http' => ['header' => "Content-type: application/x-www-form-urlencoded\r\n", 'method' => 'POST', 'content' => http_build_query($data)]];
    $context = stream_context_create($options);
    $result = @json_decode(@file_get_contents($url, false, $context));
    return $result && $result->success;
}

function getBrowser() { return $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'; }
function getIpAddress() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

// PERBAIKAN: Path log dipindahkan ke direktori /logs untuk keamanan.
define('LOG_DIR', __DIR__ . '/logs');

function getLockoutData($ipAddress, $browser) {
    $lockoutFile = LOG_DIR . '/lockout.txt';
    if (file_exists($lockoutFile)) {
        $lockoutData = json_decode(file_get_contents($lockoutFile), true);
        if (isset($lockoutData[$ipAddress][$browser])) return $lockoutData[$ipAddress][$browser];
    }
    return ['attempts' => 0, 'lockout_until' => 0];
}

function setLockoutData($ipAddress, $browser, $attempts, $lockout_until) {
    if (!is_dir(LOG_DIR)) { @mkdir(LOG_DIR, 0755, true); }
    $lockoutFile = LOG_DIR . '/lockout.txt';
    $lockoutData = [];
    if (file_exists($lockoutFile) && ($lockoutString = file_get_contents($lockoutFile))) {
        $lockoutData = json_decode($lockoutString, true);
    }
    if (!is_array($lockoutData)) $lockoutData = [];
    $lockoutData[$ipAddress][$browser] = ['attempts' => $attempts, 'lockout_until' => $lockout_until];
    @file_put_contents($lockoutFile, json_encode($lockoutData), LOCK_EX);
}

function writeLog($message) {
    if (!is_dir(LOG_DIR)) { @mkdir(LOG_DIR, 0755, true); }
    $logFile = LOG_DIR . '/login.log';
    $logMessage = "[" . date('Y-m-d H:i:s') . "] $message\n";
    @file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

// Auto-redirect jika sudah login
if (Auth::isLoggedIn()) {
    header('Location: /admin/');
    exit;
}

$error = '';

// PERBAIKAN: Logika pemrosesan POST yang lengkap digabungkan dengan pola PRG.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ipAddress = getIpAddress();
    $browser = getBrowser();
    $lockout = getLockoutData($ipAddress, $browser);
    $errorMessage = '';

    if ($lockout['lockout_until'] > time()) {
        $remainingTime = $lockout['lockout_until'] - time();
        $errorMessage = "Account locked. Please try again after " . gmdate("H:i:s", $remainingTime);
        writeLog("Gagal login (akun terkunci): IP - $ipAddress, Browser - $browser");
    } elseif (!isset($_POST['cf-turnstile-response']) || !verifyTurnstile($_POST['cf-turnstile-response'], $turnstileSecretKey, $ipAddress)) {
        $errorMessage = "CAPTCHA verification failed. Please try again.";
        writeLog("Gagal login (Turnstile failed): IP - $ipAddress");
    } elseif (!Auth::validateCSRF($_POST['token'])) {
        $errorMessage = "Invalid form submission. Please refresh and try again.";
        writeLog("Gagal login (CSRF invalid): IP - $ipAddress");
    } else {
        $pin = $_POST['pin'];
        if (Auth::verifyPin($pin)) {
            // Login BERHASIL: set session dan redirect ke admin.
            $_SESSION['logged_in'] = true;
            setLockoutData($ipAddress, $browser, 0, 0); // Reset percobaan gagal
            writeLog("Login berhasil: IP - $ipAddress, Browser - $browser");
            header('Location: /admin/');
            exit; // Penting: keluar setelah redirect berhasil.
        } else {
            // Login GAGAL: tingkatkan percobaan, atur pesan error.
            $maxAttemptsShort = 5; $maxAttemptsMedium = 10; $maxAttemptsLong = 20;
            $lockoutTimeShort = 3600; $lockoutTimeMedium = 86400; $lockoutTimeLong = 31536000;
            
            $newAttempts = ($lockout['attempts'] ?? 0) + 1;
            $lockoutUntil = 0;
            if ($newAttempts >= $maxAttemptsLong) $lockoutUntil = time() + $lockoutTimeLong;
            elseif ($newAttempts >= $maxAttemptsMedium) $lockoutUntil = time() + $lockoutTimeMedium;
            elseif ($newAttempts >= $maxAttemptsShort) $lockoutUntil = time() + $lockoutTimeShort;
            
            setLockoutData($ipAddress, $browser, $newAttempts, $lockoutUntil);
            
            // PERBAIKAN: Menggunakan pesan error yang generik dan aman.
            if ($lockoutUntil > 0) {
                $errorMessage = "Account locked due to too many failed attempts.";
            } else {
                $errorMessage = "Invalid credentials. Please try again.";
            }
            writeLog("Gagal login (PIN salah): IP - $ipAddress, Percobaan - $newAttempts");
        }
    }

    // Untuk semua kasus GAGAL, simpan error di session dan redirect kembali.
    if (!empty($errorMessage)) {
        $_SESSION['login_error'] = $errorMessage;
    }
    header('Location: battleground.php');
    exit;
}

// Ambil pesan error dari session (jika ada) lalu hapus agar tidak muncul lagi.
if (isset($_SESSION['login_error'])) {
    $error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}

$csrfToken = Auth::generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Access - Dochi.co</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <style>
        :root {
            --primary-dark: #0a0a0a; --secondary-dark: #1a1a1a; --accent-cyan: #00d4ff;
            --accent-green: #00ff88; --accent-orange: #ff6b35; --text-primary: #ffffff;
            --text-secondary: #a0a0a0; --border-glow: rgba(0, 212, 255, 0.3);
            --gradient-primary: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%);
            --gradient-login: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%);
            --shadow-glow: 0 0 20px rgba(0, 212, 255, 0.2);
        }
        html, body { height: 100%; font-family: 'Inter', sans-serif; background: var(--primary-dark); color: var(--text-primary); }
        .tech-bg { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; background: radial-gradient(circle at 20% 80%, rgba(0, 212, 255, 0.1) 0%, transparent 50%), radial-gradient(circle at 80% 20%, rgba(0, 255, 136, 0.1) 0%, transparent 50%), var(--primary-dark); }
        .auth-container { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .auth-card { background: var(--secondary-dark); border: 1px solid rgba(0, 212, 255, 0.2); border-radius: 20px; box-shadow: 0 15px 50px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.1); backdrop-filter: blur(20px); overflow: hidden; width: 100%; max-width: 450px; position: relative; }
        .auth-header { background: var(--gradient-primary); padding: 2rem; text-align: center; }
        .auth-title { font-size: 1.75rem; font-weight: 900; color: #000; margin-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 1px; }
        .auth-subtitle { color: rgba(0, 0, 0, 0.7); font-size: 0.9rem; font-weight: 500; }
        .auth-body { padding: 2rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-label { display: block; color: var(--text-secondary); font-weight: 600; margin-bottom: 0.5rem; font-size: 0.9rem; }
        .form-input { width: 100%; padding: 0.875rem 1rem; background: rgba(10, 10, 10, 0.8); border: 1px solid rgba(0, 212, 255, 0.3); border-radius: 12px; color: var(--text-primary); font-size: 0.95rem; transition: all 0.3s ease; }
        .form-input:focus { outline: none; border-color: var(--accent-cyan); box-shadow: 0 0 0 3px rgba(0, 212, 255, 0.1); }
        .auth-button { width: 100%; background: var(--gradient-login); color: #000; font-weight: 700; font-size: 1rem; padding: 0.875rem 1.5rem; border: none; border-radius: 12px; cursor: pointer; transition: all 0.3s ease; text-transform: uppercase; letter-spacing: 1px; }
        .auth-button:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(0, 255, 136, 0.4); }
        .alert { padding: 1rem; border-radius: 12px; margin-bottom: 1.5rem; font-size: 0.9rem; font-weight: 500; display: flex; align-items: center; }
        .alert-error { background: rgba(255, 107, 53, 0.1); border: 1px solid rgba(255, 107, 53, 0.3); color: #ff6b35; }
        .cf-turnstile-container { margin-bottom: 1.5rem; display: flex; justify-content: center; }
        .back-link { position: absolute; top: 2rem; left: 2rem; color: var(--text-secondary); text-decoration: none; display: flex; align-items: center; gap: 0.5rem; font-weight: 500; transition: all 0.3s ease; z-index: 10; }
        .back-link:hover { color: var(--accent-cyan); transform: translateX(-3px); }
        @media (max-width: 768px) {
            .auth-body { padding: 1.5rem; }
            .back-link { top: 1rem; left: 1rem; }
        }
    </style>
</head>
<body>
    <div class="tech-bg"></div>
    <a href="/" class="back-link">
        <i class="bi bi-arrow-left"></i>
        <span>Back to Home</span>
    </a>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1 class="auth-title">Admin Access</h1>
                <p class="auth-subtitle">Enter your PIN to manage the site</p>
            </div>
            <div class="auth-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error">
                        <i class="bi bi-exclamation-triangle-fill" style="margin-right: 0.75rem;"></i>
                        <span><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                <?php endif; ?>
                <form method="post" action="battleground.php">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="form-group">
                        <label for="pin" class="form-label">Secure PIN</label>
                        <input type="password" id="pin" name="pin" class="form-input" placeholder="••••••••" required autocomplete="current-password">
                    </div>
                    <div class="cf-turnstile-container">
                        <div class="cf-turnstile" data-sitekey="<?php echo htmlspecialchars($turnstileSiteKey, ENT_QUOTES, 'UTF-8'); ?>" data-theme="dark"></div>
                    </div>
                    <button type="submit" name="submit" class="auth-button">
                        Authenticate
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>