<?php
session_start();
include '../config/config.php';
$seoData = json_decode(file_get_contents('../include/json/seo.json'), true);

// 1. Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 2. Konfigurasi Keamanan
$turnstileSiteKey = '0x4AAAAAAA9wNspt29o2QkM5';
$turnstileSecretKey = '0x4AAAAAAA9wNkuHUP6E4TBhpYmaYFMARCA';
define('BOT_TOKEN', '7855535599:AAG_k6-6ZjXWNLmztB9yiNvV3o7Smu1GamQ');
define('API_URL', 'https://api.telegram.org/bot' . BOT_TOKEN . '/');

// 3. Fungsi Helper
function getIpAddress() { if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP']; if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]); return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'; }
function verifyTurnstile($response, $secretKey) { $ipAddress = getIpAddress(); $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify'; $data = ['secret' => $secretKey, 'response' => $response, 'remoteip' => $ipAddress]; $options = ['http' => ['header' => "Content-type: application/x-www-form-urlencoded\r\n", 'method' => 'POST', 'content' => http_build_query($data)]]; $context = stream_context_create($options); $result = @json_decode(@file_get_contents($url, false, $context)); return $result && $result->success; }
function sendMessage($chat_id, $message) { $url = API_URL . "sendMessage?chat_id=" . $chat_id . "&text=" . urlencode($message); @file_get_contents($url); }

$error = '';
$success = '';

// 4. Proses Form Lupa Password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $turnstileResponse = $_POST['cf-turnstile-response'] ?? null;
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Invalid form submission.';
    } elseif (!$turnstileResponse || !verifyTurnstile($turnstileResponse, $turnstileSecretKey)) {
        $error = 'CAPTCHA verification failed. Please try again.';
    } else {
        $identifier = trim($_POST['identifier'] ?? '');
        if (empty($identifier)) {
            $error = 'Please enter your email or username.';
        } else {
            $success = 'If an account is found and linked to Telegram, a reset message will be sent.';
            try {
                // PERBAIKAN: Menggunakan dua placeholder unik untuk query SQL
                $stmt = $db->prepare("SELECT id, username, telegram_chat_id FROM users WHERE (email = :identifier_email OR username = :identifier_username) AND status = 'active' LIMIT 1");
                $stmt->execute([
                    ':identifier_email' => $identifier,
                    ':identifier_username' => $identifier
                ]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && !empty($user['telegram_chat_id'])) {
                    $redis = new Redis();
                    $redis->pconnect('127.0.0.1', 6379, 1.0);
                    $redis->auth('##2jandamuda!!@@');
                    $ip = getIpAddress();
                    $rateLimitKey = "reset_attempts:{$ip}";
                    $attempts = $redis->get($rateLimitKey) ?: 0;
                    if ($attempts > 3) {
                        $error = 'Too many password reset attempts. Please try again later.';
                        $success = '';
                    } else {
                        $redis->incr($rateLimitKey);
                        $redis->expire($rateLimitKey, 3600);
                        $reset_token = bin2hex(random_bytes(32));
                        $token_expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                        $updateStmt = $db->prepare("UPDATE users SET reset_token = :token, reset_expires = :expires WHERE id = :id");
                        $updateStmt->execute([':token' => $reset_token, ':expires' => $token_expires, ':id' => $user['id']]);
                        $reset_url = "https://dochi.co/auth/reset-password.php?token=" . urlencode($reset_token);
                        $message_to_user = "Hello {$user['username']},\n\nYou requested a password reset for your Dochi.co account. Click the link to proceed:\n\n{$reset_url}\n\nThis link expires in 1 hour.";
                        sendMessage($user['telegram_chat_id'], $message_to_user);
                    }
                }
            } catch (Exception $e) {
                $error = 'An error occurred. Please try again later.';
                $success = '';
                error_log("Forgot Password Error: " . $e->getMessage());
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?php echo htmlspecialchars($seoData['title']); ?></title>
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
            --gradient-reset: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%);
        }
        body { font-family: 'Inter', sans-serif; background: var(--primary-dark); color: var(--text-primary); overflow-x: hidden; }
        .tech-bg { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; background: radial-gradient(circle at 20% 80%, rgba(0, 212, 255, 0.1) 0%, transparent 50%), radial-gradient(circle at 80% 20%, rgba(0, 255, 136, 0.1) 0%, transparent 50%), radial-gradient(circle at 40% 40%, rgba(255, 107, 53, 0.1) 0%, transparent 50%), var(--primary-dark); }
        .auth-container { min-height: 70vh; display: flex; align-items: center; justify-content: center; padding: 2rem; }
        .auth-card { background: var(--secondary-dark); border: 1px solid rgba(0, 212, 255, 0.2); border-radius: 20px; box-shadow: 0 15px 50px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.1); backdrop-filter: blur(20px); overflow: hidden; width: 100%; max-width: 450px; position: relative; }
        .auth-header { background: var(--gradient-primary); padding: 2rem; text-align: center; position: relative; overflow: hidden; }
        .auth-title { font-size: 1.75rem; font-weight: 900; color: #000; margin-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 1px; }
        .auth-subtitle { color: rgba(0, 0, 0, 0.7); font-size: 0.9rem; font-weight: 500; }
        .auth-body { padding: 2rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-input { width: 100%; padding: 0.875rem 1rem; background: rgba(10, 10, 10, 0.8); border: 1px solid rgba(0, 212, 255, 0.3); border-radius: 12px; color: var(--text-primary); transition: all 0.3s ease; }
        .auth-button { width: 100%; background: var(--gradient-reset); color: #000; font-weight: 700; padding: 0.875rem 1.5rem; border: none; border-radius: 12px; cursor: pointer; transition: all 0.3s ease; text-transform: uppercase; }
        .auth-links { text-align: center; margin-top: 1.5rem; }
        .auth-link { color: var(--accent-cyan); text-decoration: none; font-weight: 500; transition: all 0.3s ease; }
        .alert { padding: 1rem; border-radius: 12px; margin-bottom: 1.5rem; font-size: 0.9rem; display: flex; align-items: center; gap: 0.5rem; }
        .alert-error { background: rgba(255, 107, 53, 0.1); border: 1px solid rgba(255, 107, 53, 0.3); color: #ff6b35; }
        .alert-success { background: rgba(0, 255, 136, 0.1); border: 1px solid rgba(0, 255, 136, 0.3); color: var(--accent-green); }
        .back-link { position: absolute; top: 2rem; left: 2rem; color: var(--text-secondary); text-decoration: none; display: flex; align-items: center; gap: 0.5rem; font-weight: 500; transition: all 0.3s ease; z-index: 10; }
        .success-content { text-align: center; }
        .success-icon { font-size: 3rem; color: var(--accent-green); margin-bottom: 1rem; }
        .success-message { color: var(--text-secondary); margin-bottom: 1.5rem; line-height: 1.6; }
        .cf-turnstile-container { margin-bottom: 1.5rem; display: flex; justify-content: center; }

        /* Responsive Design */
        @media (max-width: 768px) {
            /* PERBAIKAN: Memberi ruang di atas agar link tidak tertimpa */
            .auth-container {
                min-height: 100vh;
                padding: 5rem 1rem 1rem 1rem; /* Padding atas ditambah */
                align-items: flex-start;      /* Card mulai dari atas */
            }
            
            .auth-body {
                padding: 1.5rem;
            }
            
            /* PERBAIKAN: Menyesuaikan posisi link di ruang yang baru */
            .back-link {
                top: 1.5rem;
                left: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="tech-bg"></div>
    <a href="../" class="back-link"><i class="bi bi-arrow-left"></i> Back to Home</a>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1 class="auth-title">Reset Password</h1>
                <p class="auth-subtitle">We'll send a reset link to your linked Telegram account</p>
            </div>
            <div class="auth-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error"><i class="bi bi-exclamation-triangle-fill"></i><span><?php echo htmlspecialchars($error); ?></span></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i><span><?php echo htmlspecialchars($success); ?></span></div>
                    <div class="success-content">
                        <div class="success-icon"><i class="bi bi-telegram"></i></div>
                        <p class="success-message">Please check your Telegram messages for the reset link. The link will expire in 1 hour.</p>
                        <div class="auth-links"><a href="login.php" class="auth-link">Return to Login</a></div>
                    </div>
                <?php else: ?>
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="form-group">
                            <label for="identifier" class="form-label">Email or Username</label>
                            <input type="text" id="identifier" name="identifier" class="form-input" placeholder="Enter your registered email or username" required>
                        </div>
                        <div class="cf-turnstile-container">
                            <div class="cf-turnstile" data-sitekey="<?php echo htmlspecialchars($turnstileSiteKey); ?>" data-theme="dark"></div>
                        </div>
                        <button type="submit" class="auth-button">Send Reset Link via Telegram</button>
                        <div class="auth-links"><p>Remember your password? <a href="login.php" class="auth-link">Sign In</a></p></div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>