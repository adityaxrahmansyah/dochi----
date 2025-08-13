<?php
session_start();
require_once '../config/config.php';
$seoData = json_decode(file_get_contents('../include/json/seo.json'), true);

// Tangkap redirect URL jika ada (hanya internal atau full URL valid)
if (isset($_GET['redirect_url'])) {
    $redirect_url = filter_var($_GET['redirect_url'], FILTER_SANITIZE_URL);
    if ((substr($redirect_url, 0, 1) === '/') || filter_var($redirect_url, FILTER_VALIDATE_URL)) {
        $_SESSION['redirect_url'] = $redirect_url;
    }
}

// Jika sudah login, langsung redirect
if (isset($_SESSION['user_id'])) {
    header('Location: /dashboard/');
    exit;
}

// CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Konfigurasi Turnstile
$turnstileSiteKey = '0x4AAAAAAA9wNspt29o2QkM5';
$turnstileSecretKey = '0x4AAAAAAA9wNkuHUP6E4TBhpYmaYFMARCA';

// Helper IP
function getIpAddress()
{
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

// Helper verifikasi CAPTCHA
function verifyTurnstile($response, $secretKey)
{
    $ipAddress = getIpAddress();
    $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    $data = [
        'secret'   => $secretKey,
        'response' => $response,
        'remoteip' => $ipAddress
    ];
    $options = [
        'http' => [
            'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
            'method'  => 'POST',
            'content' => http_build_query($data)
        ]
    ];
    $context = stream_context_create($options);
    $result  = @json_decode(@file_get_contents($url, false, $context));
    return $result && $result->success;
}

$error = '';

// Auto-login dari remember me cookie
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    $token = $_COOKIE['remember_token'];
    $stmt = $db->prepare("SELECT id, username, email FROM users WHERE remember_token = :token LIMIT 1");
    $stmt->execute([':token' => hash('sha256', $token)]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        header('Location: /dashboard/');
        exit;
    }
}

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Simpan redirect URL di session jika ada
    if (isset($_POST['redirect_url']) && !empty($_POST['redirect_url'])) {
        $redirect_url = filter_var($_POST['redirect_url'], FILTER_SANITIZE_URL);
        if ((substr($redirect_url, 0, 1) === '/') || filter_var($redirect_url, FILTER_VALIDATE_URL)) {
            $_SESSION['redirect_url'] = $redirect_url;
        }
    }

    $turnstileResponse = $_POST['cf-turnstile-response'] ?? null;

    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Invalid form submission.';
    } elseif (!$turnstileResponse || !verifyTurnstile($turnstileResponse, $turnstileSecretKey)) {
        $error = 'CAPTCHA verification failed.';
    } else {
        $email    = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']); // Checkbox remember me

        if (!$email || empty($password)) {
            $error = 'Please enter a valid email and password.';
        } else {
            $ip            = getIpAddress();
            $rateLimitKey  = "login_attempts:{$ip}";

            try {
                $redis = new Redis();
                $redis->pconnect('127.0.0.1', 6379);
                $redis->auth('##2jandamuda!!@@');

                $attempts = $redis->get($rateLimitKey) ?: 0;

                if ($attempts > 5) {
                    $error = 'Too many login attempts. Please try again later.';
                } else {
                    $stmt = $db->prepare("SELECT id, username, email, password, status FROM users WHERE email = :email LIMIT 1");
                    $stmt->execute([':email' => $email]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($user && password_verify($password, $user['password'])) {
                        if ($user['status'] === 'active') {
                            // Regenerasi session untuk keamanan
                            session_regenerate_id(true);

                            $_SESSION['user_id']  = $user['id'];
                            $_SESSION['username'] = $user['username'];
                            $_SESSION['email']    = $user['email'];

                            // Update last login
                            $updateStmt = $db->prepare("UPDATE users SET last_login = NOW(), ip_address = :ip WHERE id = :id");
                            $updateStmt->execute([':ip' => $ip, ':id' => $user['id']]);

                            // Remember me logic
                            if ($remember) {
                                $token       = bin2hex(random_bytes(32));
                                $hashedToken = hash('sha256', $token);

                                $updateToken = $db->prepare("UPDATE users SET remember_token = :token WHERE id = :id");
                                $updateToken->execute([':token' => $hashedToken, ':id' => $user['id']]);

                                setcookie(
                                    'remember_token',
                                    $token,
                                    [
                                        'expires'  => time() + (30 * 24 * 60 * 60), // 30 hari
                                        'path'     => '/',
                                        'secure'   => isset($_SERVER['HTTPS']),
                                        'httponly' => true,
                                        'samesite' => 'Strict'
                                    ]
                                );
                            }

                            // Redirect
                            if (isset($_SESSION['redirect_url'])) {
                                $targetUrl = $_SESSION['redirect_url'];
                                unset($_SESSION['redirect_url']);
                                header('Location: ' . $targetUrl);
                            } else {
                                header('Location: /dashboard/');
                            }
                            exit;
                        } else {
                            $error = 'Your account is currently ' . $user['status'] . '. Please complete verification.';
                        }
                    } else {
                        $redis->incr($rateLimitKey);
                        $redis->expire($rateLimitKey, 1800); // 30 menit
                        $error = 'Invalid email or password.';
                    }
                }
            } catch (Exception $e) {
                $error = 'An error occurred. Please try again later.';
                error_log("Login page error: " . $e->getMessage());
            }
        }
    }
}

