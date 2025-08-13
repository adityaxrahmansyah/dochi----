<?php
// FILE: safepage.php (FINAL - Gabungan Desain Menarik, Alur Iklan/CAPTCHA, & Responsivitas Mobile)

// Error Reporting (Hanya untuk Development, matikan di Production)
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

// Pastikan file konfigurasi ada dan dimuat
require_once './config/config.php'; // Berisi koneksi DB ($db)
require_once './config/domain_config.php'; // Berisi BASE_URL

// --- 1. KONFIGURASI HALAMAN ---
$videoId = $_GET['id'] ?? ''; // ID video dari parameter URL
// Site Key Cloudflare Turnstile Anda
$turnstileSiteKey = '0x4AAAAAAA9wNspt29o2QkM5'; 
// URL Direct Link Adsterra (digunakan untuk iklan pertama dan opsional, saat download)
$adsterraDirectLink = 'https://gangconditionssidewalk.com/xt08b4wry?key=616b8b8f7bc6f40129322bb93bad609f'; 
// URL Direct Link Adsterra untuk iklan kedua (setelah CAPTCHA), bisa sama atau beda
$adsterraDirectLinkTwo = 'https://gangconditionssidewalk2.com/xt08b4wry?key=616b8b8f7bc6f40129322bb93bad609f'; 

// --- 2. VALIDASI & PENGAMBILAN DATA VIDEO DARI DATABASE ---
// Validasi ID video: tidak boleh kosong dan hanya berisi alphanumeric, underscore, dan hyphen
if (empty($videoId) || !preg_match('/^[a-zA-Z0-9_-]+$/', $videoId)) {
    header("Location: /page/404.php?error=invalid_id");
    exit;
}

