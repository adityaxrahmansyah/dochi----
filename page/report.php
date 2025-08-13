<?php include '../include/config.php'; ?>
<?php
$seoData = json_decode(file_get_contents('../include/json/seo.json'), true);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Abuse - <?php echo htmlspecialchars($seoData['title']); ?></title>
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
    <link href="https://cdn.plyr.io/3.7.8/plyr.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/head.css?v=1.02">
    <style>
        /* Modern Tech-Inspired Design */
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
        
        /* Hero Section for static pages */
        .hero-section {
            background: transparent;
            position: relative;
            padding-top: 100px;
            padding-bottom: 60px;
        }
        
        /* Custom Styles for content container */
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
            margin-bottom: 2rem;
            color: var(--text-primary);
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 0 40px rgba(0, 212, 255, 0.4);
        }
        .content-container h2 {
            font-size: 1.8em;
            font-weight: 700;
            color: var(--accent-cyan);
            margin-top: 2.5rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
        }
        .content-container p {
            line-height: 1.7;
            margin-bottom: 1rem;
        }
        .content-container ul {
            margin-left: 20px;
            list-style-type: '⚡ ';
            padding-left: 10px;
        }
        .content-container ul li {
            margin-bottom: 0.75rem;
            padding-left: 10px;
        }
        .content-container strong {
            color: var(--text-primary);
            font-weight: 600;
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
        
        /* Box Styles */
        .info-section {
            background-color: rgba(0, 212, 255, 0.05);
            border-left: 4px solid var(--accent-cyan);
            color: var(--text-secondary);
            padding: 20px;
            border-radius: 8px;
            margin: 2rem 0;
        }
        .highlighted-section {
            background-color: rgba(255, 107, 53, 0.05);
            border-left: 4px solid var(--accent-orange);
            color: var(--text-secondary);
            padding: 20px;
            border-radius: 8px;
            margin: 2rem 0;
        }
         .highlighted-section h3 {
            font-size: 1.2em;
            font-weight: 700;
            color: var(--accent-orange);
            margin-bottom: 0.5rem;
         }

        /* Footer */
        .neo-footer {
            background: rgba(10, 10, 10, 0.95);
            border-top: 1px solid rgba(0, 212, 255, 0.2);
            padding: 60px 0 30px;
            margin-top: 60px;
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
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: var(--primary-dark); }
        ::-webkit-scrollbar-thumb { background: var(--gradient-primary); border-radius: 4px; }
    </style>
</head>
<body>
<div class="tech-bg"></div>

<?php include '../include/new-header-page.php'; ?>

<main class="hero-section">
<div class="content-container">
    <h1>Report Abuse & Content Removal</h1>
    <p>At <strong>Dochi.co</strong>, we are dedicated to fostering a secure and respectful digital environment. If you encounter any content that violates our policies, we encourage you to report it promptly. Please send your report via email to <a href="mailto:report@dochi.co">report@dochi.co</a>.</p>
    
    <div class="info-section">
        <p>For urgent matters, please contact us directly at <a href="mailto:abuse@dochi.co">abuse@dochi.co</a>. Our team takes all abuse reports seriously and will respond swiftly to address any concerns.</p>
    </div>
    
    <h2>Guidelines for Submitting a Report</h2>
    <p>To ensure we can process your report efficiently, please provide the following details in your email:</p>
    <ul>
        <li><strong>Video URL:</strong> The complete link to the video you wish to report.</li>
        <li><strong>Source of Discovery:</strong> Where you found the link to the video (e.g., a specific webpage, social media, etc.).</li>
        <li><strong>Reason for Reporting:</strong> A clear explanation of why the content should be removed (e.g., privacy violation, copyright infringement, inappropriate material).</li>
    </ul>
    
    <p>We will review your submission as quickly as possible and take appropriate action in accordance with our policies.</p>
    
    <div class="highlighted-section">
        <h3>Zero Tolerance for Child Exploitation</h3>
        <p><?php echo $titleHeader; ?> enforces a strict zero-tolerance policy regarding child exploitation. Any valid report concerning such content will result in its immediate removal, and the relevant authorities will be notified. For more details, visit our <a href="/page/childprotection.php">Zero Tolerance Policy</a> page.</p>
    </div>
</div>
</main>
<footer class="neo-footer">
    <div class="container mx-auto px-6 text-center">
        <ul class="flex justify-center space-x-6 mb-4">
            <li><a href="privacy.php" class="footer-link text-sm">Privacy Policy</a></li>
            <li><a href="tos.php" class="footer-link text-sm">Terms of Service</a></li>
            <li><a href="contact.php" class="footer-link text-sm">Contact</a></li>
        </ul>
        <p class="text-sm opacity-70">&copy; <?php echo date("Y"); ?> Dochi.co. All rights reserved.</p>
    </div>
</footer>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const menuToggle = document.getElementById('menu-toggle');
        const mobileMenu = document.getElementById('mobile-menu');
        let isMenuOpen = false;

        function toggleMenu(show) {
            isMenuOpen = show;
            mobileMenu.classList.toggle('hidden', !show);
            if (show) {
                menuToggle.querySelector('svg').classList.add('rotate-90');
            } else {
                menuToggle.querySelector('svg').classList.remove('rotate-90');
            }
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

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                toggleMenu(false);
            }
        });
    });
</script>   
</body>
</html>