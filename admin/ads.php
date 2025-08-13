<?php
session_start();

// **Keamanan Session**
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: https://dochi.co/');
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

function readAdsJson() {
    $filePath = '../include/json/ad.json';
    if (!file_exists($filePath)) {
        return [];
    }
    $json = file_get_contents($filePath);
    return json_decode($json, true);
}

function writeAdsJson($data) {
    $filePath = '../include/json/ad.json';
    file_put_contents($filePath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

$adsData = readAdsJson();
$update_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $adsData['top_player_ad'] = $_POST['top_player_ad'];
    $adsData['bottom_player_ad'] = $_POST['bottom_player_ad'];
    $adsData['above_footer_player'] = $_POST['ad_slot_5'];
    $adsData['under_welcome_message_home'] = $_POST['ad_slot_3'];
    $adsData['above_footer_home'] = $_POST['ad_slot_4'];

    writeAdsJson($adsData);
    $update_message = "Ad codes have been updated successfully!";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Ads | Admin Panel</title>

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
        }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: var(--border-color); border-radius: 3px; }

        body { font-family: 'Inter', sans-serif; background-color: var(--bg-primary); color: var(--text-primary); }
        .main-container { max-width: 1600px; margin-left: auto; margin-right: auto; padding: 1.5rem; }
        .tech-bg { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; background: radial-gradient(circle at 20% 80%, rgba(0, 212, 255, 0.05) 0%, transparent 40%), radial-gradient(circle at 80% 20%, rgba(0, 255, 136, 0.05) 0%, transparent 40%), var(--bg-primary); }

        /* === Control Bar === */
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

        /* === Dashboard Card === */
        .dashboard-card { background-color: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: 16px; padding: 2rem; }
        .card-title { font-weight: 600; font-size: 1.25rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; }
        
        /* === Form Elements === */
        .form-label {
            display: block;
            color: var(--text-secondary);
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        .form-textarea {
            width: 100%;
            background-color: var(--bg-primary);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            padding: 0.75rem 1rem;
            border-radius: 8px;
            transition: border-color 0.3s ease;
            min-height: 120px;
            font-family: 'Courier New', Courier, monospace;
        }
        .form-textarea:focus {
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
        }
        .btn-green { background-color: var(--accent-green); color: var(--bg-primary); }
        .btn-green:hover { filter: brightness(1.1); }
        .update-message {
            text-align: center;
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: 8px;
            background-color: rgba(0, 255, 136, 0.1);
            border: 1px solid rgba(0, 255, 136, 0.3);
            color: var(--accent-green);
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
                <a href="cache_purge.php">CF Cache Purge</a>
                <a href="seo.php">SEO</a>
                <a href="ads.php" class="active">Ads</a>
                <a href="general.php">General</a>
                <a href="../logout.php">
                    <i class="fa-solid fa-right-from-bracket text-red-500"></i> Logout
                </a>
            </nav>
        </header>

        <div class="dashboard-card">
            <h2 class="card-title"><i class="bi bi-code-square text-cyan-400"></i>Manage Ad Slots</h2>

            <?php if (!empty($update_message)): ?>
                <div class="update-message"><?= $update_message ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="space-y-6">
                        <div>
                            <label for="top_player_ad" class="form-label">Top Player Ad</label>
                            <textarea id="top_player_ad" name="top_player_ad" class="form-textarea" placeholder="Enter ad code here..."><?php echo htmlspecialchars($adsData['top_player_ad'] ?? ''); ?></textarea>
                        </div>
                        <div>
                            <label for="bottom_player_ad" class="form-label">Bottom Player Ad</label>
                            <textarea id="bottom_player_ad" name="bottom_player_ad" class="form-textarea" placeholder="Enter ad code here..."><?php echo htmlspecialchars($adsData['bottom_player_ad'] ?? ''); ?></textarea>
                        </div>
                         <div>
                            <label for="ad_slot_5" class="form-label">Above Footer (Player Page)</label>
                            <textarea id="ad_slot_5" name="ad_slot_5" class="form-textarea" placeholder="Enter ad code here..."><?php echo htmlspecialchars($adsData['above_footer_player'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    <div class="space-y-6">
                        <div>
                            <label for="ad_slot_3" class="form-label">Under Welcome Message (Home Page)</label>
                            <textarea id="ad_slot_3" name="ad_slot_3" class="form-textarea" placeholder="Enter ad code here..."><?php echo htmlspecialchars($adsData['under_welcome_message_home'] ?? ''); ?></textarea>
                        </div>
                        <div>
                            <label for="ad_slot_4" class="form-label">Above Footer (Home Page)</label>
                            <textarea id="ad_slot_4" name="ad_slot_4" class="form-textarea" placeholder="Enter ad code here..."><?php echo htmlspecialchars($adsData['above_footer_home'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="mt-8 text-right">
                    <button type="submit" class="btn btn-green">
                        <i class="bi bi-check-circle-fill"></i> Save Ad Codes
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>