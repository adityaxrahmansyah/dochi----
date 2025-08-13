<?php

declare(strict_types=1);
// ---------- TITLE RANDOM ----------
function getRandomTitle(string $file = __DIR__ . '/assets/title/indo.txt'): string
{
    if (!is_file($file)) { return ''; }
    $titles = array_filter(array_map('trim', file($file)), 'strlen');
    return $titles ? $titles[array_rand($titles)] : '';
}
/*
 * Bot Redirect – FINAL Draft (single-file)
 * ---------------------------------------
 * Redis pconnect, DNS forward/verify, UA scan
 * Daftar domain legitimate bots 2024-2025 ✔
 */

const RSS_REDIRECT_URL = 'https://news.google.com/rss?hl=id&gl=ID&ceid=ID:id';
const CACHE_TTL    = 3600;
const STRICT_MODE  = true;

// ============ CONFIG REDIS ============
const REDIS_HOST = '127.0.0.1';
const REDIS_PORT = 6379;
const REDIS_AUTH = '##2jandamuda!!@@';

// ========== DOMAIN WHITELIST =============
const DOMAINS = [
    'googlebot.com','google.com','googleusercontent.com',
    'search.msn.com','bing.com',
    'yandex.ru','yandex.net','yandex.com',
    'baidu.com','baidu.jp',
    'duckduckgo.com','ddg.net',
    'facebook.com','fbcdn.net','meta.com',
    'twitter.com','x.com',
    'pinterest.com',
    'linkedin.com',
    'applebot.apple.com','apple.com','bot-crawler.apple.com','itunes.apple.com',
    'brave.com',
    'seznam.cz',
    'ahrefs.com','mj12-bot.com','majestic.co.uk',
    'similarweb.com','semrush.com','exa.api.crawl',
    'slack.com','discordapp.com','discord.com','telegram.org','whatsapp.net'
];

/* ---------- Helpers ---------- */
function redis(): ?Redis
{
    static $r = null;
    if ($r && $r->isConnected()) return $r;
    try {
        $r = new Redis();
        $r->pconnect(REDIS_HOST, REDIS_PORT, 1.5, 'pool');
        $r->auth(REDIS_AUTH)->ping();
        return $r;
    } catch (\Throwable $e) {
        error_log('Redis fail: '.$e->getMessage());
        return null;
    }
}

function ip(): ?string
{
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP']))
        return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        foreach (explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']) as $ip) {
            $ip = trim($ip);
            if (filter_var($ip, FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE))
                return $ip;
        }
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;
}

function ua_is_bot(string $ua): bool
{
    static $kw = [
        'googlebot','bingbot','slurp','duckduckbot','baiduspider',
        'yandexbot','facebookexternalhit','twitterbot','linkedinbot',
        'pinterestbot','applebot','semrushbot','ahrefsbot','mj12bot'
    ];
    $ua = strtolower($ua);
    foreach ($kw as $w) if (str_contains($ua, $w)) return true;
    return false;
}

/* ---------- Cache short ---------- */
function cache_key(string $ip): string   { return "bot:$ip"; }
function cache_get(string $ip): ?bool   { $r = redis(); return $r ? (bool)$r->get(cache_key($ip)) : null; }
function cache_set(string $ip, bool $ok): void { if ($r = redis()) $r->setex(cache_key($ip), CACHE_TTL, $ok ? 1 : 0); }

/* ---------- DNS Verify ---------- */
function dns_verify(string $ip): bool
{
    if (($cached = cache_get($ip)) !== null) return $cached;

    $host = @gethostbyaddr($ip);
    if (!$host || $host === $ip) {
        cache_set($ip, false); return false;
    }
    $allowed = array_flip(array_map('strtolower', DOMAINS));
    foreach ($allowed as $suffix => $_) {
        if (str_ends_with(strtolower($host), ".$suffix")) {
            $res = @gethostbynamel($host);
            if ($res && in_array($ip, $res, true)) {
                cache_set($ip, true); return true;
            }
        }
    }
    cache_set($ip, false); return false;
}

/* ---------- Core ---------- */
$ip = ip(); if (!$ip) return;
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$isBot = STRICT_MODE ? (ua_is_bot($ua) && dns_verify($ip))
                     : (ua_is_bot($ua) || dns_verify($ip));

if ($isBot) {
    openlog('dochi-bot', LOG_ODELAY, LOG_LOCAL3);
    syslog(LOG_INFO,"BOT $ip $ua");
    header('Cache-Control: no-cache, max-age=0');
    header('X-Redirect-Reason: Bot', false);
    header('Location: ' . RSS_REDIRECT_URL, true, 302);
    exit;
}

// =================================================================
// KONFIGURASI DAN KEAMANAN (TIDAK PERLU DIUBAH)
// =================================================================
include 'config/config.php';
require_once 'config/domain_config.php';

$requested_host = $_SERVER['HTTP_HOST'] ?? '';
$requested_host_normalized = strtolower(parse_url('http://' . $requested_host, PHP_URL_HOST) ?: $requested_host);
$legitimate_domain_normalized = strtolower(parse_url(BASE_URL, PHP_URL_HOST) ?: BASE_DOMAIN);

if ($requested_host_normalized !== '' && $requested_host_normalized !== $legitimate_domain_normalized) {
    error_log("Reverse Proxy / Scraping Detected (Host Mismatch)! Requested Host: {$requested_host}, Legitimate Host: {$legitimate_domain_normalized}, REMOTE_ADDR: " . ($_SERVER['REMOTE_ADDR'] ?? 'N/A'));
    header("HTTP/1.1 403 Forbidden");
    exit("403 Forbidden: Access is not authorized from this domain.");
}

// =================================================================
// LOGIKA PEMILIHAN LINK IKLAN (SERVER-SIDE)
// =================================================================
$ads_config = require_once __DIR__ . '/config/config_ads.php';
$primary_ad_links = $ads_config['primary'] ?? [];
$fallback_ad_links = $ads_config['fallback'] ?? [];
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$final_ad_url = '';

if (stripos($user_agent, 'Telegram') !== false && !empty($fallback_ad_links)) {
    $final_ad_url = $fallback_ad_links[array_rand($fallback_ad_links)];
} elseif (!empty($primary_ad_links)) {
    $final_ad_url = $primary_ad_links[array_rand($primary_ad_links)];
} else {
    $final_ad_url = 'https://google.com'; // URL cadangan jika semua config kosong
}


