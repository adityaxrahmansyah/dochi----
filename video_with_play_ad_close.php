<?php
include 'config/config.php'; // Pastikan ini mungkin mendefinisikan konstanta untuk Histats
require_once 'config/domain_config.php';

$requested_host = $_SERVER['HTTP_HOST'] ?? '';
$requested_host_normalized = strtolower(parse_url('http://' . $requested_host, PHP_URL_HOST) ?: $requested_host);
$legitimate_domain_normalized = strtolower(parse_url(BASE_URL, PHP_URL_HOST) ?: BASE_DOMAIN);

if ($requested_host_normalized !== '' && $requested_host_normalized !== $legitimate_domain_normalized) {
    // --- Kode lama untuk 403 Forbidden - tetap biarkan ini sebagai fallback
    error_log("Reverse Proxy / Scraping Detected (Host Mismatch)! Requested Host: {$requested_host}, Legitimate Host: {$legitimate_domain_normalized}, REMOTE_ADDR: " . ($_SERVER['REMOTE_ADDR'] ?? 'N/A') . ", XFF: " . ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? 'N/A') . ", CF_IP: " . ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? 'N/A'));

    header("HTTP/1.1 403 Forbidden");
    $current_uri = $_SERVER['REQUEST_URI'] ?? '/';
    echo "<html><head><title>403 Forbidden</title></head><body>";
    echo "<h1>403 Forbidden</h1>";
    echo "<p>This content should only be accessed from our official domain: <a href='" . htmlspecialchars(BASE_URL . $current_uri, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars(BASE_DOMAIN, ENT_QUOTES, 'UTF-8') . "</a>.</p>";
    echo "<p>The domain you are accessing ({$requested_host}) is not authorized to display this content.</p>";
    echo "</body></html>";
    exit;

} else {
    // --- Tambahkan logging ini ketika host TERLIHAT BENAR ---
    // Ini untuk mendeteksi kasus di mana proxy mengirim Host: dochi.co
    $log_message = "Potensi Proxy/Scraping (Host Cocok tapi Aneh?):\n";
    $log_message .= "Requested URL: " . ($_SERVER['REQUEST_URI'] ?? 'N/A') . "\n";
    $log_message .= "HTTP_HOST: " . ($requested_host ?? 'N/A') . "\n";
    $log_message .= "REMOTE_ADDR: " . ($_SERVER['REMOTE_ADDR'] ?? 'N/A') . "\n"; // IP yang konek ke server Anda (biasanya Cloudflare)
    $log_message .= "X-Forwarded-For: " . ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? 'N/A') . "\n"; // IP asli pengguna (mungkin diubah proxy)
    $log_message .= "CF-Connecting-IP: " . ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? 'N/A') . "\n"; // IP asli pengguna (dari Cloudflare)
    $log_message .= "User-Agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'N/A') . "\n"; // User-agent
    // Loop melalui semua header lain untuk mencari yang tidak biasa
    foreach (getallheaders() as $name => $value) {
        // Hindari logging header standar yang sudah dicatat atau tidak relevan
        if (!in_array($name, ['Host', 'X-Forwarded-For', 'X-Real-IP', 'User-Agent', 'Referer', 'Cookie', 'Accept', 'Accept-Encoding', 'Accept-Language', 'Cache-Control', 'Connection', 'Pragma', 'Upgrade-Insecure-Requests', 'If-Modified-Since', 'If-None-Match', 'CF-Connecting-IP', 'CF-Visitor', 'CDN-Loop', 'X-Forwarded-Proto', 'Remote-Addr'])) { // Tambahkan header standar lainnya jika perlu
             $log_message .= "$name: $value\n";
        }
    }
    error_log($log_message);
    // --- Logging Selesai ---

    // Lanjutkan ke kode normal di bawah ini
}

// --- Akhir Kode Deteksi Potensi Proxy ---

$seoData = json_decode(file_get_contents('./include/json/seo.json'), true);

$video_id = isset($videoData['id']) && !empty($videoData['id']) ? htmlspecialchars($videoData['id']) : '';

// Keamanan Header
header("X-Robots-Tag: noindex, nofollow", true);
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: origin');

include 'include/video.php';

// Metadata Video
$title = $videoData['title'] ?? '';
$description = $videoData['description'] ?? '';

// Encode filename untuk URL
$videoFilename = $videoData['filename'] ?? '';
$videoPathEncoded = './uploads/' . rawurlencode($videoFilename);
$videoPath = htmlspecialchars($videoPathEncoded, ENT_QUOTES, 'UTF-8');

// URL Video
$currentURL = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
$selectedVideoFilename = pathinfo($videoFilename, PATHINFO_BASENAME);

// Error Debug
if (!isset($videoData['id']) || empty($videoData['id'])) {
    error_log("❌ Video ID tidak tersedia dalam PHP!");
} else {
    error_log("✅ Video ID dari PHP: " . $videoData['id']);
}

error_log("Video ID yang dikirim ke HTML: " . ($videoData['id'] ?? 'NULL'));

// Email Report
$emailReport = 'ABUSE_EMAIL';

function getRandomAds($adsDir = 'ads') {
    $adsConfig = include 'ads_config.php';

    if (empty($adsConfig) || !is_array($adsConfig)) {
        return [];
    }

    $imageFiles = glob($adsDir . '/*.{jpg,jpeg,png}', GLOB_BRACE);

    if (empty($imageFiles)) {
        return [];
    }

    $ads = [];
    $numUrls = count($adsConfig);
    $numImages = count($imageFiles);
    $numAdsToDisplay = min($numUrls, $numImages); // Jumlah iklan yang akan ditampilkan

    $usedImageIndices = []; // Lacak indeks gambar yang sudah digunakan

    for ($i = 0; $i < $numAdsToDisplay; $i++) {
        $randomIndex = array_rand($imageFiles);

        // Pastikan gambar belum digunakan sebelumnya
        while (in_array($randomIndex, $usedImageIndices)) {
            $randomIndex = array_rand($imageFiles);  // Generate nomor random lagi hingga ketemu yang belum dipakai
        }

        $usedImageIndices[] = $randomIndex;  //catat nomor random yang sudah dipakai

        $ads[] = [
            'image' => htmlspecialchars($imageFiles[$randomIndex]) . '?t=' . time(),
            'url'   => htmlspecialchars($adsConfig[$i % $numUrls])  // Gunakan modulo untuk URL jika jumlah URL < jumlah iklan
        ];
    }

    shuffle($ads);
    return $ads;
}

