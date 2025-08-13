<?php
    session_start();
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
?>
<?php include 'config/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pidey.co – Page Not Found!</title>
    <link rel="canonical" href="https://pidey.co/page-not-found.php">
    <meta name="description" content="Share your MP4 videos instantly with Pidey.co. Upload up to 100MB without registration. Simple, fast, and absolutely free to use.">
    <meta name="keywords" content="video hosting, short videos, free video hosting, Pidey, upload videos, share videos">
    <meta property="og:title" content="Pidey.co – Share Videos Instantly!">
    <meta property="og:description" content="Share your MP4 videos instantly with Pidey.co. Upload up to 100MB without registration. Simple, fast, and absolutely free to use.">
    <meta property="og:url" content="https://pidey.co">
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
    <link rel="stylesheet" href="assets/css/head.css?v=1.01">
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-82H37J3P93"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag() { dataLayer.push(arguments); }
        gtag('js', new Date());
        gtag('config', 'G-82H37J3P93');
    </script>
    <!-- Google Tag Manager -->
    <script>
        (function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
        new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
        j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
        'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
        })(window,document,'script','dataLayer','GTM-MBG9BBQ6');
    </script>
    <!-- End Google Tag Manager -->
    <style>
        .highlighted-section {
            background-color: #ffe4e1;
            border: 1px solid #ff0000;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .highlighted-section a.email-link {
            color: #007BFF;
            text-decoration: none;
        }
        .highlighted-section a.email-link:hover {
            text-decoration: underline;
        }

        /* Gaya untuk sticky footer */
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh; /* Memastikan body setidaknya setinggi viewport */
        }

        .main-content {
            flex: 1; /* Membuat main content tumbuh untuk mengisi ruang yang tersedia */
        }

        footer {
            /* Footer akan selalu berada di bagian bawah */
            margin-top: auto; /* Mendorong footer ke bawah */
        }
    </style>
</head>
<body class="bg-gray-100 font-inter">
    <!-- Google Tag Manager (noscript) -->
    <noscript>
        <iframe src="https://www.googletagmanager.com/ns.html?id=GTM-MBG9BBQ6" height="0" width="0" style="display:none;visibility:hidden"></iframe>
    </noscript>
    <!-- End Google Tag Manager (noscript) -->

    <!-- Header Section -->
    <header class="bg-white shadow py-4">
        <nav class="container mx-auto px-4 max-w-screen-xl flex justify-between items-center">
            <div class="text-black text-xl header-title flex items-center">
                <a href="/" class="text-black">Pidey</a>
                <a href="/" class="text-black text-xs header-title2">.co</a>
            </div>
            <div class="relative flex items-center menu-wrapper">
                <button id="menu-toggle" class="block text-black">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
                <ul id="menu" class="absolute right-0 mt-2 py-2 bg-white border rounded shadow-xl menu-content md:relative md:border-none md:shadow-none md:flex md:space-x-4 md:mt-0">
                    <li><a href="/" class="block px-4 py-2 text-black">Home</a></li>
                    <li><a href="./page/privacy.php" class="block px-4 py-2 text-black">Privacy Policy</a></li>
                    <li><a href="./page/tos.php" class="block px-4 py-2 text-black">Terms of Service</a></li>
                    <li><a href="./page/contact.php" class="block px-4 py-2 text-black">Contact Us</a></li>
                    <li><a href="./page/report.php" class="block px-4 py-2 text-black">Report</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <!-- Main Content -->
    <div class="container mx-auto py-20 main-content">
        <div class="text-center">
            <h1 class="text-4xl font-bold gradient-text">
                404 - Oops!<br>Where did it go?
            </h1>
            <p class="mt-4 text-gray-600 text-lg">
                Looks like the page you're looking for has taken a detour. Don't worry, these things happen. Let's get you back on track!
            </p>
            <p class="mt-2 text-gray-600 text-lg">
                <a href="https://pidey.co" class="text-blue-500 hover:underline">Take me home</a>
            </p>
            <!--<p class="mt-2 text-gray-600 text-lg">-->
            <!--    (You'll be redirected in <span id="countdown" class="font-bold">10</span> seconds)-->
            <!--</p>-->
        </div>
        <br>
        <div id="drop-area" class="mt-10 border-2 border-dashed border-gray-300 rounded-lg p-10 bg-gray-50">
            <div class="highlighted-section">
                <h3 class="text-lg font-semibold">Zero Tolerance Policy Against Child Exploitation</h3><br>
                <p><?php echo $titleHeader; ?> strictly prohibits any form of child exploitation. If you come across content that violates this policy, please report it immediately. Verified reports will result in swift content removal and notification to the relevant authorities. <br><br>To file a report, visit our official reporting page: <a href="https://pidey.co/page/report.php" class="text-blue-600 underline">Submit a Report</a>.</p>
            </div>
        </div>
    </div>

    <footer class="bg-gray-50 py-3">
        <div class="container mx-auto px-4">
            <div class="flex flex-col items-center text-center space-y-2">
                <div>
                    <p class="text-xs text-gray-400 leading-tight">&copy; 2024 Pidey.co. All rights reserved.</p>
                </div>
                <div class="flex flex-wrap justify-center space-x-4">
                    <a href="/" class="text-xs text-gray-400 hover:text-gray-500">Home</a>
                    <a href="./page/privacy.php" class="text-xs text-gray-400 hover:text-gray-500">Privacy Policy</a>
                    <a href="./page/tos.php" class="text-xs text-gray-400 hover:text-gray-500">TOS</a>
                    <a href="./page/contact.php" class="text-xs text-gray-400 hover:text-gray-500">Contact</a>
                </div>
            </div>
        </div>
    </footer>
    <!-- Histats.com  START  (aync)-->
    <script type="text/javascript">var _Hasync= _Hasync|| [];
    _Hasync.push(['Histats.start', '1,4927285,4,0,0,0,00010000']);
    _Hasync.push(['Histats.fasi', '1']);
    _Hasync.push(['Histats.track_hits', '']);
    (function() {
    var hs = document.createElement('script'); hs.type = 'text/javascript'; hs.async = true;
    hs.src = ('//s10.histats.com/js15_as.js');
    (document.getElementsByTagName('head')[0] || document.getElementsByTagName('body')[0]).appendChild(hs);
    })();</script>
    <noscript><a href="/" target="_blank"><img  src="//sstatic1.histats.com/0.gif?4927285&101" alt="counter create hit" border="0"></a></noscript>
    <!-- Histats.com  END  -->
    <!--<script>-->
    <!--    let countdown = 10;-->
    <!--    const timer = setInterval(() => {-->
    <!--        if (countdown <= 0) {-->
    <!--            clearInterval(timer);-->
    <!--            window.location.href = "https://pidey.co";-->
    <!--        } else {-->
    <!--            document.getElementById('countdown').textContent = countdown--;-->
    <!--        }-->
    <!--    }, 1000);-->
    <!--</script>-->
</body>
</html>