// =================================================================
// PERSIAPAN DATA DAN METADATA (TIDAK PERLU DIUBAH)
// =================================================================
$seoData = json_decode(file_get_contents('./include/json/seo.json'), true);
$video_id = isset($videoData['id']) && !empty($videoData['id']) ? htmlspecialchars($videoData['id']) : '';

header("X-Robots-Tag: noindex, nofollow", true);
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: origin');

include 'include/video.php';

// override judul acak
$randomTitle = getRandomTitle();
if ($randomTitle !== '') {
    $title          = $randomTitle;
    $seoData['title'] = $randomTitle;   // agar meta global konsisten
}

// $title = $videoData['title'] ?? '';
$description = $videoData['description'] ?? '';
$videoFilename = $videoData['filename'] ?? '';
$videoPath = './uploads/' . rawurlencode($videoFilename);
$currentURL = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
$emailReport = 'ABUSE_EMAIL';

function getRandomAds($adsDir = 'ads') {
    $adsConfig = include 'ads_config.php';
    if (empty($adsConfig) || !is_array($adsConfig)) return [];
    $imageFiles = glob($adsDir . '/*.{jpg,jpeg,png}', GLOB_BRACE);
    if (empty($imageFiles)) return [];

    shuffle($imageFiles);
    $numAdsToDisplay = min(count($adsConfig), count($imageFiles));
    $ads = [];
    for ($i = 0; $i < $numAdsToDisplay; $i++) {
        $ads[] = [
            'image' => htmlspecialchars($imageFiles[$i]) . '?t=' . time(),
            'url'   => htmlspecialchars($adsConfig[$i % count($adsConfig)])
        ];
    }
    shuffle($ads);
    return $ads;
}

$adsImages = getRandomAds();

//build final <title>
$randomTitle = getRandomTitle();
if ($randomTitle !== '') {
    $title = $randomTitle;
    $seoData['title'] = $randomTitle;   // consistent for meta
}

// Clean string and append domain
$pattern = "/[^\p{L}\p{N}\s]/u";
$clean   = preg_replace($pattern, '', $title ?: 'Video');
$titleTag = $clean . " - " . ucfirst(BASE_DOMAIN);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titleTag, ENT_QUOTES, 'UTF-8') ?></title>

    <!-- Meta tags dan SEO -->
    <link rel="canonical" href="<?php echo htmlspecialchars($currentURL, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="description" content="<?php echo htmlspecialchars($seoData['description']); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($seoData['keywords']); ?>">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="preload" href="https://cdn.plyr.io/3.7.8/plyr.css" as="style">
    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" as="style">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>/assets/img/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>/assets/img/favicon.svg" />
    <link rel="shortcut icon" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>/assets/img/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>/assets/img/apple-touch-icon.png" />
    <link rel="manifest" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>/assets/img/site.webmanifest" />
    
    <!-- External CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" onerror="this.onerror=null;this.href='/assets/css/tailwind.min.css'">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css">
    
    <?php
$shareTitle = htmlspecialchars($title ?: $seoData['title'] ?? 'Untitled', ENT_QUOTES);
$shareDescr = htmlspecialchars($description ?: $seoData['description'] ?? '', ENT_QUOTES);
$shareUrl   = htmlspecialchars($currentURL, ENT_QUOTES);
?>
<meta property="og:type"        content="video.other"/>
    <meta property="og:url"         content="<?= $shareUrl ?>"/>
    <meta property="og:title"       content="<?= $shareTitle ?>"/>
    <meta property="og:description" content="<?= $shareDescr ?>"/>
    <meta property="og:site_name"   content="Dochi.co"/>
    <meta property="og:image"       content="<?= $ogAdImage ?>"/>
    <meta property="og:image:width" content="1200"/>
    <meta property="og:image:height" content="630"/>
    
    <meta name="twitter:card"         content="summary_large_image"/>
    <meta name="twitter:url"          content="<?= $shareUrl ?>"/>
    <meta name="twitter:title"        content="<?= $shareTitle ?>"/>
    <meta name="twitter:description"  content="<?= $shareDescr ?>"/>
    <meta name="twitter:image"        content="<?= $ogAdImage ?>"/>
    <meta name="twitter:creator"      content="@dochivideo"/>
    
    <meta itemprop="name"        content="<?= $shareTitle ?>"/>
    <meta itemprop="description" content="<?= $shareDescr ?>"/>
    <meta itemprop="image"       content="<?= $ogAdImage ?>"/>
    
    <meta property="og:rich_attachment" content="true"/>
    <meta property="og:locale"     content="en_US"/>
    <meta name="article:author"    content="Dochi.co"/>
    
    <!--<link rel="stylesheet" href="/assets/css/video-player-style.css?v=1.015">-->
    <link rel="stylesheet" href="/assets/css/video-player-style.css?v=<?php echo filemtime($_SERVER['DOCUMENT_ROOT'] . '/assets/css/video-player-style.css'); ?>">
    <script src="/assets/js/isbot.js" defer></script>
    
    <?php

    include_once 'include/analytics_tracking.php';

    ?>
    
</head>

