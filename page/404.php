<?php include '../include/config.php'; ?>
<?php
$seoData = json_decode(file_get_contents('../include/json/seo.json'), true);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found</title>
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
            padding-top: 100px
            padding-bottom: 60px;
            min-height: 90vh;
            display: flex;
            align-items: center;
        }
        
        /* Custom Styles for 404 page content (REVISED) */
        .error-container {
            max-width: 700px; /* Slightly smaller container */
            margin: 20px auto;
            padding: 40px;
            text-align: center;
            background-color: var(--secondary-dark);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 12px;
            box-shadow: var(--shadow-glow);
        }
        .error-container h1 {
            font-size: 1.8em; /* REVISED: smaller font size */
            font-weight: 900;
            margin-bottom: 1.5rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 0 40px rgba(0, 212, 255, 0.4);
        }
        .error-container p {
            color: var(--text-secondary);
            font-size: 1em; /* REVISED: smaller font size */
            line-height: 1.7;
            max-width: 500px; /* Constrain line width for readability */
            margin-left: auto;
            margin-right: auto;
            margin-bottom: 2rem; /* More space before the button */
        }
        .error-container a {
            color: var(--text-primary);
            background: var(--gradient-primary);
            text-decoration: none;
            font-weight: 700;
            padding: 12px 28px;
            border-radius: 50px;
            transition: all 0.3s ease;
        }
        .error-container a:hover {
            color: var(--text-primary);
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0, 212, 255, 0.4);
        }

        /* Highlighted section for reports */
        .highlighted-section {
            background-color: rgba(255, 107, 53, 0.05); /* Lighter background */
            border: 1px solid var(--accent-orange);
            color: var(--text-secondary);
            padding: 20px;
            border-radius: 8px;
            margin-top: 3rem; /* More space above */
            text-align: center;
        }
         .highlighted-section h3 {
            font-size: 1.1em; /* Adjusted size */
            font-weight: 700;
            color: var(--accent-orange);
            margin-bottom: 0.75rem;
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
    </style>
</head>
<body>
<div class="tech-bg"></div>

<?php include '../include/new-header-page.php'; ?>

<main class="hero-section">
    <div class="container mx-auto px-4">
        <div class="error-container">
            <h1>404 - Oops! Where did it go?</h1>
            <p>
                Looks like the page you're looking for has taken a detour. Don't worry, these things happen. Let's get you back on track!
            </p>
            <a href="https://dochi.co">Take me home</a>
            
            <div class="highlighted-section">
                <h3>Zero Tolerance Policy Against Child Exploitation</h3>
                <p><?php echo $titleHeader; ?> strictly prohibits any form of child exploitation. If you come across such content, please report it immediately. To file a report, visit our official reporting page: <a href="https://dochi.co/page/report.php" style="background: none; padding: 0; border-radius: 0; font-weight: 600; color: var(--accent-cyan);">Submit a Report</a>.</p>
            </div>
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
        <p class="text-sm opacity-70">&copy; 2024<?php echo date("Y") > 2024 ? '-' . date("Y") : ''; ?> Dochi.co. All rights reserved.</p>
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

        mobileMenu.addEventListener('click', (e) => {
            e.stopPropagation();
        });
    });
</script>   
</body>
</html>