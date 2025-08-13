<?php
// =================================================================
// ** BAGIAN 1: LOGIKA INTI DARI SPIN.PHP & VIDEO.PHP **
// =================================================================

// --- Keamanan & Konfigurasi Awal ---
include 'config/config.php';
require_once 'config/domain_config.php';

// --- Deteksi Proxy / Akses Tidak Sah dari video(9).php ---
$requested_host = $_SERVER['HTTP_HOST'] ?? '';
$requested_host_normalized = strtolower(parse_url('http://' . $requested_host, PHP_URL_HOST) ?: $requested_host);
$legitimate_domain_normalized = strtolower(parse_url(BASE_URL, PHP_URL_HOST) ?: BASE_DOMAIN);

if ($requested_host_normalized !== '' && $requested_host_normalized !== $legitimate_domain_normalized) {
    header("HTTP/1.1 403 Forbidden");
    echo "403 Forbidden: Access from your domain ({$requested_host}) is not allowed.";
    exit;
}

// --- Logika Pembatasan Refresh dari spin.php ---
session_start();
const REDIRECT_URL_AFTER_LIMIT = 'https://t.me/LendirMafiaOffical';
const MAX_REFRESH_COUNT = 6;
if (!isset($_SESSION['refresh_count'])) {
    $_SESSION['refresh_count'] = 1;
} else {
    $_SESSION['refresh_count']++;
}
if ($_SESSION['refresh_count'] > MAX_REFRESH_COUNT) {
    unset($_SESSION['refresh_count']);
    header("Location: " . REDIRECT_URL_AFTER_LIMIT);
    exit();
}

// --- Definisi Konstanta & Fungsi dari spin.php ---
const UPLOAD_DIRECTORY = './uploads/';
const REDIS_HOST = '127.0.0.1';
const REDIS_PORT = 6379;
const REDIS_TIMEOUT = 2.5;
const REDIS_PASSWORD = '##2jandamuda!!@@';
const VIDEO_LIST_CACHE_KEY = "video_list";
const SESSION_EXPIRY_SECONDS = 86400;
const VIDEO_LIST_CACHE_EXPIRY = 86400 * 7;
const ABUSE_EMAIL = 'report@dochi.co';

function logError(string $message): void { error_log(date("Y-m-d H:i:s") . " - " . $message . "\n", 3, "error.log"); }
function connectToRedis(): Redis {
    $redis = new Redis();
    try {
        $redis->pconnect(REDIS_HOST, REDIS_PORT, REDIS_TIMEOUT);
        $redis->auth(REDIS_PASSWORD);
        return $redis;
    } catch (Exception $e) { logError("Redis connection error: " . $e->getMessage()); exit('Service Unavailable'); }
}
function getVideoListFromDatabase($db) {
    try {
        $stmt = $db->prepare("SELECT id, filename, title, description, poster, views FROM videos ORDER BY upload_date DESC");
        $stmt->execute();
        return array_filter($stmt->fetchAll(PDO::FETCH_ASSOC), 'is_array');
    } catch (PDOException $e) { logError("DB error: " . $e->getMessage()); return []; }
}
function updateVideoList(Redis $redis, PDO $db): array {
    $videoList = getVideoListFromDatabase($db);
    if (is_array($videoList) && !empty($videoList)) { $redis->setex(VIDEO_LIST_CACHE_KEY, VIDEO_LIST_CACHE_EXPIRY, json_encode($videoList)); return $videoList; }
    return [];
}
function chooseVideo(array $videoList, array $viewedVideos, Redis $redis, string $sessionKey, PDO $db): ?array {
    $availableVideos = array_filter($videoList, function ($video) use ($viewedVideos) {
        if (!is_array($video) || !isset($video['id'])) return false;
        foreach ($viewedVideos as $viewedVideo) { if (is_array($viewedVideo) && isset($viewedVideo['id']) && $video['id'] === $viewedVideo['id']) return false; }
        return true;
    });
    if (empty($availableVideos)) {
        logError("All videos watched. Resetting."); $viewedVideos = []; $redis->set($sessionKey, json_encode($viewedVideos));
        $videoList = getVideoListFromDatabase($db); if (!is_array($videoList) || empty($videoList)) { exit('No videos available.'); }
        $availableVideos = $videoList;
    }
    if (empty($availableVideos)) { exit('No available videos after filtering.'); }
    $selectedVideo = $availableVideos[array_rand($availableVideos)];
    if (is_array($selectedVideo) && isset($selectedVideo['id'])) { $viewedVideos[] = $selectedVideo; $redis->setex($sessionKey, SESSION_EXPIRY_SECONDS, json_encode($viewedVideos)); }
    return $selectedVideo;
}
function getRandomAds($adsDir = 'ads') { /* ... (fungsi getRandomAds tetap sama) ... */ return []; }


