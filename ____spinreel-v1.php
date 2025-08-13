<?php
// ** HEADER KEAMANAN ** //
header("X-Robots-Tag: noindex, nofollow", true);
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
header("Content-Security-Policy: frame-ancestors 'self';");
header_remove('X-Powered-By');
header_remove('Server');

// ** KONFIGURASI AWAL ** //
session_start(); // Mulai sesi untuk melacak pengguna
include 'include/config.php'; // Pastikan file config.php berisi konfigurasi Redis dan direktori video

$uploadDirectory = './uploads/'; // Direktori penyimpanan video

// ** FUNGSI KONEKSI REDIS ** //
function connectToRedis() {
    $redis = new Redis();
    try {
        $redis->pconnect('127.0.0.1', 6379, 2.5); // Timeout 2.5 detik
        $redis->auth('##2jandamuda!!@@'); // Ganti dengan password Redis Anda
        return $redis;
    } catch (Exception $e) {
        error_log("Redis connection error: " . $e->getMessage());
        header('HTTP/1.1 500 Internal Server Error');
        exit('Service Unavailable: Unable to connect to Redis.');
    }
}

// ** FUNGSI UNTUK MEMPERBARUI DAFTAR VIDEO DI REDIS ** //
function updateVideoList($redis, $directory) {
    $cacheKey = "video_list";
    $files = [];

    if (!is_dir($directory) || !is_readable($directory)) {
        error_log("Error: Directory '$directory' does not exist or is not readable.");
        return [];
    }

    if ($handle = opendir($directory)) {
        while (false !== ($entry = readdir($handle))) {
            if (pathinfo($entry, PATHINFO_EXTENSION) === 'mp4' && $entry !== '.' && $entry !== '..') {
                $files[] = $entry;
            }
        }
        closedir($handle);
    }

    sort($files);

    if (!empty($files)) {
        $redis->setex($cacheKey, 86400 * 7, json_encode($files)); // Cache selama 7 hari
        error_log("Video list updated in Redis: " . json_encode($files));
    } else {
        error_log("No MP4 files found in the directory '$directory'.");
    }

    return $files;
}

// ** KONEKSI REDIS ** //
try {
    $redis = connectToRedis();
} catch (Exception $e) {
    error_log("Redis connection error: " . $e->getMessage());
    header('HTTP/1.1 500 Internal Server Error');
    exit('Service Unavailable: Unable to connect to Redis.');
}

// ** MENGAMBIL DAFTAR VIDEO ** //
$videoListKey = "video_list";
$videoList = $redis->get($videoListKey);

if (!$videoList) {
    $videoList = updateVideoList($redis, $uploadDirectory);
} else {
    $videoList = json_decode($videoList, true);
}

if (empty($videoList)) {
    error_log("No videos available to display.");
    header('HTTP/1.1 404 Not Found');
    exit('Tidak ada video yang tersedia.');
}

// ** PELACAKAN VIDEO YANG SUDAH DITAMPILKAN ** //
$sessionKey = 'viewed_videos_' . session_id(); // Melacak berdasarkan sesi pengguna
$viewedVideos = $redis->get($sessionKey);
$viewedVideos = $viewedVideos ? json_decode($viewedVideos, true) : [];

// ** MEMILIH VIDEO ACAK TANPA PENGULANGAN ** //
$availableVideos = array_diff($videoList, $viewedVideos);

if (!empty($availableVideos)) {
    $randomIndex = array_rand($availableVideos);
    $selectedVideo = $availableVideos[$randomIndex];
} else {
    // Reset daftar video yang dilihat jika semua video sudah ditampilkan
    $viewedVideos = [];
    $redis->set($sessionKey, json_encode($viewedVideos));
    $randomIndex = array_rand($videoList);
    $selectedVideo = $videoList[$randomIndex];
}

// ** PERBARUI DAFTAR VIDEO YANG DILIHAT ** //
$viewedVideos[] = $selectedVideo;
$redis->setex($sessionKey, 86400, json_encode($viewedVideos)); // Cache selama 1 hari

// ** MEMILIH METADATA VIDEO ** //
$metadataKey = "video_metadata_$selectedVideo";
$videoMetadata = $redis->get($metadataKey);

if (!$videoMetadata) {
    // Jika metadata tidak ada, buat metadata default
    $videoMetadata = [
        'filename' => $selectedVideo,
        'title' => htmlspecialchars('Spin for a New Video', ENT_QUOTES, 'UTF-8'),
        'description' => htmlspecialchars('Hit the button and let the magic happen! Each spin brings you a surprise video randomly selected just for you.', ENT_QUOTES, 'UTF-8'),
    ];
    $redis->setex($metadataKey, 86400, json_encode($videoMetadata));
    error_log("Generated default metadata for video: " . $selectedVideo);
} else {
    $videoMetadata = json_decode($videoMetadata, true);
}

