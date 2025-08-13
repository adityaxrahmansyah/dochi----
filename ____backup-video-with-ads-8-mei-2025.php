<?php
include 'config/config.php';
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
$emailReport = 'abuse@dochi.co';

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
    <link rel="canonical" href="https://dochi.co">
    <meta name="description" content="<?php echo htmlspecialchars($seoData['description']); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($seoData['keywords']); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($seoData['og_title']); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($seoData['og_description']); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($seoData['og_url']); ?>">
    <meta property="og:type" content="website">
    <meta property="og:image" content="https://dochi.co/assets/img/dochi-co.webp">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="https://dochi.co/assets/img/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="https://dochi.co/assets/img/favicon.svg" />
    <link rel="shortcut icon" href="https://dochi.co/assets/img/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="https://dochi.co/assets/img/apple-touch-icon.png" />
    <link rel="manifest" href="https://dochi.co/assets/img/site.webmanifest" />

    <!-- External CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://cdn.plyr.io/3.7.8/plyr.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">

    <style>
        /* Root Variables */
        :root {
            --primary-gradient: linear-gradient(135deg, #6366f1 0%, #a855f7 50%, #ec4899 100%);
            --hover-gradient: linear-gradient(135deg, #4f46e5 0%, #9333ea 50%, #db2777 100%);
        }

        /* General Styles */
        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Header & Navigation */
        .vibrant-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(229, 231, 235, 1);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 50;
        }

        .brand-logo {
            font-family: 'Inter', sans-serif;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            transition: all 0.3s ease;
        }

        /* Mobile Menu Styles */
        #mobile-menu {
            position: absolute;
            top: 64px;
            /* Adjusted from header height */
            left: 0;
            right: 0;
            background: white;
            z-index: 49;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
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

        .nav-link {
            position: relative;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.3s ease;
            color: #4B5563;
        }

        .nav-link:hover {
            background: rgba(99, 102, 241, 0.1);
            color: #6366f1;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -4px;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--primary-gradient);
            transition: width 0.3s ease, left 0.3s ease;
        }

        .nav-link:hover::after {
            width: 70%;
            left: 15%;
        }

        /* Video Container */
        .video {
            max-width: 600px;
            height: auto;
            margin-top: 50px;
            margin-left: 20px;
            margin-right: 20px;
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            border-radius: 12px;
            overflow: hidden;
            background: linear-gradient(to bottom, rgba(0, 0, 0, 0) 50%, rgba(0, 0, 0, 0.9) 100%);
        }

        /* Ads Styles (Cards) */
        .ads-container {
            display: flex;
            justify-content: space-around; /* Space between ads */
            align-items: center;
            margin: 20px auto;
            flex-wrap: nowrap; /* Prevent wrapping */
            overflow-x: auto; /* Enable horizontal scrolling */
            -webkit-overflow-scrolling: touch; /* Smooth scrolling on iOS */
            width: 95%; /* Full-width container on mobile */
            max-width: 600px; /* Max width for larger screens */
            padding: 10px 0; /* Add padding around the scrolling area */
        }

        .ad-card {
            flex: 0 0 auto; /* Do not grow, shrink, or wrap */
            width: calc(50% - 10px); /* Two ads per row with spacing */
            max-width: 400px; /* Set a maximum width for each ad */
            background-color: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            transition: transform 0.3s ease-in-out, box-shadow 0.3s ease-in-out;
            margin: 10px 5px; /* Adjust margin for spacing */
            transform: scale(0.9); /* Slightly smaller for better fit on mobile */
        }

        .ad-card:hover {
            transform: translateY(-5px) scale(0.95);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        .ad-image {
            width: 100%;
            height: auto;
            display: block;
        }
        
        /* Optional: Add these styles to make the click effect more pronounced */
        .video-card a:active img {
            transform: scale(0.98);
        }
        
        .video-card a:focus {
            outline: 2px solid #4F46E5;
            outline-offset: 2px;
        }

        /* Responsive Design */
        @media (max-width: 767px) {
            .ads-container {
                width: 95%; /* Adjust container width on mobile */
            }

            /*.ad-card {
                width: calc(50% - 10px); /* Two ads per row on smaller screens */
              /*  margin: 5px; /* Adjust margin for spacing * /
             }*/
             
            .text-gray-600 a {
                max-width: 150px; /* Panjang tampilan maksimum yang lebih kecil untuk seluler */
                font-size: 0.9em; /* Ukuran font yang lebih kecil */
            } 
        }
        
        .text-gray-600 a {
            display: inline-block; /* Penting untuk width berfungsi */
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
            max-width: 200px; /* Sesuaikan sesuai kebutuhan Anda */
        }
        
        
    </style>
</head>

<body class="bg-gradient-to-b from-purple-50 to-indigo-50">
    <!-- Header -->
    <header class="vibrant-header">
        <nav class="container mx-auto px-4 sm:px-6 lg:px-8 relative">
            <div class="flex items-center justify-between h-16">
                <!-- Logo -->
                <div class="flex-shrink-0 flex items-center">
                    <a href="/" class="brand-logo text-xl md:text-2xl flex items-center">
                        <span class="ml-2 md:ml-3 font-bold">Dochi.co</span>
                    </a>
                </div>

                <!-- Desktop Navigation -->
                <div class="hidden md:flex md:items-center md:space-x-6">
                    <a href="/" class="nav-link">Home</a>
                    <a href="./page/privacy.php" class="nav-link">Privacy</a>
                    <a href="./page/tos.php" class="nav-link">Terms</a>
                    <a href="./page/contact.php" class="nav-link">Contact</a>
                </div>

                <!-- Mobile Menu Button -->
                <button id="menu-toggle"
                    class="md:hidden p-2 rounded-md text-gray-700 hover:text-purple-600 hover:bg-gray-100 focus:outline-none transition-colors duration-200">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16m-16 6h16"></path>
                    </svg>
                </button>
            </div>

            <!-- Mobile Menu -->
            <div id="mobile-menu" class="hidden">
                <div class="px-4 py-2 space-y-1">
                    <a href="/"
                        class="block px-3 py-2 text-gray-700 hover:bg-gray-100 rounded transition-colors duration-200">Home</a>
                    <a href="./page/privacy.php"
                        class="block px-3 py-2 text-gray-700 hover:bg-gray-100 rounded transition-colors duration-200">Privacy</a>
                    <a href="./page/tos.php"
                        class="block px-3 py-2 text-gray-700 hover:bg-gray-100 rounded transition-colors duration-200">Terms</a>
                    <a href="./page/contact.php"
                        class="block px-3 py-2 text-gray-700 hover:bg-gray-100 rounded transition-colors duration-200">Contact</a>
                </div>
            </div>
        </nav>
    </header>

    <div class="mt-8 flex justify-center">
        <div class="video">
            <video id="video" style="aspect-ratio: auto;"
                data-video-id="<?php echo htmlspecialchars($videoData['id'], ENT_QUOTES, 'UTF-8'); ?>" controls
                poster="/uploads/<?php echo htmlspecialchars($videoData['poster'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                <source src="<?php echo htmlspecialchars($videoPath, ENT_QUOTES, 'UTF-8'); ?>" type="video/mp4">
                Browser Anda tidak mendukung tag video.
            </video>
        </div>
    </div>
    
    <div class="mt-6 text-center space-y-4">
        <div class="flex justify-center items-center space-x-2">
            <a href="/" id="upload-button"
                class="bg-purple-500 text-white px-4 py-2 rounded-lg hover:bg-purple-600 focus:outline-none focus:ring-2 focus:ring-purple-500">
                Upload Video
            </a>
    
            <a href="#" id="download-button"
                class="bg-green-500 text-white px-4 py-2 rounded-lg hover:bg-green-600 focus:outline-none focus:ring-2 focus:ring-green-500">
                Download Video
            </a>
        </div>

        <div class="flex justify-center items-center space-x-2">
            <input id="video-url" type="text" readonly value="<?= htmlspecialchars($currentURL); ?>"
                class="bg-gray-100 border border-gray-300 rounded-lg p-2 text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
            <button id="copy-button"
                class="bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500">
                Copy
            </button>
        </div>
    </div>

    <main class="container mx-auto px-4 py-10">
        <div class="bg-white p-6 rounded-lg shadow-md max-w-xl mx-auto">
            <div class="bg-gray-100 rounded-md p-4">
                <?php if (!empty($title)): ?>
                <h2 class="text-xl font-semibold text-gray-800 text-center mb-4"><?= $title; ?></h2>
                <?php else: ?>
                <div class="bg-gray-100 rounded-md p-4 text-center">
                    <p class="text-lg font-semibold text-gray-700 mb-2">🔥Get More Clicks🔥</p>
                    <p class="text-sm text-gray-500">Optimize Your Title, description & Links Now!</p>
                </div>
                <?php endif; ?>

                <?php if (!empty($description)): ?>
                <div class="text-sm text-gray-600 text-center leading-relaxed">
                    <?php
                        $allowedDomains = ['facebook.com', 'x.com', 'twitter.com', 't.me', 't.co', 'telegram.me', 'whatsapp.com', 'bit.ly', 'tinyurl.com', 'rebrand.ly', 'pidey.link', 'pidey.click'];

                        // Decode URL-encoded description
                        $decodedDescription = urldecode($description);

                        $formattedDescription = nl2br(
                            preg_replace_callback(
                                '/\b((https?:\/\/)?([\w.-]+\.[\w.-]+)\/[^\s]+)/i',
                                function ($matches) use ($allowedDomains) {
                                    $url = htmlspecialchars($matches[0], ENT_QUOTES, 'UTF-8');  // Sanitasi setiap link
                                    $domain = $matches[3]; // Extracted Domain
                                    $isAllowed = false;

                                    foreach ($allowedDomains as $allowed) {
                                        if (stripos($domain, $allowed) !== false) {
                                            $isAllowed = true;
                                            break;
                                        }
                                    }

                                    if ($isAllowed) {
                                        if (!preg_match('/^https?:\/\//', $url)) {
                                            $url = 'https://' . $url;  // Tambah https jika hilang
                                        }
                                        return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="nofollow noopener noreferrer" class="text-blue-500 underline">' . htmlspecialchars($matches[0], ENT_QUOTES, 'UTF-8') . '</a>';  // Double sanitasi untuk keamanan ekstra
                                    } else {
                                        return htmlspecialchars($matches[0], ENT_QUOTES, 'UTF-8'); // Or replace with a placeholder if you prefer not to show disallowed links.
                                    }
                                },
                                $decodedDescription // Gunakan $decodedDescription yang sudah didecode
                            )
                        );

                        echo $formattedDescription;
                        ?>
                </div>
                <?php else: ?>

                <div class="bg-gray-100 rounded-md p-4">
                    <p class="text-sm text-gray-600 leading-relaxed">
                        Craft a catchy title and add your promo, affiliate, or redirect link to grab attention and boost conversions instantly.
                    </p><br>
                    <p class="text-xs text-gray-500 leading-relaxed mt-1">
                        *Affiliate, promo, and redirect links are allowed as long as they comply with our guidelines.
                    </p>
                </div>
                <?php endif; ?>
                
            </div>
            <div class="mt-6 text-center">
                <!--<h3 class="text-lg font-semibold text-gray-700 mb-2">Share this video</h3>-->
                <div class="flex justify-center items-center space-x-4">
                    <a href="#" id="share-facebook" target="_blank" rel="noopener noreferrer"
                        class="text-blue-500 hover:text-blue-700">
                        <i class="bi bi-facebook text-2xl"></i>
                    </a>
                    <a href="#" id="share-whatsapp" target="_blank" rel="noopener noreferrer"
                        class="text-green-500 hover:text-green-700">
                        <i class="bi bi-whatsapp text-2xl"></i>
                    </a>
                    <a href="#" id="share-telegram" target="_blank" rel="noopener noreferrer"
                        class="text-blue-400 hover:text-blue-600">
                        <i class="bi bi-telegram text-2xl"></i>
                    </a>
                    <a href="#" id="share-twitter" target="_blank" rel="noopener noreferrer"
                        class="text-blue-300 hover:text-blue-500">
                        <i class="bi bi-twitter text-2xl"></i>
                    </a>
                </div>
            </div>
            <div class="mt-6 text-center">
                <div class="mt-4">
                    <button id="report-button"
                        class="border border-red-500 text-red-500 px-4 py-2 rounded-lg hover:bg-red-500 hover:text-white focus:outline-none focus:ring-2 focus:ring-red-500">
                        Report
                    </button>
                    <span class="ml-2 text-gray-600 font-medium views-count" id="view-count">👁
                        <?php echo htmlspecialchars($videoData['views'] ?? 0); ?> Views
                    </span>
                </div>
            </div>
        </div>
        
<div class="max-w-xl mx-auto mt-8">
    <!-- Related Videos Title -->
    <div class="mb-4 flex justify-center">
        <h3 class="inline-block text-xl font-bold border text-gray-800 px-4 py-1 rounded hover:bg-gray-100 transition-colors duration-300 cursor-pointer">Related Videos</h3>
    </div>
    
    <!-- Videos Container -->
    <?php if (!empty($adsImages)): ?>
        <div class="bg-white border border-gray-200 rounded-lg shadow-md p-6">
            <!-- Grid for the videos -->
            <div class="grid grid-cols-2 gap-6">
                <?php foreach ($adsImages as $ad): ?>
                    <div class="video-card transform transition-all duration-300 hover:scale-105 hover:shadow-lg">
                        <a href="<?php echo htmlspecialchars($ad['url']); ?>" target="_blank" rel="noopener noreferrer" 
                           class="block active:scale-95 transition-transform duration-150">
                            <div class="relative overflow-hidden rounded-md">
                                <!-- Main image with hover effect -->
                                <img src="<?php echo htmlspecialchars($ad['image']); ?>" 
                                     alt="Video thumbnail" 
                                     class="w-full h-auto rounded-md hover:brightness-90 transition-all duration-300" 
                                     loading="lazy">
                                
                                <!-- Play button overlay that becomes more visible on hover -->
                                <!--<div class="absolute inset-0 flex items-center justify-center opacity-80 hover:opacity-100 transition-opacity duration-300">-->
                                <!--    <div class="bg-black bg-opacity-40 hover:bg-opacity-60 rounded-full p-3 transition-all duration-300 transform hover:scale-110">-->
                                <!--        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="white">-->
                                <!--            <path d="M8 5v14l11-7z"/>-->
                                <!--        </svg>-->
                                <!--    </div>-->
                                <!--</div>-->

                                <!-- Optional: Hover overlay for additional effect -->
                                <div class="absolute inset-0 bg-black opacity-0 hover:opacity-20 transition-opacity duration-300 rounded-md"></div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

    </main>
    
    <?php include 'include/footer-video.php'; ?>
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="./assets/css/video.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.plyr.io/3.7.8/plyr.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    const email = <?php echo json_encode($emailReport); ?>;
    </script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const menuToggle = document.getElementById('menu-toggle');
        const mobileMenu = document.getElementById('mobile-menu');
        let isMenuOpen = false;

        // Toggle menu function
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

        // Menu toggle click handler
        menuToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleMenu(!isMenuOpen);
        });

        // Close menu when clicking outside
        document.addEventListener('click', (e) => {
            if (isMenuOpen && !menuToggle.contains(e.target) && !mobileMenu.contains(e.target)) {
                toggleMenu(false);
            }
        });

        // Handle resize events
        let resizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                if (window.innerWidth >= 768 && isMenuOpen) {
                    toggleMenu(false);
                }
            }, 250);
        });

        // Prevent menu from closing when clicking inside
        mobileMenu.addEventListener('click', (e) => {
            e.stopPropagation();
        });
    });
    </script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const video = document.querySelector('#video');

        if (!video) {
            console.error('Video element not found');
            return;
        }

        const player = new Plyr('#video', {
            captions: {
                active: true
            },
            volume: 1,
            controls: ['play-large', 'play', 'progress', 'current-time', 'duration', 'airplay', 'fullscreen'
            ]
        });

        const videoContainer = document.querySelector('.video-container');
        let videoIsPortrait = false;
        let lastTap = 0;
        let viewCounted = false;

        const isTouchDevice = 'ontouchstart' in window || navigator.maxTouchPoints > 0;
        let alertShown = false;

        let video_id = video.getAttribute('data-video-id');

        if (!video_id || video_id.trim() === '') {
            console.error("❌ Video ID is missing from the HTML element.");
            return;
        }

        video_id = video_id.trim();
        console.log('🎥 Video ID:', video_id);


        if (!video_id) {
            console.error("Video ID is missing from the HTML element.");
            return;
        }

        video.addEventListener('loadedmetadata', function() {
            videoIsPortrait = this.videoHeight > this.videoWidth;
            video.classList.toggle('portrait', videoIsPortrait);
        });

        const handleFullscreen = () => {
            if (document.fullscreenElement) {
                if (window.innerWidth <= 600 && !videoIsPortrait) {
                    screen.orientation ?.lock ?.('landscape').catch(console.error);
                }
            } else {
                screen.orientation ?.unlock ?.();
            }
        };

        player.on('enterfullscreen', handleFullscreen);
        player.on('exitfullscreen', handleFullscreen);
        document.addEventListener('fullscreenchange', handleFullscreen);

        if (videoContainer) {
            videoContainer.addEventListener('touchstart', (e) => {
                const currentTime = new Date().getTime();
                const tapLength = currentTime - lastTap;

                if (tapLength < 300 && tapLength > 0) {
                    if (!player.fullscreen.active) {
                        player.fullscreen.enter();
                    } else {
                        player.fullscreen.exit();
                    }
                    e.stopPropagation();
                }
                lastTap = currentTime;
            });
        }

        window.addEventListener('resize', () => {
            const menu = document.getElementById('menu');
            if (window.innerWidth >= 768 && menu) {
                menu.style.display = 'none';
            }
        });
    });
    </script>
    <script>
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
                           You can also send an email to <a href="mailto:abuse@dochi.co" style="color: #007bff; text-decoration: none;">abuse@dochi.co</a>. We usually take action within 24 hours.
                       </div>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, Report It'
            }).then((result) => {
                if (result.isConfirmed) {
                    const videoUrl = encodeURIComponent(window.location.href);
                    window.location.href = `https://dochi.co/page/report.php?video=${videoUrl}`;
                }
            });
        });
    }
    </script>
    
    <!--<script>-->
    <!--    function getVisitCount() {-->
    <!--        let visitCount = localStorage.getItem('visitCount_video') || 0;-->
    <!--        visitCount = parseInt(visitCount, 10) + 1;-->
    <!--        localStorage.setItem('visitCount_video', visitCount);-->
    <!--        return visitCount;-->
    <!--    }-->
    
    <!--    function getAdLink(visitCount) {-->
    <!--        const links = [{-->
    <!--            url: 'https://t.co/N9Bk5oPLgE',-->
    <!--            weight: 50-->
    <!--        }, {-->
    <!--            url: 'https://t.co/XD2juInsuV',-->
    <!--            weight: 50-->
    <!--        }];-->
    <!--        if (links.length === 0) {-->
    <!--            console.error('Ad links array is empty. Falling back to default URL.');-->
    <!--            return 'https://t.co/ZbZ7vbtZNm';-->
    <!--        }-->
    <!--        const index = Math.floor(((visitCount - 1) / 7) % links.length);-->
    <!--        const selectedLink = links[index] ?.url;-->
    <!--        if (!selectedLink) {-->
    <!--            console.error('No valid ad link available. Falling back to default URL.');-->
    <!--            return 'https://t.co/ZbZ7vbtZNm';-->
    <!--        }-->
    <!--        return selectedLink;-->
    <!--    }-->
    
    <!--    $(document).ready(function() {-->
    <!--        const visitCount = getVisitCount();-->
    <!--        if (visitCount % 7 === 0) {-->
    <!--            $('body').addClass('xepo_ads');-->
    <!--        }-->
    <!--    });-->
    
    <!--    $(document).on('click', '.xepo_ads', function() {-->
    <!--        $(this).removeClass('xepo_ads');-->
    <!--        const visitCount = getVisitCount();-->
    <!--        const adLink = getAdLink(visitCount);-->
    <!--        const newWindow = window.open(adLink, '_blank') || window.open('https://t.co/ZbZ7vbtZNm', '_blank');-->
    <!--    });-->
    <!--</script>-->
    
