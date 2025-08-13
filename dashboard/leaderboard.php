<?php
session_start();
include '../config/config.php';
$seoData = json_decode(file_get_contents('../include/json/seo.json'), true);

// Authentication check
if (!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}

$time_filter = isset($_GET['time']) ? $_GET['time'] : 'daily'; // Default to daily

switch ($time_filter) {
    case 'daily':
        $date_condition = "AND view_date = CURDATE()";
        break;
    case 'weekly':
        $date_condition = "AND view_date BETWEEN CURDATE() - INTERVAL (DAYOFWEEK(CURDATE()) + 6) DAY AND CURDATE() - INTERVAL (DAYOFWEEK(CURDATE()) - 1) DAY";
        break;
    case 'monthly':
        $date_condition = "AND MONTH(view_date) = MONTH(CURDATE()) AND YEAR(view_date) = YEAR(CURDATE())";
        break;
    case 'all':
        $date_condition = "";
        break;
    default:
        $date_condition = "AND view_date = CURDATE()";
        $time_filter = 'daily';
        break;
}

// Fetch top videos based on views (with Redis caching)
try {
    $redis = new Redis();
    $redis->connect('127.0.0.1', 6379);
    $redis->auth('##2jandamuda!!@@');

    $cache_key = "leaderboard:{$time_filter}";
    $leaderboard_data = $redis->get($cache_key);

    if ($leaderboard_data) {
        $top_videos = json_decode($leaderboard_data, true);
    } else {
        // Fetch from DB
        $sql = "
            SELECT v.id, v.title, SUM(vt.views) as total_views
            FROM videos v
            JOIN video_traffic vt ON v.id = vt.video_id
            WHERE 1=1 $date_condition
            GROUP BY v.id
            ORDER BY total_views DESC
            LIMIT 10
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute();
        $top_videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Cache the result for 600 seconds (10 minutes)
        $redis->setex($cache_key, 600, json_encode($top_videos));
    }

    $redis->close();
} catch (Exception $e) {
    error_log("Redis error: " . $e->getMessage());
    // Fallback: Fetch from DB without caching
    $sql = "
        SELECT v.id, v.title, SUM(vt.views) as total_views
        FROM videos v
        JOIN video_traffic vt ON v.id = vt.video_id
        WHERE 1=1 $date_condition
        GROUP BY v.id
        ORDER BY total_views DESC
        LIMIT 10
    ";

    $stmt = $db->prepare($sql);
    $stmt->execute();
    $top_videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get user data for header
$stmt = $db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard - <?php echo htmlspecialchars($seoData['title']); ?></title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    
    <link rel="stylesheet" href="css/main.css?v=1.001">
    <link rel="stylesheet" href="css/pages/leaderboard.css">
</head>
<body>
    <!-- Animated Tech Background -->
    <div class="tech-bg"></div>

    <!-- Top Navigation -->
    <?php include 'include/navbar.php'; ?>

    <div class="flex">
        
    <!-- Sidebar -->
    <?php include 'include/sidebar.php'; ?>

        <!-- Main Content -->

        <main class="main-content p-6 lg:p-8">

                <h1 class="text-3xl font-bold mb-8 bg-gradient-to-r from-cyan-400 to-green-400 bg-clip-text text-transparent">
                    <i class="bi bi-trophy-fill mr-3"></i>Leaderboard
                </h1>

                <div class="filter-card">
                    <form method="GET" action="leaderboard.php" class="flex items-center gap-4 flex-wrap">
                        <label for="time" class="text-white font-semibold">Filter by:</label>
                        <select name="time" id="time" class="form-select">
                            <option value="daily" <?= $time_filter === 'daily' ? 'selected' : '' ?>>Daily</option>
                            <option value="weekly" <?= $time_filter === 'weekly' ? 'selected' : '' ?>>Weekly</option>
                            <option value="monthly" <?= $time_filter === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                            <option value="all" <?= $time_filter === 'all' ? 'selected' : '' ?>>All Time</option>
                        </select>
                        <button type="submit" class="primary-button">
                            Apply
                        </button>
                    </form>
                </div>

                <div class="leaderboard-table">
                    <?php if (empty($top_videos)): ?>
                        <div class="empty-state">
                            <i class="bi bi-trophy"></i>
                            <h3 class="text-xl font-semibold mb-2">No Videos Found</h3>
                            <p>There are no trending videos for this time period. Check back later!</p>
                        </div>
                    <?php else: ?>
                        <table class="w-full">
                            <thead class="table-header">
                                <tr>
                                    <th class="w-24">Rank</th>
                                    <th>Video Title</th>
                                    <th class="w-40 text-center">Views</th>
                                    <th class="w-40 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_videos as $index => $video): ?>
                                    <tr class="table-row">
                                        <td class="table-cell">
                                            <div class="rank-badge <?= $index === 0 ? 'gold' : ($index === 1 ? 'silver' : ($index === 2 ? 'bronze' : 'default')) ?>">
                                                <?= $index + 1 ?>
                                            </div>
                                        </td>
                                        <td class="table-cell">
                                            <div class="video-title-cell" title="<?= htmlspecialchars($video['title']) ?>">
                                                <?= htmlspecialchars($video['title']) ?>
                                            </div>
                                        </td>
                                        <td class="table-cell views-count-cell">
                                            <?= number_format($video['total_views']) ?>
                                        </td>
                                        <td class="table-cell action-cell">
                                            <a href="/v?go=<?= htmlspecialchars($video['id']) ?>" target="_blank" class="action-button action-play">
                                                <i class="bi bi-play-circle"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.createElement('div');
        sidebarOverlay.className = 'sidebar-overlay';
        document.body.appendChild(sidebarOverlay);

        mobileMenuBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            sidebarOverlay.classList.toggle('active');
        });
        sidebarOverlay.addEventListener('click', () => {
            sidebar.classList.remove('open');
            sidebarOverlay.classList.remove('active');
        });
    });
    </script>
</body>
</html>