<?php
session_start();

// **Keamanan Session**
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: https://ohbro.co/');
    exit;
}

// **Session Timeout**
if (!isset($_SESSION['last_activity'])) {
    $_SESSION['last_activity'] = time();
} elseif (time() - $_SESSION['last_activity'] > 1800) { // 30 menit timeout
    session_unset();
    session_destroy();
    header("Location: /login.php");
    exit;
}
$_SESSION['last_activity'] = time();

// **Regenerasi session ID untuk mencegah session hijacking**
if (!isset($_SESSION['regenerated'])) {
    session_regenerate_id(true);
    $_SESSION['regenerated'] = true;
}

// **Cegah indeksasi oleh mesin pencari**
header("X-Robots-Tag: noindex, nofollow", true);

// **Tambahkan header keamanan**
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer-when-downgrade');

include '../config/config.php';

// **Buat token CSRF jika belum ada**
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cloudflare Cache Purge | Admin Panel</title>

    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">

    <link rel="icon" type="image/png" href="https://dochi.co/assets/img/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="https://dochi.co/assets/img/favicon.svg" />
    <link rel="shortcut icon" href="https://dochi.co/assets/img/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="https://dochi.co/assets/img/apple-touch-icon.png" />
    <link rel="manifest" href="https://dochi.co/assets/img/site.webmanifest" />

    <style>
        :root {
            --bg-primary: #0A0A0A;
            --bg-secondary: #101010;
            --bg-card: rgba(20, 20, 20, 0.7);
            --border-color: rgba(255, 255, 255, 0.1);
            --text-primary: #F3F4F6;
            --text-secondary: #9CA3AF;
            --accent-green: #00ff88;
            --accent-cyan: #00d4ff;
            --accent-red: #ff4d4d;
        }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: var(--border-color); border-radius: 3px; }

        body { font-family: 'Inter', sans-serif; background-color: var(--bg-primary); color: var(--text-primary); }
        .main-container { max-width: 1600px; margin-left: auto; margin-right: auto; padding: 1.5rem; }
        .tech-bg { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; background: radial-gradient(circle at 20% 80%, rgba(0, 212, 255, 0.05) 0%, transparent 40%), radial-gradient(circle at 80% 20%, rgba(0, 255, 136, 0.05) 0%, transparent 40%), var(--bg-primary); }

        /* === Control Bar (Header/Nav) === */
        .control-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1.5rem;
            background-color: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            margin-bottom: 1.5rem;
        }
        .control-bar-title { font-size: 1.25rem; font-weight: 600; display: flex; align-items: center; gap: 0.75rem; }
        .control-bar-nav a { color: var(--text-secondary); text-decoration: none; font-weight: 500; padding: 0.5rem 1rem; border-radius: 8px; transition: all 0.3s ease; }
        .control-bar-nav a:hover { background-color: rgba(255, 255, 255, 0.1); color: var(--text-primary); }
        .control-bar-nav a.active { color: var(--accent-green); }

        /* === Dashboard Card (untuk Konten) === */
        .dashboard-card { background-color: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: 16px; padding: 2rem; margin-bottom: 1.5rem; max-width: 700px; margin-left: auto; margin-right:auto; }
        .card-title { font-weight: 600; font-size: 1.25rem; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.75rem; }
        .card-description { color: var(--text-secondary); margin-bottom: 2rem; }
        
        /* === Styling untuk Form Elements (Input, Button) === */
        .form-input {
            background-color: var(--bg-primary);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            padding: 0.75rem 1rem;
            border-radius: 8px;
            transition: border-color 0.3s ease;
            width: 100%;
        }
        .form-input:focus {
            outline: none;
            border-color: var(--accent-cyan);
        }
        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
        }
        .btn-green { background-color: var(--accent-green); color: var(--bg-primary); }
        .btn-green:hover { filter: brightness(1.1); }
        
        /* === Result Messages === */
        .result-message {
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1.5rem;
            font-weight: 500;
            text-align: center;
        }
        .result-success {
            background-color: rgba(0, 255, 136, 0.1);
            border: 1px solid rgba(0, 255, 136, 0.3);
            color: var(--accent-green);
        }
        .result-error {
            background-color: rgba(255, 77, 77, 0.1);
            border: 1px solid rgba(255, 77, 77, 0.3);
            color: var(--accent-red);
        }
        
        @media (max-width: 768px) {
            .control-bar { flex-direction: column; align-items: flex-start; gap: 1rem; }
            .control-bar-nav { display: flex; flex-wrap: wrap; gap: 0.5rem; }
            .control-bar-nav a { padding: 0.4rem 0.8rem; }
        }
    </style>
