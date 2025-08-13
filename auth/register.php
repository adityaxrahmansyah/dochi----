<?php
session_start();
include '../config/config.php';
$seoData = json_decode(file_get_contents('../include/json/seo.json'), true);

// [REVISI] Bagian 1: Simpan URL redirect dari parameter GET ke session.
if (isset($_GET['redirect_url'])) {
    $redirect_url = filter_var($_GET['redirect_url'], FILTER_SANITIZE_URL);
    // Memastikan URL valid atau merupakan path lokal (dimulai dengan /)
    if (filter_var($redirect_url, FILTER_VALIDATE_URL) || (substr($redirect_url, 0, 1) === '/')) {
        $_SESSION['redirect_url'] = $redirect_url;
    }
}

// 1. Redirect jika user sudah login
if (isset($_SESSION['user_id'])) {
    header('Location: /dashboard/');
    exit;
}

// 2. Generate CSRF token jika belum ada
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 3. Konfigurasi Keamanan
$turnstileSiteKey = '0x4AAAAAAA9wNspt29o2QkM5';
$turnstileSecretKey = '0x4AAAAAAA9wNkuHUP6E4TBhpYmaYFMARCA';

// 4. Fungsi Helper Lengkap
function getIpAddress() { 
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP']; 
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]); 
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'; 
}

function verifyTurnstile($response, $secretKey) { 
    $ipAddress = getIpAddress(); 
    $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify'; 
    $data = ['secret' => $secretKey, 'response' => $response, 'remoteip' => $ipAddress]; 
    $options = ['http' => ['header' => "Content-type: application/x-www-form-urlencoded\r\n", 'method' => 'POST', 'content' => http_build_query($data)]]; 
    $context = stream_context_create($options); 
    $result = @json_decode(@file_get_contents($url, false, $context)); 
    return $result && $result->success; 
}

$error = '';
$success = '';

// 5. Proses Form Registrasi Lengkap
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // [REVISI] Bagian 2: Pastikan URL redirect tetap ada di session jika registrasi gagal.
    if (isset($_POST['redirect_url']) && !empty($_POST['redirect_url'])) {
        $redirect_url = filter_var($_POST['redirect_url'], FILTER_SANITIZE_URL);
        if (filter_var($redirect_url, FILTER_VALIDATE_URL) || (substr($redirect_url, 0, 1) === '/')) {
            $_SESSION['redirect_url'] = $redirect_url;
        }
    }

    $turnstileResponse = $_POST['cf-turnstile-response'] ?? null;

    // Validasi Keamanan Awal
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid form submission.';
    } elseif (!$turnstileResponse || !verifyTurnstile($turnstileResponse, $turnstileSecretKey)) {
        $error = 'CAPTCHA verification failed. Please try again.';
    } else {
        // Pengambilan dan Pembersihan Input
        $username = preg_replace("/[^a-zA-Z0-9._-]/", "", $_POST['username'] ?? '');
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $telegram_username = preg_replace("/[^a-zA-Z0-9_]/", "", $_POST['telegram_username'] ?? '');
        $terms = isset($_POST['terms']) ? 1 : 0;
        
        // Validasi Logika
        if (empty($username) || !preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
            $error = 'Username must be 3-50 characters (letters, numbers, . _ -).';
        } elseif (!$email) {
            $error = 'Please enter a valid email address.';
        } elseif (empty($telegram_username) || strlen($telegram_username) < 5) {
            $error = 'Telegram username must be at least 5 characters (letters, numbers, _).';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } elseif (!$terms) {
            $error = 'You must agree to the Terms of Service and Privacy Policy.';
        } else {
            // Cek Duplikasi di Database
            $stmt = $db->prepare("SELECT 1 FROM users WHERE username = :username OR email = :email OR telegram_username = :telegram_username LIMIT 1");
            $stmt->execute([':username' => $username, ':email' => $email, ':telegram_username' => $telegram_username]);
            if ($stmt->fetchColumn()) {
                $error = 'Username, email, or Telegram username already taken.';
            } else {
                // Proses Penyimpanan User Baru
                try {
                    $unique_code = uniqid(); // Ini adalah token verifikasi
                    $affiliate_code = strtoupper(substr(bin2hex(random_bytes(8)), 0, 8));
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $db->prepare(
                        "INSERT INTO users (username, email, password, status, verification_token, ip_address, affiliate_code, telegram_username) 
                         VALUES (:username, :email, :password, 'pending', :token, :ip, :affiliate, :telegram_username)"
                    );
                    
                    $stmt->execute([
                        ':username' => $username,
                        ':email' => $email,
                        ':password' => $password_hash,
                        ':token' => $unique_code,
                        ':ip' => getIpAddress(),
                        ':affiliate' => $affiliate_code,
                        ':telegram_username' => $telegram_username
                    ]);

                    // Tampilkan Pesan Sukses
                    $success = "Registration successful! Please open your Telegram, search for @dochyverifybot and press 'Start' to activate your account.";

                    // [CATATAN] Pengguna tidak langsung login di sini, jadi redirect belum dilakukan.
                    // $_SESSION['redirect_url'] akan tetap tersimpan dan akan digunakan saat pengguna login untuk pertama kali.

                } catch (PDOException $e) {
                    $error = 'An error occurred during registration. Please try again.';
                    error_log("Registration error: " . $e->getMessage());
                }
            }
        }
    }
}

