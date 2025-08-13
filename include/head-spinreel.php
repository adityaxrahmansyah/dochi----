<?php 
include 'include/config.php'; 
$seoData = json_decode(file_get_contents('./include/json/seo.json'), true);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($seoData['title']); ?></title>
    <link rel="canonical" href="<?php echo htmlspecialchars($currentURL); ?>" />
    <meta name="description" content="<?php echo htmlspecialchars($seoData['description']); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($seoData['keywords']); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($seoData['og_title']); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($seoData['og_description']); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($seoData['og_url']); ?>">
    <meta property="og:type" content="website">
    <meta property="og:image" content="https://pidey.co/assets/img/pidey-co.webp">
    <link rel="icon" type="image/png" href="https://pidey.co/assets/img/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="https://pidey.co/assets/img/favicon.svg" />
    <link rel="shortcut icon" href="https://pidey.co/assets/img/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="https://pidey.co/assets/img/apple-touch-icon.png" />
    <link rel="manifest" href="https://pidey.co/assets/img/site.webmanifest" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://cdn.plyr.io/3.7.8/plyr.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/head-video.css?v=1.16">
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-82H37J3P93"></script><script>window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);} gtag('js', new Date()); gtag('config', 'G-82H37J3P93');</script>
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','GTM-MBG9BBQ6');</script>
    <!-- End Google Tag Manager -->
</head>
<body class="bg-gray-100">
    <!-- Google Tag Manager (noscript) -->
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-MBG9BBQ6"
    height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <!-- End Google Tag Manager (noscript) -->
   <header class="bg-white shadow py-4">
        <nav class="container mx-auto px-4 max-w-screen-xl flex justify-between items-center">
            <div class="text-black text-xl header-title flex items-center">
                <a href="/" class="text-black"><?php echo $titleHeader; ?></a>
                <a href="/" class="text-black text-xs header-title2"><?php echo $titleHeaderTiny; ?></a>
            </div>
            <div class="relative flex items-center menu-wrapper">
                <a href="/" id="upload-btn" class="flex items-center justify-center gap-1 px-2 py-1 text-xs text-white bg-gradient-to-r from-blue-500 to-indigo-600 rounded shadow hover:from-blue-600 hover:to-indigo-700 transition-all duration-300 ease-in-out mr-4">
                    <i class="bi bi-cloud-upload text-sm"></i>
                    <span>Upload</span>
                </a>
                <button id="menu-toggle" class="block text-black">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
                <ul id="menu" class="absolute right-0 mt-2 py-2 bg-white border rounded shadow-xl menu-content md:relative md:border-none md:shadow-none md:flex md:space-x-4 md:mt-0">
                    <li><a href="/" class="block px-4 py-2 text-black">Home</a></li>
                    <li><a href="./page/privacy.php" class="block px-4 py-2 text-black">Privacy Policy</a></li>
                    <li><a href="./page/tos.php" class="block px-4 py-2 text-black">Term of Service</a></li>
                    <li><a href="./page/contact.php" class="block px-4 py-2 text-black">Contact Us</a></li>
                </ul>
            </div>
        </nav>
    </header>