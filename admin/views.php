<?php
session_start();

// Perbaikan pengecekan session dengan session timeout
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: https://pidey.co/');
    exit;
}

// Tambahkan sesi timeout
if (!isset($_SESSION['last_activity'])) {
    $_SESSION['last_activity'] = time();
} elseif (time() - $_SESSION['last_activity'] > 1800) { // 30 menit timeout
    session_unset();
    session_destroy();
    header("Location: /login.php");
    exit;
}
$_SESSION['last_activity'] = time();

// Cegah indeksasi oleh mesin pencari
header("X-Robots-Tag: noindex, nofollow", true);
// Tambahkan header keamanan
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer-when-downgrade');

include '../config/config.php';


// Handle updating views via POST request
if (isset($_POST['update_views'])) {
    header('Content-Type: application/json');
    $video_id = $_POST['video_id'];
    $new_views = intval($_POST['new_views']);

    try {
        // Prepare and execute the update
        $stmt = $db->prepare("UPDATE videos SET views = :views WHERE id = :id");
        $stmt->bindParam(':views', $new_views, PDO::PARAM_INT);
        $stmt->bindParam(':id', $video_id, PDO::PARAM_STR);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Views updated successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update views in database.']);
        }
    } catch (PDOException $e) {
        // Log the error and respond
        error_log("Database error on view update: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
    }
    exit;
}


// Get sorting, search, and pagination parameters
$sort_order = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : "";
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$videos_per_page = 15;

// Build the query for fetching videos
$query = "SELECT id, views, upload_date FROM videos";
$count_query = "SELECT COUNT(*) FROM videos";
$params = [];

// Apply search filter if provided
if (!empty($search_query)) {
    $search_term = '%' . $search_query . '%';
    // Hanya mencari berdasarkan ID karena itu yang ditampilkan
    $where_clause = " WHERE id LIKE :search_query";
    $query .= $where_clause;
    $count_query .= $where_clause;
    $params[':search_query'] = $search_term;
}


// Apply sorting
if ($sort_order === 'newest') {
    $query .= " ORDER BY upload_date DESC";
} elseif ($sort_order === 'oldest') {
    $query .= " ORDER BY upload_date ASC";
}

// Get total videos for pagination (using prepared statement for safety)
$stmt_count = $db->prepare($count_query);
$stmt_count->execute($params);
$total_videos = $stmt_count->fetchColumn();
$total_pages = ceil($total_videos / $videos_per_page);
$start_index = ($page - 1) * $videos_per_page;

// Add pagination to query
$query .= " LIMIT $start_index, $videos_per_page";

// Fetch the videos (using prepared statement)
$stmt_videos = $db->prepare($query);
$stmt_videos->execute($params);
$videos = $stmt_videos->fetchAll(PDO::FETCH_ASSOC);

