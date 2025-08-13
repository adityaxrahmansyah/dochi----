/*
  FILE: /assets/js/video-player-script.js
  Logika utama untuk halaman video player.
  Skrip ini SANGAT BERSIH sekarang.
*/

document.addEventListener('DOMContentLoaded', () => {
    // [LANGKAH 1] Ambil konfigurasi dari objek global 'window', bukan dari atribut data.
    const config = window.videoConfig || {};

    // Jika config gagal dimuat, hentikan eksekusi untuk mencegah error lebih lanjut.
    if (!config.baseUrl) {
        console.error("Konfigurasi video gagal dimuat. Skrip dihentikan.");
        return;
    }

    /**
     * FUNGSI SETUP MOBILE MENU
     */
    function setupMobileMenu() {
        // ... (kode dari versi sebelumnya, tidak ada perubahan di sini) ...
        const menuToggle = document.getElementById('menu-toggle');
        const mobileMenu = document.getElementById('mobile-menu');
        if (!menuToggle || !mobileMenu) return;

        let isMenuOpen = false;

        function toggleMenu(show) {
            isMenuOpen = show;
            mobileMenu.classList.toggle('hidden', !show);
            mobileMenu.classList.toggle('show', show);
            menuToggle.classList.toggle('text-purple-600', show);
            menuToggle.querySelector('svg')?.classList.toggle('rotate-90', show);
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
            if (window.innerWidth >= 768 && isMenuOpen) {
                toggleMenu(false);
            }
        });
    }

    /**
     * FUNGSI SETUP PLYR VIDEO PLAYER
     */
    function setupPlyr() {
        // ... (kode dari versi sebelumnya, tidak ada perubahan di sini) ...
        const videoElement = document.getElementById('video');
        if (!videoElement) return;

        const player = new Plyr(videoElement, {
            controls: ['play-large', 'play', 'progress', 'current-time', 'duration', 'airplay', 'fullscreen']
        });

        player.on('enterfullscreen', () => {
            const isPortrait = videoElement.videoHeight > videoElement.videoWidth;
            videoElement.style.setProperty('object-fit', isPortrait ? 'contain' : 'cover', 'important');
            videoElement.style.setProperty('max-height', 'none', 'important');
            if (/Mobi|Android/i.test(navigator.userAgent) && !isPortrait) {
                screen.orientation?.lock?.('landscape').catch(err => console.warn("Gagal mengunci orientasi.", err));
            }
        });

        player.on('exitfullscreen', () => {
            videoElement.style.removeProperty('object-fit');
            videoElement.style.removeProperty('max-height');
            screen.orientation?.unlock?.();
        });

        let lastTapTime = 0;
        player.elements.container?.addEventListener('touchend', (e) => {
            const currentTime = new Date().getTime();
            if (currentTime - lastTapTime < 300) {
                e.preventDefault();
                player.fullscreen.toggle();
            }
            lastTapTime = currentTime;
        });
    }

    /**
     * FUNGSI SETUP TOMBOL AKSI (COPY, REPORT, DOWNLOAD)
     * Ini sekarang akan berfungsi karena 'config' sudah benar.
     */
    function setupActionButtons() {
        const copyButton = document.getElementById('copy-button');
        const reportButton = document.getElementById('report-button');
        const downloadButton = document.getElementById('download-button');
        const videoUrlInput = document.getElementById('video-url');

        if (copyButton && videoUrlInput) {
            copyButton.addEventListener('click', () => {
                navigator.clipboard.writeText(videoUrlInput.value)
                    .then(() => {
                        Swal.fire({ icon: 'success', title: 'URL Copied!', timer: 1500, showConfirmButton: false });
                    })
                    .catch(err => console.error('Gagal menyalin:', err));
            });
        }

        if (reportButton) {
            reportButton.addEventListener('click', () => {
                Swal.fire({
                    title: 'Report Video',
                    html: `<p>Are you sure you want to report this video?</p>
                           <div style="background-color: #f8f9fa; color: #6c757d; padding: 10px; border: 1px solid #dee2e6; border-radius: 5px; font-size: 12px; margin-top: 10px;">
                               You can also send an email to <a href="mailto:${config.abuseEmail}" style="color: #007bff; text-decoration: none;">${config.abuseEmail}</a>.
                           </div>`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, Report It'
                }).then((result) => {
                    if (result.isConfirmed) {
                        const videoUrl = encodeURIComponent(window.location.href);
                        window.location.href = `${config.baseUrl}/page/report.php?video=${videoUrl}`;
                    }
                });
            });
        }

        if (downloadButton) {
            downloadButton.addEventListener('click', (event) => {
                event.preventDefault();
                const safepageURL = `${config.baseUrl}/safepage.php?id=${encodeURIComponent(config.videoId)}`;
                window.open(safepageURL, '_blank');
            });
        }
    }
    
    /**
     * FUNGSI SETUP TOMBOL SHARE SOSIAL MEDIA
     */
    function setupSocialShare() {
        const currentUrl = encodeURIComponent(config.currentUrl);
        const description = encodeURIComponent(config.description);

        const fb = document.getElementById("share-facebook");
        const wa = document.getElementById("share-whatsapp");
        const tg = document.getElementById("share-telegram");
        const tw = document.getElementById("share-twitter");

        if (fb) fb.href = `https://www.facebook.com/sharer/sharer.php?u=${currentUrl}`;
        if (wa) wa.href = `https://api.whatsapp.com/send?text=${currentUrl}`;
        if (tg) tg.href = `https://telegram.me/share/url?url=${currentUrl}&text=${description}`;
        if (tw) tw.href = `https://twitter.com/intent/tweet?url=${currentUrl}&text=${description}`;
    }

    // --- PANGGIL SEMUA FUNGSI SETUP ---
    setupMobileMenu();
    setupPlyr();
    setupActionButtons();
    setupSocialShare();
});