// --- KONFIGURASI YANG DIBAWA DARI PHP ---
        const adsterraDirectLink = '<?php echo $adsterraDirectLink; ?>';
        const adsterraDirectLinkTwo = '<?php echo $adsterraDirectLinkTwo; ?>';
        const turnstileSiteKey = '<?php echo $turnstileSiteKey; ?>';
        const videoDownloadUrl = '<?php echo htmlspecialchars($videoDownloadUrl); ?>';
        const videoFilename = '<?php echo htmlspecialchars($videoFilename); ?>';

        // --- VARIABEL STATUS UNTUK CLOUDFLARE TURNSTILE ---
        let isTurnstileScriptLoaded = false;    
        let isTurnstileReadyToRender = false;   

        // --- REFERENSI ELEMEN HTML ---
        const mainTitle = document.getElementById('mainTitle');
        const mainSubtitle = document.getElementById('mainSubtitle');
        const dynamicContentWrapper = document.getElementById('dynamicContentWrapper');
        const staticContent = document.getElementById('staticContent');

        // --- Tambahkan referensi untuk mobile menu ---
        const menuToggle = document.getElementById('menu-toggle');
        const mobileMenu = document.getElementById('mobile-menu');

        // --- CALLBACK Wajib untuk Cloudflare Turnstile `onload` (dipanggil oleh Turnstile sendiri) ---
        function onloadTurnstileCallback() {
            console.log('Turnstile: Script has loaded.');
            isTurnstileScriptLoaded = true;
            if (typeof turnstile !== 'undefined' && turnstile.render) {
                isTurnstileReadyToRender = true;
                console.log('Turnstile: Ready to render captchas.');
            } else {
                console.warn('Turnstile: Script loaded, but API not fully ready (check `turnstile` object).');
            }
        }

        // --- HANDLER CAPTCHA BERHASIL (Global Scope agar bisa dipanggil oleh Turnstile `data-callback`) ---
        window.onCaptchaSuccess = function(token) {
            console.log('Turnstile: CAPTCHA verification successful.');
            mainTitle.textContent = 'Verification Complete!';
            mainSubtitle.textContent = 'Click the button below to get your download link.';
            dynamicContentWrapper.innerHTML = ''; 
            showStep2ButtonAdAndCountdown();
        };

        // --- FUNGSI UTILITY ---
        function updateContent(templateId) {
            const template = document.getElementById(templateId);
            const contentNode = document.importNode(template.content, true);
            dynamicContentWrapper.innerHTML = ''; 
            dynamicContentWrapper.appendChild(contentNode); 
            return dynamicContentWrapper.firstElementChild;
        }

        function startCountdown(duration, onComplete, label) {
            const countdownElemWrapper = updateContent('countdownTemplate');
            const timerElement = countdownElemWrapper.querySelector('#timer');
            const labelElement = countdownElemWrapper.querySelector('.countdown-label');
            labelElement.textContent = label; 
            let timeLeft = duration;
            timerElement.textContent = timeLeft; 
            
            console.log(`Countdown: Starting from ${duration} seconds.`);
            const interval = setInterval(() => {
                timeLeft--;
                timerElement.textContent = timeLeft;
                if (timeLeft <= 0) {
                    clearInterval(interval); 
                    onComplete(); 
                }
            }, 1000); 
        }

        function renderTurnstileCaptcha() {
            mainTitle.textContent = 'Please Complete the Human Verification';
            mainSubtitle.innerHTML = 'This helps us prevent bots and ensure security.';
            
            updateContent('captchaTemplate'); 
            
            const captchaContainer = dynamicContentWrapper.querySelector('.cf-turnstile');
            if (captchaContainer) {
                turnstile.render(captchaContainer, {
                    sitekey: turnstileSiteKey, 
                    callback: window.onCaptchaSuccess, 
                });
                console.log('Turnstile: Rendered CAPTCHA widget.');
            } else {
                console.error('Turnstile: CAPTCHA container .cf-turnstile not found after template load.');
                mainTitle.textContent = 'Verification Error';
                mainSubtitle.textContent = 'The CAPTCHA display area could not be found. Please refresh the page.';
            }
        }

        // --- ALUR TAHAPAN DOWNLOAD (FUNGSI UTAMA) ---

        function showCaptchaAfterInitialCountdown() {
            console.log('Flow: Showing CAPTCHA after initial countdown.');
            if (!isTurnstileReadyToRender) {
                console.warn('Turnstile: Not ready. Attempting fallback/reload.');
                mainTitle.textContent = 'Verification Error';
                mainSubtitle.textContent = 'The CAPTCHA script is still loading or failed to load. Please disable your ad-blocker or check your connection and refresh the page. Attempting to reload Turnstile...';
                dynamicContentWrapper.innerHTML = '';
                
                const existingScript = document.getElementById('turnstile-script');
                if (existingScript) existingScript.remove();
                
                const script = document.createElement('script');
                script.id = 'turnstile-script';
                script.src = `https://challenges.cloudflare.com/turnstile/v0/api.js?onload=onloadTurnstileCallback`;
                script.async = true;
                script.defer = true;
                document.head.appendChild(script);

                setTimeout(() => {
                    if (isTurnstileReadyToRender) { 
                        renderTurnstileCaptcha(); 
                    } else {
                        console.error('Turnstile: Still not ready after reload attempt. Fatal error.');
                        mainTitle.textContent = 'Fatal Error: CAPTCHA Not Available';
                        mainSubtitle.textContent = 'We are unable to load the human verification. Please try refreshing your browser or contacting support if the problem persists.';
                    }
                }, 2000);
                return;
            }
            renderTurnstileCaptcha();
        }

        function showStep2ButtonAdAndCountdown() {
            console.log('Flow: Showing "Continue to Download" button.');
            const button = updateContent('step2ButtonTemplate');
            button.addEventListener('click', () => {
                window.open(adsterraDirectLink, '_blank'); 
                
                mainTitle.textContent = 'Preparing Your Download Link...';
                mainSubtitle.textContent = 'Please wait while we finalize the process.';
                startCountdown(20, showFinalDownloadButtons, 'seconds remaining');
            });
        }

        function showFinalDownloadButtons() {
            console.log('Flow: Showing final download and ad buttons.');
            mainTitle.textContent = 'Download Ready!';
            mainSubtitle.textContent = 'Click the buttons below to proceed.';
            const buttonWrapper = updateContent('finalDownloadButtonsTemplate');

            const additionalOfferButton = buttonWrapper.querySelector('[data-ad-link]');
            if (additionalOfferButton) {
                additionalOfferButton.addEventListener('click', () => {
                    window.open(additionalOfferButton.dataset.adLink, '_blank');
                    console.log('Adsterra: Additional offer opened.');
                });
            }

            const mainDownloadButton = buttonWrapper.querySelector('#mainDownloadButton');
            if (mainDownloadButton) {
                mainDownloadButton.addEventListener('click', (event) => {
                    window.open(adsterraDirectLink, '_blank'); 
                    console.log('Adsterra: Redirect ad opened with main download.');
                });
            }
        }

        // --- LOGIKA UNTUK MOBILE MENU (DIAMBIL DARI index.php dan video.php) ---
        let isMenuOpen = false; // State untuk melacak apakah menu terbuka

        function toggleMenu(show) {
            isMenuOpen = show;
            mobileMenu.classList.toggle('hidden', !show); // Sembunyikan jika !show
            mobileMenu.classList.toggle('show', show);    // Tambahkan kelas 'show' jika show

            const svgIcon = menuToggle.querySelector('svg');
            if (show) {
                if (svgIcon) svgIcon.classList.add('rotate-90');
                menuToggle.classList.add('text-purple-600'); // Warna aktif tombol toggle
            } else {
                if (svgIcon) svgIcon.classList.remove('rotate-90');
                menuToggle.classList.remove('text-purple-600');
            }
        }

        function setupMobileMenu() {
            if (menuToggle && mobileMenu) {
                // Event listener untuk tombol toggle menu
                menuToggle.addEventListener('click', (e) => {
                    e.stopPropagation(); // Mencegah event click menyebar ke dokumen
                    toggleMenu(!isMenuOpen);
                });

                // Event listener untuk menutup menu jika mengklik di luar area menu/tombol
                document.addEventListener('click', (e) => {
                    if (isMenuOpen && !menuToggle.contains(e.target) && !mobileMenu.contains(e.target)) {
                        toggleMenu(false);
                    }
                });
                
                // Event listener untuk menutup menu jika ukuran layar berubah ke desktop
                let resizeTimer;
                window.addEventListener('resize', () => {
                    clearTimeout(resizeTimer);
                    resizeTimer = setTimeout(() => {
                        if (window.innerWidth >= 768 && isMenuOpen) { // Sesuai breakpoint 'md' di Tailwind
                            toggleMenu(false);
                        }
                    }, 250); // Delay singkat untuk performa
                });

                // Mencegah klik di dalam menu mobile menyebar ke dokumen dan menutup menu
                mobileMenu.addEventListener('click', (e) => {
                    e.stopPropagation();
                });

            } else {
                console.warn("Mobile menu toggle elements not found. Check 'menu-toggle' and 'mobile-menu' IDs.");
            }
        }


        // --- INISIALISASI SCRIPTS SAAT DOM SELESAI DIMUAT ---
        document.addEventListener('DOMContentLoaded', () => {
            console.log('DOM: Content loaded.');
            staticContent.classList.remove('hidden-element');

            // Panggil setupMobileMenu untuk mengaktifkan fungsionalitas menu
            setupMobileMenu();

            // Mulai Alur Download
            startCountdown(20, showCaptchaAfterInitialCountdown, 'seconds remaining');
        });