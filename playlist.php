<?php
// /playlist.php - VERSI REVISI

// =================================================================
// LOGIKA PARSING URL BARU
// =================================================================
$public_id = '';
$page = 1;

// Periksa apakah parameter 'request' dikirim oleh Nginx
if (isset($_GET['request'])) {
    $request_uri = trim($_GET['request'], '/'); // Hapus slash di awal/akhir
    $parts = explode('/', $request_uri); // Pecah URL menjadi array: ['p', 'dfb...', 'page', '2']

    // Validasi dasar: harus dimulai dengan 'p' dan memiliki ID
    if (isset($parts[0]) && $parts[0] === 'p' && isset($parts[1])) {
        // Ambil public_id dari bagian kedua
        $public_id = filter_var($parts[1], FILTER_SANITIZE_STRING);

        // Cari kata 'page' untuk paginasi
        $page_key = array_search('page', $parts);
        if ($page_key !== false && isset($parts[$page_key + 1]) && is_numeric($parts[$page_key + 1])) {
            $page = (int)$parts[$page_key + 1];
            if ($page < 1) $page = 1;
        }
    }
}

// Jika setelah parsing, public_id tetap kosong, berarti URL tidak valid
if (empty($public_id)) {
    http_response_code(404);
    exit("Playlist not found. Invalid URL structure.");
}
// =================================================================

// KONFIGURASI DAN FETCHING DATA
include 'config/config.php';
session_start(); 

$stmt = $db->prepare("SELECT p.*, u.username FROM playlists p JOIN users u ON p.user_id = u.id WHERE p.public_id = :public_id LIMIT 1");
$stmt->execute([':public_id' => $public_id]);
$playlist = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$playlist) {
    http_response_code(404);
    exit("Playlist not found or has been removed.");
}

// =================================================================
// LOGIKA PAGINASI (Menggunakan $page yang sudah diparsing dari atas)
// =================================================================
$limit = 12; // Maksimal 12 video per halaman
$offset = ($page - 1) * $limit;

// Menghitung total video dalam playlist untuk menentukan jumlah halaman
$count_stmt = $db->prepare("SELECT COUNT(*) FROM playlist_videos WHERE playlist_id = :playlist_id");
$count_stmt->execute([':playlist_id' => $playlist['id']]);
$total_videos = $count_stmt->fetchColumn();
$total_pages = ceil($total_videos / $limit);
// =================================================================