$adsImages = getRandomAds(); // Get images ads

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($seoData['title']); ?></title>

    <!-- Meta tags dan SEO -->
    <link rel="canonical" href="<?php echo htmlspecialchars($currentURL, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="description" content="<?php echo htmlspecialchars($seoData['description']); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($seoData['keywords']); ?>">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>/assets/img/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>/assets/img/favicon.svg" />
    <link rel="shortcut icon" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>/assets/img/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>/assets/img/apple-touch-icon.png" />
    <link rel="manifest" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>/assets/img/site.webmanifest" />


    <link rel="stylesheet" href="assets/css/head-v2.css?v=1.05">
    <!--<link rel="stylesheet" href="./assets/css/video.css?v=0.001">-->
    
    <!-- External CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" >
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css" >
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" >

    <style>
        /* Modern Tech-Inspired Design matching index-v3.php */
        :root {
            --primary-dark: #0a0a0a;
            --secondary-dark: #1a1a1a;
            --accent-cyan: #00d4ff;
            --accent-green: #00ff88;
            --accent-orange: #ff6b35;
            --text-primary: #ffffff;
            --text-secondary: #a0a0a0;
            --border-glow: rgba(0, 212, 255, 0.3);
            --gradient-primary: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%);
            --gradient-upload-cta: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%);
            --shadow-glow: 0 0 20px rgba(0, 212, 255, 0.2);
            --shadow-intense: 0 0 40px rgba(0, 212, 255, 0.4);
        }

        /* General Styles */
        body {
            font-family: 'Inter', sans-serif;
            background: var(--primary-dark);
            color: var(--text-primary);
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            overflow-x: hidden;
        }

        /* Animated Background */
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

        /* Header & Navigation */
        .vibrant-header {
            background: rgba(10, 10, 10, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.5);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 50;
        }

        .brand-logo {
            font-family: 'Inter', sans-serif;
            font-weight: 900;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 0 30px rgba(0, 212, 255, 0.5);
            transition: all 0.3s ease;
        }

        .brand-logo:hover {
            filter: brightness(1.2);
            transform: scale(1.05);
        }

        /* Mobile Menu Toggle - Hide on Desktop */
        #menu-toggle {
            position: relative;
            z-index: 1001;
            color: #a0a0a0;
            transition: all 0.3s ease;
        }

        #menu-toggle:hover {
            color: #00d4ff;
            transform: scale(1.1);
        }

        /* Hide menu toggle on desktop */
        @media (min-width: 768px) {
            #menu-toggle {
                display: none !important;
            }
        }

        /* Mobile Menu Styles */
        #mobile-menu {
            position: absolute;
            top: 64px;
            left: 0;
            right: 0;
            background: rgba(10, 10, 10, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(0, 212, 255, 0.2);
            z-index: 49;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
            transition: all 0.3s ease-in-out;
            opacity: 0;
            transform: translateY(-10px);
            pointer-events: none;
        }

        #mobile-menu.show {
            opacity: 1;
            transform: translateY(0);
            pointer-events: auto;
        }

        /* Hide mobile menu on desktop */
        @media (min-width: 768px) {
            #mobile-menu {
                display: none !important;
            }
        }

        .nav-link {
            position: relative;
            padding: 12px 20px;
            border-radius: 12px;
            transition: all 0.3s ease;
            color: var(--text-secondary);
            font-weight: 600;
        }

        .nav-link:hover {
            background: rgba(0, 212, 255, 0.1);
            color: var(--accent-cyan) !important;
            box-shadow: var(--shadow-glow);
            transform: translateY(-2px);
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -4px;
            left: 50%;
            width: 0;
            height: 3px;
            background: var(--gradient-primary);
            border-radius: 2px;
            transition: width 0.3s ease, left 0.3s ease;
        }

        .nav-link:hover::after {
            width: 80%;
            left: 10%;
        }

        /* Video Container - More Responsive */
        .video-container {
            max-width: 800px;
            margin: 80px auto 20px;
            padding: 0 1rem;
        }

        .video {
            width: 100%;
            height: auto;
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            background: var(--secondary-dark);
            border: 1px solid rgba(0, 212, 255, 0.2);
            box-shadow: 
                0 10px 30px rgba(0, 0, 0, 0.3),
                var(--shadow-glow);
        }

        .video video {
            width: 100%;
            height: auto;
            object-fit: contain;
            border-radius: 16px;
            max-height: 75vh;

        }

         Portrait video handling 
        .video.portrait {
            max-width: 400px;
            margin: 0 auto;
        }

        .video.portrait video {
            aspect-ratio: 9/16;
            max-height: 80vh;
        }

        /* Enhanced Fullscreen Video Styles - FINAL REVISION */
        /*.plyr--fullscreen .plyr__video-wrapper video {*/
        /*    width: 100% !important;*/
        /*    height: 100% !important;*/
        /*    object-fit: cover !important;*/
        /*    max-height: none !important; */
        /*}*/


        /* Action Buttons Container */
        .action-buttons {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.75rem;
            margin: 1.5rem auto;
            max-width: 500px;
            padding: 0 1rem;
        }

        .action-btn {
            background: var(--gradient-primary);
            color: #000;
            font-weight: 600;
            padding: 10px 20px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
            flex: 1;
            justify-content: center;
            min-height: 44px;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 212, 255, 0.3);
        }

        .action-btn.secondary {
            background: var(--gradient-upload-cta);
        }

        .action-btn.danger {
            background: linear-gradient(135deg, #ff6b35 0%, #ff4757 50%, #ff3742 100%);
            color: #fff;
            flex: 0.8;
        }

        .action-btn.danger:hover {
            box-shadow: 0 6px 20px rgba(255, 107, 53, 0.3);
        }

        /* URL Share Container */
        .url-share {
            background: var(--secondary-dark);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 16px;
            padding: 1rem;
            margin: 1.5rem auto;
            max-width: 600px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .url-input-group {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .video-url-input {
            flex: 1;
            padding: 10px 14px;
            background: rgba(10, 10, 10, 0.8);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 10px;
            color: var(--text-primary);
            font-family: 'Inter', sans-serif;
            font-size: 0.85rem;
        }

        .video-url-input:focus {
            outline: none;
            border-color: var(--accent-cyan);
            box-shadow: 0 0 0 2px rgba(0, 212, 255, 0.1);
        }

        .copy-btn {
            background: var(--gradient-primary);
            color: #000;
            font-weight: 600;
            padding: 10px 16px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.85rem;
            min-width: 80px;
        }

        .copy-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 212, 255, 0.3);
        }

        /* Content Cards */
        .content-card {
            background: var(--secondary-dark);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 20px;
            padding: 2rem;
            margin: 2rem auto;
            max-width: 900px;
            box-shadow: 
                0 15px 50px rgba(0, 0, 0, 0.4),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            position: relative;
        }

        .content-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--gradient-primary);
            opacity: 0.03;
            z-index: -1;
            border-radius: 20px;
        }

        .content-card h2 {
            color: var(--text-primary);
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-align: center;
        }

        .content-card .description {
            color: var(--text-secondary);
            line-height: 1.6;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .content-card .description a {
            color: var(--accent-cyan);
            text-decoration: none;
            border-bottom: 1px solid rgba(0, 212, 255, 0.3);
            transition: all 0.3s ease;
        }

        .content-card .description a:hover {
            color: var(--accent-green);
            border-bottom-color: var(--accent-green);
        }

        /* Social Share */
        .social-share {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 1.5rem;
            margin: 2rem 0;
        }

        .social-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 3rem;
            height: 3rem;
            border-radius: 50%;
            background: rgba(0, 212, 255, 0.1);
            border: 1px solid rgba(0, 212, 255, 0.3);
            color: var(--accent-cyan);
            font-size: 1.2rem;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .social-link:hover {
            background: rgba(0, 212, 255, 0.2);
            transform: translateY(-2px);
            box-shadow: var(--shadow-glow);
        }

        .social-link.facebook { color: #1877f2; border-color: rgba(24, 119, 242, 0.3); }
        .social-link.whatsapp { color: #25d366; border-color: rgba(37, 211, 102, 0.3); }
        .social-link.telegram { color: #0088cc; border-color: rgba(0, 136, 204, 0.3); }
        .social-link.twitter { color: #1da1f2; border-color: rgba(29, 161, 242, 0.3); }

        /* Related Videos */
        .related-videos {
            background: var(--secondary-dark);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 20px;
            padding: 2rem;
            margin: 2rem auto;
            max-width: 900px;
            box-shadow: 
                0 15px 50px rgba(0, 0, 0, 0.4),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
        }

        .related-videos h3 {
            color: var(--text-primary);
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            text-align: center;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .video-card {
            background: rgba(10, 10, 10, 0.8);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s ease;
            position: relative;
        }

        .video-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-glow);
            border-color: rgba(0, 212, 255, 0.4);
        }

        .video-card img {
            width: 100%;
            height: auto;
            display: block;
            transition: transform 0.3s ease;
        }

        .video-card:hover img {
            transform: scale(1.05);
        }

        .video-card a:active img {
            transform: scale(0.98);
        }

        .video-card a:focus {
            outline: 2px solid var(--accent-cyan);
            outline-offset: 2px;
        }

        /* Stats */
        .video-stats {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 1rem;
            margin: 1.5rem 0;
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .view-count {
            display: flex;
            align-items: center; /* Ini untuk perataan vertikal */
            justify-content: center; /* Tambahkan baris ini untuk perataan horizontal */
            gap: 0.5rem;
            background: rgba(0, 212, 255, 0.1);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            border: 1px solid rgba(0, 212, 255, 0.2);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .video-container {
                margin: 70px 0.5rem 15px;
                padding: 0;
            }

            .video {
                border-radius: 12px;
            }

            /* Override for portrait videos on mobile */
            /*.video.portrait {*/
            /*    max-width: 300px;*/
            /*    margin: 0 auto;*/
            /*}*/

            /*.video.portrait video {*/
            /*    aspect-ratio: 9/16;*/
            /*    max-height: 60vh;*/
            /*    width: 100%;*/
            /*    object-fit: contain;*/
            /*}*/

            .action-buttons {
                flex-direction: column;
                gap: 0.5rem;
                margin: 1rem auto;
                padding: 0 1rem;
            }

            .action-btn {
                flex: none;
                width: 100%;
                padding: 12px 20px;
                font-size: 0.9rem;
                border-radius: 12px;
            }

            .action-btn.danger {
                flex: none;
                width: 100%;
            }

            .url-share {
                margin: 1rem;
                padding: 0.75rem;
                border-radius: 12px;
            }

            .url-input-group {
                flex-direction: column;
                gap: 0.5rem;
                margin-bottom: 0.75rem;
            }

            .video-url-input {
                border-radius: 12px;
                font-size: 0.9rem;
                padding: 12px 16px;
                width: 100%;
                box-sizing: border-box;
                min-height: 44px;
            }

            .copy-btn {
                border-radius: 12px;
                padding: 12px 20px;
                font-size: 0.9rem;
                width: 100%;
                min-height: 44px;
            }

            .content-card {
                margin: 1rem;
                padding: 1rem;
                border-radius: 12px;
            }

            .content-card h2 {
                font-size: 1.25rem;
            }

            .related-videos {
                margin: 1rem;
                padding: 1rem;
                border-radius: 12px;
            }

            .social-share {
                gap: 0.75rem;
                margin: 1.5rem 0;
            }

            .social-link {
                width: 2.5rem;
                height: 2.5rem;
                font-size: 1rem;
            }

            .video-grid {
                grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
                gap: 0.75rem;
            }

            .view-count {
                padding: 0.4rem 0.8rem;
                font-size: 0.8rem;
            }
        }

        @media (max-width: 480px) {
            .video-container {
                margin: 70px 0.25rem 10px;
            }

            .video {
                border-radius: 10px;
            }

            .action-buttons {
                gap: 0.4rem;
                margin: 0.75rem auto;
                padding: 0 0.5rem;
            }

            .action-btn {
                padding: 10px 16px;
                font-size: 0.8rem;
                min-height: 40px;
            }

            .url-share {
                margin: 0.75rem 0.5rem;
                padding: 0.5rem;
            }

            .content-card {
                margin: 0.75rem 0.5rem;
                padding: 0.75rem;
            }

            .related-videos {
                margin: 0.75rem 0.5rem;
                padding: 0.75rem;
            }

            .video-grid {
                grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
                gap: 0.5rem;
            }
        }
        
        /* Footer */
        .neo-footer {
            background: rgba(10, 10, 10, 0.95);
            border-top: 1px solid rgba(0, 212, 255, 0.2);
            padding: 60px 0 30px;
            margin-top: 120px;
            position: relative;
        }

        .neo-footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: var(--gradient-primary);
        }

        .footer-link {
            color: var(--text-secondary);
            transition: all 0.3s ease;
            position: relative;
            padding: 8px 0;
        }

        .footer-link:hover {
            color: var(--accent-cyan);
            text-shadow: 0 0 10px rgba(0, 212, 255, 0.5);
        }

        .footer-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--gradient-primary);
            transition: width 0.3s ease;
        }

        .footer-link:hover::after {
            width: 100%;
        }

        /* Login Button Styles */
        .login-btn {
            background: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%);
            color: #000 !important;
            padding: 8px 20px;
            border-radius: 25px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            border: none;
            position: relative;
            overflow: hidden;
            text-decoration: none;
        }

        .login-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .login-btn:hover::before {
            left: 100%;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 255, 136, 0.4);
            color: #000 !important;
        }

        /* Mobile login button */
        .login-btn-mobile {
            background: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%);
            color: #000 !important;
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .login-btn-mobile:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(0, 255, 136, 0.3);
            color: #000 !important;
        }

        /* Proxy Block Message */
        #proxy-block-message {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--primary-dark);
            color: var(--text-primary);
            z-index: 10000;
            display: flex;
            justify-content: center;
            align-items: center;
            text-align: center;
            font-family: 'Inter', sans-serif;
            padding: 20px;
            box-sizing: border-box;
            opacity: 1;
            transition: opacity 0.5s ease-in-out;
        }

        #proxy-block-message a {
            color: var(--accent-cyan);
            text-decoration: underline;
        }
    </style>
    
    <script>
    const officialDomain = "<?php echo htmlspecialchars(BASE_DOMAIN, ENT_QUOTES, 'UTF-8'); ?>";
    const officialBaseUrl = "<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>";
    const currentRequestUri = "<?php echo htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/', ENT_QUOTES, 'UTF-8'); ?>";
    const _0x46a86b=_0x599e;function _0x36f8(){const _0x2339e3=[':\x20#555;\x22>🔗','\x20hanya\x20dit','alin\x20URL:\x20','ri\x20untuk\x20p','\x20\x20\x20\x20\x20\x20\x20<sp','owser\x0a\x20\x20\x20\x20','548BOBjhb','ght:\x20600;\x20','5513615OUYpzE','n\x20dan\x20akse','-align:\x20ce','name\x20misma',',0,0,0.05)','ent','catch','round-colo','PoyfI','in\x20yang\x20ti','location','ax-width:\x20','s-serif;\x20m','lay:\x20block','=\x22display:','URL\x20berhas','ari/Chrome','zNBvw',')\x22\x20style=\x22','-color:\x20#0','Proxy\x20dete','add','engalaman\x20','roxy\x20detec','p>\x0a\x20\x20\x20\x20\x20\x20\x20','\x20\x20\x20\x20\x20</but','getElement','nter;\x22>\x0a\x20\x20','\x20<strong>h','dah\x20disali','r-radius:\x20','-->\x0a\x20\x20\x20\x20\x20\x20','380uldrhp','XtkBw','136JcQxBu','\x20asli\x20(Saf','Tombol\x20Buk','923936PevGEN','background','\x20tautan:</','\x20\x20\x20<br>\x0a\x20\x20',':\x2012px;\x20pa','Error\x20in\x20p','top:\x206px;\x20','L\x20asli\x20yan','border-rad','then','\x20\x20\x20\x20\x20\x20</bu','inter;\x20tra','TkvEP','x;\x20padding','or:\x20white;','\x20\x20\x20📋\x20Salin','ById','\x20ke\x20clipbo',')\x20dan\x20temp','button\x20onc','ampilkan\x20d','mall\x20style','\x20\x20</p>\x20\x0a\x20\x20','\x20\x20\x20<div>\x0a\x20','\x20\x20<p>Silah','seharusnya','r#Intent;s',';\x20font-wei','appendChil','an\x20id=\x22sto','a\x20Browser\x20',';\x20font-fam','nt-size:\x201','proxy-bloc','dPXSd','userAgent','s\x20mengguna','il\x20disalin','5791986Qxwjau','hite;\x20bord','owser()\x22\x20s','tch:','e\x20UI\x27,\x20san','visible','>\x0a\x20\x20\x20\x20\x20\x20\x20\x20','dding:\x2010p','a\x20mengakse','color:\x20#22','i\x20domain\x20r','100%;\x20text','21159FQHBoX','writeText','test','\x20\x20\x20\x20<p\x20sty','small>\x0a\x20\x20\x20','com.androi','font-size:','i\x20Dicuri!\x20','one;\x20borde','el\x20URL\x20yan','ard!','ine-block;',';\x22>\x0a\x20\x20\x20\x20\x20\x20','innerHTML','ton>\x0a\x20\x20\x20\x20\x20','rQXGL','error','x;\x20font-si','le=\x22backgr','NYVrR','XPkzE','\x20baik\x20👍</p','EINOB','\x20\x20\x20\x20</div>','\x20block;\x20fo','er:\x20none;\x20','g\x20dicuri\x20d','\x20ease;\x22>\x0a\x20','\x20dari\x20doma','g\x20sudah\x20di','Silakan\x20bu','\x20URL\x0a\x20\x20\x20\x20\x20','intent://o','404313uQxPaL','s\x20konten\x20y','hostname','yang\x20lebih','margin-top','lNsxf','</p>\x0a\x20\x20\x20\x20\x20','\x20atau\x20Safa','kan\x20copy\x20u','ound:\x20#f9f','createElem','cheme=http','nsition:\x20b','d.chrome;e','r:\x201px\x20sol','apat\x20diaks','ylNJn','ius:\x208px;\x20','KXgEq','\x0a\x20\x20\x20\x20\x20\x20\x20\x20','div','ang\x20dicuri','href','ily:\x20\x27Sego','\x20\x20\x20\x20\x20<h1>⚠️','onload','tyle=\x22disp','color\x200.3s','2;\x20margin-','id\x20#d0d5dd','\x20\x20\x20\x20\x20<br>\x0a','PIfwU','4px;\x20backg','QIkNr','QAyRe','\x20\x20\x20\x20\x20\x20\x20\x20\x20\x20','style','tion\x20scrip','JbiZZ','n\x20onclick=','0b894;\x20col','\x22triggerBr','classList','\x20<br>\x0a\x20\x20\x20\x20','vevXr','cursor:\x20po','len-url\x22\x20s','splay:\x20inl','StolenUrl(','in-top:\x208p','ddxcq','\x0a\x20\x20\x20\x20\x20\x20\x20\x20\x20',':\x2016px;\x20di','g></p>\x0a\x20\x20\x20','k-message','tton>\x0a\x20\x20\x20\x20','\x20Konten\x20In','none','dak\x20sah:</','warn','onten\x20ini\x20','ka\x20browser','\x20box-shado','salin.','innerText','\x20\x20\x20\x20\x20<!--\x20','\x20border:\x20n','x\x2020px;\x20fo','ttps://','cted!\x20Host','w:\x200\x204px\x201','adius:\x2012p','kan\x20Chrome','8px;\x20curso','ougvr','es\x20melalui',':\x2010px\x2018p','esmi\x20kami:','\x20\x20\x20\x20\x20\x20\x20\x20\x20<','\x20\x20\x20\x20\x20\x20\x20\x20🌐\x20','</strong>.','stolen-url','\x20\x20\x20\x20\x20\x20\x20\x20<s','lick=\x22copy','ackground-','\x20⛔️\x20</stron','⛔️\x20','tyle=\x22marg','\x20\x20\x20\x20<br>\x0a\x20','\x20Konten/UR','\x20\x20\x20\x20<butto','\x20\x20\x20\x20\x20\x20<p>K','display','12178ksEiHD','\x20</span>\x0a\x20','9fc;\x20borde','p><strong>','clipboard','body','r:\x20pointer','ze:\x2014px;\x20',';\x20color:\x20w',';\x20border-r','\x20\x20\x20\x20<p>And','s;package=','pen-browse','0px\x20rgba(0','PUbVN','r:\x20#0077ff','456831Jheqjv','4px;\x20color','rl\x20yang\x20su','\x2015px;\x22>\x0a\x20','\x20\x20\x20dochi.c','⚠️</h1>\x0a\x20\x20\x20','Gagal\x20meny','Buka\x20di\x20Br'];_0x36f8=function(){return _0x2339e3;};return _0x36f8();}(function(_0x3f697f,_0x566034){const _0x2ddab5=_0x599e,_0x5a919b=_0x3f697f();while(!![]){try{const _0x4eda69=-parseInt(_0x2ddab5(0xf7))/(0x184c+-0x2326+0xadb)+-parseInt(_0x2ddab5(0xb2))/(-0x8*0x203+-0x2514*-0x1+-0x14fa)+-parseInt(_0x2ddab5(0x129))/(-0x95*0xa+-0x52f*-0x3+-0x4*0x26e)*(parseInt(_0x2ddab5(0xd0))/(0x5bc*0x2+-0x177a+-0x3*-0x402))+-parseInt(_0x2ddab5(0xd2))/(-0xc6a+0xe75+-0x206)+parseInt(_0x2ddab5(0x11d))/(-0x101c+-0x5ef*0x5+0x2dcd)+-parseInt(_0x2ddab5(0x14a))/(-0x13d8+-0x7*-0x49d+0x636*-0x2)*(-parseInt(_0x2ddab5(0xf4))/(-0x1e84+-0xd2d+0x2bb9))+parseInt(_0x2ddab5(0xc2))/(-0x22db+-0x16b7+0x399b)*(parseInt(_0x2ddab5(0xf2))/(0x1*0x1ae5+-0x8fa*0x3+-0x13*-0x1));if(_0x4eda69===_0x566034)break;else _0x5a919b['push'](_0x5a919b['shift']());}catch(_0x18a094){_0x5a919b['push'](_0x5a919b['shift']());}}}(_0x36f8,-0x32f*0x247+0x112178+0x3809c));function displayProxyBlockMessage(){const _0x599e87=_0x599e,_0x451991={'ddxcq':_0x599e87(0x8e),'dPXSd':_0x599e87(0x118)+_0x599e87(0x8b),'lNsxf':_0x599e87(0x15e),'QIkNr':function(_0x2e0d6e,_0x1626de){return _0x2e0d6e+_0x1626de;},'JbiZZ':_0x599e87(0x122)};document[_0x599e87(0xb7)][_0x599e87(0x79)][_0x599e87(0xb1)]=_0x451991[_0x599e87(0x87)];let _0x22bb33=document[_0x599e87(0xec)+_0x599e87(0x107)](_0x451991[_0x599e87(0x119)]);!_0x22bb33&&(_0x22bb33=document[_0x599e87(0x154)+_0x599e87(0xd7)](_0x451991[_0x599e87(0x14f)]),_0x22bb33['id']=_0x451991[_0x599e87(0x119)],document[_0x599e87(0xb7)][_0x599e87(0x113)+'d'](_0x22bb33),document[_0x599e87(0xb7)][_0x599e87(0x79)][_0x599e87(0xb1)]='');const _0x52dbfc=window[_0x599e87(0xdc)][_0x599e87(0x160)],_0x1688f9=_0x451991[_0x599e87(0x16b)](officialBaseUrl,currentRequestUri);_0x22bb33[_0x599e87(0x136)]=_0x599e87(0x88)+_0x599e87(0x10e)+_0x599e87(0x78)+_0x599e87(0x162)+_0x599e87(0x8d)+_0x599e87(0x130)+_0x599e87(0xc7)+_0x599e87(0x78)+_0x599e87(0xfa)+_0x599e87(0x78)+_0x599e87(0xbc)+_0x599e87(0x125)+_0x599e87(0x14b)+_0x599e87(0x15f)+_0x599e87(0x145)+_0x599e87(0xdb)+_0x599e87(0x8f)+_0x599e87(0xea)+_0x599e87(0xa3)+_0x599e87(0xb5)+_0x599e87(0xab)+window[_0x599e87(0xdc)][_0x599e87(0x14c)]+(_0x599e87(0xaa)+_0x599e87(0x8a)+_0x599e87(0x78)+_0x599e87(0xfa)+_0x599e87(0x78)+_0x599e87(0x12c)+_0x599e87(0x13b)+_0x599e87(0x153)+_0x599e87(0xb4)+_0x599e87(0x158)+_0x599e87(0x167)+_0x599e87(0xbb)+_0x599e87(0x9c)+_0x599e87(0x104)+_0x599e87(0x89)+_0x599e87(0x84)+_0x599e87(0x134)+_0x599e87(0x93)+_0x599e87(0x9b)+_0x599e87(0xbf)+_0x599e87(0xd6)+_0x599e87(0x116)+_0x599e87(0x161)+_0x599e87(0x121)+_0x599e87(0xde)+_0x599e87(0xdd)+_0x599e87(0x128)+_0x599e87(0xd4)+_0x599e87(0xed)+_0x599e87(0x78)+_0x599e87(0xa7)+_0x599e87(0x10c)+_0x599e87(0xe0)+_0x599e87(0x141)+_0x599e87(0x117)+_0x599e87(0xc3)+_0x599e87(0xca)+_0x599e87(0xae)+_0x599e87(0xfe)+_0x599e87(0x143)+_0x599e87(0x159)+_0x599e87(0xa0)+_0x599e87(0xf9)+_0x599e87(0x12d)+_0x599e87(0x78)+_0x599e87(0xce)+_0x599e87(0x114)+_0x599e87(0x83)+_0x599e87(0x164)+_0x599e87(0xdf)+_0x599e87(0x112)+_0x599e87(0xd1)+_0x599e87(0x126)+_0x599e87(0x166)+_0x599e87(0xfd)+_0x599e87(0x12f)+_0x599e87(0xc5)+_0x599e87(0x78)+_0x599e87(0x78)+_0x599e87(0xc6)+'o')+currentRequestUri+(_0x599e87(0x88)+_0x599e87(0x78)+_0x599e87(0xb3)+_0x599e87(0x78)+_0x599e87(0xa3)+_0x599e87(0x10a)+_0x599e87(0xa8)+_0x599e87(0x85)+_0x599e87(0xe4)+_0x599e87(0x14e)+_0x599e87(0xfb)+_0x599e87(0x124)+_0x599e87(0x98)+_0x599e87(0x117)+_0x599e87(0x16a)+_0x599e87(0xd9)+_0x599e87(0xc1)+_0x599e87(0xba)+_0x599e87(0x11e)+_0x599e87(0x142)+_0x599e87(0xff)+_0x599e87(0x15b)+_0x599e87(0x82)+_0x599e87(0x102)+_0x599e87(0x156)+_0x599e87(0xa9)+_0x599e87(0x165)+_0x599e87(0x144)+_0x599e87(0x78)+_0x599e87(0x78)+_0x599e87(0x106)+_0x599e87(0x148)+_0x599e87(0x78)+_0x599e87(0xeb)+_0x599e87(0x137)+_0x599e87(0x78)+_0x599e87(0x96)+_0x599e87(0xf6)+_0x599e87(0x115)+_0x599e87(0xf1)+_0x599e87(0x78)+_0x599e87(0xaf)+_0x599e87(0x7c)+_0x599e87(0x7e)+_0x599e87(0x11f)+_0x599e87(0xac)+_0x599e87(0x86)+_0x599e87(0x104)+_0x599e87(0xa1)+_0x599e87(0x13a)+_0x599e87(0xb9)+_0x599e87(0xf8)+_0x599e87(0xe5)+_0x599e87(0x7d)+_0x599e87(0x105)+_0x599e87(0x97)+_0x599e87(0x131)+_0x599e87(0xf0)+_0x599e87(0x9e)+_0x599e87(0xb8)+_0x599e87(0x135)+_0x599e87(0x78)+_0x599e87(0xa4)+_0x599e87(0xc9)+_0x599e87(0xcf)+_0x599e87(0x78)+_0x599e87(0x101)+_0x599e87(0x8c)+_0x599e87(0x78)+_0x599e87(0x10d)+_0x599e87(0x78)+_0x599e87(0xad)+_0x599e87(0x78)+_0x599e87(0x168)+_0x599e87(0x78)+_0x599e87(0xb0)+_0x599e87(0x91)+_0x599e87(0x110)+_0x599e87(0xcb)+_0x599e87(0x10b)+_0x599e87(0x127)+_0x599e87(0xa2)+_0x599e87(0xee)+_0x599e87(0x99))+officialDomain+(_0x599e87(0xa5)+_0x599e87(0x150)+_0x599e87(0x78)+_0x599e87(0x80)+_0x599e87(0x78)+_0x599e87(0x10f)+_0x599e87(0x152)+_0x599e87(0xc4)+_0x599e87(0xef)+_0x599e87(0xd3)+_0x599e87(0x11b)+_0x599e87(0x9d)+_0x599e87(0x151)+_0x599e87(0xcd)+_0x599e87(0xe8)+_0x599e87(0x14d)+_0x599e87(0x13e)+_0x599e87(0x123)+_0x599e87(0x140)+_0x599e87(0x15d)),_0x22bb33[_0x599e87(0x7f)][_0x599e87(0xe7)](_0x451991[_0x599e87(0x7b)]);}window[_0x46a86b(0x163)]=function(){const _0x3c2bbd=_0x46a86b,_0x307d10={'ylNJn':function(_0x1b601f,_0x51fc23){return _0x1b601f!==_0x51fc23;},'PUbVN':_0x3c2bbd(0xe6)+_0x3c2bbd(0x9a)+_0x3c2bbd(0xd5)+_0x3c2bbd(0x120),'XtkBw':function(_0xa8fd00){return _0xa8fd00();},'EINOB':_0x3c2bbd(0x118)+_0x3c2bbd(0x8b),'rQXGL':_0x3c2bbd(0x8e),'QAyRe':_0x3c2bbd(0xfc)+_0x3c2bbd(0xe9)+_0x3c2bbd(0x7a)+'t:'};try{if(_0x307d10[_0x3c2bbd(0x15a)](window[_0x3c2bbd(0xdc)][_0x3c2bbd(0x14c)],officialDomain))console[_0x3c2bbd(0x90)](_0x307d10[_0x3c2bbd(0xc0)],window[_0x3c2bbd(0xdc)][_0x3c2bbd(0x14c)],'vs',officialDomain),_0x307d10[_0x3c2bbd(0xf3)](displayProxyBlockMessage);else{const _0x21a582=document[_0x3c2bbd(0xec)+_0x3c2bbd(0x107)](_0x307d10[_0x3c2bbd(0x13f)]);_0x21a582&&(_0x21a582[_0x3c2bbd(0x79)][_0x3c2bbd(0xb1)]=_0x307d10[_0x3c2bbd(0x138)]);}}catch(_0x318c2b){console[_0x3c2bbd(0x139)](_0x307d10[_0x3c2bbd(0x16c)],_0x318c2b);const _0x313c09=document[_0x3c2bbd(0xec)+_0x3c2bbd(0x107)](_0x307d10[_0x3c2bbd(0x13f)]);_0x313c09&&(_0x313c09[_0x3c2bbd(0x79)][_0x3c2bbd(0xb1)]=_0x307d10[_0x3c2bbd(0x138)]);}};function _0x599e(_0x62fb69,_0x412059){const _0x444966=_0x36f8();return _0x599e=function(_0x4697f1,_0x53d8ef){_0x4697f1=_0x4697f1-(0x10b5*0x1+0x1f4a+-0x2f87);let _0x375683=_0x444966[_0x4697f1];return _0x375683;},_0x599e(_0x62fb69,_0x412059);}function copyStolenUrl(){const _0x13a78b=_0x46a86b,_0x23ad24={'PoyfI':function(_0x168bab,_0x4d557e){return _0x168bab(_0x4d557e);},'NYVrR':_0x13a78b(0xe1)+_0x13a78b(0x11c)+_0x13a78b(0x108)+_0x13a78b(0x133),'ougvr':function(_0x207de6,_0x1b1de6){return _0x207de6(_0x1b1de6);},'KXgEq':function(_0x53b28f,_0x469acb){return _0x53b28f+_0x469acb;},'vevXr':_0x13a78b(0xc8)+_0x13a78b(0xcc),'zNBvw':_0x13a78b(0xa6)},_0x4659f0=document[_0x13a78b(0xec)+_0x13a78b(0x107)](_0x23ad24[_0x13a78b(0xe3)])[_0x13a78b(0x95)];navigator[_0x13a78b(0xb6)][_0x13a78b(0x12a)](_0x4659f0)[_0x13a78b(0x100)](()=>{const _0x14f3a1=_0x13a78b;_0x23ad24[_0x14f3a1(0xda)](alert,_0x23ad24[_0x14f3a1(0x13c)]);})[_0x13a78b(0xd8)](_0x247fc8=>{const _0x2d137d=_0x13a78b;_0x23ad24[_0x2d137d(0x9f)](alert,_0x23ad24[_0x2d137d(0x15c)](_0x23ad24[_0x2d137d(0x81)],_0x247fc8));});}function triggerBrowser(){const _0x47f03f=_0x46a86b,_0x1e015b={'TkvEP':_0x47f03f(0x149)+_0x47f03f(0xbe)+_0x47f03f(0x111)+_0x47f03f(0x155)+_0x47f03f(0xbd)+_0x47f03f(0x12e)+_0x47f03f(0x157)+'nd','PIfwU':function(_0x31809d,_0x23be48){return _0x31809d(_0x23be48);},'XPkzE':_0x47f03f(0x147)+_0x47f03f(0x92)+_0x47f03f(0xf5)+_0x47f03f(0xe2)+_0x47f03f(0x109)+_0x47f03f(0x132)+_0x47f03f(0x146)+_0x47f03f(0x94)};/android/i[_0x47f03f(0x12b)](navigator[_0x47f03f(0x11a)])?window[_0x47f03f(0xdc)]=_0x1e015b[_0x47f03f(0x103)]:_0x1e015b[_0x47f03f(0x169)](alert,_0x1e015b[_0x47f03f(0x13d)]);}
    </script>
    
    <?php
    // --------- SISIPKAN KODE GOOGLE ANALYTICS DARI FILE LAIN DI SINI --------
    // Gunakan require_once jika file tersebut wajib ada dan Anda hanya ingin menyisipkannya sekali
    // Gunakan include_once jika file tersebut tidak wajib ada atau bisa di-include berkali-kali (meski untuk GA cukup sekali)
    include_once 'include/analytics_tracking.php';
    // ------------------------------------------------------------------------
    ?>
    
