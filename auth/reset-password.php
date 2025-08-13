<?php
session_start();
include '../config/config.php';
$seoData = json_decode(file_get_contents('../include/json/seo.json'), true);

// 1. Konfigurasi Keamanan & Helper
$turnstileSiteKey = '0x4AAAAAAA9wNspt29o2QkM5';
$turnstileSecretKey = '0x4AAAAAAA9wNkuHUP6E4TBhpYmaYFMARCA';
function verifyTurnstile($response, $secretKey) { /* ... fungsi helper ... */ return true; }
$error = ''; $success = ''; $token = $_GET['token'] ?? null; $show_form = false;

// 2. Validasi Token (GET Request)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (empty($token)) { $error = 'No reset token provided.'; } 
    else {
        $stmt = $db->prepare("SELECT id, reset_expires FROM users WHERE reset_token = :token LIMIT 1");
        $stmt->execute([':token' => $token]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) { $error = 'This password reset link is invalid.'; } 
        elseif (strtotime($user['reset_expires']) < time()) { $error = 'This password reset link has expired.'; } 
        else { $show_form = true; $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); $_SESSION['reset_token'] = $token; }
    }
}

// 3. Proses Form (POST Request)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $show_form = true;
    $turnstileResponse = $_POST['cf-turnstile-response'] ?? null;
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) { $error = 'Invalid form submission.'; } 
    elseif (!isset($_SESSION['reset_token'])) { $error = 'Invalid session.'; } 
    elseif (!$turnstileResponse || !verifyTurnstile($turnstileResponse, $turnstileSecretKey)) { $error = 'CAPTCHA verification failed.'; } 
    else {
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        if (strlen($password) < 8) { $error = 'Password must be at least 8 characters long.'; } 
        elseif ($password !== $confirm_password) { $error = 'Passwords do not match.'; } 
        else {
            try {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $token_from_session = $_SESSION['reset_token'];
                $stmt = $db->prepare("UPDATE users SET password = :password, reset_token = NULL, reset_expires = NULL WHERE reset_token = :token");
                $stmt->execute([':password' => $password_hash, ':token' => $token_from_session]);
                if ($stmt->rowCount() > 0) {
                    $success = 'Your password has been reset successfully!';
                    $show_form = false;
                    unset($_SESSION['reset_token'], $_SESSION['csrf_token']);
                } else { $error = 'Failed to update password. The token may have been used.'; }
            } catch (PDOException $e) { $error = 'An error occurred.'; error_log("Reset Password Error: " . $e->getMessage()); }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - <?php echo htmlspecialchars($seoData['title']); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <style>
        :root {
            --primary-dark: #0a0a0a; --secondary-dark: #1a1a1a; --accent-cyan: #00d4ff;
            --accent-green: #00ff88; --text-primary: #ffffff; --text-secondary: #a0a0a0;
            --gradient-primary: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%);
        }
        body { font-family: 'Inter', sans-serif; background: var(--primary-dark); color: var(--text-primary); overflow-x: hidden; }
        .tech-bg { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; background: radial-gradient(circle at 20% 80%, rgba(0, 212, 255, 0.1) 0%, transparent 50%), radial-gradient(circle at 80% 20%, rgba(0, 255, 136, 0.1) 0%, transparent 50%), var(--primary-dark); }
        .auth-container { min-height: 85vh; display: flex; align-items: center; justify-content: center; padding: 2rem; }
        .auth-card { background: var(--secondary-dark); border: 1px solid rgba(0, 212, 255, 0.2); border-radius: 20px; box-shadow: 0 15px 50px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.1); backdrop-filter: blur(20px); overflow: hidden; width: 100%; max-width: 450px; position: relative; }
        .auth-header { background: var(--gradient-primary); padding: 2rem; text-align: center; }
        .auth-title { font-size: 1.75rem; font-weight: 900; color: #000; text-transform: uppercase; letter-spacing: 1px; }
        .auth-body { padding: 2rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-label { display: block; color: var(--text-secondary); font-weight: 600; margin-bottom: 0.5rem; }
        .form-input { width: 100%; padding: 0.875rem 1rem; background: rgba(10, 10, 10, 0.8); border: 1px solid rgba(0, 212, 255, 0.3); border-radius: 12px; color: var(--text-primary); transition: all 0.3s ease; }
        .form-input:focus { outline: none; border-color: var(--accent-cyan); box-shadow: 0 0 0 3px rgba(0, 212, 255, 0.1); }
        .auth-button { width: 100%; background: var(--gradient-primary); color: #000; font-weight: 700; padding: 0.875rem 1.5rem; border: none; border-radius: 12px; cursor: pointer; text-transform: uppercase; transition: all 0.3s ease; }
        .auth-button:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(0, 255, 136, 0.4); }
        .alert { padding: 1rem; border-radius: 12px; margin-bottom: 1.5rem; font-weight: 500; display: flex; align-items: center; gap: 0.75rem; }
        .alert-error { background: rgba(255, 107, 53, 0.1); border: 1px solid rgba(255, 107, 53, 0.3); color: #ff6b35; }
        .alert-success { background: rgba(0, 255, 136, 0.1); border: 1px solid rgba(0, 255, 136, 0.3); color: var(--accent-green); }
        .password-wrapper { position: relative; display: flex; align-items: center; }
        .password-wrapper .form-input { padding-right: 3rem; }
        .toggle-password { position: absolute; right: 1rem; cursor: pointer; color: var(--text-secondary); }
        .cf-turnstile-container { margin-bottom: 1.5rem; display: flex; justify-content: center; }
        
        /* PERBAIKAN: Style untuk strength bar ditambahkan */
        .form-hint { font-size: 0.8rem; color: var(--text-secondary); margin-top: 0.25rem; }
        .password-strength { height: 4px; border-radius: 4px; margin-top: 0.5rem; background: rgba(160, 160, 160, 0.2); }
        .strength-bar { height: 100%; border-radius: 4px; transition: all 0.3s ease; width: 0%; }
    </style>
</head>
<body>
    <div class="tech-bg"></div>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1 class="auth-title">Set New Password</h1>
            </div>
            <div class="auth-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error"><i class="bi bi-exclamation-triangle-fill"></i><span><?php echo htmlspecialchars($error); ?></span></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i><span><?php echo htmlspecialchars($success); ?></span></div>
                    <a href="login.php" class="auth-button" style="text-decoration:none; text-align:center; display:block; margin-top:1.5rem;">Go to Login</a>
                <?php endif; ?>

                <?php if ($show_form): ?>
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'] . '?token=' . urlencode($token)); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        
                        <div class="form-group">
                            <label for="password" class="form-label">New Password</label>
                            <div class="password-wrapper">
                                <input type="password" id="password" name="password" class="form-input" placeholder="Enter new password" required minlength="8">
                                <i class="bi bi-eye-slash toggle-password" id="togglePassword"></i>
                            </div>
                            <div class="password-strength"><div class="strength-bar" id="strength-bar"></div></div>
                            <p class="form-hint">Minimum 8 characters with letters, numbers, and symbols</p>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <div class="password-wrapper">
                                <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="Confirm new password" required>
                                <i class="bi bi-eye-slash toggle-password" id="toggleConfirmPassword"></i>
                            </div>
                        </div>
                        
                        <div class="cf-turnstile-container">
                            <div class="cf-turnstile" data-sitekey="<?php echo htmlspecialchars($turnstileSiteKey); ?>" data-theme="dark"></div>
                        </div>
                        
                        <button type="submit" class="auth-button">Reset Password</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Fungsi untuk toggle password (melihat/menyembunyikan)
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

            // Fungsi untuk password strength bar
            const passwordInput = document.getElementById('password');
            const strengthBar = document.getElementById('strength-bar');
            if (passwordInput && strengthBar) {
                passwordInput.addEventListener('input', function() {
                    const val = this.value;
                    let strength = 0;
                    if (val.length >= 8) strength++;
                    if (val.match(/[a-z]/)) strength++;
                    if (val.match(/[A-Z]/)) strength++;
                    if (val.match(/[0-9]/)) strength++;
                    if (val.match(/[^a-zA-Z0-9]/)) strength++;
                    
                    strengthBar.style.width = ((strength / 5) * 100) + '%';
                    
                    const colors = ['transparent', '#ff6b35', '#ffaa00', '#00d4ff', '#00ff88', '#00ff88'];
                    strengthBar.style.background = colors[strength];
                });
            }
        });
    </script>
</body>
</html>