// ** MEMASTIKAN FILE VIDEO ADA DI SERVER ** //
$videoPath = $uploadDirectory . $videoMetadata['filename'];
if (!file_exists($videoPath)) {
    error_log("Video file not found: " . $videoPath);
    header('HTTP/1.1 404 Not Found');
    exit('File video tidak ditemukan.');
}

// ** MEMPERBARUI JUMLAH TAMPILAN VIDEO ** //
$viewsKey = "video_views_$selectedVideo";
$redis->incr($viewsKey);

// ** AMBIL URL SAAT INI ** //
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$currentURL = htmlspecialchars($protocol . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php echo htmlspecialchars($seoData['title'] ?? 'SpinReel - Discover Random Videos Instantly!', ENT_QUOTES, 'UTF-8'); ?>
    </title>
    <link rel="canonical" href="<?php echo htmlspecialchars($currentURL, ENT_QUOTES, 'UTF-8'); ?>" />
    <meta name="description"
        content="<?php echo htmlspecialchars($seoData['description'] ?? 'SpinReel lets you spin and discover surprise videos in just one click. Embrace the thrill of randomness!', ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="keywords"
        content="<?php echo htmlspecialchars($seoData['keywords'] ?? 'SpinReel, random videos, surprise videos, video roulette, discover videos', ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:title"
        content="<?php echo htmlspecialchars($seoData['og_title'] ?? 'SpinReel - Discover Random Videos Instantly!', ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:description"
        content="<?php echo htmlspecialchars($seoData['og_description'] ?? 'SpinReel brings the excitement of discovering random videos curated just for you. Try your luck now!', ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($seoData['og_url'] ?? $currentURL, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:image"
        content="<?php echo htmlspecialchars($seoData['og_image'] ?? 'https://pidey.co/assets/img/pidey-co.webp', ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title"
        content="<?php echo htmlspecialchars($seoData['twitter_title'] ?? 'SpinReel - Discover Random Videos Instantly!', ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="twitter:description"
        content="<?php echo htmlspecialchars($seoData['twitter_description'] ?? 'Feeling adventurous? SpinReel brings you random videos with every click. Spin, watch, repeat!', ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="twitter:image"
        content="<?php echo htmlspecialchars($seoData['twitter_image'] ?? 'https://pidey.co/assets/img/pidey-co.webp', ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="icon" type="image/png" href="https://pidey.co/assets/img/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="https://pidey.co/assets/img/favicon.svg" />
    <link rel="shortcut icon" href="https://pidey.co/assets/img/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="https://pidey.co/assets/img/apple-touch-icon.png" />
    <link rel="manifest" href="https://pidey.co/assets/img/site.webmanifest" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://cdn.plyr.io/3.7.8/plyr.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/head-video.css?v=2.014">
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-82H37J3P93"></script>
    <script>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
        dataLayer.push(arguments);
    }
    gtag('js', new Date());
    gtag('config', 'G-82H37J3P93');
    </script>
    <!-- Google Tag Manager -->
    <script>
    (function(w, d, s, l, i) {
        w[l] = w[l] || [];
        w[l].push({
            'gtm.start': new Date().getTime(),
            event: 'gtm.js'
        });
        var f = d.getElementsByTagName(s)[0],
            j = d.createElement(s),
            dl = l != 'dataLayer' ? '&l=' + l : '';
        j.async = true;
        j.src =
            'https://www.googletagmanager.com/gtm.js?id=' + i + dl;
        f.parentNode.insertBefore(j, f);
    })(window, document, 'script', 'dataLayer', 'GTM-MBG9BBQ6');
    </script>
    <!-- End Google Tag Manager -->
</head>