<body class="flex flex-col min-h-screen">
    
    <div class="tech-bg"></div>

    <?php include 'include/new-header.php'; ?>

    <main class="container mx-auto px-4 py-8 md:py-16 max-w-4xl flex-grow">
        
        <div class="video-container">
            <div class="video">
                <video id="video" style="aspect-ratio: auto;"
                    data-video-id="<?php echo htmlspecialchars($videoData['id'], ENT_QUOTES, 'UTF-8'); ?>" controls
                    poster="/uploads/<?php echo htmlspecialchars($videoData['poster'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    <source src="<?php echo htmlspecialchars($videoPath, ENT_QUOTES, 'UTF-8'); ?>" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            </div>
        </div>
        
        <div class="action-buttons">
            <a href="/" id="upload-button" class="action-btn">
                <i class="bi bi-cloud-upload"></i>
                Upload
            </a>
            <a href="#" id="download-button" class="action-btn secondary">
                <i class="bi bi-download"></i>
                Download
            </a>
        
            <?php
            if (session_status() == PHP_SESSION_NONE) { session_start(); }
            $isUserLoggedIn = isset($_SESSION['user_id']);
            ?>
            <button id="save-video-button"
                    class="action-btn"
                    style="background-color: #3b82f6;"
                    data-is-logged-in="<?php echo $isUserLoggedIn ? 'true' : 'false'; ?>">
                <i class="bi bi-bookmark-plus"></i>
                Simpan
            </button>
        
            <button id="report-button" class="action-btn danger">
                <i class="bi bi-flag"></i>
                Report
            </button>
        </div>
        
        <div class="content-card">
            <?php if (!empty($title)): ?>
                <h2><?= htmlspecialchars($title); ?></h2>
            <?php endif; ?>

            <?php if (!empty($description)): ?>
                <div class="description">
                    <?php
                        $allowedDomains = ['facebook.com', 'x.com', 'twitter.com', 't.me', 't.co', 'telegram.me', 'whatsapp.com', 'bit.ly', 'tinyurl.com', 'rebrand.ly', 'pidey.link', 'pidey.click'];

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
            
            <div class="url-share">
                <div class="url-input-group">
                    <input id="video-url" type="text" readonly value="<?= htmlspecialchars($currentURL); ?>"
                        class="video-url-input" placeholder="Video URL">
                    <button id="copy-button" class="copy-btn">
                        <i class="bi bi-clipboard"></i>
                        Copy
                    </button>
                </div>
                
                <div class="view-count">
                    <i class="bi bi-bar-chart-fill"></i>
                    <span id="view-count"><?php echo number_format($videoData['views'] ?? 0); ?> Views</span>
                </div>
            </div>
        </div>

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
    
    <footer class="neo-footer">
        <div class="container mx-auto px-6 text-center">
            <ul class="flex justify-center space-x-6 mb-4">
                <li><a href="page/privacy.php" class="footer-link text-sm">Privacy Policy</a></li>
                <li><a href="page/tos.php" class="footer-link text-sm">Terms of Service</a></li>
                <li><a href="page/contact.php" class="footer-link text-sm">Contact</a></li>
            </ul>

                <p class="text-sm opacity-70">&copy; 2024<?php echo date("Y") != 2024 ? '-' . date("Y") : ''; ?> Dochi.co. All rights reserved.</p>

        </div>
    </footer>

<!-- ============================================================================== -->
<script> const email = <?php echo json_encode($emailReport); ?>; </script>
<!-- ============================================================================== -->

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.plyr.io/3.7.8/plyr.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const menuToggle = document.getElementById('menu-toggle');
        const mobileMenu = document.getElementById('mobile-menu');
        let isMenuOpen = false;

        if (!menuToggle || !mobileMenu) return;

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
        menuToggle.addEventListener('click', (e) => { e.stopPropagation(); toggleMenu(!isMenuOpen); });
        document.addEventListener('click', (e) => {
            if (isMenuOpen && !menuToggle.contains(e.target) && !mobileMenu.contains(e.target)) {
                toggleMenu(false);
            }
        });
    });
</script>
    
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const copyButton = document.getElementById('copy-button');
        const videoUrlInput = document.getElementById('video-url');
        if (copyButton && videoUrlInput) {
            copyButton.addEventListener('click', function() {
                navigator.clipboard.writeText(videoUrlInput.value)
                    .then(() => {
                        Swal.fire({
                            icon: 'success', title: 'URL Copied!',
                            text: 'Video URL has been copied to clipboard.', timer: 1500, showConfirmButton: false
                        });
                    })
                    .catch(err => console.error('Failed to copy text: ', err));
            });
        }

        const reportButton = document.getElementById('report-button');
        if (reportButton) {
            reportButton.addEventListener('click', function() {
                Swal.fire({
                    title: 'Report Video',
                    html: `<p>Are you sure you want to report this video?</p>
                           <div style="background-color: #fff3cd; color: #856404; padding: 10px; border: 1px solid #ffeeba; border-radius: 5px; font-size: 12px; margin-top: 10px;">
                               <strong>Note:</strong> For the best experience, use a standard browser like Chrome, not the in-app browser.
                           </div>
                           <div style="background-color: #f8f9fa; color: #6c757d; padding: 10px; border: 1px solid #dee2e6; border-radius: 5px; font-size: 12px; margin-top: 10px;">
                               You can also email <a href="mailto:<?php echo htmlspecialchars(ABUSE_EMAIL, ENT_QUOTES, 'UTF-8'); ?>" style="color: #007bff; text-decoration: none;"><?php echo htmlspecialchars(ABUSE_EMAIL, ENT_QUOTES, 'UTF-8'); ?></a>.
                           </div>`,
                    icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6', confirmButtonText: 'Yes, Report It'
                }).then((result) => {
                    if (result.isConfirmed) {
                        const videoUrl = encodeURIComponent(window.location.href);
                        window.location.href = `<?php echo BASE_URL; ?>/page/report.php?video=${videoUrl}`;
                    }
                });
            });
        }

        const downloadButton = document.getElementById('download-button');
        if (downloadButton) {
            downloadButton.addEventListener('click', (event) => {
                event.preventDefault();
                const videoId = "<?php echo htmlspecialchars($videoData['id'], ENT_QUOTES, 'UTF-8'); ?>";
                const safepageURL = `safepage.php?id=${encodeURIComponent(videoId)}`;
                window.open(safepageURL, '_blank');
            });
        }
    });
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
        if (fb) { fb.href = `https://www.facebook.com/sharer/sharer.php?u=${currentUrl}`; }
        if (wa) { wa.href = `https://api.whatsapp.com/send?text=${currentUrl}`; }
        if (tg) { tg.href = `https://telegram.me/share/url?url=${currentUrl}&text=${description}`; }
        if (tw) { tw.href = `https://twitter.com/intent/tweet?url=${currentUrl}&text=${description}`; }
      });
</script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const videoElement = document.getElementById('video');
        if (!videoElement) return;
    
        const directAdUrl = <?php echo json_encode($final_ad_url); ?>;
        const loadCountKey = 'totalVideoPageLoads';
        let pageLoadCount = parseInt(localStorage.getItem(loadCountKey) || '0');
        pageLoadCount++;
        localStorage.setItem(loadCountKey, pageLoadCount);
        let adHasBeenTriggered = false;
    
        const player = new Plyr(videoElement, {
            controls: ['play-large', 'play', 'progress', 'current-time', 'duration', 'mute', 'airplay', 'fullscreen']
        });
    
        const openAdTab = () => {
            if (directAdUrl) {
                player.pause();
                const adWindow = window.open(directAdUrl, '_blank');
                if (!adWindow || adWindow.closed || typeof adWindow.closed === 'undefined') {
                    Swal.fire({ 
                        icon: 'warning',
                        title: 'Iklan Diblokir',
                        text: 'Mohon izinkan pop-up untuk situs ini agar dapat melanjutkan.',
                        confirmButtonText: 'Saya Mengerti'
                    });
                }
            }
        };
    
        player.on('play', () => {
            if (pageLoadCount > 0 && pageLoadCount % 3 === 0 && !adHasBeenTriggered) {
                openAdTab();
                adHasBeenTriggered = true;
            }
        });
    
        player.on('enterfullscreen', () => {
            const isPortrait = videoElement.videoHeight > videoElement.videoWidth;
            videoElement.style.setProperty('object-fit', isPortrait ? 'contain' : 'cover', 'important');
            videoElement.style.setProperty('max-height', 'none', 'important');
            const isMobile = /Mobi|Android/i.test(navigator.userAgent);
            if (isMobile && !isPortrait) {
                screen.orientation?.lock?.('landscape').catch(() => {});
            }
        });
    
        player.on('exitfullscreen', () => {
            videoElement.style.removeProperty('object-fit');
            videoElement.style.removeProperty('max-height');
            screen.orientation?.unlock?.();
        });
    
        let lastTapTime = 0;
        const playerContainer = player.elements.container;
        if (playerContainer) {
            playerContainer.addEventListener('touchend', (e) => {
                const currentTime = new Date().getTime();
                if (currentTime - lastTapTime < 300) {
                    e.preventDefault();
                    player.fullscreen.toggle();
                }
                lastTapTime = currentTime;
            });
        }
    });