try {
    // Siapkan dan eksekusi query untuk mendapatkan filename dan title
    $stmt = $db->prepare("SELECT filename, title FROM videos WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $videoId]);
    $video = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Logging kesalahan database
    error_log("Safepage DB Error: " . $e->getMessage());
    header("HTTP/1.1 500 Internal Server Error"); // Kirim status 500
    die("A database error occurred."); // Tampilkan pesan error umum
}

// Cek apakah video ditemukan dan filename tidak kosong
if (!$video || empty($video['filename'])) {
    header("Location: /page/404.php?error=not_found");
    exit;
}

$videoFilename = $video['filename'];
// Gunakan judul dari database, jika tidak ada atau kosong, gunakan 'Download File'
$videoTitle = $video['title'] ?? 'Download File'; 

// --- 3. VERIFIKASI KEBERADAAN FILE DI SERVER ---
$serverFilePath = './uploads/' . $videoFilename;
if (!file_exists($serverFilePath)) {
    error_log("File not found on disk for ID {$videoId}: {$serverFilePath}");
    header("Location: /page/404.php?error=file_missing");
    exit;
}

// --- 4. SIAPKAN URL DOWNLOAD FINAL UNTUK CLIENT ---
// Disarankan menggunakan rawurlencode untuk menangani spasi atau karakter khusus di nama file
$videoDownloadUrl = BASE_URL . '/uploads/' . rawurlencode($videoFilename);

// --- 5. LOGIKA IKLAN BANNER TAMBAHAN (OPSIONAL) ---
// Fungsi ini mengelola pengambilan iklan dari direktori 'ads' dan file 'ads_config.php'
function getRandomAdsImproved($maxAds = 2, $adsDir = 'ads') {
    $configFile = 'ads_config.php';
    if (!file_exists($configFile)) {
        return [];
    }

    $adsConfig = include $configFile; 
    if (!is_array($adsConfig) || empty($adsConfig)) {
        return [];
    }

    $imageFiles = glob($adsDir . '/*.{jpg,jpeg,png}', GLOB_BRACE);
    if (empty($imageFiles)) return [];

    $finalAds = [];
    $matchedAds = [];

    foreach ($imageFiles as $imagePath) {
        $filename = basename($imagePath);
        if (isset($adsConfig[$filename])) {
            $matchedAds[] = ['image' => htmlspecialchars($imagePath), 'url' => htmlspecialchars($adsConfig[$filename])];
        }
    }

    if (!empty($matchedAds)) {
        shuffle($matchedAds); 
        $finalAds = array_slice($matchedAds, 0, min($maxAds, count($matchedAds)));
    } else {
        shuffle($imageFiles);
        $adsConfigValues = array_values($adsConfig); 
        shuffle($adsConfigValues);

        for ($i = 0; $i < min($maxAds, count($imageFiles), count($adsConfigValues)); $i++) {
            $finalAds[] = ['image' => htmlspecialchars($imageFiles[$i]), 'url' => htmlspecialchars($adsConfigValues[$i])];
        }
    }
    
    return $finalAds;
}
$adsImages = getRandomAdsImproved();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download: <?php echo htmlspecialchars($videoTitle); ?> - Dochi.co</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

    <link rel="stylesheet" href="/assets/css/safepage-style.css?v=1.06">
    <link rel="stylesheet" href="assets/css/head-v2.css?v=1.05"> 
    
    <script id="turnstile-script" src="https://challenges.cloudflare.com/turnstile/v0/api.js?onload=onloadTurnstileCallback" async defer></script>

</head>
<body>
    <div class="tech-bg"></div>
    <?php include 'include/new-header.php'; ?>

    <main>
        <div class="container mx-auto px-6">
            <div class="max-w-4xl mx-auto">
                <div class="download-card">
                    <h1 id="mainTitle" class="hero-title">Your Download is Being Prepared</h1>
                    <p id="mainSubtitle" class="hero-subtitle">Please wait while we securely generate your download link.</p>
                    
                    <div id="dynamicContentWrapper" class="dynamic-wrapper">
                        
                    </div>
                    
                    <div id="staticContent">
                         <?php if (!empty($adsImages)): ?>
                        <div class="ads-container">
                            <?php foreach ($adsImages as $ad): ?>
                                <div class="ad-card">
                                    <a href="<?php echo $ad['url']; ?>" target="_blank" rel="noopener noreferrer">
                                        <img src="<?php echo $ad['image']; ?>" alt="Advertisement" class="ad-image">
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <div class="info-box">
                            <h2 class="info-box-title">Download Instructions</h2>
                            <ul class="info-list">
                                <li>Please wait for the timers to complete to get your final download link.</li>
                                <li>For maximum speed, we recommend using a download manager like IDM.</li>
                                <li>All files on our server have been scanned and are 100% virus-free.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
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

    <template id="countdownTemplate">
        <div>
            <div id="timer" class="countdown-number"></div>
            <div class="countdown-label"></div>
        </div>
    </template>

    <template id="step2ButtonTemplate">
        <button class="action-button animate__animated animate__pulse">Continue to Download</button>
    </template>
    
    <template id="captchaTemplate">
        <div class="cf-turnstile" data-sitekey="<?php echo $turnstileSiteKey; ?>" data-callback="onCaptchaSuccess"></div>
    </template>
    
    <template id="finalDownloadButtonsTemplate">
        <div class="flex flex-col items-center gap-4 w-full px-4">
            <a id="mainDownloadButton" 
               href="<?php echo htmlspecialchars($videoDownloadUrl); ?>" 
               download="<?php echo htmlspecialchars($videoFilename); ?>" 
               class="action-button animate__animated animate__tada w-full max-w-sm">
               Start Download
            </a>
            <button class="action-button animate__animated animate__pulse animate__delay-1s w-full max-w-sm bg-blue-500 hover:bg-blue-600" data-ad-link="<?php echo $adsterraDirectLinkTwo; ?>">Click Here</button>
        </div>
    </template>
    
    <script>

        const adsterraDirectLink = '<?php echo $adsterraDirectLink; ?>';
        const adsterraDirectLinkTwo = '<?php echo $adsterraDirectLinkTwo; ?>';
        const turnstileSiteKey = '<?php echo $turnstileSiteKey; ?>';
        const videoDownloadUrl = '<?php echo htmlspecialchars($videoDownloadUrl); ?>';
        const videoFilename = '<?php echo htmlspecialchars($videoFilename); ?>';

        let isTurnstileScriptLoaded = false;    
        let isTurnstileReadyToRender = false;   

        const mainTitle = document.getElementById('mainTitle');
        const mainSubtitle = document.getElementById('mainSubtitle');
        const dynamicContentWrapper = document.getElementById('dynamicContentWrapper');
        const staticContent = document.getElementById('staticContent');

        const menuToggle = document.getElementById('menu-toggle');
        const mobileMenu = document.getElementById('mobile-menu');

        function onloadTurnstileCallback() {
            console.log('Turnstile: Script has loaded.');
            isTurnstileScriptLoaded = true;
            if (typeof turnstile !== 'undefined' && turnstile.render) {
                isTurnstileReadyToRender = true;
                console.log('Turnstile: Ready to render captchas.');
            } else {
                console.warn('Turnstile: Script loaded, but API not fully ready (check `turnstile` object).');
            }
        }

        window.onCaptchaSuccess = function(token) {
            console.log('Turnstile: CAPTCHA verification successful.');
            mainTitle.textContent = 'Verification Complete!';
            mainSubtitle.textContent = 'Click the button below to get your download link.';
            dynamicContentWrapper.innerHTML = ''; 
            showStep2ButtonAdAndCountdown();
        };


        function updateContent(templateId) {
            const template = document.getElementById(templateId);
            const contentNode = document.importNode(template.content, true);
            dynamicContentWrapper.innerHTML = ''; 
            dynamicContentWrapper.appendChild(contentNode); 
            return dynamicContentWrapper.firstElementChild;
        }

        function startCountdown(duration, onComplete, label) {
            const countdownElemWrapper = updateContent('countdownTemplate');
            const timerElement = countdownElemWrapper.querySelector('#timer');
            const labelElement = countdownElemWrapper.querySelector('.countdown-label');
            labelElement.textContent = label; 
            let timeLeft = duration;
            timerElement.textContent = timeLeft; 
            
            console.log(`Countdown: Starting from ${duration} seconds.`);
            const interval = setInterval(() => {
                timeLeft--;
                timerElement.textContent = timeLeft;
                if (timeLeft <= 0) {
                    clearInterval(interval); 
                    onComplete(); 
                }
            }, 1000); 
        }

        function renderTurnstileCaptcha() {
            mainTitle.textContent = 'Please Complete the Human Verification';
            mainSubtitle.innerHTML = 'This helps us prevent bots and ensure security.';
            
            updateContent('captchaTemplate'); 
            
            const captchaContainer = dynamicContentWrapper.querySelector('.cf-turnstile');
            if (captchaContainer) {
                turnstile.render(captchaContainer, {
                    sitekey: turnstileSiteKey, 
                    callback: window.onCaptchaSuccess, 
                });
                console.log('Turnstile: Rendered CAPTCHA widget.');
            } else {
                console.error('Turnstile: CAPTCHA container .cf-turnstile not found after template load.');
                mainTitle.textContent = 'Verification Error';
                mainSubtitle.textContent = 'The CAPTCHA display area could not be found. Please refresh the page.';
            }
        }

        function showCaptchaAfterInitialCountdown() {
            console.log('Flow: Showing CAPTCHA after initial countdown.');
            if (!isTurnstileReadyToRender) {
                console.warn('Turnstile: Not ready. Attempting fallback/reload.');
                mainTitle.textContent = 'Verification Error';
                mainSubtitle.textContent = 'The CAPTCHA script is still loading or failed to load. Please disable your ad-blocker or check your connection and refresh the page. Attempting to reload Turnstile...';
                dynamicContentWrapper.innerHTML = '';
                
                const existingScript = document.getElementById('turnstile-script');
                if (existingScript) existingScript.remove();
                
                const script = document.createElement('script');
                script.id = 'turnstile-script';
                script.src = `https://challenges.cloudflare.com/turnstile/v0/api.js?onload=onloadTurnstileCallback`;
                script.async = true;
                script.defer = true;
                document.head.appendChild(script);

                setTimeout(() => {
                    if (isTurnstileReadyToRender) { 
                        renderTurnstileCaptcha(); 
                    } else {
                        console.error('Turnstile: Still not ready after reload attempt. Fatal error.');
                        mainTitle.textContent = 'Fatal Error: CAPTCHA Not Available';
                        mainSubtitle.textContent = 'We are unable to load the human verification. Please try refreshing your browser or contacting support if the problem persists.';
                    }
                }, 2000);
                return;
            }
            renderTurnstileCaptcha();
        }

        function showStep2ButtonAdAndCountdown() {
            console.log('Flow: Showing "Continue to Download" button.');
            const button = updateContent('step2ButtonTemplate');
            button.addEventListener('click', () => {
                window.open(adsterraDirectLink, '_blank'); 
                
                mainTitle.textContent = 'Preparing Your Download Link...';
                mainSubtitle.textContent = 'Please wait while we finalize the process.';
                startCountdown(20, showFinalDownloadButtons, 'seconds remaining');
            });
        }

        function showFinalDownloadButtons() {
            console.log('Flow: Showing final download and ad buttons.');
            mainTitle.textContent = 'Download Ready!';
            mainSubtitle.textContent = 'Click the buttons below to proceed.';
            const buttonWrapper = updateContent('finalDownloadButtonsTemplate');

            const additionalOfferButton = buttonWrapper.querySelector('[data-ad-link]');
            if (additionalOfferButton) {
                additionalOfferButton.addEventListener('click', () => {
                    window.open(additionalOfferButton.dataset.adLink, '_blank');
                    console.log('Adsterra: Additional offer opened.');
                });
            }

            const mainDownloadButton = buttonWrapper.querySelector('#mainDownloadButton');
            if (mainDownloadButton) {
                mainDownloadButton.addEventListener('click', (event) => {
                    window.open(adsterraDirectLink, '_blank'); 
                    console.log('Adsterra: Redirect ad opened with main download.');
                });
            }
        }


        let isMenuOpen = false; 

        function toggleMenu(show) {
            isMenuOpen = show;
            mobileMenu.classList.toggle('hidden', !show); 
            mobileMenu.classList.toggle('show', show);  

            const svgIcon = menuToggle.querySelector('svg');
            if (show) {
                if (svgIcon) svgIcon.classList.add('rotate-90');
                menuToggle.classList.add('text-purple-600'); 
            } else {
                if (svgIcon) svgIcon.classList.remove('rotate-90');
                menuToggle.classList.remove('text-purple-600');
            }
        }

        function setupMobileMenu() {
            if (menuToggle && mobileMenu) {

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

            } else {
                console.warn("Mobile menu toggle elements not found. Check 'menu-toggle' and 'mobile-menu' IDs.");
            }
        }


        document.addEventListener('DOMContentLoaded', () => {
            console.log('DOM: Content loaded.');
            staticContent.classList.remove('hidden-element');

            setupMobileMenu();

            startCountdown(20, showCaptchaAfterInitialCountdown, 'seconds remaining');
        });
    </script>
</body>
</html>