</head>

<body>
    <!-- Animated Tech Background -->
    <div class="tech-bg"></div>

    <!-- Header -->
    <?php include 'include/new-header.php'; ?>

    <!-- Main Content -->
    <main class="container mx-auto px-4">
        
        <!-- Video Container -->
        <div class="video-container">
            <div class="video">
                
                <div style="position: relative; width: 100%; max-width: 640px; margin: 0 auto;">
                
                    <video id="video" style="aspect-ratio: auto;"
                                        data-video-id="<?php echo htmlspecialchars($videoData['id'], ENT_QUOTES, 'UTF-8'); ?>" controls
                                        poster="/uploads/<?php echo htmlspecialchars($videoData['poster'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                        <source src="<?php echo htmlspecialchars($videoPath, ENT_QUOTES, 'UTF-8'); ?>" type="video/mp4">
                                        Your browser does not support the video tag.
                                    </video>
                
                 
                  </div>

            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="action-buttons">
            <a href="/" id="upload-button" class="action-btn">
                <i class="bi bi-cloud-upload"></i>
                Upload
            </a>
            <a href="#" id="download-button" class="action-btn secondary">
                <i class="bi bi-download"></i>
                Download
            </a>
            <button id="report-button" class="action-btn danger">
                <i class="bi bi-flag"></i>
                Report
            </button>
        </div>
        
        <!-- Video Information Card -->
        <div class="content-card">
            <?php if (!empty($title)): ?>
                <h2><?= htmlspecialchars($title); ?></h2>
            <?php endif; ?>

            <?php if (!empty($description)): ?>
                <div class="description">
                    <?php
                        $allowedDomains = ['facebook.com', 'x.com', 'twitter.com', 't.me', 't.co', 'telegram.me', 'whatsapp.com', 'bit.ly', 'tinyurl.com', 'rebrand.ly', 'pidey.link', 'pidey.click'];

                        // Decode URL-encoded description
                        $decodedDescription = urldecode($description);

                        $formattedDescription = nl2br(
                            preg_replace_callback(
                                '/\b((https?:\/\/)?([\w.-]+\.[\w.-]+)\/[^\s]+)/i',
                                function ($matches) use ($allowedDomains) {
                                    $url = htmlspecialchars($matches[0], ENT_QUOTES, 'UTF-8');  
                                    $domain = $matches[3]; 
                                    $isAllowed = false;

                                    foreach ($allowedDomains as $allowed) {
                                        if (stripos($domain, $allowed) !== false) {
                                            $isAllowed = true;
                                            break;
                                        }
                                    }

                                    if ($isAllowed) {
                                        if (!preg_match('/^https?:\/\//', $url)) {
                                            $url = 'https://' . $url;  
                                        }
                                        return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="nofollow noopener noreferrer">' . htmlspecialchars($matches[0], ENT_QUOTES, 'UTF-8') . '</a>';  
                                    } else {
                                        return htmlspecialchars($matches[0], ENT_QUOTES, 'UTF-8'); 
                                    }
                                },
                                
                                $decodedDescription 
                            )
                        );

                        echo $formattedDescription;
                    ?>
                </div>
            <?php endif; ?>
            
            <!-- Social Share -->
            <div class="social-share">
                <a href="#" id="share-facebook" target="_blank" rel="noopener noreferrer" class="social-link facebook">
                    <i class="bi bi-facebook"></i>
                </a>
                <a href="#" id="share-whatsapp" target="_blank" rel="noopener noreferrer" class="social-link whatsapp">
                    <i class="bi bi-whatsapp"></i>
                </a>
                <a href="#" id="share-telegram" target="_blank" rel="noopener noreferrer" class="social-link telegram">
                    <i class="bi bi-telegram"></i>
                </a>
                <a href="#" id="share-twitter" target="_blank" rel="noopener noreferrer" class="social-link twitter">
                    <i class="bi bi-twitter"></i>
                </a>
            </div>

            <!-- Video Stats -->
            <!--<div class="video-stats">-->
            <!--    <button id="report-button" class="video-btn danger">-->
            <!--        <i class="bi bi-flag"></i>-->
            <!--        Report-->
            <!--    </button>-->
            <!--    <div class="view-count">-->
            <!--        <i class="bi bi-eye"></i>-->
            <!--        <span id="view-count"><?php echo number_format($videoData['views'] ?? 0); ?> </span>-->
            <!--    </div>-->
            <!--</div>-->
            
            <!-- URL Share Container -->
            <div class="url-share">
                <div class="url-input-group">
                    <input id="video-url" type="text" readonly value="<?= htmlspecialchars($currentURL); ?>"
                        class="video-url-input" placeholder="Video URL">
                    <button id="copy-button" class="copy-btn">
                        <i class="bi bi-clipboard"></i>
                        Copy
                    </button>
                </div>
                
                <!-- View Count -->
                <div class="view-count">
                    <i class="bi bi-bar-chart-fill"></i>
                    <span id="view-count"><?php echo number_format($videoData['views'] ?? 0); ?> Views</span>
                </div>
            </div>
        </div>

        <!-- Related Videos -->
        <?php if (!empty($adsImages)): ?>
        <div class="related-videos">
            <h3><i class="bi bi-collection-play mr-2"></i>Related Videos</h3>
            <div class="video-grid">
                <?php foreach ($adsImages as $ad): ?>
                    <div class="video-card">
                        <a href="<?php echo htmlspecialchars($ad['url']); ?>" target="_blank" rel="noopener noreferrer">
                            <img src="<?php echo htmlspecialchars($ad['image']); ?>" 
                                 alt="Video thumbnail" 
                                 loading="lazy">
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </main>
    
    <!-- Simplified Footer -->
    <footer class="neo-footer">
        <div class="container mx-auto px-6 text-center">
            <ul class="flex justify-center space-x-6 mb-4">
                <li><a href="#" class="footer-link text-sm">Privacy Policy</a></li>
                <li><a href="#" class="footer-link text-sm">Terms of Service</a></li>
                <li><a href="#" class="footer-link text-sm">Contact</a></li>
            </ul>

                <p class="text-sm opacity-70">&copy; 2024<?php echo date("Y") != 2024 ? '-' . date("Y") : ''; ?> Dochi.co. All rights reserved.</p>

        </div>
    </footer>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.plyr.io/3.7.8/plyr.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script> const email = <?php echo json_encode($emailReport); ?>; </script>