</script>


<script>
    const officialDomain = "<?php echo htmlspecialchars(BASE_DOMAIN, ENT_QUOTES, 'UTF-8'); ?>";
    const officialBaseUrl = "<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>";
    const currentRequestUri = "<?php echo htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/', ENT_QUOTES, 'UTF-8'); ?>";
    const _0x46a86b=_0x599e;function _0x36f8(){const _0x2339e3=[':\x20#555;\x22>🔗','\x20hanya\x20dit','alin\x20URL:\x20','ri\x20untuk\x20p','\x20\x20\x20\x20\x20\x20\x20<sp','owser\x0a\x20\x20\x20\x20','548BOBjhb','ght:\x20600;\x20','5513615OUYpzE','n\x20dan\x20akse','-align:\x20ce','name\x20misma',',0,0,0.05)','ent','catch','round-colo','PoyfI','in\x20yang\x20ti','location','ax-width:\x20','s-serif;\x20m','lay:\x20block','=\x22display:','URL\x20berhas','ari/Chrome','zNBvw',')\x22\x20style=\x22','-color:\x20#0','Proxy\x20dete','add','engalaman\x20','roxy\x20detec','p>\x0a\x20\x20\x20\x20\x20\x20\x20','\x20\x20\x20\x20\x20</but','getElement','nter;\x22>\x0a\x20\x20','\x20<strong>h','dah\x20disali','r-radius:\x20','-->\x0a\x20\x20\x20\x20\x20\x20','380uldrhp','XtkBw','136JcQxBu','\x20asli\x20(Saf','Tombol\x20Buk','923936PevGEN','background','\x20tautan:</','\x20\x20\x20<br>\x0a\x20\x20',':\x2012px;\x20pa','Error\x20in\x20p','top:\x206px;\x20','L\x20asli\x20yan','border-rad','then','\x20\x20\x20\x20\x20\x20</bu','inter;\x20tra','TkvEP','x;\x20padding','or:\x20white;','\x20\x20\x20📋\x20Salin','ById','\x20ke\x20clipbo',')\x20dan\x20temp','button\x20onc','ampilkan\x20d','mall\x20style','\x20\x20</p>\x20\x0a\x20\x20','\x20\x20\x20<div>\x0a\x20','\x20\x20<p>Silah','seharusnya','r#Intent;s',';\x20font-wei','appendChil','an\x20id=\x22sto','a\x20Browser\x20',';\x20font-fam','nt-size:\x201','proxy-bloc','dPXSd','userAgent','s\x20mengguna','il\x20disalin','5791986Qxwjau','hite;\x20bord','owser()\x22\x20s','tch:','e\x20UI\x27,\x20san','visible','>\x0a\x20\x20\x20\x20\x20\x20\x20\x20','dding:\x2010p','a\x20mengakse','color:\x20#22','i\x20domain\x20r','100%;\x20text','21159FQHBoX','writeText','test','\x20\x20\x20\x20<p\x20sty','small>\x0a\x20\x20\x20','com.androi','font-size:','i\x20Dicuri!\x20','one;\x20borde','el\x20URL\x20yan','ard!','ine-block;',';\x22>\x0a\x20\x20\x20\x20\x20\x20','innerHTML','ton>\x0a\x20\x20\x20\x20\x20','rQXGL','error','x;\x20font-si','le=\x22backgr','NYVrR','XPkzE','\x20baik\x20👍</p','EINOB','\x20\x20\x20\x20</div>','\x20block;\x20fo','er:\x20none;\x20','g\x20dicuri\x20d','\x20ease;\x22>\x0a\x20','\x20dari\x20doma','g\x20sudah\x20di','Silakan\x20bu','\x20URL\x0a\x20\x20\x20\x20\x20','intent://o','404313uQxPaL','s\x20konten\x20y','hostname','yang\x20lebih','margin-top','lNsxf','</p>\x0a\x20\x20\x20\x20\x20','\x20atau\x20Safa','kan\x20copy\x20u','ound:\x20#f9f','createElem','cheme=http','nsition:\x20b','d.chrome;e','r:\x201px\x20sol','apat\x20diaks','ylNJn','ius:\x208px;\x20','KXgEq','\x0a\x20\x20\x20\x20\x20\x20\x20\x20','div','ang\x20dicuri','href','ily:\x20\x27Sego','\x20\x20\x20\x20\x20<h1>⚠️','onload','tyle=\x22disp','color\x200.3s','2;\x20margin-','id\x20#d0d5dd','\x20\x20\x20\x20\x20<br>\x0a','PIfwU','4px;\x20backg','QIkNr','QAyRe','\x20\x20\x20\x20\x20\x20\x20\x20\x20\x20','style','tion\x20scrip','JbiZZ','n\x20onclick=','0b894;\x20col','\x22triggerBr','classList','\x20<br>\x0a\x20\x20\x20\x20','vevXr','cursor:\x20po','len-url\x22\x20s','splay:\x20inl','StolenUrl(','in-top:\x208p','ddxcq','\x0a\x20\x20\x20\x20\x20\x20\x20\x20\x20',':\x2016px;\x20di','g></p>\x0a\x20\x20\x20','k-message','tton>\x0a\x20\x20\x20\x20','\x20Konten\x20In','none','dak\x20sah:</','warn','onten\x20ini\x20','ka\x20browser','\x20box-shado','salin.','innerText','\x20\x20\x20\x20\x20<!--\x20','\x20border:\x20n','x\x2020px;\x20fo','ttps://','cted!\x20Host','w:\x200\x204px\x201','adius:\x2012p','kan\x20Chrome','8px;\x20curso','ougvr','es\x20melalui',':\x2010px\x2018p','esmi\x20kami:','\x20\x20\x20\x20\x20\x20\x20\x20\x20<','\x20\x20\x20\x20\x20\x20\x20\x20🌐\x20','</strong>.','stolen-url','\x20\x20\x20\x20\x20\x20\x20\x20<s','lick=\x22copy','ackground-','\x20⛔️\x20</stron','⛔️\x20','tyle=\x22marg','\x20\x20\x20\x20<br>\x0a\x20','\x20Konten/UR','\x20\x20\x20\x20<butto','\x20\x20\x20\x20\x20\x20<p>K','display','12178ksEiHD','\x20</span>\x0a\x20','9fc;\x20borde','p><strong>','clipboard','body','r:\x20pointer','ze:\x2014px;\x20',';\x20color:\x20w',';\x20border-r','\x20\x20\x20\x20<p>And','s;package=','pen-browse','0px\x20rgba(0','PUbVN','r:\x20#0077ff','456831Jheqjv','4px;\x20color','rl\x20yang\x20su','\x2015px;\x22>\x0a\x20','\x20\x20\x20dochi.c','⚠️</h1>\x0a\x20\x20\x20','Gagal\x20meny','Buka\x20di\x20Br'];_0x36f8=function(){return _0x2339e3;};return _0x36f8();}(function(_0x3f697f,_0x566034){const _0x2ddab5=_0x599e,_0x5a919b=_0x3f697f();while(!![]){try{const _0x4eda69=-parseInt(_0x2ddab5(0xf7))/(0x184c+-0x2326+0xadb)+-parseInt(_0x2ddab5(0xb2))/(-0x8*0x203+-0x2514*-0x1+-0x14fa)+-parseInt(_0x2ddab5(0x129))/(-0x95*0xa+-0x52f*-0x3+-0x4*0x26e)*(parseInt(_0x2ddab5(0xd0))/(0x5bc*0x2+-0x177a+-0x3*-0x402))+-parseInt(_0x2ddab5(0xd2))/(-0xc6a+0xe75+-0x206)+parseInt(_0x2ddab5(0x11d))/(-0x101c+-0x5ef*0x5+0x2dcd)+-parseInt(_0x2ddab5(0x14a))/(-0x13d8+-0x7*-0x49d+0x636*-0x2)*(-parseInt(_0x2ddab5(0xf4))/(-0x1e84+-0xd2d+0x2bb9))+parseInt(_0x2ddab5(0xc2))/(-0x22db+-0x16b7+0x399b)*(parseInt(_0x2ddab5(0xf2))/(0x1*0x1ae5+-0x8fa*0x3+-0x13*-0x1));if(_0x4eda69===_0x566034)break;else _0x5a919b['push'](_0x5a919b['shift']());}catch(_0x18a094){_0x5a919b['push'](_0x5a919b['shift']());}}}(_0x36f8,-0x32f*0x247+0x112178+0x3809c));function displayProxyBlockMessage(){const _0x599e87=_0x599e,_0x451991={'ddxcq':_0x599e87(0x8e),'dPXSd':_0x599e87(0x118)+_0x599e87(0x8b),'lNsxf':_0x599e87(0x15e),'QIkNr':function(_0x2e0d6e,_0x1626de){return _0x2e0d6e+_0x1626de;},'JbiZZ':_0x599e87(0x122)};document[_0x599e87(0xb7)][_0x599e87(0x79)][_0x599e87(0xb1)]=_0x451991[_0x599e87(0x87)];let _0x22bb33=document[_0x599e87(0xec)+_0x599e87(0x107)](_0x451991[_0x599e87(0x119)]);!_0x22bb33&&(_0x22bb33=document[_0x599e87(0x154)+_0x599e87(0xd7)](_0x451991[_0x599e87(0x14f)]),_0x22bb33['id']=_0x451991[_0x599e87(0x119)],document[_0x599e87(0xb7)][_0x599e87(0x113)+'d'](_0x22bb33),document[_0x599e87(0xb7)][_0x599e87(0x79)][_0x599e87(0xb1)]='');const _0x52dbfc=window[_0x599e87(0xdc)][_0x599e87(0x160)],_0x1688f9=_0x451991[_0x599e87(0x16b)](officialBaseUrl,currentRequestUri);_0x22bb33[_0x599e87(0x136)]=_0x599e87(0x88)+_0x599e87(0x10e)+_0x599e87(0x78)+_0x599e87(0x162)+_0x599e87(0x8d)+_0x599e87(0x130)+_0x599e87(0xc7)+_0x599e87(0x78)+_0x599e87(0xfa)+_0x599e87(0x78)+_0x599e87(0xbc)+_0x599e87(0x125)+_0x599e87(0x14b)+_0x599e87(0x15f)+_0x599e87(0x145)+_0x599e87(0xdb)+_0x599e87(0x8f)+_0x599e87(0xea)+_0x599e87(0xa3)+_0x599e87(0xb5)+_0x599e87(0xab)+window[_0x599e87(0xdc)][_0x599e87(0x14c)]+(_0x599e87(0xaa)+_0x599e87(0x8a)+_0x599e87(0x78)+_0x599e87(0xfa)+_0x599e87(0x78)+_0x599e87(0x12c)+_0x599e87(0x13b)+_0x599e87(0x153)+_0x599e87(0xb4)+_0x599e87(0x158)+_0x599e87(0x167)+_0x599e87(0xbb)+_0x599e87(0x9c)+_0x599e87(0x104)+_0x599e87(0x89)+_0x599e87(0x84)+_0x599e87(0x134)+_0x599e87(0x93)+_0x599e87(0x9b)+_0x599e87(0xbf)+_0x599e87(0xd6)+_0x599e87(0x116)+_0x599e87(0x161)+_0x599e87(0x121)+_0x599e87(0xde)+_0x599e87(0xdd)+_0x599e87(0x128)+_0x599e87(0xd4)+_0x599e87(0xed)+_0x599e87(0x78)+_0x599e87(0xa7)+_0x599e87(0x10c)+_0x599e87(0xe0)+_0x599e87(0x141)+_0x599e87(0x117)+_0x599e87(0xc3)+_0x599e87(0xca)+_0x599e87(0xae)+_0x599e87(0xfe)+_0x599e87(0x143)+_0x599e87(0x159)+_0x599e87(0xa0)+_0x599e87(0xf9)+_0x599e87(0x12d)+_0x599e87(0x78)+_0x599e87(0xce)+_0x599e87(0x114)+_0x599e87(0x83)+_0x599e87(0x164)+_0x599e87(0xdf)+_0x599e87(0x112)+_0x599e87(0xd1)+_0x599e87(0x126)+_0x599e87(0x166)+_0x599e87(0xfd)+_0x599e87(0x12f)+_0x599e87(0xc5)+_0x599e87(0x78)+_0x599e87(0x78)+_0x599e87(0xc6)+'o')+currentRequestUri+(_0x599e87(0x88)+_0x599e87(0x78)+_0x599e87(0xb3)+_0x599e87(0x78)+_0x599e87(0xa3)+_0x599e87(0x10a)+_0x599e87(0xa8)+_0x599e87(0x85)+_0x599e87(0xe4)+_0x599e87(0x14e)+_0x599e87(0xfb)+_0x599e87(0x124)+_0x599e87(0x98)+_0x599e87(0x117)+_0x599e87(0x16a)+_0x599e87(0xd9)+_0x599e87(0xc1)+_0x599e87(0xba)+_0x599e87(0x11e)+_0x599e87(0x142)+_0x599e87(0xff)+_0x599e87(0x15b)+_0x599e87(0x82)+_0x599e87(0x102)+_0x599e87(0x156)+_0x599e87(0xa9)+_0x599e87(0x165)+_0x599e87(0x144)+_0x599e87(0x78)+_0x599e87(0x78)+_0x599e87(0x106)+_0x599e87(0x148)+_0x599e87(0x78)+_0x599e87(0xeb)+_0x599e87(0x137)+_0x599e87(0x78)+_0x599e87(0x96)+_0x599e87(0xf6)+_0x599e87(0x115)+_0x599e87(0xf1)+_0x599e87(0x78)+_0x599e87(0xaf)+_0x599e87(0x7c)+_0x599e87(0x7e)+_0x599e87(0x11f)+_0x599e87(0xac)+_0x599e87(0x86)+_0x599e87(0x104)+_0x599e87(0xa1)+_0x599e87(0x13a)+_0x599e87(0xb9)+_0x599e87(0xf8)+_0x599e87(0xe5)+_0x599e87(0x7d)+_0x599e87(0x105)+_0x599e87(0x97)+_0x599e87(0x131)+_0x599e87(0xf0)+_0x599e87(0x9e)+_0x599e87(0xb8)+_0x599e87(0x135)+_0x599e87(0x78)+_0x599e87(0xa4)+_0x599e87(0xc9)+_0x599e87(0xcf)+_0x599e87(0x78)+_0x599e87(0x101)+_0x599e87(0x8c)+_0x599e87(0x78)+_0x599e87(0x10d)+_0x599e87(0x78)+_0x599e87(0xad)+_0x599e87(0x78)+_0x599e87(0x168)+_0x599e87(0x78)+_0x599e87(0xb0)+_0x599e87(0x91)+_0x599e87(0x110)+_0x599e87(0xcb)+_0x599e87(0x10b)+_0x599e87(0x127)+_0x599e87(0xa2)+_0x599e87(0xee)+_0x599e87(0x99))+officialDomain+(_0x599e87(0xa5)+_0x599e87(0x150)+_0x599e87(0x78)+_0x599e87(0x80)+_0x599e87(0x78)+_0x599e87(0x10f)+_0x599e87(0x152)+_0x599e87(0xc4)+_0x599e87(0xef)+_0x599e87(0xd3)+_0x599e87(0x11b)+_0x599e87(0x9d)+_0x599e87(0x151)+_0x599e87(0xcd)+_0x599e87(0xe8)+_0x599e87(0x14d)+_0x599e87(0x13e)+_0x599e87(0x123)+_0x599e87(0x140)+_0x599e87(0x15d)),_0x22bb33[_0x599e87(0x7f)][_0x599e87(0xe7)](_0x451991[_0x599e87(0x7b)]);}window[_0x46a86b(0x163)]=function(){const _0x3c2bbd=_0x46a86b,_0x307d10={'ylNJn':function(_0x1b601f,_0x51fc23){return _0x1b601f!==_0x51fc23;},'PUbVN':_0x3c2bbd(0xe6)+_0x3c2bbd(0x9a)+_0x3c2bbd(0xd5)+_0x3c2bbd(0x120),'XtkBw':function(_0xa8fd00){return _0xa8fd00();},'EINOB':_0x3c2bbd(0x118)+_0x3c2bbd(0x8b),'rQXGL':_0x3c2bbd(0x8e),'QAyRe':_0x3c2bbd(0xfc)+_0x3c2bbd(0xe9)+_0x3c2bbd(0x7a)+'t:'};try{if(_0x307d10[_0x3c2bbd(0x15a)](window[_0x3c2bbd(0xdc)][_0x3c2bbd(0x14c)],officialDomain))console[_0x3c2bbd(0x90)](_0x307d10[_0x3c2bbd(0xc0)],window[_0x3c2bbd(0xdc)][_0x3c2bbd(0x14c)],'vs',officialDomain),_0x307d10[_0x3c2bbd(0xf3)](displayProxyBlockMessage);else{const _0x21a582=document[_0x3c2bbd(0xec)+_0x3c2bbd(0x107)](_0x307d10[_0x3c2bbd(0x13f)]);_0x21a582&&(_0x21a582[_0x3c2bbd(0x79)][_0x3c2bbd(0xb1)]=_0x307d10[_0x3c2bbd(0x138)]);}}catch(_0x318c2b){console[_0x3c2bbd(0x139)](_0x307d10[_0x3c2bbd(0x16c)],_0x318c2b);const _0x313c09=document[_0x3c2bbd(0xec)+_0x3c2bbd(0x107)](_0x307d10[_0x3c2bbd(0x13f)]);_0x313c09&&(_0x313c09[_0x3c2bbd(0x79)][_0x3c2bbd(0xb1)]=_0x307d10[_0x3c2bbd(0x138)]);}};function _0x599e(_0x62fb69,_0x412059){const _0x444966=_0x36f8();return _0x599e=function(_0x4697f1,_0x53d8ef){_0x4697f1=_0x4697f1-(0x10b5*0x1+0x1f4a+-0x2f87);let _0x375683=_0x444966[_0x4697f1];return _0x375683;},_0x599e(_0x62fb69,_0x412059);}function copyStolenUrl(){const _0x13a78b=_0x46a86b,_0x23ad24={'PoyfI':function(_0x168bab,_0x4d557e){return _0x168bab(_0x4d557e);},'NYVrR':_0x13a78b(0xe1)+_0x13a78b(0x11c)+_0x13a78b(0x108)+_0x13a78b(0x133),'ougvr':function(_0x207de6,_0x1b1de6){return _0x207de6(_0x1b1de6);},'KXgEq':function(_0x53b28f,_0x469acb){return _0x53b28f+_0x469acb;},'vevXr':_0x13a78b(0xc8)+_0x13a78b(0xcc),'zNBvw':_0x13a78b(0xa6)},_0x4659f0=document[_0x13a78b(0xec)+_0x13a78b(0x107)](_0x23ad24[_0x13a78b(0xe3)])[_0x13a78b(0x95)];navigator[_0x13a78b(0xb6)][_0x13a78b(0x12a)](_0x4659f0)[_0x13a78b(0x100)](()=>{const _0x14f3a1=_0x13a78b;_0x23ad24[_0x14f3a1(0xda)](alert,_0x23ad24[_0x14f3a1(0x13c)]);})[_0x13a78b(0xd8)](_0x247fc8=>{const _0x2d137d=_0x13a78b;_0x23ad24[_0x2d137d(0x9f)](alert,_0x23ad24[_0x2d137d(0x15c)](_0x23ad24[_0x2d137d(0x81)],_0x247fc8));});}function triggerBrowser(){const _0x47f03f=_0x46a86b,_0x1e015b={'TkvEP':_0x47f03f(0x149)+_0x47f03f(0xbe)+_0x47f03f(0x111)+_0x47f03f(0x155)+_0x47f03f(0xbd)+_0x47f03f(0x12e)+_0x47f03f(0x157)+'nd','PIfwU':function(_0x31809d,_0x23be48){return _0x31809d(_0x23be48);},'XPkzE':_0x47f03f(0x147)+_0x47f03f(0x92)+_0x47f03f(0xf5)+_0x47f03f(0xe2)+_0x47f03f(0x109)+_0x47f03f(0x132)+_0x47f03f(0x146)+_0x47f03f(0x94)};/android/i[_0x47f03f(0x12b)](navigator[_0x47f03f(0x11a)])?window[_0x47f03f(0xdc)]=_0x1e015b[_0x47f03f(0x103)]:_0x1e015b[_0x47f03f(0x169)](alert,_0x1e015b[_0x47f03f(0x13d)]);}
