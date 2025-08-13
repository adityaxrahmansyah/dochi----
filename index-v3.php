<?php
session_start();
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

include 'config/config.php';
$seoData = json_decode(file_get_contents('./include/json/seo.json'), true);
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
    <link rel="stylesheet" href="assets/css/head-v2.css?v=1.05">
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
            --gradient-primary-button: linear-gradient(135deg, #00f7a2 0%, #00ff88 50%, #76b76d 100%));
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
            backdrop-filter: blur(20px);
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
            background: var(--gradient-upload-cta); /* Menggunakan variabel gradien kustom baru */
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
            background: var(--gradient-primary); /* Tetap menggunakan gradien primer untuk progress bar */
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

    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-NRYFTV2T8G"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());

      gtag('config', 'G-NRYFTV2T8G');
    </script>
</head>
<body>
    <!-- Animated Tech Background -->
    <div class="tech-bg"></div>

    <!-- Header -->
    <?php include 'include/new-header.php'; ?>

    <!-- Main Content -->
    <main class="hero-section">
        <div class="container mx-auto px-6">
            <div class="max-w-5xl mx-auto text-center">
                <!-- Headline Section -->
                <h1 class="hero-title glitch-effect">
                    UPLOAD. SHARE. GET PAID.
                </h1>

                <!-- Subheadline -->
                <p class="hero-subtitle">
                    More views. More clicks. More cash. Super fast. Zero hassle. Just upload your video, drop in your monetization link (like Adsterra), and start making money from your traffic — simple as that.<br>
                </p>

                <!-- Upload Container -->
                <div class="dynamic-upload-area p-12 mx-auto max-w-3xl" id="drop-area">
                    <!-- Animated Upload Icon -->
                    <div class="floating-element mb-8">
                        <div class="upload-icon">⚡</div>
                    </div>

                    <!-- Upload Interface -->
                    <div class="space-y-8">
                        <!-- Instruction Text -->
                        <div class="text-center">
                            <p class="text-xl text-gray-300 mb-2">
                                Drop your MP4 here for instant upload
                            </p>
                            <p class="text-sm text-gray-500">
                                or click the button below to <span class="text-cyan-400 font-semibold">unleash the power</span>
                            </p>
                        </div>

                        <!-- Upload Form -->
                        <form id="upload-form" method="post" enctype="multipart/form-data" class="mt-6">
                            <!-- CSRF Token -->
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                            <!-- Geolocation Fields (REMOVED) -->
                            <!-- <input type="hidden" id="latitude" name="latitude"> -->
                            <!-- <input type="hidden" id="longitude" name="longitude"> -->

                             <!-- Custom Upload Button -->
                             <label class="upload-cta text-black font-bold mx-auto inline-flex items-center cursor-pointer">
                                <span class="mr-3">⚡ SELECT FILE</span>
                                <input
                                    type="file"
                                    name="video"
                                    accept="video/mp4"
                                    class="hidden"
                                    id="video-input"
                                    aria-label="Select video file"
                                >
                            </label>

                        </form>

                        <!-- File Size Info -->
                        <div class="flex items-center justify-center space-x-4 text-sm">
                            <span class="text-gray-400">Max: 100MB</span>
                            <span class="text-gray-600">•</span>
                            <span class="text-gray-400">MP4 Format</span>
                            <span class="text-gray-600">•</span>
                            <span class="text-cyan-400">Instant Processing</span>
                        </div>

                        <!-- Upload Progress Indicator -->
                        <div id="upload-status" class="mt-8 hidden">
                            <div class="text-center mb-4">
                                <p class="text-cyan-400 font-semibold text-lg">Processing Your Upload...</p>
                            </div>
                            <div class="progress-container">
                                <div class="progress-bar" style="width: 0%"></div>
                            </div>
                            <div class="text-center mt-2">
                                <span id="upload-percentage" class="text-gray-400 text-sm">0%</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tech Features -->
                <div class="mt-16 grid grid-cols-1 md:grid-cols-3 gap-8 max-w-4xl mx-auto">
                    <div class="text-center p-6 rounded-lg bg-gray-900 bg-opacity-50 border border-cyan-500 border-opacity-20">
                        <div class="text-3xl mb-4">🚀</div>
                        <h3 class="text-lg font-bold text-cyan-400 mb-2">Lightning Speed</h3>
                        <p class="text-gray-400 text-sm">Upload and share in seconds with our optimized infrastructure</p>
                    </div>
                    <div class="text-center p-6 rounded-lg bg-gray-900 bg-opacity-50 border border-green-500 border-opacity-20">
                        <div class="text-3xl mb-4">🔒</div>
                        <h3 class="text-lg font-bold text-green-400 mb-2">Zero Registration</h3>
                        <p class="text-gray-400 text-sm">No accounts, no tracking, just pure anonymous sharing</p>
                    </div>
                    <div class="text-center p-6 rounded-lg bg-gray-900 bg-opacity-50 border border-orange-500 border-opacity-20">
                        <div class="text-3xl mb-4">⚡</div>
                        <h3 class="text-lg font-bold text-orange-400 mb-2">Instant Access</h3>
                        <p class="text-gray-400 text-sm">Get shareable links immediately after upload completion</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->

    <!-- Simplified Footer -->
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


<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // =====================
    // INITIALIZATION
    // =====================
    const maxFileSize = 100 * 1024 * 1024;
    const videoInput = document.getElementById('video-input');
    const uploadForm = document.getElementById('upload-form');
    const uploadStatus = document.getElementById('upload-status');
    const uploadPercentage = document.getElementById('upload-percentage');
    const dropArea = document.getElementById('drop-area');
    const menuToggle = document.getElementById('menu-toggle');
    const mobileMenu = document.getElementById('mobile-menu');
    // const latitudeInput = document.getElementById('latitude'); // Dihapus
    // const longitudeInput = document.getElementById('longitude'); // Dihapus


    // =====================
    // HELPER FUNCTIONS
    // =====================

    // Fungsi getLocation dihapus karena tidak lagi digunakan
    // const getLocation = () => { ... };

    // Fungsi setGeolocation dihapus karena tidak lagi digunakan
    // const setGeolocation = (latitude, longitude) => { ... };

    const resetFileInput = () => {
        videoInput.value = "";
    };

    // =====================
    // DRAG & DROP HANDLERS
    // =====================

    const preventDefaults = (e) => {
        e.preventDefault();
        e.stopPropagation();
    };

    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropArea.addEventListener(eventName, preventDefaults, false);
    });

    ['dragenter', 'dragover'].forEach(eventName => {
        dropArea.addEventListener(eventName, () => {
            dropArea.classList.add('active');
            dropArea.style.cursor = 'grabbing';
        }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropArea.addEventListener(eventName, () => {
            dropArea.classList.remove('active');
            dropArea.style.cursor = 'default';
        }, false);
    });

    dropArea.addEventListener('drop', (e) => {
        const files = e.dataTransfer.files;
        if (files.length > 0) handleFileValidation(files[0]);
    });

    // =====================
    // FILE INPUT HANDLING
    // =====================
    videoInput.addEventListener('change', (e) => {
        if (e.target.files.length > 0) handleFileValidation(e.target.files[0]);
    });

    // =====================
    // MOBILE MENU TOGGLE
    // =====================
    menuToggle.addEventListener('click', () => {
        mobileMenu.classList.toggle('hidden');
        menuToggle.classList.toggle('text-purple-600');
        menuToggle.querySelector('svg').classList.toggle('rotate-90');
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 768) {
            mobileMenu.classList.add('hidden');
            menuToggle.classList.remove('text-purple-600');
        }
    });

    // =====================
    // FILE VALIDATION
    // =====================
    const handleFileValidation = (file) => {
        uploadForm.reset();

        const isValid = file.type === 'video/mp4' && file.size <= maxFileSize;

        if (!isValid) {
            Swal.fire({
                icon: 'error',
                title: 'Invalid File',
                html: `Please ensure:
                    <ul class="text-left mt-2">
                        <li>• File is MP4 format</li>
                        <li>• Size ≤ 100MB</li>
                    </ul>`,
                confirmButtonColor: '#6366f1'
            });
            return;
        }

        Swal.fire({
                title: 'Confirm Age',
                text: 'Are you 18 years of age or older?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, I am 18+',
                cancelButtonText: 'No, I am not'
            }).then((result) => {
                if (result.isConfirmed) {
                    const now = new Date();
                    now.setTime(now.getTime() + (365 * 24 * 60 * 60 * 1000));
                    document.cookie = 'is_adult=true; expires=' + now.toUTCString() + '; path=/';

                    // Removed: getLocation() and setGeolocation() calls
                    // We now directly proceed to showUploadOptions
                    showUploadOptions(file);

                } else {
                    Swal.fire(
                        'Access Denied',
                        'You must be 18 years or older to access this content.',
                        'error'
                    );
                    resetFileInput();
                }
        });
    };

    // =====================
    // UPLOAD WORKFLOW
    // =====================
    const showUploadOptions = (file) => {
        Swal.fire({
            title: 'Upload Options',
            html: `File: <strong>${file.name}</strong><br>
                Size: <strong>${(file.size/1024/1024).toFixed(1)}MB</strong>`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Add Metadata',
            cancelButtonText: 'Upload Now',
            confirmButtonColor: '#6366f1',
            cancelButtonColor: '#6b7280'
        }).then((result) => {
            result.isConfirmed ? showMetadataForm(file) : startUpload(file);
        });
    };

    // =====================
    // METADATA FORM HANDLING (REVISED)
    // =====================
    const showMetadataForm = (file) => {
        Swal.fire({
            title: 'Video Details',
            html: `
            <div class="metadata-form">
                <div class="grid gap-4 mb-4">
                    <div>
                        <label class="input-label">Title *</label>
                            <input id="metadata-title"
                            class="form-input"
                            placeholder="Enter video title"
                            required>
                    </div>

                    <div>
                        <label class="input-label">Description (Max 200 characters)</label>
                        <textarea id="metadata-desc"
                            class="form-textarea"
                            rows="3"
                            maxlength="200"
                            placeholder="Add video description..."></textarea>
                        <div class="text-xs text-gray-500 text-right mt-1">
                            <span id="char-count">200</span> characters remaining
                        </div>
                    </div>

                    <div>
                        <label class="input-label">Expiration</label>
                        <div class="custom-select">
                            <select id="metadata-expiry" class="form-select">
                                <option value="24">1 Day</option>
                                <option value="168">1 Week</option>
                                <option value="720" selected>1 Month</option>
                                <option value="0">Never Expire</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        `,
        didOpen: () => {
            const descInput = document.getElementById('metadata-desc');
            const charCount = document.getElementById('char-count');

            descInput.addEventListener('input', () => {
                const remaining = 200 - descInput.value.length;
                charCount.textContent = remaining;
                charCount.style.color = remaining < 30 ? '#ef4444' : '#6b7280';
            });
        },
        preConfirm: () => {
            const title = document.getElementById('metadata-title').value.trim();
            const description = document.getElementById('metadata-desc').value.trim();
            const expirationHours = document.getElementById('metadata-expiry').value;

                const durationDays = expirationHours !== '0' ? Math.round(expirationHours / 24) : 0;

                if (!title) {
                    Swal.showValidationMessage('Title is required');
                    return false;
                }

                return {
                    title: title,
                    description: description,
                    duration: durationDays
                };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                startUpload(file, result.value);
            }
        });
    };

    // =====================
    // UPLOAD PROCESSOR
    // =====================
    const startUpload = (file, metadata = null) => {
        const xhr = new XMLHttpRequest();
        const formData = new FormData();

        formData.append('video', file);
        formData.append('csrf_token', '<?php echo $_SESSION['csrf_token']; ?>');
        // Removed: Original code was appending location data below.
        // formData.append('latitude', latitudeInput.value);
        // formData.append('longitude', longitudeInput.value);

        if (metadata) {
            formData.append('metadata', JSON.stringify(metadata));
            formData.append('description', metadata.description);
            formData.append('expiration', metadata.expiration);
        }

        xhr.upload.addEventListener('progress', (e) => {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                updateProgress(percent);
            }
        });

        xhr.onreadystatechange = () => {
            if (xhr.readyState === XMLHttpRequest.DONE) {
                uploadStatus.classList.add('hidden');

                try {
                    const response = JSON.parse(xhr.responseText);

                    if (xhr.status === 200 && response.success) {
                        showUploadSuccessDialog(response);
                    } else {
                        handleUploadError(response?.message || 'Unknown error occurred');
                    }
                } catch (e) {
                    handleUploadError('Invalid server response');
                }
            }
        };

        xhr.open('POST', 'upload.php', true);
        xhr.send(formData);
        updateProgress(0);
    };

    // =====================
    // UPLOAD SUCCESS DIALOG
    // =====================
    const showUploadSuccessDialog = (response) => {
        const baseUrl = "https://dochi.co";
        const videoUrl = `${baseUrl}/${response.url}`;

        Swal.fire({
            title: 'Upload Successful!',
            html: `
                <div class="upload-success">
                    <div class="success-icon animate-bounce">
                        <svg class="checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
                            <circle class="checkmark__circle" cx="26" cy="26" r="25" fill="none"/>
                            <path class="checkmark__check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
                        </svg>
                    </div>
                    <div class="success-content">
                        <p class="success-url">
                            <span class="url-label">Shareable Link:</span>
                            <a href="${videoUrl}" target="_blank" class="url-text">${videoUrl}</a>
                        </p>
                        <div class="success-buttons">
                            <button class="btn-copy" onclick="copyAndRedirect('${videoUrl}')">
                                <i class="bi bi-clipboard"></i> Copy
                            </button>
                            <a href="${videoUrl}" class="btn-play" target="_blank">
                                <i class="bi bi-play-circle"></i> Play
                            </a>
                            <button class="btn-upload-again" onclick="window.location.reload()">
                                <i class="bi bi-upload"></i> Upload Again
                            </button>
                        </div>
                    </div>
                </div>
            `,
            showConfirmButton: false,
            customClass: {
                popup: 'success-popup custom-width',
                htmlContainer: 'success-content-wrapper'
            }
        });
    };

    const copyAndRedirect = (text) => {
        navigator.clipboard.writeText(text).then(() => {
            Swal.fire({
                title: 'Copied!',
                text: 'Link copied to clipboard. Redirecting...',
                icon: 'success',
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                window.location.href = text;
            });
        });
    };


    // =====================
    // UTILITY FUNCTIONS
    // =====================
    const updateProgress = (percent) => {
        uploadStatus.classList.remove('hidden');
        uploadPercentage.textContent = `${percent}%`;
        // Targeting the inner div within the progress-container
        const progressBar = uploadStatus.querySelector('.progress-bar');
        if (progressBar) {
            progressBar.style.width = `${percent}%`;
        }
    };

    const handleUploadError = (message) => {
        Swal.fire({
            title: 'Upload Failed',
            text: message,
            icon: 'error',
            confirmButtonColor: '#6366f1'
        });
    };

    const copyToClipboard = (text) => {
        navigator.clipboard.writeText(text).then(() => {
            Swal.fire({
                title: 'Copied!',
                text: 'Link copied to clipboard',
                icon: 'success',
                timer: 2000,
                showConfirmButton: false
            });
        });
    };

    // =====================
    // INITIAL SETUP
    // =====================
    document.addEventListener('DOMContentLoaded', () => {

        // Ensure upload status styling is applied correctly.
        // The original code had a structure where a div was prepended.
        // Let's ensure that's handled cleanly.
        if (!document.getElementById('upload-status')) { // This check might be redundant as it's already selected
             // If upload-status itself wasn't found, something is wrong.
             // But we're focusing on adding the progress bar *inside* it.
        } else {
            // Add the progress bar div if it doesn't exist, to avoid duplicates.
            if (!document.querySelector('#upload-status .progress-container')) {
                const progressContainer = document.createElement('div');
                progressContainer.className = 'progress-container'; // Using class for styling
                progressContainer.innerHTML = `
                    <div class="progress-bar" style="width: 0%"></div>
                `;
                // Insert the new progress container before the percentage span
                const percentageSpan = document.getElementById('upload-percentage');
                uploadStatus.insertBefore(progressContainer, percentageSpan);
            }
        }


        // Injecting custom styles specific to this file
        const style = document.createElement('style');
        style.textContent = `
            .metadata-popup { max-width: 500px; width: 90%; border-radius: 12px; padding: 1.5rem; }
            .input-label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151; }
            .form-input, .form-textarea, .form-select {
                width: 100%; padding: 0.5rem 0.75rem; border: 1px solid #e5e7eb;
                border-radius: 0.375rem; transition: all 0.2s;
            }
            .form-input:focus, .form-textarea:focus, .form-select:focus {
                border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
            }
            .success-popup { max-width: 600px; border-radius: 12px; padding: 2rem; }
            .checkmark { width: 56px; height: 56px; margin: 0 auto 1.25rem; }
            .checkmark__circle { stroke: #6366f1; stroke-width: 2; }
            .checkmark__check { stroke: #6366f1; stroke-width: 2; stroke-linecap: round; }
            .success-url { padding: 0.75rem; border-radius: 0.5rem; margin: 1rem 0; }
            .url-text { word-break: break-all; color: #6366f1; text-decoration: none; }
            .success-buttons { display: grid; gap: 0.5rem; margin-top: 1rem; }
            .btn-copy, .btn-play, .btn-upload-again {
                padding: 0.5rem 1rem; border-radius: 0.375rem; display: flex;
                align-items: center; gap: 0.5rem; justify-content: center; transition: all 0.2s;
            }
            .btn-copy { background: #e0e7ff; color: #6366f1; }
            .btn-play { background: #6366f1; color: white; }
            .btn-upload-again { background: #f3f4f6; color: #374151; }
            @media (min-width: 640px) {
                .success-buttons { grid-template-columns: repeat(3, 1fr); }
            }
        `;
        document.head.appendChild(style);

        window.history.replaceState({}, document.title, window.location.pathname);
    });
</script>