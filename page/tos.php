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

    /* Hero Section for static pages */
    .hero-section {
        background: transparent;
        position: relative;
        padding-top: 100px;
        padding-bottom: 60px;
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
        background: rgb(0 146 86) !important;
        border: none !important;
        font-weight: 600 !important;
    }
    .swal2-styled.swal2-cancel {
        background: rgba(255, 107, 53, 0.8) !important;
        border: none !important;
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
        .tos-container {
            padding: 20px;
        }
        .tos-container h1 {
            font-size: 2em;
        }
        .tos-container h2 {
            font-size: 1.5em;
        }
    }
</style>    
</head>
<body>
<div class="tech-bg"></div>

<?php include '../include/new-header-page.php'; ?>

<main class="hero-section">

<div class="tos-container">
    <h1>Terms of Service</h1>
    <p><strong>Effective Date:</strong> 8 June 2024</p>
    <p>By using the services provided by <?php echo $titleHeader; ?>, you agree to be bound by the following terms and conditions:</p>

    <h2>1. Acceptance of Terms</h2>
    <p>By accessing or using the services provided by <?php echo $titleHeader; ?> ("<?php echo $titleHeader; ?>"), you agree to these Terms of Service and all applicable laws and regulations. If you do not agree with any of these terms, you are prohibited from using or accessing <?php echo $titleHeader; ?>'s services.</p>

    <h2>2. User Responsibilities</h2>
    <p>As a user of <?php echo $titleHeader; ?>, you agree to:</p>
    <ul>
        <li>Comply with all applicable laws and regulations while using our services.</li>
        <li>Not upload, share, or distribute content that is illegal, harmful, defamatory, threatening, harassing, or otherwise objectionable.</li>
        <li>Ensure that any content you upload does not violate intellectual property rights, privacy rights, or other rights of any third party.</li>
        <li>Immediately report any unauthorized access or use of <?php echo $titleHeader; ?>'s services or systems.</li>
    </ul>

    <h2>3. Privacy and Data Collection</h2>
    <p><?php echo $titleHeader; ?> respects your privacy. Since we do not require user accounts, minimal data is collected. However, certain data, such as IP addresses and metadata, may be automatically collected to ensure the security and functionality of our platform. For more details, refer to our Privacy Policy.</p>

    <h2>4. License to <?php echo $titleHeader; ?></h2>
    <p>By uploading content to <?php echo $titleHeader; ?>, you grant <?php echo $titleHeader; ?> a perpetual, irrevocable, worldwide, non-exclusive, royalty-free license to reproduce, adapt, modify, translate, publish, publicly perform, publicly display, and distribute the content. This license is granted solely for the purpose of operating, promoting, and improving <?php echo $titleHeader; ?>'s services.</p>

    <h2>5. Content Guidelines</h2>
    <p>Users are solely responsible for the content they upload to <?php echo $titleHeader; ?>. All uploaded content must comply with the following guidelines:</p>
    <ul>
        <li>Prohibited content includes, but is not limited to, child pornography, hate speech, incitement of violence, and fraudulent or deceptive material.</li>
        <li>Any content that violates these guidelines may be removed without prior notice, and the user may be reported to relevant authorities if necessary.</li>
    </ul>
    <div class="highlighted-section">
        <h3>Child Exploitation - Zero Tolerance Policy</h3>
        <p><?php echo $titleHeader; ?> does not tolerate any form of child exploitation. If a valid report is made regarding such content, it will be removed immediately and reported to the appropriate authorities. To report such content, please email us at <a href="mailto:childprotection@dochi.co" class="email-link">childprotection@dochi.co</a>.</p>
    </div>

    <h2>6. Content Moderation</h2>
    <p><?php echo $titleHeader; ?> reserves the right to remove or disable access to any content at its sole discretion, especially content that violates these Terms of Service, applicable laws, or community standards.</p>

    <h2>7. Disclaimers</h2>
    <p><?php echo $titleHeader; ?> is provided on an "as-is" and "as-available" basis. We disclaim all warranties, express or implied, including but not limited to implied warranties of merchantability, fitness for a particular purpose, and non-infringement.</p>
    <p><?php echo $titleHeader; ?> does not guarantee:</p>
    <ul>
        <li>That the services will be uninterrupted, error-free, or secure.</li>
        <li>The accuracy or reliability of any content uploaded to the platform.</li>
    </ul>

    <h2>8. Limitation of Liability</h2>
    <p><?php echo $titleHeader; ?>, its affiliates, and their respective employees, agents, and representatives shall not be liable for any indirect, incidental, special, consequential, or punitive damages arising from:</p>
    <ul>
        <li>Your use or inability to use our services.</li>
        <li>Unauthorized access to or alteration of your uploaded content.</li>
        <li>Any third-party actions, content, or conduct.</li>
    </ul>

    <h2>9. Force Majeure</h2>
    <p><?php echo $titleHeader; ?> shall not be held liable for delays or failure in performance resulting from causes beyond our reasonable control, including but not limited to acts of God, natural disasters, cyberattacks, or government restrictions.</p>

    <h2>10. Dispute Resolution</h2>
    <p>Any disputes arising from these Terms of Service shall first be attempted to be resolved through good faith negotiations. If negotiations fail, the dispute shall be resolved through binding arbitration in [Jurisdiction].</p>

    <h2>11. Changes to Terms</h2>
    <p><?php echo $titleHeader; ?> reserves the right to modify these Terms of Service at any time. Changes will be effective upon posting on this page, and continued use of our services signifies acceptance of the updated terms.</p>

    <h2>12. Contact Information</h2>
    <p>If you have any questions or concerns about these Terms of Service, please contact us at <a href="mailto:contact@dochi.co" class="email-link">contact@dochi.co</a>.</p>

    <p>By using <?php echo $titleHeader; ?>'s services, you acknowledge that you have read, understood, and agree to be bound by these Terms of Service.</p>
</div>
</main>
<footer class="neo-footer">
    <div class="container mx-auto px-6 text-center">
        <ul class="flex justify-center space-x-6 mb-4">
            <li><a href="#" class="footer-link text-sm">Privacy Policy</a></li>
            <li><a href="#" class="footer-link text-sm">Terms of Service</a></li>
            <li><a href="#" class="footer-link text-sm">Contact</a></li>
        </ul>
        <p class="text-sm opacity-70">&copy; 2024<?php echo date("Y") != 2024 ? '-' . date("Y") : ''; ?> Dochi.co. All rights reserved.</p>
    </div>
</footer>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const menuToggle = document.getElementById('menu-toggle');
        const mobileMenu = document.getElementById('mobile-menu');

        if (menuToggle && mobileMenu) {
            menuToggle.addEventListener('click', () => {
                mobileMenu.classList.toggle('hidden');
                // The class toggling for color/rotation is handled by the theme's core CSS if needed,
                // for simplicity and consistency, we only toggle visibility here.
            });

            window.addEventListener('resize', () => {
                if (window.innerWidth >= 768) {
                    mobileMenu.classList.add('hidden');
                }
            });
        }
    });
</script>   
</body>
</html>