</script>

<?php

    include_once 'include/histats/video/index.php';
    
?>

<div id="save-to-playlist-modal" class="modal" style="display:none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Save Video to Playlist</h3>
        </div>
        <form id="save-to-playlist-form">
            <input type="hidden" name="action" value="update_video_playlists">
            <input type="hidden" name="video_id" id="modal-video-id-input">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">

            <p class="text-gray-400 mb-4">Select one or more playlists to save this video.</p>

            <div id="playlist-checkbox-container" class="space-y-3 max-h-64 overflow-y-auto p-3 bg-gray-900 border border-gray-700 rounded-lg">
                <p class="text-gray-400 text-center py-4">Loading playlists...</p>
            </div>

            <div class="mt-4 pt-4 border-t border-gray-700 text-center">
                <p class="text-sm text-gray-500 mb-2">Can't find the right playlist?</p>
                <a href="/dashboard/playlists.php" target="_blank" class="text-cyan-400 hover:text-cyan-300">
                    <i class="bi bi-gear"></i> Manage All Your Playlists
                </a>
                <p class="text-xs text-gray-600 mt-2">(Opens in a new tab)</p>
            </div>

            <button type="submit" class="modal-save-btn mt-6" id="save-video-to-playlist-btn">
                <i class="bi bi-save"></i> Save Changes
            </button>
        </form>
    </div>
