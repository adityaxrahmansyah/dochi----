<?php
declare(strict_types=1);

$title = "Dochi Videos – Safe Access Page";
$description = "This is a safe landing page for search engines, featuring publicly accessible content and official links.";
$currentURL = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") 
            . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
$rssFeed = "https://news.google.com/rss?hl=en&gl=US&ceid=US:en";

header("Content-Type: text/html; charset=UTF-8");
header("X-Robots-Tag: index, follow", true); // Allow indexing
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: origin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>

    <meta name="description" content="<?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="canonical" href="<?= htmlspecialchars($currentURL, ENT_QUOTES, 'UTF-8') ?>">

    <!-- Open Graph -->
    <meta property="og:type" content="website"/>
    <meta property="og:title" content="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>"/>
    <meta property="og:description" content="<?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?>"/>
    <meta property="og:url" content="<?= htmlspecialchars($currentURL, ENT_QUOTES, 'UTF-8') ?>"/>
    <meta property="og:image" content="https://yourdomain.com/assets/img/og-default.jpg"/>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/assets/img/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg" />
    <link rel="shortcut icon" href="/assets/img/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/img/apple-touch-icon.png" />
    <link rel="manifest" href="/assets/img/site.webmanifest" />

    <!-- Fonts & Styles -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css">
    
    <style>

        :root {
            --primary-dark: #0a0a0a;
            --secondary-dark: #1a1a1a;
            --accent-cyan: #00d4ff;
            --accent-green: #00ff88;
            --accent-orange: #ff6b35;
            --text-primary: #ffffff;
            --text-secondary: #a0a0a0;
            --border-glow: rgba(0, 212, 255, 0.3);
            --gradient-primary: linear-gradient(135deg, #00d4ff 0%, #00ff88 50%, #ff6b35 100%); 
            --gradient-upload-cta: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%); 
            --gradient-primary-button: linear-gradient(135deg, #00f7a2 0%, #00ff88 50%, #76b76d 100%);
            --gradient-dark: linear-gradient(135deg, #0a0a0a 0%, #1a1a1a 50%, #2a2a2a 100%);
            --shadow-glow: 0 0 20px rgba(0, 212, 255, 0.2);
            --shadow-intense: 0 0 40px rgba(0, 212, 255, 0.4);
        }

        body {
            background: var(--primary-dark);
            color: var(--text-primary);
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

        /* Header Styles */
        .vibrant-header {
            background: rgba(10, 10, 10, 0.95);
            /*backdrop-filter: blur(20px);*/
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.5);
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

        /* Hero Section */
        .hero-section {
            background: transparent;
            position: relative;
            min-height: 100vh;
            display: flex;
            align-items: center;
        }

        .hero-title {
            font-size: clamp(3rem, 8vw, 6rem);
            font-weight: 900;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-align: center;
            margin-top: 6rem;
            margin-bottom: 2rem;
            text-shadow: 0 0 50px rgba(0, 212, 255, 0.3);
        }

        .hero-subtitle {
            font-size: 1.5rem;
            color: var(--text-secondary);
            text-align: center;
            margin-bottom: 3rem;
            font-weight: 400;
        }

        /* Upload Area */
        .dynamic-upload-area {
            background: var(--secondary-dark);
            border: 2px solid transparent;
            border-radius: 20px;
            position: relative;
            overflow: hidden;
            transition: all 0.4s ease;
            box-shadow:
                0 10px 40px rgba(0, 0, 0, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
        }

        .dynamic-upload-area::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--gradient-primary);
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: -1;
        }

        .dynamic-upload-area:hover::before {
            opacity: 0.1;
        }

        .dynamic-upload-area:hover {
            transform: translateY(-8px);
            box-shadow:
                0 20px 60px rgba(0, 0, 0, 0.4),
                var(--shadow-intense),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
            border-color: var(--accent-cyan);
        }

        .dynamic-upload-area.active {
            border-color: var(--accent-green);
            background: rgba(0, 255, 136, 0.05);
            box-shadow: 0 0 40px rgba(0, 255, 136, 0.3);
        }

        /* Upload Icon */
        .upload-icon {
            font-size: 4rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 0 20px rgba(0, 212, 255, 0.5));
        }

        /* Upload Button */
        .upload-cta {
            background: var(--gradient-upload-cta); 
            padding: 16px 40px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            border: none;
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .upload-cta::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .upload-cta:hover::before {
            left: 100%;
        }

        .upload-cta:hover {
            transform: translateY(-3px);
            box-shadow:
                0 10px 30px rgba(0, 212, 255, 0.4),
                0 0 40px rgba(0, 212, 255, 0.3);
        }

        /* Progress Indicator */
        .progress-container {
            background: var(--secondary-dark);
            border-radius: 10px;
            overflow: hidden;
            height: 8px;
            margin: 1rem 0;
        }

        .progress-bar {
            height: 100%;
            background: var(--gradient-primary); 
            border-radius: 10px;
            transition: width 0.3s ease;
            position: relative;
        }

        .progress-bar::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            animation: shimmer 2s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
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

        /* Floating Animation */
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-10px) rotate(1deg); }
            66% { transform: translateY(-5px) rotate(-1deg); }
        }

        .floating-element {
            animation: float 6s ease-in-out infinite;
        }

        /* Glitch Effect for Title */
        @keyframes glitch {
            0% { transform: translate(0); }
            20% { transform: translate(-2px, 2px); }
            40% { transform: translate(-2px, -2px); }
            60% { transform: translate(2px, 2px); }
            80% { transform: translate(2px, -2px); }
            100% { transform: translate(0); }
        }

        .glitch-effect:hover {
            animation: glitch 0.3s ease-in-out;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--primary-dark);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--gradient-primary);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--accent-cyan);
        }

        /* SweetAlert2 Custom Styles */
        .swal2-popup {
            background: var(--secondary-dark) !important;
            color: var(--text-primary) !important;
            border: 1px solid rgba(0, 212, 255, 0.3) !important;
            box-shadow: var(--shadow-intense) !important;
            border-radius: 20px !important; /* Rounded corners for consistency */
        }

        .swal2-title {
            color: var(--text-primary) !important;
        }

        .swal2-html-container {
             color: var(--text-secondary) !important; /* Softer text color for content */
        }
        
        .swal2-styled.swal2-confirm {
            background: var(--gradient-primary-button) !important;
            border: none !important;
            font-weight: 700 !important;
            border-radius: 50px !important;
            padding: 12px 32px !important;
            transition: all 0.3s ease !important;
        }

         .swal2-styled.swal2-confirm:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-glow) !important;
        }

        .swal2-styled.swal2-cancel {
            background-color: #4a4a4a !important; /* Dark grey for cancel */
            border: none !important;
            font-weight: 600 !important;
            border-radius: 50px !important;
             padding: 12px 32px !important;
            transition: all 0.3s ease !important;
        }
        
        .swal2-styled.swal2-cancel:hover {
             background-color: var(--accent-orange) !important;
             transform: translateY(-2px);
        }


        /* Form Styles (REVISED) */
        .form-input, .form-textarea, .form-select {
            background: var(--secondary-dark) !important;
            border: 1px solid rgba(0, 212, 255, 0.3) !important;
            color: var(--text-primary) !important;
            border-radius: 8px !important;
            padding: 12px !important; /* Consistent padding */
            width: 100% !important; /* Make all form elements full width */
            box-sizing: border-box !important; /* Ensure padding doesn't affect width */
        }

        .form-input:focus, .form-textarea:focus, .form-select:focus {
            border-color: var(--accent-cyan) !important;
            box-shadow: 0 0 0 3px rgba(0, 212, 255, 0.2) !important;
            outline: none !important;
        }
        
        .form-input[readonly] {
            color: var(--text-secondary) !important; /* Lighter color for readonly text */
        }

        .input-label {
            color: var(--text-secondary) !important;
            font-weight: 600 !important;
            display: block;
            text-align: left;
            margin-bottom: 8px;
        }
        
        /* General purpose button for popups */
        .swal-button {
            padding: 12px 20px;
            border-radius: 50px;
            border: none;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            color: var(--primary-dark);
            display: inline-flex;
            align-items: center;
            justify-content: center; /* Center content */
            gap: 8px;
        }
        
        .btn-green {
            background: var(--accent-green);
        }
         .btn-green:hover {
            filter: brightness(1.2);
        }
        
        .btn-dark {
             background: #333;
             color: var(--text-primary);
        }
        .btn-dark:hover {
            background: #444;
        }
        
        /* REVISED: Container for share link input + copy button */
        .share-link-container {
            position: relative;
            display: flex;
            align-items: center;
        }

        /* REVISED: Input adjusted to have space for the button */
        .form-input-with-button {
            padding-right: 50px !important;
        }
        
        /* REVISED: Copy button absolutely positioned inside the container */
        .copy-button-absolute {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            height: 38px;
            width: 38px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: var(--accent-cyan);
            color: var(--primary-dark);
            border: none;
            cursor: pointer;
            font-size: 1.2rem;
            transition: all 0.2s ease;
        }
        .copy-button-absolute:hover {
            filter: brightness(1.2);
        }


        /* Responsive Design */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 3rem;
            }

            .hero-subtitle {
                font-size: 1.2rem;
            }

            .upload-cta {
                padding: 14px 30px;
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    
    <div class="tech-bg"></div>

    <?php include 'include/new-header.php'; ?>

    <!-- Main -->
    <main class="max-w-5xl mx-auto py-10 px-4">
        <section class="bg-white rounded-xl shadow p-6">
            <h2 class="text-xl font-bold mb-4">Welcome to Dochi Videos</h2>
            <p class="mb-4">This page is a safe and optimized landing page designed for search engine indexing. It provides general information, public video highlights, and official resources from Dochi Videos.</p>
            <ul class="list-disc list-inside space-y-2">
                <li>Browse trending public videos</li>
                <li>Stay updated via our <a href="<?= htmlspecialchars($rssFeed) ?>" target="_blank" class="text-blue-600 hover:underline">RSS Feed</a></li>
                <li>Discover new creators and content</li>
            </ul>
        </section>

        <section class="mt-8">
            <h3 class="text-lg font-semibold mb-3">Featured Public Videos</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-gray-200 h-40 rounded-lg flex items-center justify-center text-gray-500">Video Placeholder</div>
                <div class="bg-gray-200 h-40 rounded-lg flex items-center justify-center text-gray-500">Video Placeholder</div>
                <div class="bg-gray-200 h-40 rounded-lg flex items-center justify-center text-gray-500">Video Placeholder</div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="bg-white mt-12 border-t">
        <div class="max-w-7xl mx-auto py-6 px-4 text-center text-gray-500 text-sm">
            &copy; <?= date("Y") ?> Dochi Videos. All rights reserved.
        </div>
    </footer>

</body>
</html>