<script>

    document.addEventListener('DOMContentLoaded', function() {
        const menuToggle = document.getElementById('menu-toggle');
        const mobileMenu = document.getElementById('mobile-menu');
        let isMenuOpen = false;

        function toggleMenu(show) {
            isMenuOpen = show;
            mobileMenu.classList.toggle('hidden', !show);
            mobileMenu.classList.toggle('show', show);

            if (show) {
                menuToggle.classList.add('text-purple-600');
                menuToggle.querySelector('svg').classList.add('rotate-90');
            } else {
                menuToggle.classList.remove('text-purple-600');
                menuToggle.querySelector('svg').classList.remove('rotate-90');
            }
        }

        menuToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleMenu(!isMenuOpen);
        });

        document.addEventListener('click', (e) => {
            if (isMenuOpen && !menuToggle.contains(e.target) && !mobileMenu.contains(e.target)) {
                toggleMenu(false);
            }
        });

        let resizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                if (window.innerWidth >= 768 && isMenuOpen) {
                    toggleMenu(false);
                }
            }, 250);
        });

        mobileMenu.addEventListener('click', (e) => {
            e.stopPropagation();
        });
    });
    
</script>
    
<script>
document.addEventListener('DOMContentLoaded', () => {
    const videoElement = document.getElementById('video');
    if (!videoElement) {
        return;
    }

    const player = new Plyr(videoElement, {
        controls: ['play-large', 'play', 'progress', 'current-time', 'duration', 'airplay', 'fullscreen']
    });

    // --- LOGIKA UTAMA FULSCREEN ---
    player.on('enterfullscreen', () => {
        // 1. Cek orientasi video SECARA LANGSUNG di sini untuk menghindari masalah timing
        const isPortrait = videoElement.videoHeight > videoElement.videoWidth;

        // 2. Atur gaya object-fit berdasarkan orientasi
        if (isPortrait) {
            videoElement.style.setProperty('object-fit', 'contain', 'important');
        } else {
            videoElement.style.setProperty('object-fit', 'cover', 'important');
        }
        
        // 3. Hapus batasan tinggi
        videoElement.style.setProperty('max-height', 'none', 'important');

        // 4. Coba kunci orientasi HANYA untuk video lanskap di mobile
        const isMobile = /Mobi|Android/i.test(navigator.userAgent);
        if (isMobile && !isPortrait) {
            screen.orientation?.lock?.('landscape').catch(err => {
                console.warn("Tidak dapat mengunci orientasi layar.", err);
            });
        }
    });

    // --- LOGIKA KELUAR FULSCREEN ---
    player.on('exitfullscreen', () => {
        // Hapus style inline agar kembali diatur oleh CSS
        videoElement.style.removeProperty('object-fit');
        videoElement.style.removeProperty('max-height');

        // Selalu buka kunci orientasi saat keluar
        screen.orientation?.unlock?.();
    });

    // --- LOGIKA DOUBLE TAP (SANGAT SEDERHANA) ---
    const playerContainer = player.elements.container;
    let lastTapTime = 0;
    if (playerContainer) {
        playerContainer.addEventListener('touchend', (e) => {
            const currentTime = new Date().getTime();
            if (currentTime - lastTapTime < 300) {
                e.preventDefault();
                player.fullscreen.toggle(); // Hanya toggle, biarkan event 'enter/exit' yang bekerja
            }
            lastTapTime = currentTime;
        });
    }
});
</script>