// [REVISI] Perbarui CSRF token setelah proses POST selesai untuk keamanan.
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo htmlspecialchars($seoData['title']); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <style>
        :root {
            --primary-dark: #0a0a0a; --secondary-dark: #1a1a1a; --accent-cyan: #00d4ff;
            --accent-green: #00ff88; --text-primary: #ffffff; --text-secondary: #a0a0a0;
            --gradient-primary: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%);
            --gradient-register: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%);
        }
        body { font-family: 'Inter', sans-serif; background: var(--primary-dark); color: var(--text-primary); overflow-x: hidden; }
        .tech-bg { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; background: radial-gradient(circle at 20% 80%, rgba(0, 212, 255, 0.1) 0%, transparent 50%), radial-gradient(circle at 80% 20%, rgba(0, 255, 136, 0.1) 0%, transparent 50%), var(--primary-dark); }
        .auth-container { min-height: 85vh; display: flex; align-items: center; justify-content: center; padding: 2rem; }
        .auth-card { background: var(--secondary-dark); border: 1px solid rgba(0, 212, 255, 0.2); border-radius: 20px; box-shadow: 0 15px 50px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.1); backdrop-filter: blur(20px); overflow: hidden; width: 100%; max-width: 500px; position: relative; }
        .auth-header { background: var(--gradient-primary); padding: 2rem; text-align: center; }
        .auth-title { font-size: 1.75rem; font-weight: 900; color: #000; text-transform: uppercase; }
        .auth-subtitle { color: rgba(0, 0, 0, 0.7); font-size: 0.9rem; }
        .auth-body { padding: 2rem; }
        .form-group { margin-bottom: 1.25rem; }
        .form-label { display: block; color: var(--text-secondary); font-weight: 600; margin-bottom: 0.5rem; }
        .form-input { width: 100%; padding: 0.875rem 1rem; background: rgba(10, 10, 10, 0.8); border: 1px solid rgba(0, 212, 255, 0.3); border-radius: 12px; color: var(--text-primary); }
        .form-hint { font-size: 0.8rem; color: var(--text-secondary); margin-top: 0.25rem; }
        .password-strength { height: 4px; border-radius: 4px; margin-top: 0.5rem; background: rgba(160, 160, 160, 0.2); }
        .strength-bar { height: 100%; border-radius: 4px; transition: all 0.3s ease; width: 0%; }
        .checkbox-container { display: flex; align-items: flex-start; gap: 0.75rem; margin-bottom: 1.5rem; }
        .checkbox-label a { color: var(--accent-cyan); }
        .auth-button { width: 100%; background: var(--gradient-register); color: #000; font-weight: 700; padding: 0.875rem 1.5rem; border: none; border-radius: 12px; cursor: pointer; text-transform: uppercase; }
        .auth-links { text-align: center; margin-top: 1.5rem; }
        .auth-link { color: var(--accent-cyan); }
        .alert { padding: 1rem; border-radius: 12px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem; }
        .alert-error { background: rgba(255, 107, 53, 0.1); border: 1px solid rgba(255, 107, 53, 0.3); color: #ff6b35; }
        .back-link { position: absolute; top: 2rem; left: 2rem; color: var(--text-secondary); text-decoration: none; display: flex; align-items: center; gap: 0.5rem; font-weight: 500; z-index: 10; }
        .cf-turnstile-container { margin-bottom: 1.5rem; display: flex; justify-content: center; }
        
        /* PERBAIKAN: Wrapper untuk input password dan ikon mata */
        .password-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        .password-wrapper .form-input {
            padding-right: 3rem; /* Memberi ruang untuk ikon */
        }
        .toggle-password {
            position: absolute;
            right: 1rem;
            cursor: pointer;
            color: var(--text-secondary);
        }
        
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
    <a href="../" class="back-link"><i class="bi bi-arrow-left"></i> Back to Home</a>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1 class="auth-title">Join Dochi.co</h1>
                <p class="auth-subtitle">Create your account and start sharing</p>
            </div>
            <div class="auth-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error"><i class="bi bi-exclamation-triangle-fill"></i><span><?php echo htmlspecialchars($error); ?></span></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i><span><?php echo htmlspecialchars($success); ?></span></div>
                    <div style="text-align: center; margin-top: 1.5rem;">
                        <a href="https://t.me/dochyverifybot" target="_blank" class="auth-button" style="text-decoration: none; display: inline-block; padding: 1rem 2rem;">
                            Open Telegram Bot
                        </a>
                    </div>
                <?php else: ?>
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="form-group">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" id="username" name="username" class="form-input" placeholder="Choose a unique username" required>
                        </div>
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" id="email" name="email" class="form-input" placeholder="Enter your email" required>
                        </div>
                        <div class="form-group">
                            <label for="telegram_username" class="form-label">Telegram Username</label>
                            <input type="text" id="telegram_username" name="telegram_username" class="form-input" placeholder="your_username (without @)" required>
                            <p class="form-hint">Used for account verification. Must be unique.</p>
                        </div>
                        <div class="form-group">
                            <label for="password" class="form-label">Password</label>
                            <div class="password-wrapper">
                                <input type="password" id="password" name="password" class="form-input" placeholder="Create a strong password" required>
                                <i class="bi bi-eye-slash toggle-password" id="togglePassword"></i>
                            </div>
                            <div class="password-strength"><div class="strength-bar" id="strength-bar"></div></div>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <div class="password-wrapper">
                                <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="Confirm your password" required>
                                <i class="bi bi-eye-slash toggle-password" id="toggleConfirmPassword"></i>
                            </div>
                        </div>
                        <div class="checkbox-container">
                            <input type="checkbox" id="terms" name="terms" class="checkbox-input" required>
                            <label for="terms" class="checkbox-label"> I agree to the <a href="/page/tos.php" target="_blank">Terms of Service</a> and <a href="/page/privacy.php" target="_blank">Privacy Policy</a></label>
                        </div>
                        <div class="cf-turnstile-container">
                            <div class="cf-turnstile" data-sitekey="<?php echo htmlspecialchars($turnstileSiteKey); ?>" data-theme="dark"></div>
                        </div>
                        <button type="submit" class="auth-button">Create Account</button>
                        <div class="auth-links"><p>Already have an account? <a href="login.php" class="auth-link">Sign In</a></p></div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function setupPasswordToggle(toggleId, passwordId) {
                const toggle = document.getElementById(toggleId), password = document.getElementById(passwordId);
                if (toggle && password) {
                    toggle.addEventListener('click', function() {
                        const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                        password.setAttribute('type', type);
                        this.classList.toggle('bi-eye'); this.classList.toggle('bi-eye-slash');
                    });
                }
            }
            setupPasswordToggle('togglePassword', 'password');
            setupPasswordToggle('toggleConfirmPassword', 'confirm_password');
            const passwordInput = document.getElementById('password'), strengthBar = document.getElementById('strength-bar');
            if (passwordInput && strengthBar) {
                passwordInput.addEventListener('input', function() {
                    const val = this.value; let strength = 0;
                    if (val.length >= 8) strength++; if (val.match(/[a-z]/)) strength++; if (val.match(/[A-Z]/)) strength++;
                    if (val.match(/[0-9]/)) strength++; if (val.match(/[^a-zA-Z0-9]/)) strength++;
                    strengthBar.style.width = ((strength / 5) * 100) + '%';
                    const colors = ['transparent', '#ff6b35', '#ffaa00', '#00d4ff', '#00ff88', '#00ff88'];
                    strengthBar.style.background = colors[strength];
                });
            }
        });
    </script>
</body>
</html>