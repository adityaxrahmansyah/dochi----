<?php include '../include/config.php'; ?>
<?php
$seoData = json_decode(file_get_contents('../include/json/seo.json'), true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($seoData['title']); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($seoData['description']); ?>"">
    <meta name="keywords" content="<?php echo htmlspecialchars($seoData['keywords']); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($seoData['og_title']); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($seoData['og_description']); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($seoData['og_url']); ?>">
    <meta property="og:type" content="website">
    <meta property="og:image" content="<?php echo htmlspecialchars($seoData['og_image']); ?>">
    
    <!--<link rel="icon" href="<?php echo htmlspecialchars($seoData['favicon']); ?>" type="image/x-icon">-->
    <link rel="icon" type="image/png" href="https://dochi.co/assets/img/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="https://dochi.co/assets/img/favicon.svg" />
    <link rel="shortcut icon" href="https://dochi.co/assets/img/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="https://dochi.co/assets/img/apple-touch-icon.png" />
    <link rel="manifest" href="https://dochi.co/assets/img/site.webmanifest" />
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://cdn.plyr.io/3.7.8/plyr.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet">
    <link href="/assets/css/head.css" rel="stylesheet">
    
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-82H37J3P93"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
    
      gtag('config', 'G-82H37J3P93');
    </script>
    
</head>
<body class="bg-gray-100">
   <!-- Header -->
<header class="vibrant-header fixed w-full top-0 z-50">
    <nav class="container mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            <!-- Logo Section -->
            <div class="flex-shrink-0 flex items-center">
                <a href="/" class="brand-logo text-xl md:text-2xl flex items-center">
                    <span class="text-2xl md:text-3xl">🎬</span>
                    <span class="ml-2 md:ml-3 font-bold">dochi.co</span>
                </a>
            </div>

            <!-- Desktop Navigation -->
            <div class="hidden md:flex md:items-center md:space-x-6">
                <a href="/" class="nav-link px-3 py-2 text-gray-700 hover:text-purple-600">Home</a>
                <a href="./page/privacy.php" class="nav-link px-3 py-2 text-gray-700 hover:text-purple-600">Privacy</a>
                <a href="./page/tos.php" class="nav-link px-3 py-2 text-gray-700 hover:text-purple-600">Terms</a>
                <a href="./page/contact.php" class="nav-link px-3 py-2 text-gray-700 hover:text-purple-600">Contact</a>
            </div>

            <!-- Mobile Menu Button -->
            <div class="md:hidden flex items-center">
                <button id="menu-toggle" class="p-2 rounded-md text-gray-700 hover:text-purple-600 hover:bg-gray-100 focus:outline-none transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-16 6h16"></path>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Navigation -->
        <div id="mobile-menu" class="md:hidden absolute left-0 right-0 bg-white shadow-lg py-2 hidden transition-all duration-300">
            <div class="px-4 space-y-1">
                <a href="/" class="block px-3 py-2 text-gray-700 hover:bg-gray-100 rounded">Home</a>
                <a href="./page/privacy.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-100 rounded">Privacy</a>
                <a href="./page/tos.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-100 rounded">Terms</a>
                <a href="./page/contact.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-100 rounded">Contact</a>
            </div>
        </div>
    </nav>
</header>