<body class="bg-gray-100">
    <!-- Google Tag Manager (noscript) -->
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-MBG9BBQ6" height="0" width="0"
            style="display:none;visibility:hidden"></iframe></noscript>
    <!-- End Google Tag Manager (noscript) -->
    <header class="bg-white shadow py-4">
        <nav class="container mx-auto px-4 max-w-screen-xl flex justify-between items-center">
            <div class="text-black text-xl header-title flex items-center">
                <a href="/" class="text-black">
                    <?php echo htmlspecialchars($titleHeader, ENT_QUOTES, 'UTF-8'); ?>
                </a>
                <a href="/" class="text-black text-xs header-title2">
                    <?php echo htmlspecialchars($titleHeaderTiny, ENT_QUOTES, 'UTF-8'); ?>
                </a>
            </div>
            <div class="relative flex items-center menu-wrapper">
                <a href="/" id="upload-btn"
                    class="flex items-center justify-center gap-1 px-2 py-1 text-xs text-white bg-gradient-to-r from-blue-500 to-indigo-600 rounded shadow hover:from-blue-600 hover:to-indigo-700 transition-all duration-300 ease-in-out mr-4">
                    <i class="bi bi-cloud-upload text-sm"></i>
                    <span>Upload</span>
                </a>
                <button id="menu-toggle" class="block text-black">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
                <ul id="menu"
                    class="absolute right-0 mt-2 py-2 bg-white border rounded shadow-xl menu-content md:relative md:border-none md:shadow-none md:flex md:space-x-4 md:mt-0">
                    <li><a href="/" class="block px-4 py-2 text-black">Home</a></li>
                    <li><a href="./page/privacy.php" class="block px-4 py-2 text-black">Privacy Policy</a></li>
                    <li><a href="./page/tos.php" class="block px-4 py-2 text-black">Term of Service</a></li>
                    <li><a href="./page/contact.php" class="block px-4 py-2 text-black">Contact Us</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <div class="mt-8 flex justify-center">
        <div class="video">
            <video id="video" data-video-id="<?php echo htmlspecialchars($selectedVideo, ENT_QUOTES, 'UTF-8'); ?>">
                <source src="<?php echo htmlspecialchars($videoPath, ENT_QUOTES, 'UTF-8'); ?>" type="video/mp4">
                Your browser does not support the video tag.
            </video>
        </div>
    </div>

    <div class="mt-8 text-center">
        <button id="refresh-button"
            class="bg-gradient-to-r from-purple-500 to-indigo-500 text-white px-6 py-3 rounded-lg shadow-lg hover:shadow-xl transform hover:scale-105 transition duration-300 ease-in-out focus:outline-none focus:ring-4 focus:ring-indigo-300"
            onclick="location.reload();">
            🎥 Spin for a New Video
        </button>
    </div>

    <main class="container mx-auto px-4 py-10">
        <div class="bg-white p-6 rounded-lg shadow-md max-w-xl mx-auto">
            <div class="mt-6">
                <h2 class="text-xl font-semibold text-gray-800 text-center mb-4">
                    <?php echo htmlspecialchars($videoMetadata['title'], ENT_QUOTES, 'UTF-8'); ?>
                </h2>
                <div class="text-sm text-gray-600 text-center leading-relaxed">
                    <?php echo nl2br(htmlspecialchars($videoMetadata['description'], ENT_QUOTES, 'UTF-8')); ?>
                </div>
            </div>
            <div class="mt-6 text-center">
                <div class="flex justify-center items-center space-x-2">
                    <input id="video-url" type="text" readonly
                        value="<?php echo htmlspecialchars(basename($videoPath), ENT_QUOTES, 'UTF-8'); ?>"
                        class="bg-gray-100 border border-gray-300 rounded-lg p-2 text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <button id="copy-button"
                        class="bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        Copy
                    </button>
                </div>
                <div class="mt-4">
                    <button id="report-button"
                        class="border border-red-500 text-red-500 px-4 py-2 rounded-lg hover:bg-red-500 hover:text-white focus:outline-none focus:ring-2 focus:ring-red-500">
                        Report
                    </button>
                </div>
            </div>
        </div>
    </main>

    <?php include 'include/footer-video.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.plyr.io/3.7.8/plyr.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
    const email = <?php echo json_encode($emailReport); ?>;
    </script>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const player = new Plyr('#video', {
            captions: {
                active: true
            },
            controls: ['play-large', 'play', 'progress', 'current-time', 'duration', 'volume', 'download',
                'settings', 'airplay', 'fullscreen'
            ]
        });

        const video = document.getElementById('video');
        if (video) {
            video.addEventListener('play', () => {
                const videoFrame = document.querySelector('.video-frame');
                if (videoFrame) {
                    videoFrame.classList.add('video-playing');
                }
            });
        }

        const menuToggle = document.getElementById('menu-toggle');
        if (menuToggle) {
            menuToggle.addEventListener('click', function() {
                const menu = document.getElementById('menu');
                if (menu) {
                    menu.style.display = (menu.style.display === 'none' || menu.style.display === '') ?
                        'block' : 'none';
                }
            });
        }

        window.addEventListener('resize', function() {
            const menu = document.getElementById('menu');
            if (menu && window.innerWidth >= 768) {
                menu.style.display = 'none';
            }
        });

        const uploadButton = document.getElementById('upload-btn');
        const videoInput = document.getElementById('video-input');
        if (uploadButton && videoInput) {
            uploadButton.addEventListener('click', () => {
                videoInput.click();
            });
        }
    });
    </script>

    <script>
    function getVisitCount() {
        let visitCount = localStorage.getItem('visitCount_spinreel') || 0;
        visitCount = parseInt(visitCount, 10) + 1;
        localStorage.setItem('visitCount_spinreel', visitCount);
        return visitCount;
    }

    function getAdLink(visitCount) {
        const links = [{
            url: 'https://www.effectiveratecpm.com/w9e5qjt13j?key=fc14a8c4ef34025aa10e8792db17908d',
            weight: 50
        }, {
            url: 'https://www.effectiveratecpm.com/w9e5qjt13j?key=fc14a8c4ef34025aa10e8792db17908d',
            weight: 50
        }];

        if (links.length === 0) {
            console.error('Ad links array is empty. Falling back to default URL.');
            return 'https://t.co/8WMhemyDjK';
        }

        const index = Math.floor(((visitCount - 1) / 4) % links.length);
        const selectedLink = links[index]?.url;

        if (!selectedLink) {
            console.error('No valid ad link available. Falling back to default URL.');
            return 'https://t.co/CWbzpN3tYV';
        }

        return selectedLink;
    }

    $(document).ready(function() {
        const visitCount = getVisitCount();
        if (visitCount % 4 === 0) {
            $('body').addClass('xepo_ads');
        }
    });

    $(document).on('click', '.xepo_ads', function() {
        $(this).removeClass('xepo_ads');
        const visitCount = getVisitCount();
        const adLink = getAdLink(visitCount);
        const newWindow = window.open(adLink, '_blank') || window.open('https://t.co/CWbzpN3tYV', '_blank');
    });
    </script>

    <script>
    const copyButton = document.getElementById('copy-button');
    const reportButton = document.getElementById('report-button');
    const videoUrlInput = document.getElementById('video-url');

    if (copyButton && videoUrlInput) {
        copyButton.addEventListener('click', function() {
            navigator.clipboard.writeText(videoUrlInput.value).then(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'URL Copied!',
                    text: 'Video URL has been copied to clipboard.',
                    timer: 1500,
                    showConfirmButton: false
                });
            }).catch(err => console.error('Failed to copy text: ', err));
        });
    }

    if (reportButton) {
        reportButton.addEventListener('click', function() {
            Swal.fire({
                title: 'Report Video',
                html: `<p>Are you sure you want to report this video?</p>
                       <div style="background-color: #fff3cd;color: #856404;padding: 10px;border: 1px solid #ffeeba;border-radius: 5px;font-size: 12px;margin-top: 10px;"><strong>Note:</strong> Please do not use the website's built-in browser to access this page. For the best experience, use Chrome or a similar browser, as some functions may not work properly with the built-in browser.</div>
                       <div style="background-color: #f8f9fa;color: #6c757d;padding: 10px;border: 1px solid #dee2e6;border-radius: 5px;font-size: 12px;margin-top: 10px;">You can also send an email to <a href="mailto:${email}" style="color: #007bff;text-decoration: none;">${email}</a>. We usually take action within 24 hours.</div>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, Report It'
            }).then((result) => {
                if (result.isConfirmed) {
                    const email = <?php echo json_encode($emailReport); ?>;
                    const videoUrl = window.location.href;
                    const subject = 'Video Report';
                    const body = `Video URL: ${videoUrl}\n\nReason:\n\nInstructions:\n\n[To expedite the investigation process, please provide a detailed reason for reporting this video. Include a reason.]`;
                    window.location.href =
                        `mailto:${email}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(
                                                body)}`;
                }
            });
        });
    }
    </script>
    <!-- Histats.com  START  (aync)-->
    <script type="text/javascript">
    var _Hasync = _Hasync || [];
    _Hasync.push(['Histats.start', '1,4136966,4,0,0,0,00010000']);
    _Hasync.push(['Histats.fasi', '1']);
    _Hasync.push(['Histats.track_hits', '']);
    (function() {
        var hs = document.createElement('script');
        hs.type = 'text/javascript';
        hs.async = true;
        hs.src = ('//s10.histats.com/js15_as.js');
        (document.getElementsByTagName('head')[0] || document.getElementsByTagName('body')[0]).appendChild(hs);
    })();
    </script>
    <!-- Histats.com  END  -->
</body>
</html>
<?php
// Tutup koneksi Redis
$redis->close();
?>