<script>
    const copyButton = document.getElementById('copy-button');
    const reportButton = document.getElementById('report-button');
    const videoUrlInput = document.getElementById('video-url');

    if (copyButton && videoUrlInput) {
        copyButton.addEventListener('click', function() {
            navigator.clipboard.writeText(videoUrlInput.value)
                .then(() => {
                    Swal.fire({
                        icon: 'success',
                        title: 'URL Copied!',
                        text: 'Video URL has been copied to clipboard.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                })
                .catch(err => console.error('Failed to copy text: ', err));
        });
    }

    if (reportButton) {
        reportButton.addEventListener('click', function() {
            Swal.fire({
                title: 'Report Video',
                html: `<p>Are you sure you want to report this video?</p>
                       <div style="background-color: #fff3cd; color: #856404; padding: 10px; border: 1px solid #ffeeba; border-radius: 5px; font-size: 12px; margin-top: 10px;">
                           <strong>Note:</strong> Please do not use the website's built-in browser to access this page. For the best experience, use Chrome or a similar browser, as some functions may not work properly with the built-in browser.
                       </div>
                       <div style="background-color: #f8f9fa; color: #6c757d; padding: 10px; border: 1px solid #dee2e6; border-radius: 5px; font-size: 12px; margin-top: 10px;">
                           You can also send an email to <a href="mailto:<?php echo htmlspecialchars(ABUSE_EMAIL, ENT_QUOTES, 'UTF-8'); ?>" style="color: #007bff; text-decoration: none;"><?php echo htmlspecialchars(ABUSE_EMAIL, ENT_QUOTES, 'UTF-8'); ?></a>. We usually take action within 24 hours.
                       </div>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, Report It'
            }).then((result) => {
                if (result.isConfirmed) {
                    const videoUrl = encodeURIComponent(window.location.href);
                    window.location.href = `<?php echo BASE_URL; ?>/page/report.php?video=${videoUrl}`;
                }
            });
        });
    }
</script>
    
<script>
      document.addEventListener('DOMContentLoaded', () => {
        const currentUrl = encodeURIComponent(window.location.href);
        const descriptionMeta = document.querySelector('meta[name="description"]');
        const description = descriptionMeta?.getAttribute("content") || document.title;
    
        const fb = document.getElementById("share-facebook");
        const wa = document.getElementById("share-whatsapp");
        const tg = document.getElementById("share-telegram");
        const tw = document.getElementById("share-twitter");
    
        if (fb) {
          fb.href = `https://www.facebook.com/sharer/sharer.php?u=${currentUrl}`;
        }
    
        if (wa) {
          wa.href = `https://api.whatsapp.com/send?text=${currentUrl}`;
        }
    
        if (tg) {
          tg.href = `https://telegram.me/share/url?url=${currentUrl}&text=${description}`;
        }
    
        if (tw) {
          tw.href = `https://twitter.com/intent/tweet?url=${currentUrl}&text=${description}`;
        }
      });
</script>


<script>
    document.addEventListener('DOMContentLoaded', function() {
        const downloadButton = document.getElementById('download-button');
        const videoPath = "<?php echo htmlspecialchars($videoPath, ENT_QUOTES, 'UTF-8'); ?>";
        const videoFilename = "<?php echo htmlspecialchars($selectedVideoFilename, ENT_QUOTES, 'UTF-8'); ?>";
    
        downloadButton.addEventListener('click', function(event) {
            event.preventDefault(); 
    
            const safepageURL = `safepage.php?video_path=${encodeURIComponent(videoPath)}&video_filename=${encodeURIComponent(videoFilename)}`;
    
            window.open(safepageURL, '_blank');
        });
    });
</script>

<script>
    function getVisitCount() {
        let visitCountValue = localStorage.getItem('visitCount_video');
        let visitCount = parseInt(visitCountValue, 10);

        if (isNaN(visitCount)) {
            visitCount = 0;
        }

        visitCount++;

        localStorage.setItem('visitCount_video', visitCount);

        return visitCount;
    }

    function getAdLink(currentVisitCount) {
        const links = [{
            url: 'https://gangconditionssidewalk.com/w9e5qjt13j?key=fc14a8c4ef34025aa10e8792db17908d'
        }];

        const defaultFallbackUrl = 'https://gangconditionssidewalk.com/w9e5qjt13j?key=fc14a8c4ef34025aa10e8792db17908d';
        const secondaryFallbackUrl = 'https://t.co/Hgq6LeJMIg';

        if (links.length === 0) {
            return defaultFallbackUrl;
        }

        const index = Math.floor(((currentVisitCount - 1) / 3) % links.length);
        const selectedLink = links[index]?.url;

        if (!selectedLink) {
            return secondaryFallbackUrl;
        }

        return selectedLink;
    }

    $(document).ready(function () {
        const visitCount = getVisitCount();

        if (visitCount % 3 === 0) {
            $('body').addClass('xepo_ads');
        }

        $(document).on('click', '.xepo_ads', function (event) {
            $(this).removeClass('xepo_ads');

            const adUrl = getAdLink(visitCount);
            const adWindow = window.open(adUrl, '_blank');

            if (!adWindow || adWindow.closed || typeof adWindow.closed === 'undefined') {

            } else {

            }
        });
    });
</script>

<?php
    // --------- SISIPKAN KODE GOOGLE ANALYTICS DARI FILE LAIN DI SINI --------
    // Gunakan require_once jika file tersebut wajib ada dan Anda hanya ingin menyisipkannya sekali
    // Gunakan include_once jika file tersebut tidak wajib ada atau bisa di-include berkali-kali (meski untuk GA cukup sekali)
    include_once 'include/histats/video/index.php';
    // ------------------------------------------------------------------------
?>

</body>
</html>

<script>
  const video = document.getElementById('video-player');
  const adOverlay = document.getElementById('ad-overlay');
  const closeAdBtn = document.getElementById('close-ad');

  if (video && adOverlay && closeAdBtn) {
    let adShown = false;

    function pauseAndShowAd() {
      if (adShown) return;
      video.pause();
      adOverlay.style.display = 'flex';
      adShown = true;
    }

    function closeAdAndPlay() {
      adOverlay.style.display = 'none';
      window.open("https://gangconditionssidewalk.com/xm1g9khtie?key=8a274e4a30af62532a3ded6b65d6c198", "_blank");
      video.play();
    }

    video.addEventListener('play', pauseAndShowAd, { once: true });
    closeAdBtn.addEventListener('click', closeAdAndPlay);
  }
</script>
