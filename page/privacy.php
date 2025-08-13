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
<style>
    /* Modern Tech-Inspired Design for Young Males 17-30 */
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

        /* Hero Section */
        .hero-section {
            background: transparent;
            position: relative;
            padding-top: 100px; /* Added padding for page content */
            padding-bottom: 60px; /* Added padding for page content */
        }
        
        /* Custom Styles for TOS page content */
        .tos-container {
            max-width: 800px;
            margin: 20px auto;
            padding: 40px;
            background-color: var(--secondary-dark);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 12px;
            box-shadow: var(--shadow-glow);
            color: var(--text-secondary);
        }
        .tos-container h1 {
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
        .tos-container h2 {
            font-size: 1.8em;
            font-weight: 700;
            color: var(--accent-cyan);
            margin-top: 2rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
        }
         .tos-container h3 {
             font-size: 1.5em;
             font-weight: 700;
             color: var(--accent-green);
             margin-bottom: 1rem;
        }
        .tos-container p, .tos-container ul li {
            margin-bottom: 1rem;
            line-height: 1.7;
        }
        .tos-container ul {
            margin-left: 20px;
            list-style-type: '⚡ ';
            padding-left: 10px;
        }
        .tos-container a {
            color: var(--accent-cyan);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease, text-shadow 0.3s ease;
        }
        .tos-container a:hover {
            color: var(--accent-green);
            text-shadow: 0 0 10px rgba(0, 255, 136, 0.5);
        }
        .highlighted-section {
            background-color: rgba(255, 107, 53, 0.1);
            border: 1px solid var(--accent-orange);
            padding: 20px;
            border-radius: 8px;
            margin: 30px 0;
        }
        .highlighted-section h3 {
             color: var(--accent-orange);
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
        }

        .swal2-title {
            color: var(--text-primary) !important;
        }

        .swal2-styled.swal2-confirm {
            background: rgb(0 146 86) !important; /* Example using a value from your new theme, adjust if needed */
            border: none !important;
            font-weight: 600 !important;
        }

        .swal2-styled.swal2-cancel {
            background: rgba(255, 107, 53, 0.8) !important; /* Example using value from your new theme */
            border: none !important;
            font-weight: 600 !important;
        }

        /* Form Styles */
        .form-input, .form-textarea, .form-select {
            background: var(--secondary-dark) !important;
            border: 1px solid rgba(0, 212, 255, 0.3) !important;
            color: var(--text-primary) !important;
            border-radius: 8px !important;
        }

        .form-input:focus, .form-textarea:focus, .form-select:focus {
            border-color: var(--accent-cyan) !important;
            box-shadow: 0 0 0 3px rgba(0, 212, 255, 0.1) !important;
        }

        .input-label {
            color: var(--text-secondary) !important;
            font-weight: 600 !important;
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

<?php include '../include/new-header-page.php'; ?>

<main class="hero-section">
    
<div class="tos-container">
    <h1>Privacy Policy</h1>
    <p><strong>Effective Date:</strong> 8 June 2024</p>
    <p>This Privacy Policy is designed to help you understand how we collect, use, disclose, and safeguard your personal information. By using <?php echo $titleHeader; ?>, you consent to the practices outlined in this Privacy Policy.</p>
    
    <h2>1. Information We Collect</h2>
    <p><strong>User-Provided Information:</strong> We do not require users to create accounts. However, we may collect information you voluntarily provide, such as videos you upload.</p>
    <p><strong>Automatically Collected Information:</strong> We may collect certain information automatically, including but not limited to your IP address, device type, and browser type.</p>
    
    <h2>2. Cookies and Tracking Technologies</h2>
    <p><strong>Cookies:</strong> We use cookies to enhance your experience and for analytics purposes. You can disable cookies in your browser settings, but this may affect the functionality of <?php echo $titleHeader; ?>.</p>
    <p><strong>Google Analytics:</strong> We utilize Google Analytics to analyze website traffic and user behavior. Google Analytics may collect information about your use of <?php echo $titleHeader; ?>. For more information on Google Analytics, please visit <a href="https://policies.google.com/privacy">Google Analytics Privacy & Terms</a>.</p>
    
    <h2>3. Advertisements</h2>
    <p><strong>Third-Party Advertisements:</strong> We may display advertisements through Google and other partners. These third parties may use cookies and similar technologies to collect information about your interaction with advertisements. Please refer to their respective privacy policies for more details.</p>
    
    <h2>4. How We Use Your Information</h2>
    <p>We may use the information we collect for various purposes, including improving and customizing <?php echo $titleHeader; ?>, analyzing trends, and serving relevant advertisements.</p>
    <p>We do not sell, trade, or otherwise transfer your personal information to third parties without your consent.</p>
    
    <h2>5. Data Security</h2>
    <p>We implement reasonable security measures to protect your personal information. However, no method of transmission over the internet or electronic storage is completely secure, and we cannot guarantee absolute security.</p>
    
    <h2>6. GDPR Compliance</h2>
    <p><strong>Rights of EU Users:</strong> If you are a user located in the European Union, you have certain rights under the General Data Protection Regulation (GDPR), including the right to access, rectify, or erase your personal data. To exercise these rights, please contact us at <?php echo $emailReport; ?></p>
    <p><strong>Lawful Basis for Processing:</strong> We process personal data based on the lawful bases outlined in the GDPR, including user consent and legitimate interests.</p>
    
    <h2>7. Changes to This Privacy Policy</h2>
    <p>We may update this Privacy Policy from time to time. Any changes will be effective immediately upon posting the revised policy on <?php echo $titleHeader; ?>. We encourage you to review this Privacy Policy regularly.</p>
    
    <h2>8. Contact Information</h2>
    <p>If you have any questions or concerns about this Privacy Policy, please contact us at <a href="mailto:<?php echo $emailReport; ?>"><?php echo $emailReport; ?></a></p>
    
    <p>By using <?php echo $titleHeader; ?>, you acknowledge that you have read and understood this Privacy Policy.</p>
</div>
</main>

<footer class="neo-footer">
    <div class="container mx-auto px-6 text-center">
        <ul class="flex justify-center space-x-6 mb-4">
            <li><a href="privacy.php" class="footer-link text-sm">Privacy Policy</a></li>
            <li><a href="tos.php" class="footer-link text-sm">Terms of Service</a></li>
            <li><a href="mailto:<?php echo $emailReport; ?>" class="footer-link text-sm">Contact</a></li>
        </ul>
        <p class="text-sm opacity-70">&copy; 2024<?php echo date("Y") > 2024 ? '-' . date("Y") : ''; ?> Dochi.co. All rights reserved.</p>
    </div>
</footer>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const menuToggle = document.getElementById('menu-toggle');
        const mobileMenu = document.getElementById('mobile-menu');
        let isMenuOpen = false;

        // Toggle menu function
        function toggleMenu(show) {
            isMenuOpen = show;
            mobileMenu.classList.toggle('hidden', !show);
            
            if (show) {
                menuToggle.querySelector('svg').classList.add('rotate-90');
            } else {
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
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768 && isMenuOpen) {
                toggleMenu(false);
            }
        });

        // Prevent menu from closing when clicking inside
        mobileMenu.addEventListener('click', (e) => {
            e.stopPropagation();
        });
    });
</script>   
</body>
</html>