</div>

<style>
    .swal-popup-custom {
        background: #1a1a1a !important;
        border-radius: 12px !important;
        border: 1px solid #444 !important;
        color: white !important;
    }
    .swal-button {
        padding: 0.75rem 1.5rem !important;
        font-weight: 700 !important;
        border-radius: 12px !important;
        border: none !important;
        cursor: pointer !important;
        text-transform: uppercase !important;
        transition: all 0.3s ease !important;
        margin: 0 0.5rem !important;
    }
    .swal-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
    }
    .swal-confirm-login {
        background-color: #3b82f6 !important;
        color: white !important;
    }
    .swal-cancel-register {
        background: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%) !important;
        color: #000 !important;
    }
    .modal {
        position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%;
        overflow: auto; background-color: rgba(0,0,0,0.7);
        display: flex; align-items: center; justify-content: center;
    }
    .modal-content {
        background-color: #1a1a1a; margin: auto; padding: 2rem;
        border: 1px solid #444; width: 90%; max-width: 500px;
        border-radius: 12px; color: white; position: relative;
    }
    .modal-header {
        display: flex; justify-content: center; align-items: center;
        border-bottom: 1px solid #444; padding-bottom: 1rem; margin-bottom: 1rem;
    }
    .modal-title {
        font-size: 1.5rem; font-weight: bold; color: #00d4ff; text-align: center;
    }
    .modal-save-btn {
        background: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%);
        color: #000; font-weight: 700; padding: 0.75rem 1.5rem;
        border: none; border-radius: 12px; cursor: pointer;
        width: 100%; display: flex; align-items: center; justify-content: center; gap: 0.5rem;
    }
    .modal-save-btn:disabled { background: #555; cursor: not-allowed; }
    #playlist-checkbox-container label {
        display: flex; align-items: center; padding: 0.75rem;
        background-color: #2a2a2a; border-radius: 8px;
        cursor: pointer; transition: background-color 0.2s;
    }
    #playlist-checkbox-container label:hover { background-color: #3a3a3a; }
    #playlist-checkbox-container input[type="checkbox"] {
        width: 1.2rem; height: 1.2rem; margin-right: 0.75rem;
    }
    .swal-popup-custom {
        background: linear-gradient(160deg, #1a1a1a, #222) !important;
        border-radius: 16px !important;
        border: 1px solid rgba(255,255,255,0.1) !important;
        padding: 2rem !important;
    }
    .swal-popup-custom .swal2-title {
        font-size: 1.6rem !important;
        font-weight: 700 !important;
        color: #00d4ff !important;
        margin-bottom: 1rem !important;
    }
    .swal-popup-custom .swal2-html-container {
        font-size: 1rem !important;
        color: #ccc !important;
    }
    .swal-confirm-login {
        background: linear-gradient(135deg, #3b82f6, #2563eb) !important;
        color: white !important;
        font-weight: bold !important;
        padding: 0.75rem 1.5rem !important;
        border-radius: 10px !important;
        transition: 0.2s ease !important;
    }
    .swal-confirm-login:hover {
        background: linear-gradient(135deg, #2563eb, #1d4ed8) !important;
        transform: translateY(-2px);
    }
    .swal-cancel-register {
        background: linear-gradient(135deg, #33f98f, #19e767) !important;
        color: black !important;
        font-weight: bold !important;
        padding: 0.75rem 1.5rem !important;
        border-radius: 10px !important;
        transition: 0.2s ease !important;
    }
    .swal-cancel-register:hover {
        background: linear-gradient(135deg, #19e767, #0fcf60) !important;
        transform: translateY(-2px);
    }
    .swal2-icon.swal2-info {
        border-color: #00d4ff !important;
        color: #00d4ff !important;
        font-size: 1.5rem !important;
    }
    
    /* Atur wadah tombol agar menggunakan Flexbox dan berbaris horizontal */
    .swal-popup-custom .swal2-actions {
        display: flex;
        flex-direction: row !important; /* Paksa tata letak baris horizontal */
        justify-content: center;       /* Pusatkan kedua tombol */
        width: 100%;
        gap: 1rem;                     /* Beri jarak 1rem antar tombol */
    }
    
    /* Atur agar setiap tombol mengisi ruang yang tersedia secara merata */
    .swal-popup-custom .swal-button {
        flex-grow: 1;         /* Biarkan tombol membesar mengisi ruang */
        margin: 0 !important; /* Hapus margin asli agar 'gap' berfungsi sempurna */
    }

</style>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const saveVideoButton = document.getElementById('save-video-button');
        const saveModal = document.getElementById('save-to-playlist-modal');
        const playlistContainer = document.getElementById('playlist-checkbox-container');
        const saveToPlaylistForm = document.getElementById('save-to-playlist-form');
        const videoElement = document.getElementById('video');
    
        if (!saveVideoButton || !saveModal || !videoElement) return;
    
        saveVideoButton.addEventListener('click', async () => {
            const isLoggedIn = saveVideoButton.getAttribute('data-is-logged-in') === 'true';
        
            if (isLoggedIn) {
                const videoId = videoElement.getAttribute('data-video-id');
                if (!videoId) {
                    Swal.fire('Error', 'Video ID not found.', 'error');
                    return;
                }
                document.getElementById('modal-video-id-input').value = videoId;
                saveModal.style.display = 'flex';
                playlistContainer.innerHTML = '<p class="text-gray-400 text-center py-4"><i class="bi bi-arrow-repeat spin"></i> Loading your playlists...</p>';
        
                const formData = new FormData();
                formData.append('action', 'get_video_playlists');
                formData.append('video_id', videoId);
                formData.append('csrf_token', '<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>');
        
                try {
                    const response = await fetch('/dashboard/playlists.php', { method: 'POST', body: formData, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    const result = await response.json();
                    if (result.status === 'success') {
                        playlistContainer.innerHTML = '';
                        const allPlaylists = result.data.all;
                        const memberOfIds = new Set(result.data.member_of);
                        if (allPlaylists.length === 0) {
                            playlistContainer.innerHTML = `<p class="text-gray-400 text-center py-4">You don't have any playlists yet.</p>`;
                        } else {
                            allPlaylists.forEach(playlist => {
                                const isChecked = memberOfIds.has(playlist.id);
                                const checkboxHTML = `<label><input type="checkbox" name="playlist_ids[]" value="${playlist.id}" ${isChecked ? 'checked' : ''}><span>${escapeHTML(playlist.title)}</span></label>`;
                                playlistContainer.insertAdjacentHTML('beforeend', checkboxHTML);
                            });
                        }
                    } else {
                        playlistContainer.innerHTML = `<p class="text-red-400 text-center py-4">Error: ${result.message}</p>`;
                    }
                } catch (error) {
                    console.error('Fetch error:', error);
                    playlistContainer.innerHTML = `<p class="text-red-400 text-center py-4">Failed to connect to server.</p>`;
                }
            } else {
                const returnUrl = encodeURIComponent(window.location.href);
                Swal.fire({
                    title: 'Restricted Access',
                    html: '<p style="margin:0">You must <strong>log in</strong> or <strong>sign up</strong> to save this video.</p>',
                    icon: 'info',
                    showCancelButton: true,
                    confirmButtonText: '<i class="bi bi-box-arrow-in-right"></i> Log In',
                    cancelButtonText: 'Create Account',
                    reverseButtons: true,
                    customClass: {
                        popup: 'swal-popup-custom',
                        confirmButton: 'swal-button swal-confirm-login',
                        cancelButton: 'swal-button swal-cancel-register'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = `/auth/login.php?redirect_url=${returnUrl}`;
                    } else if (result.dismiss === Swal.DismissReason.cancel) {
                        window.location.href = `/auth/register.php?redirect_url=${returnUrl}`;
                    }
                });
            }
        });
    
        const closeModal = () => {
            saveModal.style.display = 'none';
        };
        saveModal.addEventListener('click', (e) => {
            if (e.target === saveModal) closeModal();
        });
    
        saveToPlaylistForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const saveButton = document.getElementById('save-video-to-playlist-btn');
            saveButton.disabled = true;
            saveButton.innerHTML = '<i class="bi bi-hourglass-split"></i> Saving...';
    
            const formData = new FormData(saveToPlaylistForm);
    
            try {
                const response = await fetch('/dashboard/playlists.php', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const result = await response.json();
    
                if (result.status === 'success') {
                    closeModal();
                    Swal.fire({
                        icon: 'success',
                        title: 'Saved!',
                        text: 'Playlist changes have been saved.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire('Failed', result.message, 'error');
                }
            } catch (error) {
                console.error('Submit error:', error);
                Swal.fire('Error', 'Failed to connect to server. Please try again.', 'error');
            } finally {
                saveButton.disabled = false;
                saveButton.innerHTML = '<i class="bi bi-save"></i> Save Changes';
            }
        });
    
        function escapeHTML(str) {
            const p = document.createElement('p');
            p.appendChild(document.createTextNode(str));
            return p.innerHTML;
        }
        
        const spinStyle = document.createElement('style');
        spinStyle.textContent = `@keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } } .spin { animation: spin 1s linear infinite; }`;
        document.head.appendChild(spinStyle);
    });
</script>

</body>
</html>