</head>
<body>
    <div class="tech-bg"></div>
    <div class="main-container">
    
        <header class="control-bar">
            <h1 class="control-bar-title"><i class="fas fa-skull text-green-400"></i>Dochi.co Panel</h1>
            <nav class="control-bar-nav">
                <a href="/admin">Dashboard</a>
                <a href="manage_videos.php">Manage Videos</a>
                <a href="cache_purge.php" class="active">CF Cache Purge</a>
                <a href="seo.php">SEO</a>
                <a href="ads.php">Ads</a>
                <a href="general.php">General</a>
                <a href="../logout.php">
                    <i class="fa-solid fa-right-from-bracket text-red-500"></i> Logout
                </a>
            </nav>
        </header>

        <div class="dashboard-card">
            <div class="text-center">
                <h2 class="card-title justify-center"><i class="bi bi-cloud-haze2-fill text-cyan-400"></i>Cloudflare Cache Purge</h2>
                <p class="card-description">Enter a specific URL to purge its cache from Cloudflare's network. This is useful for forcing an update to a file that has been recently changed.</p>
            </div>
            
            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <div>
                    <label for="url-input" class="sr-only">URL to Purge</label>
                    <input id="url-input" type="text" name="url" placeholder="Enter full URL, e.g., https://dochi.co/uploads/video.mp4" required class="form-input">
                </div>
                <button type="submit" class="btn btn-green">
                    <i class="bi bi-eraser-fill"></i> Purge Cache
                </button>
            </form>

            <?php
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                echo '<div class="mt-6">'; // Container for result message

                // **Validasi CSRF Token dengan hash_equals**
                if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
                    echo '<div class="result-message result-error">CSRF token is not valid.</div>';
                    exit;
                }

                // **Validasi & Sanitasi Input URL**
                $url = filter_var(trim($_POST['url']), FILTER_SANITIZE_URL);
                if (!filter_var($url, FILTER_VALIDATE_URL)) {
                    echo '<div class="result-message result-error">The provided URL is not valid.</div>';
                } else {
                    // **Ambil Variabel Konfigurasi Cloudflare**
                    $zoneId = "4048263a6c0e6822d287ce285ab4a808";
                    $apiKey = "b249638b06aaf48592dae0e55b071ecce6098";
                    $email = "nadiarismanda79@gmail.com";

                    if (!$zoneId || !$apiKey || !$email) {
                        echo '<div class="result-message result-error">Cloudflare configuration is incomplete on the server.</div>';
                    } else {
                        // **Proses Purge Cache Cloudflare**
                        $apiEndpoint = "https://api.cloudflare.com/client/v4/zones/$zoneId/purge_cache";
                        $data = json_encode(['files' => [$url]]);

                        $ch = curl_init();
                        curl_setopt($ch, CURLOPT_URL, $apiEndpoint);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($ch, CURLOPT_POST, true);
                        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
                        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                        curl_setopt($ch, CURLOPT_HTTPHEADER, [
                            "X-Auth-Email: $email",
                            "X-Auth-Key: $apiKey",
                            "Content-Type: application/json"
                        ]);

                        $response = curl_exec($ch);
                        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                        $curlError = curl_error($ch);
                        curl_close($ch);

                        if ($response === false) {
                            echo '<div class="result-message result-error">Failed to contact Cloudflare: ' . htmlspecialchars($curlError) . '</div>';
                        } else {
                            $result = json_decode($response, true);
                            if ($httpCode === 200 && isset($result['success']) && $result['success']) {
                                echo '<div class="result-message result-success">Cache successfully purged for: <br><span class="font-mono text-xs break-all">' . htmlspecialchars($url) . '</span></div>';
                            } else {
                                $errorMsg = $result['errors'][0]['message'] ?? 'An unknown error occurred.';
                                echo '<div class="result-message result-error">Failed to purge cache: ' . htmlspecialchars($errorMsg) . '</div>';
                            }
                        }
                    }
                }
                echo '</div>'; // End container for result message
            }
            ?>
        </div>
    </div>
</body>
</html>