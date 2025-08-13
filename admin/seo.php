<?php
session_start();

// **Keamanan Session**
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: https://pidey.co/');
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

// **Tentukan lokasi file JSON**
$jsonFile = '../include/json/seo.json';

// **Baca data SEO dari file JSON (dengan validasi keberadaan file)**
$seoData = [];
if (file_exists($jsonFile)) {
    $jsonContent = file_get_contents($jsonFile);
    $decodedData = json_decode($jsonContent, true);
    if (is_array($decodedData)) {
        $seoData = $decodedData;
    }
}

// **Inisialisasi variabel dengan data SEO**
$title = htmlspecialchars($seoData['title'] ?? '');
$description = htmlspecialchars($seoData['description'] ?? '');
$keywords = htmlspecialchars($seoData['keywords'] ?? '');
$og_title = htmlspecialchars($seoData['og_title'] ?? '');
$og_description = htmlspecialchars($seoData['og_description'] ?? '');
$og_url = htmlspecialchars($seoData['og_url'] ?? '');
$og_image = htmlspecialchars($seoData['og_image'] ?? '');
$favicon = htmlspecialchars($seoData['favicon'] ?? '');

$update_message = '';

// **Proses penyimpanan data SEO jika ada form submission**
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_seo'])) {
    $newData = [
        "title" => $_POST['website_name'] ?? '',
        "description" => $_POST['meta_description'] ?? '',
        "keywords" => $_POST['keywords'] ?? '',
        "og_title" => $_POST['og_title'] ?? '',
        "og_description" => $_POST['og_description'] ?? '',
        "og_url" => $_POST['ogurl'] ?? '',
        "og_image" => $_POST['ogimage'] ?? '',
        "favicon" => $_POST['ogico'] ?? ''
    ];

    // Simpan ke dalam file JSON
    if (file_put_contents($jsonFile, json_encode($newData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))) {
        // Berhasil, perbarui variabel untuk ditampilkan di form
        $title = htmlspecialchars($newData['title']);
        $description = htmlspecialchars($newData['description']);
        $keywords = htmlspecialchars($newData['keywords']);
        $og_title = htmlspecialchars($newData['og_title']);
        $og_description = htmlspecialchars($newData['og_description']);
        $og_url = htmlspecialchars($newData['og_url']);
        $og_image = htmlspecialchars($newData['og_image']);
        $favicon = htmlspecialchars($newData['favicon']);
        
        $update_message = "SEO settings have been updated successfully!";
    } else {
        $update_message = "Error: Failed to write to the configuration file.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SEO Management | Admin Panel</title>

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
        .form-input, .form-textarea {
            width: 100%;
            background-color: var(--bg-primary);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            padding: 0.75rem 1rem;
            border-radius: 8px;
            transition: border-color 0.3s ease;
        }
        .form-input:focus, .form-textarea:focus {
            outline: none;
            border-color: var(--accent-cyan);
        }
        .form-textarea { min-height: 80px; }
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
                <a href="seo.php" class="active">SEO</a>
                <a href="ads.php">Ads</a>
                <a href="general.php">General</a>
                <a href="../logout.php">
                    <i class="fa-solid fa-right-from-bracket text-red-500"></i> Logout
                </a>
            </nav>
        </header>

        <div class="dashboard-card">
            <h2 class="card-title"><i class="bi bi-sliders text-cyan-400"></i>SEO Settings</h2>
            
            <?php if (!empty($update_message)): ?>
                <div class="update-message"><?= $update_message ?></div>
            <?php endif; ?>

            <form id="seo-form" action="seo.php" method="post">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-6">
                        <div>
                            <label for="website_name" class="form-label">Website Title</label>
                            <input type="text" id="website_name" name="website_name" class="form-input" value="<?= $title ?>" required>
                        </div>
                        <div>
                            <label for="meta_description" class="form-label">Meta Description</label>
                            <textarea id="meta_description" name="meta_description" class="form-textarea" rows="4" required><?= $description ?></textarea>
                        </div>
                        <div>
                            <label for="keywords" class="form-label">Keywords</label>
                            <input type="text" id="keywords" name="keywords" class="form-input" value="<?= $keywords ?>" placeholder="e.g., video, sharing, upload" required>
                        </div>
                         <div>
                            <label for="ogico" class="form-label">Favicon URL</label>
                            <input type="url" id="ogico" name="ogico" class="form-input" value="<?= $favicon ?>" placeholder="https://example.com/favicon.png">
                        </div>
                    </div>
                    <div class="space-y-6">
                        <div>
                            <label for="og_title" class="form-label">Open Graph Title</label>
                            <input type="text" id="og_title" name="og_title" class="form-input" value="<?= $og_title ?>">
                        </div>
                        <div>
                            <label for="og_description" class="form-label">Open Graph Description</label>
                            <textarea id="og_description" name="og_description" class="form-textarea" rows="4"><?= $og_description ?></textarea>
                        </div>
                        <div>
                            <label for="ogurl" class="form-label">Open Graph URL</label>
                            <input type="url" id="ogurl" name="ogurl" class="form-input" value="<?= $og_url ?>" placeholder="https://example.com">
                        </div>
                        <div>
                            <label for="ogimage" class="form-label">Open Graph Image URL</label>
                            <input type="url" id="ogimage" name="ogimage" class="form-input" value="<?= $og_image ?>" placeholder="https://example.com/image.jpg">
                        </div>
                    </div>
                </div>
                <div class="mt-8 text-right">
                    <input type="hidden" name="save_seo" value="1">
                    <button type="submit" class="btn btn-green">
                        <i class="bi bi-check-circle-fill"></i> Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>