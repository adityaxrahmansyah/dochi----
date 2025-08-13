<?php
$current_page = basename($_SERVER['PHP_SELF']); // Ambil nama file, misal: 'playlists.php'
?>
<aside id="sidebar" class="dashboard-sidebar w-64 h-screen">
        <div class="p-6 border-b border-gray-700">
            <h2 class="font-bold text-lg">Dashboard</h2>
        </div>
        <nav class="p-4">
            <a href="index.php" class="sidebar-link <?= $current_page === 'index.php' ? 'active' : '' ?>">
                <i class="bi bi-grid"></i> Overview
            </a>
            <a href="upload.php" class="sidebar-link <?= $current_page === 'upload.php' ? 'active' : '' ?>">
                <i class="bi bi-cloud-upload"></i> Upload Video
            </a>
            <a href="videos.php" class="sidebar-link <?= $current_page === 'videos.php' ? 'active' : '' ?>">
                <i class="bi bi-collection-play"></i> My Videos
            </a>
            <a href="playlists.php" class="sidebar-link <?= $current_page === 'playlists.php' ? 'active' : '' ?>">
                <i class="bi bi-grid"></i> Playlist
            </a>
            <a href="leaderboard.php" class="sidebar-link <?= $current_page === 'leaderboard.php' ? 'active' : '' ?>">
                <i class="bi bi-trophy"></i> Leaderboard
            </a>
            <a href="profile.php" class="sidebar-link <?= $current_page === 'profile.php' ? 'active' : '' ?>">
                <i class="bi bi-person"></i> Profile
            </a>
            <a href="affiliate.php" class="sidebar-link <?= $current_page === 'affiliate.php' ? 'active' : '' ?>">
                <i class="bi bi-people"></i> Affiliate
            </a>
            <a href="withdraw.php" class="sidebar-link <?= $current_page === 'withdraw.php' ? 'active' : '' ?>">
                <i class="bi bi-cash-coin"></i> Withdraw
            </a>
    
            <div class="border-t border-gray-700 my-4"></div>
    
            <a href="/auth/logout.php" class="sidebar-link">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </nav>
    </aside>
