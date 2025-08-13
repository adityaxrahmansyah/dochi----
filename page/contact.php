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
    <link rel="stylesheet" href="../assets/css/revision-01.css?v=0.001">
</head>
<body>
<div class="tech-bg"></div>

<?php include '../include/new-header-page.php'; ?>

<main class="hero-section">

<div class="tos-container">
    <h1>Contact Us</h1>
    <p>We are here to assist you with any questions or concerns you may have. Please find the appropriate contact email below to ensure your inquiry is directed to the right team.</p>
    
    <ul>
        <li><strong>General Support and Technical Assistance:</strong> <a href="mailto:support@dochi.co">support@dochi.co</a>
            <p>If you have any general questions or need technical support regarding the use of our website, our support team is ready to help you.</p>
        </li>
        
        <li><strong>Privacy Concerns:</strong> <a href="mailto:privacy@dochi.co">privacy@dochi.co</a>
            <p>For inquiries related to privacy, including access, update, or deletion of your personal data, please contact our privacy team.</p>
        </li>
        
        <li><strong>Content Complaints:</strong> <a href="mailto:abuse@dochi.co">abuse@dochi.co</a>
            <p>To report content that violates our policies, such as copyright infringement or inappropriate content, reach out to our abuse team.</p>
        </li>
        
        <li><strong>Legal Matters:</strong> <a href="mailto:legal@dochi.co">legal@dochi.co</a>
            <p>For all legal inquiries and requests for information from third parties, including law enforcement and government bodies, please contact our legal department.</p>
        </li>
        
        <li><strong>General Information:</strong> <a href="mailto:info@dochi.co">info@dochi.co</a>
            <p>For general information about our services, potential partnerships, or other inquiries that do not fall into the categories above, please email us at our general information address.</p>
        </li>
        
        <li><strong>DMCA Requests:</strong> <a href="mailto:dmca@dochi.co">dmca@dochi.co</a>
            <p>If you are a copyright holder and need to file a DMCA takedown request, please contact us at our DMCA email address.</p>
        </li>
        
        <li><strong>Administrative Issues:</strong> <a href="mailto:admin@dochi.co">admin@dochi.co</a>
            <p>For internal administrative matters or urgent issues requiring immediate attention from our administration team, please use this contact.</p>
        </li>
        
        <li><strong>Child Protection Reports:</strong> <a href="mailto:childprotection@dochi.co">childprotection@dochi.co</a>
            <p>To report content related to child exploitation or other violations involving minors, please use this dedicated email. Our team takes these reports seriously and acts swiftly to ensure the safety and protection of children.</p>
        </li>
    </ul>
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