// Mengambil video untuk halaman saat ini
$stmt = $db->prepare("
    SELECT v.* FROM videos v 
    JOIN playlist_videos pv ON v.id = pv.video_id
    WHERE pv.playlist_id = :playlist_id
    ORDER BY pv.display_order ASC, pv.added_at ASC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':playlist_id', $playlist['id'], PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$seoData = json_decode(file_get_contents('./include/json/seo.json'), true);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($playlist['title']) ?> - <?= htmlspecialchars($seoData['title']); ?></title>
    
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

        .neo-footer {
            background: rgba(10, 10, 10, 0.95);
            border-top: 1px solid rgba(0, 212, 255, 0.2);
            padding: 60px 0 30px;
            margin-top: 120px;
            position: relative;
        }
        
        .playlist-header-card {
            background: linear-gradient(135deg, rgba(26, 26, 26, 0.95), rgba(10, 10, 10, 0.95));
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 20px;
            padding: 2rem;
            backdrop-filter: blur(20px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.4);
            margin-top: 50px
        }

        .video-list-container {
            margin-top: 2rem;
            space-y: 1rem;
        }

        .video-list-item {
            display: flex;
            align-items: center;
            background-color: rgba(26, 26, 26, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1rem;
            border-radius: 12px;
            transition: all 0.3s ease;
            text-decoration: none;
            color: var(--text-primary);
        }
        .video-list-item:hover {
            background-color: var(--secondary-dark);
            border-color: var(--accent-cyan);
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 10px 30px rgba(0, 212, 255, 0.2);
        }

        .video-rank {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-secondary);
            width: 3rem;
            text-align: center;
            flex-shrink: 0;
        }

        .video-item-thumbnail {
            flex-shrink: 0;
            width: 128px;
            height: 72px;
            background-color: #000;
            border-radius: 8px;
            overflow: hidden;
            margin: 0 1.5rem;
        }
        .video-item-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .video-item-thumbnail .placeholder-icon {
            width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;
            font-size: 2rem; color: var(--text-secondary);
        }

        .video-item-details { flex-grow: 1; }
        .video-item-title {
            font-size: 1.125rem;
            font-weight: 600;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .video-item-meta {
            font-size: 0.875rem;
            color: var(--text-secondary);
            margin-top: 0.25rem;
        }

        .video-play-icon {
            font-size: 2.5rem;
            color: var(--text-secondary);
            transition: all 0.3s ease;
            margin-left: 1rem;
        }
        .video-list-item:hover .video-play-icon {
            color: var(--accent-green);
            transform: scale(1.2);
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: rgba(26, 26, 26, 0.5);
            border: 1px dashed rgba(255, 255, 255, 0.2);
            border-radius: 20px;
        }
        .empty-state i { font-size: 4rem; color: var(--text-secondary); }
        
        .pagination-container {
            margin-top: 2.5rem;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
        .pagination-button, .page-number {
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.875rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            min-width: 40px;
            height: 40px;
        }
        .pagination-button {
            background: rgba(0, 255, 136, 0.1);
            color: var(--accent-green);
            border: 1px solid rgba(0, 255, 136, 0.3);
            padding: 0.5rem 1rem;
        }
        .pagination-button:hover {
            background: rgba(0, 255, 136, 0.2);
            transform: translateY(-2px);
        }
        .page-number {
            color: var(--text-secondary);
        }
        .page-number:hover {
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-primary);
        }
        .page-number.active {
            background-color: var(--accent-green);
            color: #000;
            border: none;
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(0, 255, 136, 0.3);
        }
        .page-ellipsis {
            color: var(--text-secondary);
            align-self: flex-end;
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

        
        @media (max-width: 640px) {
            .video-item-thumbnail { width: 96px; height: 54px; margin: 0 1rem; }
            .video-item-title { font-size: 1rem; }
            .video-rank, .video-play-icon { display: none; }
        }
        
    </style>
</head>

<body class="flex flex-col min-h-screen">
    
    <div class="tech-bg"></div>

    <?php include 'include/new-header.php'; ?>

    <main class="container mx-auto px-4 py-8 md:py-16 max-w-4xl flex-grow">

        
        <div class="playlist-header-card">
            <h1 class="text-3xl md:text-4xl font-black text-white mb-2 leading-tight" style="background: var(--gradient-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent; text-shadow: 0 0 30px rgba(0, 212, 255, 0.3);">
                <?= htmlspecialchars($playlist['title']) ?>
            </h1>
            <p class="text-gray-400 mb-4">
                By <a href="#" class="font-semibold text-cyan-400 hover:underline"><?= htmlspecialchars($playlist['username']) ?></a>
            </p>
            
            <?php if (!empty($playlist['description'])): ?>
                <p class="text-gray-300 leading-relaxed"><?= nl2br(htmlspecialchars($playlist['description'])) ?></p>
            <?php endif; ?>

            <div class="mt-6 pt-4 border-t border-gray-700/50 flex items-center gap-6 text-sm text-gray-400">
                <div class="flex items-center gap-2">
                    <i class="bi bi-list-ol text-cyan-400"></i>
                    <span><?= $total_videos ?> Videos</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="bi bi-arrow-clockwise text-cyan-400"></i>
                    <span>Updated: <?= date('M d, Y', strtotime($playlist['updated_at'])) ?></span>
                </div>
            </div>
        </div>

        <div class="video-list-container space-y-4">
            <?php if (empty($videos)): ?>
                <div class="empty-state mt-8">
                    <i class="bi bi-collection-play"></i>
                    <h3 class="mt-4 text-xl font-semibold">This Playlist is Empty</h3>
                    <p class="text-gray-500 mt-2">No videos have been added to this playlist yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($videos as $index => $video): ?>
                    <a href="/v?go=<?= htmlspecialchars($video['id']) ?>" class="video-list-item" title="Play '<?= htmlspecialchars($video['title']) ?>'">
                        <div class="video-rank"><?= ($offset + $index + 1) ?></div>
                        
                        <div class="video-item-thumbnail">
                            <?php if (!empty($video['poster'])): ?>
                                <img src="/uploads/<?= htmlspecialchars($video['poster']) ?>" alt="Thumbnail for <?= htmlspecialchars($video['title']) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="placeholder-icon"><i class="bi bi-film"></i></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="video-item-details">
                             <h3 class="video-item-title"><?= htmlspecialchars($video['title']) ?></h3>
                             <p class="video-item-meta flex items-center gap-2">
                                <i class="bi bi-eye"></i>
                                <span><?= number_format($video['views']) ?> views</span>
                            </p>
                        </div>
                        
                        <div class="video-play-icon">
                            <i class="bi bi-play-circle-fill"></i>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if ($total_pages > 1): ?>
            <div class="pagination-container">
                <?php
                    // Fungsi helper untuk membuat URL paginasi yang bersih
                    function get_playlist_page_url($public_id, $page_num) {
                        $base_url = "/p/" . htmlspecialchars($public_id);
                        if ($page_num > 1) {
                            return $base_url . "/page/" . $page_num;
                        }
                        return $base_url;
                    }
                ?>

                <?php if ($page > 1): ?>
                    <a href="<?= get_playlist_page_url($public_id, $page - 1) ?>" class="pagination-button">
                        <i class="bi bi-chevron-left mr-2"></i> Prev
                    </a>
                <?php endif; ?>

                <?php
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);

                    if ($start_page > 1): ?>
                        <a href="<?= get_playlist_page_url($public_id, 1) ?>" class="page-number">1</a>
                        <?php if ($start_page > 2): ?>
                            <span class="page-ellipsis">...</span>
                        <?php endif; ?>
                    <?php endif;

                    for ($i = $start_page; $i <= $end_page; $i++): ?>
                        <a href="<?= get_playlist_page_url($public_id, $i) ?>" class="page-number <?= $i == $page ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor;

                    if ($end_page < $total_pages): ?>
                        <?php if ($end_page < $total_pages - 1): ?>
                             <span class="page-ellipsis">...</span>
                        <?php endif; ?>
                        <a href="<?= get_playlist_page_url($public_id, $total_pages) ?>" class="page-number"><?= $total_pages ?></a>
                    <?php endif;
                ?>

                <?php if ($page < $total_pages): ?>
                     <a href="<?= get_playlist_page_url($public_id, $page + 1) ?>" class="pagination-button">
                        Next <i class="bi bi-chevron-right ml-2"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>

    <footer class="neo-footer">
        <div class="container mx-auto px-6 text-center">
            <ul class="flex justify-center space-x-6 mb-4">
                <li><a href="/page/privacy.php" class="footer-link text-sm">Privacy Policy</a></li>
                <li><a href="/page/tos.php" class="footer-link text-sm">Terms of Service</a></li>
                <li><a href="/page/contact.php" class="footer-link text-sm">Contact</a></li>
            </ul>
                <p class="text-sm opacity-70">&copy; 2024<?php echo date("Y") != 2024 ? '-' . date("Y") : ''; ?> Dochi.co. All rights reserved.</p>
        </div>
    </footer>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const menuToggle = document.getElementById('menu-toggle');
            const mobileMenu = document.getElementById('mobile-menu');
            let isMenuOpen = false;
    
            if (!menuToggle || !mobileMenu) return;
    
            function toggleMenu(show) {
                isMenuOpen = show;
                mobileMenu.classList.toggle('hidden', !show);
                mobileMenu.classList.toggle('show', show);
                if (show) {
                    menuToggle.classList.add('text-purple-600');
                    menuToggle.querySelector('svg').classList.add('rotate-90');
                } else {
                    menuToggle.classList.remove('text-purple-600');
                    menuToggle.querySelector('svg').classList.remove('rotate-90');
                }
            }
            menuToggle.addEventListener('click', (e) => { e.stopPropagation(); toggleMenu(!isMenuOpen); });
            document.addEventListener('click', (e) => {
                if (isMenuOpen && !menuToggle.contains(e.target) && !mobileMenu.contains(e.target)) {
                    toggleMenu(false);
                }
            });
        });
    </script>
    
</body>
</html>