$domain = $_SERVER['HTTP_HOST'] ?? 'dochi.co';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fake Views | Admin Panel</title>

    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">

    <link rel="icon" type="image/png" href="https://dochi.co/assets/img/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="https://dochi.co/assets/img/favicon.svg" />
    <link rel="shortcut icon" href="https://dochi.co/assets/img/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="https://dochi.co/assets/img/apple-touch-icon.png" />
    <link rel="manifest" href="https://dochi.co/assets/img/site.webmanifest" />

    <style>
        :root {
            --bg-primary: #0A0A0A;
            --bg-secondary: #101010;
            --border-color: rgba(255, 255, 255, 0.1);
            --text-primary: #F3F4F6;
            --text-secondary: #9CA3AF;
            --accent-green: #00ff88;
            --accent-cyan: #00d4ff;
        }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-primary); color: var(--text-primary); }
        .main-container { max-width: 1600px; margin-left: auto; margin-right: auto; padding: 1.5rem; }
        .tech-bg { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; background: radial-gradient(circle at 20% 80%, rgba(0, 212, 255, 0.05) 0%, transparent 40%), radial-gradient(circle at 80% 20%, rgba(0, 255, 136, 0.05) 0%, transparent 40%), var(--bg-primary); }
        .control-bar { display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.5rem; background-color: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: 16px; margin-bottom: 1.5rem; }
        .control-bar-title { font-size: 1.25rem; font-weight: 600; display: flex; align-items: center; gap: 0.75rem; }
        .control-bar-nav a { color: var(--text-secondary); text-decoration: none; font-weight: 500; padding: 0.5rem 1rem; border-radius: 8px; transition: all 0.3s ease; }
        .control-bar-nav a:hover { background-color: rgba(255, 255, 255, 0.1); color: var(--text-primary); }
        .control-bar-nav a.active { color: var(--accent-green); }
        .dashboard-card { background-color: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: 16px; padding: 2rem; }
        .card-title { font-weight: 600; font-size: 1.25rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; }
        .sub-nav { border-bottom: 1px solid var(--border-color); margin-bottom: 1.5rem; }
        .sub-nav a { display: inline-block; padding: 0.75rem 0.25rem; margin-right: 1.5rem; margin-bottom: -1px; color: var(--text-secondary); text-decoration: none; font-weight: 600; border-bottom: 2px solid transparent; transition: all 0.3s ease; }
        .sub-nav a:hover { color: var(--text-primary); }
        .sub-nav a.active { color: var(--accent-green); border-bottom-color: var(--accent-green); }
        .form-input, .form-select { background-color: var(--bg-primary); border: 1px solid var(--border-color); color: var(--text-primary); padding: 0.5rem 0.75rem; border-radius: 8px; transition: border-color 0.3s ease; }
        .form-input:focus { outline: none; border-color: var(--accent-cyan); }
        .btn-green { background-color: var(--accent-green); color: var(--bg-primary); padding: 0.5rem 1rem; border-radius: 8px; font-weight: 600; transition: all 0.3s ease; }
        .btn-green:hover { filter: brightness(1.1); }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { padding: 0.75rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        thead th { color: var(--text-secondary); font-weight: 600; font-size: 0.875rem; text-transform: uppercase; }
        .table-link { color: var(--accent-cyan); text-decoration: none; }
        .table-link:hover { text-decoration: underline; }
        .views-input { width: 100px; background-color: var(--bg-primary); border: 1px solid var(--border-color); text-align: center; border-radius: 8px; padding: 0.3rem; }
        .views-input:focus { outline: none; border-color: var(--accent-cyan); }
        .update-btn { background: none; border: none; color: var(--accent-green); cursor: pointer; font-size: 1.25rem; transition: transform 0.2s ease, color 0.2s; }
        .update-btn:hover { transform: scale(1.2); }
        .update-btn:disabled { color: var(--text-secondary); cursor: not-allowed; }
        .update-btn .bi-arrow-repeat.animate-spin { animation: spin 1s linear infinite; }
        @keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        .pagination { display: flex; justify-content: center; align-items: center; gap: 0.5rem; margin-top: 1.5rem; }
        .pagination a, .pagination span { padding: 0.5rem 0.8rem; border-radius: 8px; color: var(--text-secondary); text-decoration: none; transition: all 0.2s ease; }
        .pagination a:hover { background-color: var(--border-color); color: var(--text-primary); }
        .pagination .active { background-color: var(--accent-green); color: var(--bg-primary); }
        .pagination .disabled { cursor: not-allowed; opacity: 0.5; }
    </style>
</head>
<body>
    <div class="tech-bg"></div>
    <div class="main-container">

        <header class="control-bar">
            <h1 class="control-bar-title"><i class="bi bi-shield-shaded text-green-400"></i>Dochi.co Panel</h1>
            <nav class="control-bar-nav">
                <a href="/admin">Dashboard</a>
                <a href="manage_videos.php">Manage Videos</a>
                <a href="cache_purge.php">CF Cache Purge</a>
                <a href="seo.php">SEO</a>
                <a href="ads.php">Ads</a>
                <a href="general.php" class="active">General</a>
                <a href="../logout.php">Logout</a>
            </nav>
        </header>

        <div class="dashboard-card">
            <h2 class="card-title"><i class="bi bi-graph-up-arrow text-cyan-400"></i>Set View Counts</h2>

            <div class="sub-nav">
                <a href="general.php">General</a>
                <a href="reset.php">Reset PIN</a>
                <a href="views.php" class="active">Fake Views</a>
            </div>
            
            <div class="flex justify-between items-center mb-4">
                <form method="GET" class="flex items-center gap-2">
                    <input type="text" name="search" value="<?= htmlspecialchars($search_query) ?>" placeholder="Search by Video ID..." class="form-input">
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($sort_order) ?>">
                    <button type="submit" class="btn-green">Search</button>
                </form>
                <div class="flex items-center gap-2">
                    <label for="sort" class="text-sm font-medium text-gray-400">Sort by:</label>
                    <select id="sort" name="sort" onchange="sortVideos()" class="form-select">
                        <option value="newest" <?= $sort_order === 'newest' ? 'selected' : '' ?>>Newest Upload</option>
                        <option value="oldest" <?= $sort_order === 'oldest' ? 'selected' : '' ?>>Oldest Upload</option>
                    </select>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr>
                            <th class="w-1/2">Video ID</th>
                            <th class="w-1/4 text-center">Current Views</th>
                            <th class="w-1/4">Set New Views</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($videos)): ?>
                            <tr><td colspan="3" class="text-center py-6 text-gray-500">No videos found for your search query.</td></tr>
                        <?php else: ?>
                            <?php foreach ($videos as $video): ?>
                            <tr>
                                <td class="font-mono">
                                    <a href="https://<?= $domain ?>/v?go=<?= htmlspecialchars($video['id']) ?>" target="_blank" class="table-link">
                                        <?= htmlspecialchars($video['id']) ?>
                                    </a>
                                </td>
                                <td class="text-center"><?= number_format($video['views']) ?></td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <input type="number" id="views-<?= htmlspecialchars($video['id']) ?>"
                                            value="<?= htmlspecialchars($video['views']) ?>" class="views-input">
                                        <button onclick="updateViews('<?= htmlspecialchars($video['id']) ?>')" class="update-btn" title="Save new view count">
                                            <i class="bi bi-check-circle-fill"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <a href="<?= $page > 1 ? '?page='.($page-1).'&sort='.$sort_order.'&search='.urlencode($search_query) : '#' ?>" class="<?= $page <= 1 ? 'disabled' : '' ?>"><i class="bi bi-arrow-left"></i></a>
                <?php
                $window = 2;
                for ($i = 1; $i <= $total_pages; $i++):
                    if ($i == 1 || $i == $total_pages || ($i >= $page - $window && $i <= $page + $window)): ?>
                        <a href="?page=<?= $i ?>&sort=<?= $sort_order ?>&search=<?= urlencode($search_query) ?>" class="<?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php elseif ($i == $page - $window - 1 || $i == $page + $window + 1): ?>
                        <span class="disabled">...</span>
                    <?php endif;
                endfor;
                ?>
                <a href="<?= $page < $total_pages ? '?page='.($page+1).'&sort='.$sort_order.'&search='.urlencode($search_query) : '#' ?>" class="<?= $page >= $total_pages ? 'disabled' : '' ?>"><i class="bi bi-arrow-right"></i></a>
            </div>
            <?php endif; ?>

        </div>
    </div>

    <script>
        function sortVideos() {
            const sortOrder = document.getElementById('sort').value;
            const urlParams = new URLSearchParams(window.location.search);
            const searchQuery = urlParams.get('search') || '';
            window.location.href = `?sort=${sortOrder}&search=${searchQuery}`;
        }

        function updateViews(videoId) {
            const newViews = document.getElementById('views-' + videoId).value;
            const button = event.currentTarget;
            const icon = button.querySelector('i');
            
            icon.classList.remove('bi-check-circle-fill', 'bi-exclamation-triangle-fill');
            icon.classList.add('bi-arrow-repeat', 'animate-spin');
            button.disabled = true;

            const formData = new FormData();
            formData.append('update_views', 'true');
            formData.append('video_id', videoId);
            formData.append('new_views', newViews);

            fetch('views.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                button.disabled = false;
                icon.classList.remove('bi-arrow-repeat', 'animate-spin');
                if(data.success) {
                    const viewsCell = button.closest('tr').children[1];
                    viewsCell.textContent = parseInt(newViews).toLocaleString();
                    icon.classList.add('bi-check-circle-fill');
                } else {
                    alert('Error: ' + data.message);
                    icon.classList.add('bi-exclamation-triangle-fill');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An unexpected error occurred.');
                button.disabled = false;
                icon.classList.remove('bi-arrow-repeat', 'animate-spin');
                icon.classList.add('bi-exclamation-triangle-fill');
            });
        }
    </script>
</body>
</html>