// Refresh CSRF token setiap request
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo htmlspecialchars($seoData['title']); ?></title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    
    <style>
        :root {
            --primary-dark: #0a0a0a; --secondary-dark: #1a1a1a; --accent-cyan: #00d4ff;
            --accent-green: #00ff88; --text-primary: #ffffff; --text-secondary: #a0a0a0;
            --gradient-primary: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%);
            --gradient-login: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%);
        }
        body { font-family: 'Inter', sans-serif; background: var(--primary-dark); color: var(--text-primary); overflow-x: hidden; }
        .tech-bg { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; background: radial-gradient(circle at 20% 80%, rgba(0, 212, 255, 0.1) 0%, transparent 50%), radial-gradient(circle at 80% 20%, rgba(0, 255, 136, 0.1) 0%, transparent 50%), var(--primary-dark); }
        .auth-container { min-height: 85vh; display: flex; align-items: center; justify-content: center; padding: 2rem; }
        .auth-card { background: var(--secondary-dark); border: 1px solid rgba(0, 212, 255, 0.2); border-radius: 20px; box-shadow: 0 15px 50px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.1); backdrop-filter: blur(20px); overflow: hidden; width: 100%; max-width: 450px; position: relative; }
        .auth-header { background: var(--gradient-primary); padding: 2rem; text-align: center; }
        .auth-title { font-size: 1.75rem; font-weight: 900; color: #000; text-transform: uppercase; letter-spacing: 1px; }
        .auth-subtitle { color: rgba(0, 0, 0, 0.7); font-size: 0.9rem; font-weight: 500; }
        .auth-body { padding: 2rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-label { display: block; color: var(--text-secondary); font-weight: 600; margin-bottom: 0.5rem; }
        .form-input { width: 100%; padding: 0.875rem 1rem; background: rgba(10, 10, 10, 0.8); border: 1px solid rgba(0, 212, 255, 0.3); border-radius: 12px; color: var(--text-primary); }
        .checkbox-container { display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1.5rem; }
        .auth-button { width: 100%; background: var(--gradient-login); color: #000; font-weight: 700; padding: 0.875rem 1.5rem; border: none; border-radius: 12px; cursor: pointer; text-transform: uppercase; }
        .auth-links { text-align: center; margin-top: 1.5rem; }
        .auth-link { color: var(--accent-cyan); text-decoration: none; font-weight: 500; }
        .forgot-link { color: var(--accent-cyan); text-decoration: none; font-size: 0.85rem; }
        .alert { padding: 1rem; border-radius: 12px; margin-bottom: 1.5rem; }
        .alert-error { background: rgba(255, 107, 53, 0.1); border: 1px solid rgba(255, 107, 53, 0.3); color: #ff6b35; }
        .back-link { position: absolute; top: 2rem; left: 2rem; color: var(--text-secondary); text-decoration: none; display: flex; align-items: center; gap: 0.5rem; font-weight: 500; z-index: 10; }
        .cf-turnstile-container { margin-bottom: 1.5rem; display: flex; justify-content: center; }
        .password-wrapper { position: relative; display: flex; align-items: center; }
        .password-wrapper .form-input { padding-right: 3rem; }
        .toggle-password { position: absolute; right: 1rem; cursor: pointer; color: var(--text-secondary); }
        @media (max-width: 768px) {
            .auth-container { min-height: 100vh; padding: 5rem 1rem 1rem 1rem; align-items: flex-start; }
            .auth-body { padding: 1.5rem; }
            .back-link { top: 1.5rem; left: 1rem; }
        }
    </style>
</head>
<body>
    <div class="tech-bg"></div>
    <a href="../" class="back-link">
        <i class="bi bi-arrow-left"></i>
        Back to Home
    </a>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1 class="auth-title">Welcome Back</h1>
                <p class="auth-subtitle">Sign in to access your dashboard</p>
            </div>
            <div class="auth-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error">
                        <i class="bi bi-exclamation-triangle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" id="email" name="email" class="form-input" placeholder="Enter your email" required>
                    </div>
                    <div class="form-group">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <label for="password" class="form-label" style="margin-bottom: 0;">Password</label>
                            <a href="forgot-password.php" class="forgot-link">Forgot Password?</a>
                        </div>
                        <div class="password-wrapper">
                            <input type="password" id="password" name="password" class="form-input" placeholder="Enter your password" required>
                            <i class="bi bi-eye-slash toggle-password" id="togglePassword"></i>
                        </div>
                    </div>
                    <div class="checkbox-container">
                        <input type="checkbox" id="remember" name="remember" class="checkbox-input">
                        <label for="remember" class="checkbox-label">Remember me for 30 days</label>
                    </div>
                    <div class="cf-turnstile-container">
                        <div class="cf-turnstile" data-sitekey="<?php echo htmlspecialchars($turnstileSiteKey); ?>" data-theme="dark"></div>
                    </div>
                    <button type="submit" class="auth-button">Sign In</button>
                    <div class="auth-links">
                        <p style="color: var(--text-secondary); margin: 0;">Don't have an account? <a href="register.php" class="auth-link">Create Account</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.getElementById('togglePassword');
            const password = document.getElementById('password');
            if (togglePassword && password) {
                togglePassword.addEventListener('click', function() {
                    const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                    password.setAttribute('type', type);
                    this.classList.toggle('bi-eye');
                    this.classList.toggle('bi-eye-slash');
                });
            }
        });
    </script>
</body>
</html>