<script>
    function getVisitCount() {
        let visitCount = localStorage.getItem('visitCount_Video') || 0;
        visitCount = parseInt(visitCount, 10) + 1;
        localStorage.setItem('visitCount_Video', visitCount);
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

        const index = Math.floor(((visitCount - 1) / 7) % links.length);
        const selectedLink = links[index]?.url;

        if (!selectedLink) {
            console.error('No valid ad link available. Falling back to default URL.');
            return 'https://t.co/CWbzpN3tYV';
        }

        return selectedLink;
    }

    $(document).ready(function() {
        const visitCount = getVisitCount();
        if (visitCount % 7 === 0) {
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
  document.addEventListener('DOMContentLoaded', () => {
    const videoUrl = encodeURIComponent(window.location.href);

    const facebookShareButton = document.getElementById('share-facebook');
    const whatsappShareButton = document.getElementById('share-whatsapp');
    const telegramShareButton = document.getElementById('share-telegram');
    const twitterShareButton = document.getElementById('share-twitter');

    if (facebookShareButton) {
        facebookShareButton.href = `https://www.facebook.com/sharer/sharer.php?u=${videoUrl}`;
    }

    if (whatsappShareButton) {
        whatsappShareButton.href = `https://api.whatsapp.com/send?text=${videoUrl}`;
    }

      if (telegramShareButton) {
          telegramShareButton.href = `https://telegram.me/share/url?url=${videoUrl}&text=${document.querySelector('meta[name="description"]')?.getAttribute('content') || document.title}`;
      }
      
    if (twitterShareButton) {
        twitterShareButton.href = `https://twitter.com/intent/tweet?url=${videoUrl}&text=${document.querySelector('meta[name="description"]')?.getAttribute('content') || document.title}`;
    }
  });
</script>

<!-- Histats.com  START  (aync)-->
<script type="text/javascript">
    var _Hasync= _Hasync|| [];
    _Hasync.push(['Histats.start', '1,4136966,4,0,0,0,00010000']);
    _Hasync.push(['Histats.fasi', '1']);
    _Hasync.push(['Histats.track_hits', '']);
    (function() {
    var hs = document.createElement('script'); hs.type = 'text/javascript'; hs.async = true;
    hs.src = ('//s10.histats.com/js15_as.js');
    (document.getElementsByTagName('head')[0] || document.getElementsByTagName('body')[0]).appendChild(hs);
    })();
</script>
<!-- Histats.com  END  -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const downloadButton = document.getElementById('download-button');
    const videoPath = "<?php echo htmlspecialchars($videoPath, ENT_QUOTES, 'UTF-8'); ?>";
    const videoFilename = "<?php echo htmlspecialchars($selectedVideoFilename, ENT_QUOTES, 'UTF-8'); ?>";

    downloadButton.addEventListener('click', function(event) {
        event.preventDefault(); // Prevent default link behavior

        // Construct the URL for the safepage
        const safepageURL = `safepage.php?video_path=${encodeURIComponent(videoPath)}&video_filename=${encodeURIComponent(videoFilename)}`;

        // Open the safepage in a new tab
        window.open(safepageURL, '_blank');
    });
});
</script>

</body>
</html>