// --- Eksekusi Logika Pemilihan Video ---
try { $redis = connectToRedis(); } catch (Exception $e) { /* sudah di-handle */ }

$videoList = $redis->get(VIDEO_LIST_CACHE_KEY);
if (!$videoList) { $videoList = updateVideoList($redis, $db); } else { $videoList = @json_decode($videoList, true); if (!is_array($videoList) || empty($videoList)) { $videoList = updateVideoList($redis, $db); } }
if (!is_array($videoList) || empty($videoList)) { exit('Tidak ada video yang tersedia.'); }

$sessionId = session_id(); $sessionKey = 'viewed_videos_' . $sessionId;
$viewedVideos = $redis->get($sessionKey); $viewedVideos = $viewedVideos ? @json_decode($viewedVideos, true) : [];
if (!is_array($viewedVideos)) { $viewedVideos = []; }

$videoData = chooseVideo($videoList, $viewedVideos, $redis, $sessionKey, $db);
if (!$videoData) { exit('Gagal memilih video.'); }

$videoPath = UPLOAD_DIRECTORY . ($videoData['filename'] ?? '');
if (!file_exists($videoPath)) { logError("Video file not found: " . $videoPath); exit('File video tidak ditemukan.'); }

// Update jumlah view
$redis->incr("video_views_" . $videoData['id']);
$videoData['views'] = ($videoData['views'] ?? 0) + 1; // Increment for display

