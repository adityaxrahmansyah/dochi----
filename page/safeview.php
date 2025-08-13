<?php
// safeview.php
// Anti-bot safe page - Displays list of popular video streaming platforms (no auto-redirect)

// List of popular video platforms
$videoSites = [
    "YouTube"           => "https://www.youtube.com/feed/trending",
    "Vimeo"             => "https://vimeo.com/channels/staffpicks",
    "Dailymotion"       => "https://www.dailymotion.com",
    "Twitch"            => "https://www.twitch.tv/directory",
    "Bilibili"          => "https://www.bilibili.com",
    "Rumble"            => "https://rumble.com/videos",
    "PeerTube"          => "https://joinpeertube.org",
    "Veoh"              => "https://www.veoh.com",
    "Metacafe (Archive)"=> "https://archive.org/details/metacafe",
    "LiveLeak (Archive)"=> "https://archive.org/details/liveleak"
];

// Random site to feature
$highlightName = array_rand($videoSites);
$highlightURL  = $videoSites[$highlightName];

// Placeholder for SEO data. In a real application, this would be dynamically fetched.
$seoData = [
    'title' => 'Dochi.co - Safe Browse',
    'description' => 'A temporary safe page to ensure you are not a bot. Explore other popular video platforms.',
    'keywords' => 'video streaming, safe Browse, anti-bot',
    'og_title' => 'Dochi.co - Safe Browse',
    'og_description' => 'A temporary safe page to ensure you are not a bot.',
    'og_url' => 'https://dochi.co/safeview.php'
];

$emailReport = 'report@dochi.co'; // Example email

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($seoData['title']); ?></title>
    <link rel="canonical" href="https://dochi.co">
    <meta name="description" content="<?php echo htmlspecialchars($seoData['description']); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($seoData['keywords']); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($seoData['og_title']); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($seoData['og_description']); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($seoData['og_url']); ?>">
    <meta property="og:type" content="website">
    <meta property="og:image" content="https://dochi.co/assets/img/dochi-co.webp">
    <link rel="icon" type="image/png" href="https://dochi.co/assets/img/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="https://dochi.co/assets/img/favicon.svg" />
    <link rel="shortcut icon" href="https://dochi.co/assets/img/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="https://dochi.co/assets/img/apple-touch-icon.png" />
    <link rel="manifest" href="https://dochi.co/assets/img/site.webmanifest" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet">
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
            --gradient-primary: linear-gradient(135deg, #00d4ff 0%, #00ff88 50%, #ff6b35 100%); /* Gradient utama yang sudah ada */
            --gradient-upload-cta: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%); /* Gradient baru khusus untuk upload-cta */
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


    /* Main Content Section */
    .hero-section {
        background: transparent;
        position: relative;
        padding-top: 100px;
        padding-bottom: 60px;
    }
    
    /* Container for Safeview Content - Adopted from privacy.php */
    .content-container {
        max-width: 800px;
        margin: 20px auto;
        padding: 40px;
        background-color: var(--secondary-dark);
        border: 1px solid rgba(0, 212, 255, 0.2);
        border-radius: 12px;
        box-shadow: var(--shadow-glow);
        color: var(--text-secondary);
    }
    .content-container h1 {
        font-size: 2.5em;
        font-weight: 900;
        text-align: center;
        margin-bottom: 1rem;
        color: var(--text-primary);
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        text-shadow: 0 0 40px rgba(0, 212, 255, 0.4);
    }
     .content-container p {
        text-align: center;
        margin-bottom: 2.5rem;
        line-height: 1.7;
        font-size: 1.1em;
    }
    .content-container ul {
        margin: 2rem 0 0 20px;
        list-style-type: '⚡ ';
        padding-left: 10px;
    }
     .content-container ul li {
        margin-bottom: 1rem;
    }
    .content-container a {
        color: var(--accent-cyan);
        text-decoration: none;
        font-weight: 600;
        transition: color 0.3s ease, text-shadow 0.3s ease;
    }
    .content-container a:hover {
        color: var(--accent-green);
        text-shadow: 0 0 10px rgba(0, 255, 136, 0.5);
    }
    
    /* Highlighted section for the featured platform */
    .highlighted-section {
        background-color: rgba(255, 107, 53, 0.1);
        border-left: 4px solid var(--accent-orange);
        padding: 20px;
        border-radius: 8px;
        margin: 30px 0;
        text-align: center;
    }
    .highlighted-section h3 {
        font-size: 1.2em;
        font-weight: 700;
        color: var(--accent-orange);
        margin: 0 0 0.5rem 0;
        padding: 0;
    }
     .highlighted-section a {
        font-size: 1.5em;
        font-weight: 700;
    }

    /* Footer */
    .neo-footer {
        background: rgba(10, 10, 10, 0.95);
        border-top: 1px solid rgba(0, 212, 255, 0.2);
        padding: 60px 0 30px;
        margin-top: 120px;
        position: relative;
    }
    .footer-link {
        color: var(--text-secondary);
        transition: all 0.3s ease;
    }
    .footer-link:hover {
        color: var(--accent-cyan);
    }

    /* Custom Scrollbar */
    ::-webkit-scrollbar { width: 8px; }
    ::-webkit-scrollbar-track { background: var(--primary-dark); }
    ::-webkit-scrollbar-thumb { background: var(--accent-green); border-radius: 4px; }
    ::-webkit-scrollbar-thumb:hover { background: var(--accent-cyan); }

</style>
</head>
<body>
<div class="tech-bg"></div>

<?php include '../include/new-header-page.php'; ?>

<main class="hero-section">
    <div class="container mx-auto px-4">
        <div class="content-container">
            <h1>Safe Browse</h1>
                <p>Welcome to Dochi.co’s safe browsing page for search engines and automated systems.  
                Here you’ll find official links and publicly accessible media sources.</p>
                
                <p>To maintain a secure and high-quality experience for our viewers, we occasionally verify incoming traffic.  
                While you’re here, feel free to explore these trusted and popular video destinations.</p>

            <div class="highlighted-section">
                <h3>Featured Platform</h3>
                <a href="<?= htmlspecialchars($highlightURL) ?>" target="_blank" rel="noopener noreferrer">
                    <?= htmlspecialchars($highlightName) ?>
                </a>
            </div>
            
            <ul>
                <?php foreach ($videoSites as $name => $url): ?>
                    <li><a href="<?= htmlspecialchars($url) ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($name) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</main>

<footer class="neo-footer">
    <div class="container mx-auto px-6 text-center">
        <div class="flex justify-center space-x-4 md:space-x-6 mb-4">
            <a href="privacy.php" class="footer-link text-sm">Privacy Policy</a>
            <a href="tos.php" class="footer-link text-sm">Terms of Service</a>
            <a href="mailto:<?php echo htmlspecialchars($emailReport); ?>" class="footer-link text-sm">Contact</a>
        </div>
        <p class="text-xs md:text-sm text-gray-500">&copy; <?php echo date("Y"); ?> Dochi.co. All rights reserved.</p>
    </div>
</footer>

<script>
// No script changes needed for this styling update. The existing menu script remains the same.
document.addEventListener('DOMContentLoaded', function() {
    const menuToggle = document.getElementById('menu-toggle');
    if (!menuToggle) return; // Guard against missing element
    const mobileMenu = document.getElementById('mobile-menu');
    let isMenuOpen = false;

    function toggleMenu(show) {
        isMenuOpen = show;
        mobileMenu.classList.toggle('hidden', !show);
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
});
</script>   
</body>
</html>