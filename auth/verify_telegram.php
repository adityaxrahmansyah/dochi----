<?php
session_start();
include '../config/config.php';
$seoData = json_decode(file_get_contents('../include/json/seo.json'), true);

if (!isset($_GET['email'])) {
    header('Location: /');
    exit;
}

$email = filter_var($_GET['email'], FILTER_VALIDATE_EMAIL);
if (!$email) {
    echo "Invalid email address.";
    exit;
}

$stmt = $db->prepare("SELECT username, verification_token FROM users WHERE email = :email");
$stmt->execute([':email' => $email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "User not found.";
    exit;
}

$username = htmlspecialchars($user['username']);
$unique_code = htmlspecialchars($user['verification_token']);
$telegram_bot_username = 'dochyverifybot';

$message_to_bot = "username={$username} code={$unique_code}";
$telegram_link = "https://t.me/{$telegram_bot_username}?start=" . urlencode($message_to_bot);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Telegram Verification - <?php echo htmlspecialchars($seoData['title']); ?></title>

    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary-dark: #0a0a0a;
            --secondary-dark: #1a1a1a;
            --accent-cyan: #00d4ff;
            --accent-green: #00ff88;
            --accent-orange: #ff6b35;
            --text-primary: #ffffff;
            --text-secondary: #a0a0a0;
            --border-glow: rgba(0, 212, 255, 0.3);
            --gradient-primary: linear-gradient(135deg, #1bcc71 0%, #00ff88 50%, #058f41 100%);
            --gradient-telegram: linear-gradient(135deg, #0088cc 0%, #00d4ff 50%, #33f98f 100%);
            --shadow-glow: 0 0 20px rgba(0, 212, 255, 0.2);
            --shadow-intense: 0 0 40px rgba(0, 212, 255, 0.4);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--primary-dark);
            color: var(--text-primary);
            overflow-x: hidden;
        }

        .tech-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            background:
                radial-gradient(circle at 20% 80%, rgba(0, 212, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(0, 255, 136, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(255, 107, 53, 0.1) 0%, transparent 50%),
                var(--primary-dark);
        }

        .verify-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .verify-card {
            background: var(--secondary-dark);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 20px;
            box-shadow:
                0 15px 50px rgba(0, 0, 0, 0.4),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            overflow: hidden;
            width: 100%;
            max-width: 600px;
            position: relative;
        }

        .verify-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--gradient-primary);
            opacity: 0.05;
            z-index: -1;
        }

        .verify-header {
            background: var(--gradient-primary);
            padding: 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .verify-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            animation: shimmer 3s infinite;
        }

        @keyframes shimmer {
            0% {
                left: -100%;
            }

            100% {
                left: 100%;
            }
        }

        .verify-title {
            font-size: 1.75rem;
            font-weight: 900;
            color: #000;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .verify-subtitle {
            color: rgba(0, 0, 0, 0.7);
            font-size: 0.9rem;
            font-weight: 500;
        }

        .verify-body {
            padding: 2rem;
        }

        .telegram-icon {
            font-size: 4rem;
            background: var(--gradient-telegram);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-align: center;
            margin-bottom: 1.5rem;
            filter: drop-shadow(0 0 20px rgba(0, 212, 255, 0.5));
        }

        .step-container {
            margin-bottom: 2rem;
        }

        .step-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: rgba(10, 10, 10, 0.5);
            border-radius: 12px;
            border: 1px solid rgba(0, 212, 255, 0.1);
            transition: all 0.3s ease;
        }

        .step-item:hover {
            border-color: rgba(0, 212, 255, 0.3);
            background: rgba(10, 10, 10, 0.7);
        }

        .step-number {
            background: var(--gradient-primary);
            color: #000;
            width: 2rem;
            height: 2rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.9rem;
            flex-shrink: 0;
        }

        .step-content {
            flex: 1;
        }

        .step-title {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .step-description {
            color: var(--text-secondary);
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .code-container {
            background: rgba(10, 10, 10, 0.8);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 12px;
            padding: 1rem;
            margin: 1.5rem 0;
            position: relative;
            overflow: hidden;
        }

        .code-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--gradient-primary);
            opacity: 0.05;
            z-index: -1;
        }

        .code-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
        }

        .code-label {
            color: var(--text-secondary);
            font-size: 0.85rem;
            font-weight: 600;
        }

        .copy-button {
            background: var(--gradient-primary);
            color: #000;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .copy-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.3);
        }

        .code-text {
            font-family: 'Courier New', monospace;
            color: var(--accent-cyan);
            font-size: 0.9rem;
            word-break: break-all;
            background: rgba(0, 212, 255, 0.1);
            padding: 0.75rem;
            border-radius: 8px;
            border: 1px solid rgba(0, 212, 255, 0.2);
        }

        .telegram-button {
            width: 100%;
            background: var(--gradient-telegram);
            color: #000;
            font-weight: 700;
            font-size: 1rem;
            padding: 1rem 1.5rem;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
        }

        .telegram-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .telegram-button:hover::before {
            left: 100%;
        }

        .telegram-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 136, 204, 0.4);
        }

        .info-box {
            background: rgba(0, 255, 136, 0.1);
            border: 1px solid rgba(0, 255, 136, 0.3);
            border-radius: 12px;
            padding: 1rem;
            margin: 1.5rem 0;
        }

        .info-box-title {
            color: var(--accent-green);
            font-weight: 600;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-box-content {
            color: var(--text-secondary);
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .back-link {
            position: absolute;
            top: 2rem;
            left: 2rem;
            color: var(--text-secondary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
            z-index: 10;
        }

        .back-link:hover {
            color: var(--accent-cyan);
            transform: translateX(-3px);
        }

        .login-link {
            text-align: center;
            margin-top: 1.5rem;
        }

        .login-link a {
            color: var(--accent-cyan);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .login-link a:hover {
            color: var(--accent-green);
            text-shadow: 0 0 10px rgba(0, 255, 136, 0.5);
        }

        .swal2-popup {
            background: var(--secondary-dark) !important;
            color: var(--text-primary) !important;
            border: 1px solid rgba(0, 212, 255, 0.3) !important;
            box-shadow: var(--shadow-intense) !important;
        }

        .swal2-title {
            color: var(--text-primary) !important;
        }

        .swal2-styled.swal2-confirm {
            background: var(--gradient-primary) !important;
            color: #000 !important;
            border: none !important;
            font-weight: 600 !important;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .verify-container {
                /* PERBAIKAN: Memberi ruang di atas kartu agar link tidak tertimpa */
                padding: 4rem 1rem 1rem 1rem;
                align-items: flex-start;
                /* Ubah agar kartu mulai dari atas padding */
            }

            .verify-body {
                padding: 1.5rem;
            }

            .back-link {
                /* PERBAIKAN: Menyesuaikan posisi link agar lebih pas */
                top: 1.5rem;
                left: 1rem;
            }

            .step-item {
                flex-direction: column;
                text-align: center;
            }

            .step-number {
                align-self: center;
            }
        }
    </style>
</head>

<body>
    <!-- Animated Tech Background -->
    <div class="tech-bg"></div>

    <!-- Back to Home Link -->
    <a href="../" class="back-link">
        <i class="bi bi-arrow-left"></i>
        Back to Home
    </a>

    <div class="verify-container">
        <div class="verify-card">
            <div class="verify-header">
                <h1 class="verify-title">Telegram Verification</h1>
                <p class="verify-subtitle">Complete your account setup by verifying with our Telegram bot</p>
            </div>

            <div class="verify-body">
                <!-- Telegram Icon -->
                <div class="telegram-icon">
                    <i class="bi bi-telegram"></i>
                </div>

                <!-- Steps -->
                <div class="step-container">
                    <div class="step-item">
                        <div class="step-number">1</div>
                        <div class="step-content">
                            <div class="step-title">Copy Your Verification Code</div>
                            <div class="step-description">Copy the message below to send to our Telegram bot</div>
                        </div>
                    </div>

                    <div class="step-item">
                        <div class="step-number">2</div>
                        <div class="step-content">
                            <div class="step-title">Open Telegram Bot</div>
                            <div class="step-description">Click the button below to start a chat with our verification bot</div>
                        </div>
                    </div>

                    <div class="step-item">
                        <div class="step-number">3</div>
                        <div class="step-content">
                            <div class="step-title">Send the Message</div>
                            <div class="step-description">Paste and send the verification code to complete your registration</div>
                        </div>
                    </div>
                </div>

                <!-- Verification Code -->
                <div class="code-container">
                    <div class="code-header">
                        <span class="code-label">Verification Message</span>
                        <button onclick="copyToClipboard()" class="copy-button">
                            <i class="bi bi-clipboard"></i> Copy
                        </button>
                    </div>
                    <div class="code-text" id="botMessage">
                        <?php echo htmlspecialchars($message_to_bot); ?>
                    </div>
                </div>

                <!-- Telegram Button -->
                <a href="<?php echo htmlspecialchars($telegram_link); ?>" target="_blank" class="telegram-button">
                    <i class="bi bi-telegram"></i>
                    Open Telegram Bot
                </a>

                <!-- Info Box -->
                <div class="info-box">
                    <div class="info-box-title">
                        <i class="bi bi-info-circle"></i>
                        Important Information
                    </div>
                    <div class="info-box-content">
                        • If you haven't used the bot before, type <strong>/start</strong> first<br>
                        • Make sure to send the exact message shown above<br>
                        • Verification is usually instant once the message is sent<br>
                        • Keep this page open until verification is complete
                    </div>
                </div>

                <!-- Login Link -->
                <div class="login-link">
                    <p style="color: var(--text-secondary); margin: 0;">
                        Already verified?
                        <a href="login.php">Sign In to Your Account</a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function copyToClipboard() {
            const text = document.getElementById('botMessage').innerText;
            navigator.clipboard.writeText(text).then(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'Copied!',
                    text: 'Verification message copied to clipboard.',
                    timer: 2000,
                    showConfirmButton: false,
                    customClass: {
                        popup: 'swal2-popup'
                    }
                });
            }).catch(err => {
                Swal.fire({
                    icon: 'error',
                    title: 'Copy Failed',
                    text: 'Please manually copy the verification message.',
                    customClass: {
                        popup: 'swal2-popup'
                    }
                });
                console.error(err);
            });
        }

        // Auto-refresh page every 30 seconds to check verification status
        let refreshInterval = setInterval(() => {
            // You can implement a check here to see if user is verified
            // For now, we'll just show a reminder
            console.log('Checking verification status...');
        }, 30000);

        // Clear interval when page is unloaded
        window.addEventListener('beforeunload', () => {
            clearInterval(refreshInterval);
        });
    </script>
</body>

</html>