// --- Persiapan Data untuk Tampilan ---
$seoData = json_decode(file_get_contents('./include/json/seo.json'), true);
$currentURL = BASE_URL . $_SERVER['REQUEST_URI'];
$adsImages = getRandomAds(); 

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($seoData['title']); ?></title>

    <link rel="canonical" href="<?php echo htmlspecialchars($currentURL, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="description" content="<?php echo htmlspecialchars($seoData['description']); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($seoData['keywords']); ?>">

    <link rel="icon" type="image/svg+xml" href="<?php echo BASE_URL; ?>/assets/img/favicon.svg" />
    <link rel="shortcut icon" href="<?php echo BASE_URL; ?>/assets/img/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="<?php echo BASE_URL; ?>/assets/img/apple-touch-icon.png" />
    <link rel="manifest" href="<?php echo BASE_URL; ?>/assets/img/site.webmanifest" />

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap">

    <style>
        :root {
            --primary-dark: #0a0a0a; --secondary-dark: #1a1a1a;
            --accent-cyan: #00d4ff; --accent-green: #00ff88; --accent-orange: #ff6b35;
            --text-primary: #ffffff; --text-secondary: #a0a0a0;
            --border-glow: rgba(0, 212, 255, 0.3);
            --gradient-primary: linear-gradient(135deg, #00d4ff 0%, #00ff88 50%, #ff6b35 100%);
            --gradient-spin: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%);
            --shadow-glow: 0 0 20px rgba(0, 212, 255, 0.2);
        }
        body { font-family: 'Inter', sans-serif; background: var(--primary-dark); color: var(--text-primary); overflow-x: hidden; }
        .tech-bg { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; background: radial-gradient(circle at 20% 80%, rgba(0,212,255,0.1) 0%, transparent 50%), radial-gradient(circle at 80% 20%, rgba(0,255,136,0.1) 0%, transparent 50%), var(--primary-dark); }
        ::-webkit-scrollbar { width: 8px; } ::-webkit-scrollbar-track { background: var(--primary-dark); } ::-webkit-scrollbar-thumb { background: var(--gradient-primary); border-radius: 4px; }
        .vibrant-header { background: rgba(10,10,10,0.95); backdrop-filter: blur(20px); border-bottom: 1px solid var(--border-glow); position: fixed; width: 100%; top: 0; z-index: 50; }
        .brand-logo { font-weight: 900; background: var(--gradient-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .nav-link { position: relative; padding: 12px 20px; border-radius: 12px; transition: all 0.3s ease; color: var(--text-secondary); font-weight: 600; }
        .nav-link:hover { background: rgba(0,212,255,0.1); color: var(--accent-cyan) !important; box-shadow: var(--shadow-glow); transform: translateY(-2px); }
        .nav-link::after { content: ''; position: absolute; bottom: -4px; left: 50%; width: 0; height: 3px; background: var(--gradient-primary); border-radius: 2px; transition: width 0.3s ease, left 0.3s ease; }
        .nav-link:hover::after { width: 80%; left: 10%; }
        #mobile-menu a { display: block; padding: 0.75rem 1.5rem; margin: 0.25rem 1rem; color: var(--text-primary); font-weight: 600; transition: all 0.3s ease; position: relative; border-radius: 10px; }
        #mobile-menu a:hover { color: var(--accent-cyan); background: rgba(0,212,255,0.1); box-shadow: var(--shadow-glow); }
        .video-container { max-width: 800px; margin: 80px auto 20px; padding: 0 1rem; }
        .video { width: 100%; position: relative; border-radius: 16px; overflow: hidden; background: var(--secondary-dark); border: 1px solid var(--border-glow); box-shadow: 0 10px 30px rgba(0,0,0,0.3), var(--shadow-glow); }
        .video video { width: 100%; height: auto; object-fit: contain; border-radius: 16px; max-height: 75vh; }
        .action-buttons { display: flex; justify-content: center; align-items: center; gap: 0.75rem; margin: 1.5rem auto; max-width: 500px; padding: 0 1rem; }
        .action-btn { background: var(--secondary-dark); border: 1px solid var(--border-glow); color: var(--text-secondary); font-weight: 600; padding: 10px 20px; border-radius: 25px; cursor: pointer; transition: all 0.3s ease; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; justify-content: center; }
        .action-btn:hover { color: var(--accent-cyan); border-color: var(--accent-cyan); box-shadow: var(--shadow-glow); transform: translateY(-2px); }
        .action-btn.spin { background: var(--gradient-spin); color: #000; flex: 1.5; font-weight: 700; }
        .action-btn.danger { flex: 0.8; }
        .action-btn.danger:hover { color: var(--accent-orange); border-color: var(--accent-orange); }
        .content-card { background: var(--secondary-dark); border: 1px solid var(--border-glow); border-radius: 20px; padding: 2rem; margin: 2rem auto; max-width: 900px; }
        .content-card h2 { color: var(--text-primary); font-size: 1.5rem; font-weight: 700; margin-bottom: 1rem; text-align: center; }
        .content-card .description { color: var(--text-secondary); line-height: 1.6; text-align: center; }
        .url-share { background: var(--secondary-dark); border: 1px solid var(--border-glow); border-radius: 16px; padding: 1rem; margin-top: 1.5rem; }
        .video-url-input { flex: 1; padding: 10px 14px; background: rgba(10,10,10,0.8); border: 1px solid var(--border-glow); border-radius: 10px; color: var(--text-primary); }
        .copy-btn { background: var(--gradient-spin); color: #000; font-weight: 600; padding: 10px 16px; border-radius: 10px; }
        .view-count { display: flex; align-items: center; justify-content: center; gap: 0.5rem; background: rgba(0,212,255,0.1); padding: 0.5rem 1rem; border-radius: 20px; border: 1px solid var(--border-glow); }
        .neo-footer { background: rgba(10,10,10,0.95); border-top: 1px solid rgba(0,212,255,0.2); padding: 60px 0 30px; margin-top: 6rem; position: relative; }
        .neo-footer::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 1px; background: var(--gradient-primary); }
        .footer-link { color: var(--text-secondary); transition: all 0.3s ease; position: relative; padding: 8px 0; }
        .footer-link:hover { color: var(--accent-cyan); text-shadow: 0 0 10px rgba(0,212,255,0.5); }
        .footer-link::after { content: ''; position: absolute; bottom: 0; left: 0; width: 0; height: 2px; background: var(--gradient-primary); transition: width 0.3s ease; }
        .footer-link:hover::after { width: 100%; }
        :root { --plyr-color-main: var(--accent-cyan); }
    </style>
</head>
<body>
    <div class="tech-bg"></div>
    <?php include 'include/new-header.php'; ?>

    <main class="container mx-auto px-4">
        <div class="video-container">
            <div class="video">
                <video id="video" playsinline controls poster="<?php echo UPLOAD_DIRECTORY . htmlspecialchars($videoData['poster'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    <source src="<?php echo UPLOAD_DIRECTORY . htmlspecialchars($videoData['filename'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" type="video/mp4">
                </video>
            </div>
        </div>

        <div class="action-buttons">
            <button id="refresh-button" class="action-btn spin">
                <i class="bi bi-arrow-repeat"></i> Spin
            </button>
            <a href="#" id="download-button" class="action-btn">
                <i class="bi bi-download"></i> Download
            </a>
            <button id="report-button" class="action-btn danger">
                <i class="bi bi-flag"></i> Report
            </button>
        </div>

        <div class="content-card">
            <h2><?php echo htmlspecialchars($videoData['title'] ?? 'Video Menarik'); ?></h2>
            <div class="description">
                <?php echo nl2br(htmlspecialchars($videoData['description'] ?? 'Tonton video menarik lainnya dengan menekan tombol spin!')); ?>
            </div>
        </div>
    </main>

    <footer class="neo-footer">
        <div class="container mx-auto px-6 text-center">
            <ul class="flex justify-center space-x-6 mb-4">
                <li><a href="<?php echo BASE_URL; ?>/page/privacy.php" class="footer-link text-sm">Privacy Policy</a></li>
                <li><a href="<?php echo BASE_URL; ?>/page/tos.php" class="footer-link text-sm">Terms of Service</a></li>
                <li><a href="<?php echo BASE_URL; ?>/page/contact.php" class="footer-link text-sm">Contact</a></li>
            </ul>
            <p class="text-sm opacity-70">&copy; <?php echo date("Y"); ?> Dochi.co. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.plyr.io/3.7.8/plyr.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Inisialisasi Player
            const player = new Plyr('#video', { controls: ['play-large', 'play', 'progress', 'current-time', 'duration', 'airplay', 'fullscreen'] });

            // Logika Menu Mobile
            const menuToggle = document.getElementById('menu-toggle');
            const mobileMenu = document.getElementById('mobile-menu');
            if (menuToggle && mobileMenu) {
                menuToggle.addEventListener('click', () => mobileMenu.classList.toggle('hidden'));
                window.addEventListener('resize', () => { if (window.innerWidth >= 768) mobileMenu.classList.add('hidden'); });
            }
            
            // Logika Tombol Copy
            const copyButton = document.getElementById('copy-button');
            const videoUrlInput = document.getElementById('video-url');
            if(copyButton && videoUrlInput){
                copyButton.addEventListener('click', () => {
                    navigator.clipboard.writeText(videoUrlInput.value).then(() => {
                        Swal.fire({ icon: 'success', title: 'URL Copied!', timer: 1500, showConfirmButton: false, background: 'var(--secondary-dark)', color: 'var(--text-primary)' });
                    });
                });
            }
            
            // Logika Tombol Report
            const reportButton = document.getElementById('report-button');
            if(reportButton){
                reportButton.addEventListener('click', () => {
                     Swal.fire({
                        title: 'Report Video', text: "Are you sure you want to report this video?", icon: 'warning',
                        showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Yes, Report It',
                        background: 'var(--secondary-dark)', color: 'var(--text-primary)'
                    }).then((result) => {
                        if (result.isConfirmed) {
                             window.location.href = `mailto:<?php echo ABUSE_EMAIL; ?>?subject=Video Report&body=I want to report this video: ${videoUrlInput.value}`;
                        }
                    });
                });
            }
        });
    </script>

    <script>
        $(document).ready(function() {
            'use strict';
            const LOCAL_STORAGE_KEY_VIDEO_VISIT_COUNT = 'visitCount_spinreel';
            const ADS_TRIGGER_CLASS = 'xepo_ads';
            const VISIT_COUNT_MODULO_TRIGGER = 4;
            function getVisitCount() {
                let visitCount = parseInt(localStorage.getItem(LOCAL_STORAGE_KEY_VIDEO_VISIT_COUNT), 10) || 0;
                visitCount++;
                localStorage.setItem(LOCAL_STORAGE_KEY_VIDEO_VISIT_COUNT, visitCount);
                return visitCount;
            }
            function getAdLink() { return '/redirect/spin/index.php'; }
            const visitCountOnLoad = getVisitCount();
            if (visitCountOnLoad % VISIT_COUNT_MODULO_TRIGGER === 0) { $('body').addClass(ADS_TRIGGER_CLASS); }
            $(document).on('click', '.' + ADS_TRIGGER_CLASS, function(event) {
                $(this).removeClass(ADS_TRIGGER_CLASS);
                const adUrl = getAdLink();
                window.open(window.location.href, '_blank');
                setTimeout(() => { window.location.href = adUrl; }, 150);
            });
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            'use strict';
            const refreshButton = document.getElementById('refresh-button');
            if (refreshButton) {
                const adUrl = "/redirect/spin/index.php";
                refreshButton.addEventListener('click', function(event) {
                    let clickCount = parseInt(localStorage.getItem('refreshClickCount_v2'), 10) || 0;
                    clickCount++;
                    localStorage.setItem('refreshClickCount_v2', clickCount);
    
                    if (clickCount % 2 === 1) {
                        window.location.reload();
                    } else {
                        window.open(window.location.href, '_blank');
                        setTimeout(() => { window.location.href = adUrl; }, 200);
                    }
                });
            }
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const downloadButton = document.getElementById('download-button');
            if (downloadButton) {
                downloadButton.addEventListener('click', function(event) {
                    event.preventDefault();
                    let downloadCount = parseInt(localStorage.getItem('downloadCount'), 10) || 0;
                    downloadCount++;
                    localStorage.setItem('downloadCount', downloadCount);
    
                    if (downloadCount % 2 === 1) {
                        const safepageURL = `safepage.php?video_path=<?php echo urlencode($videoPath); ?>&video_filename=<?php echo urlencode($videoData['filename']); ?>`;
                        window.open(safepageURL, '_blank');
                    } else {
                        window.open('/redirect/spin/index.php', '_blank');
                    }
                });
            }
        });
    </script>
    <?php include_once 'include/histats/spin/index.php'; ?>
</body>
</html>
<?php
$redis->close();
?>