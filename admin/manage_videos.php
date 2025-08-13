<?php
session_start();

// **Keamanan Session**
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: https://dochi.co/');
    exit;
}

// **Session Timeout**
if (!isset($_SESSION['last_activity'])) {
    $_SESSION['last_activity'] = time();
} elseif (time() - $_SESSION['last_activity'] > 1800) { // 30 menit timeout
    session_unset();
    session_destroy();
    header("Location: /login.php");
    exit;
}
$_SESSION['last_activity'] = time();

// **Regenerasi session ID untuk mencegah session hijacking**
if (!isset($_SESSION['regenerated'])) {
    session_regenerate_id(true);
    $_SESSION['regenerated'] = true;
}

// **Cegah indeksasi oleh mesin pencari**
header("X-Robots-Tag: noindex, nofollow", true);

// **Tambahkan header keamanan**
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer-when-downgrade');

include '../config/config.php';

//Konfigurasi Cloudflare
$zoneId = "4048263a6c0e6822d287ce285ab4a808";
$apiKey = "b249638b06aaf48592dae0e55b071ecce6098";
$email = "nadiarismanda79Gmail.com"; // Perhatikan kemungkinan typo di sini

// Tangkap parameter filter tanggal (logika tidak diubah)
$date_filter = isset($_GET['date_filter']) ? htmlspecialchars($_GET['date_filter']) : 'all';
$start_date = isset($_GET['start_date']) ? htmlspecialchars($_GET['start_date']) : null;
$end_date = isset($_GET['end_date']) ? htmlspecialchars($_GET['end_date']) : null;
// ... (logika switch case untuk tanggal tidak diubah) ...

// Konstanta
$uploads_dir = realpath('../uploads/');

// Token CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['csrf_token'])) {
    if (!isset($_SESSION['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF token invalid.");
    }
}
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Logika Delete Video (tidak diubah)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filename'])) {
    // ... (seluruh blok logika penghapusan video tetap sama) ...
    // Validasi dan sanitasi filename
    $filename = isset($_POST['filename']) ? trim($_POST['filename']) : null;

    if (!empty($filename)) {
        try {
            // Ambil data file video dari database
            $stmt = $db->prepare("SELECT id, filename, poster FROM videos WHERE filename = :filename");
            $stmt->bindParam(':filename', $filename, PDO::PARAM_STR);
            $stmt->execute();
            $video = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($video) {
                $file_path = $uploads_dir . DIRECTORY_SEPARATOR . $video['filename'];
                $videoId = $video['id'];
                $videoUrl = 'https://dochi.co/v?go=' . $videoId;
                $videoFileUrl = 'https://dochi.co/uploads/' . $video['filename'];
                $posterFilename = $video['poster'];

                $db->beginTransaction();

                $stmt = $db->prepare("DELETE FROM videos WHERE filename = :filename");
                $stmt->bindParam(':filename', $filename, PDO::PARAM_STR);
                $stmt->execute();

                if ($stmt->rowCount() > 0) {
                    if (is_file($file_path) && strpos(realpath($file_path), $uploads_dir) === 0) {
                        unlink($file_path);
                    }
                    if ($posterFilename) {
                        $poster_path = $uploads_dir . DIRECTORY_SEPARATOR . $posterFilename;
                        if (is_file($poster_path) && strpos(realpath($poster_path), $uploads_dir) === 0) {
                           unlink($poster_path);
                        }
                    }

                    // Hapus Cache Redis
                    $redis = new Redis();
                    try {
                        $redis->connect('127.0.0.1', 6379);
                        $redis->auth('##2jandamuda!!@@');
                        $redis->del("video_metadata_" . $video['id']);
                        $redis->del("file_exists_" . $video['id']);
                    } catch (Exception $e) {
                        error_log("Redis error: " . $e->getMessage());
                    } finally {
                        $redis->close();
                    }

                    // Purge Cache Cloudflare
                    purgeCloudflareCache($zoneId, $apiKey, $email, [$videoUrl, $videoFileUrl]);

                } else {
                    throw new Exception("Video tidak ditemukan atau telah dihapus.");
                }

                $db->commit();
                header("Location: " . htmlspecialchars($_SERVER['PHP_SELF']));
                exit();
            } else {
                die("Video tidak ditemukan.");
            }
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Error deleting video: " . $e->getMessage());
            die("Terjadi kesalahan saat menghapus video.");
        }
    } else {
        die("Filename tidak valid.");
    }
}


// ==================================================================
// == BAGIAN YANG DIMODIFIKASI UNTUK MENAMPILKAN USERNAME          ==
// ==================================================================

// Fungsi untuk mendapatkan data video dengan pagination dan sorting
// Ganti fungsi get_videos dengan versi yang sudah diperbaiki

function get_videos($db, $search_query = "", $sort_order = "newest", $page = 1, $limit = 20) {
    $page = is_numeric($page) && $page > 0 ? (int)$page : 1;
    $limit = is_numeric($limit) && $limit > 0 ? (int)$limit : 20;
    $start = ($page - 1) * $limit;

    // Query SQL dengan JOIN yang benar ke tabel 'users'
    // Perbaikan: Gunakan user_id untuk JOIN, bukan user_token
    $query = "
        SELECT 
            v.*, 
            u.username 
        FROM videos v
        LEFT JOIN users u ON u.id = v.user_id
    ";
    
    $params = [];

    // Pencarian (sekarang juga mencari berdasarkan username)
    if (!empty($search_query)) {
        $search_term = '%' . $search_query . '%';
        $query .= " WHERE v.id LIKE :search_query OR v.filename LIKE :search_query2 OR u.username LIKE :search_query3";
        $params[':search_query'] = $search_term;
        $params[':search_query2'] = $search_term;
        $params[':search_query3'] = $search_term;
    }

    // Sorting
    if ($sort_order === 'newest') {
        $query .= " ORDER BY v.upload_date DESC";
    } elseif ($sort_order === 'oldest') {
        $query .= " ORDER BY v.upload_date ASC";
    } elseif ($sort_order === 'most_views') {
        $query .= " ORDER BY v.views DESC";
    } elseif ($sort_order === 'least_views') {
        $query .= " ORDER BY v.views ASC";
    }

    // Pagination
    $query .= " LIMIT :start, :limit";
    $params[':start'] = $start;
    $params[':limit'] = $limit;

    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        if ($key === ':start' || $key === ':limit') {
            $stmt->bindValue($key, $value, PDO::PARAM_INT);
        } else {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
    }
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fungsi untuk mendapatkan jumlah total video

// Ganti fungsi get_total_videos dengan versi yang sudah diperbaiki
function get_total_videos($db, $search_query = "") {
    $query = "
        SELECT COUNT(v.id) 
        FROM videos v
        LEFT JOIN users u ON u.id = v.user_id
    ";
    $params = [];

    if (!empty($search_query)) {
        $search_term = '%' . $search_query . '%';
        $query .= " WHERE v.id LIKE :search_query OR v.filename LIKE :search_query2 OR u.username LIKE :search_query3";
        $params[':search_query'] = $search_term;
        $params[':search_query2'] = $search_term;
        $params[':search_query3'] = $search_term;
    }

    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->execute();

    return $stmt->fetchColumn();
}

// ==================================================================
// == AKHIR DARI BAGIAN YANG DIMODIFIKASI                           ==
// ==================================================================


function purgeCloudflareCache($zoneId, $apiKey, $email, $urls) {
    // ... (fungsi purge cache tidak diubah) ...
    $apiEndpoint = "https://api.cloudflare.com/client/v4/zones/$zoneId/purge_cache";
    $data = json_encode(['files' => $urls]);

    $ch = curl_init($apiEndpoint);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "X-Auth-Email: $email",
        "X-Auth-Key: $apiKey",
        "Content-Type: application/json"
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = json_decode($response, true);
    return ($httpCode === 200 && isset($result['success']) && $result['success']);
}

// Logika pencarian, paginasi, dan sorting
$search_query = isset($_GET['search']) ? trim($_GET['search']) : "";
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$videos_per_page = isset($_GET['rows_per_page']) ? (int)$_GET['rows_per_page'] : 20;
$sort_order = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

$total_videos = get_total_videos($db, $search_query);
$total_pages = ceil($total_videos / $videos_per_page);
$videos = get_videos($db, $search_query, $sort_order, $page, $videos_per_page);

$domain = $_SERVER['HTTP_HOST'];
// Loop untuk memproses data video sebelum ditampilkan
foreach ($videos as &$video) {
    $video['upload_date'] = strtotime($video['upload_date']);
    $video['url'] = 'https://' . $domain . '/v?go=' . $video['id'];

    // --- LOGIKA BARU YANG LEBIH BERSIH UNTUK MENENTUKAN UPLOADER ---
    if (!empty($video['username'])) {
        // Jika kolom username ada isinya (hasil dari JOIN berhasil), tampilkan username.
        $safe_username = htmlspecialchars($video['username']);
        $video['uploader_type'] = '<span class="text-green-400 font-semibold"><i class="bi bi-person-check-fill mr-1"></i>' . $safe_username . '</span>';
    } else {
        // Jika username kosong (JOIN gagal atau uploader adalah guest), tampilkan Guest.
        $video['uploader_type'] = '<span class="text-gray-400 font-medium"><i class="bi bi-person-slash mr-1"></i>Guest</span>';
    }
}
unset($video);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Videos | Admin Panel</title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
            --bg-card: rgba(20, 20, 20, 0.7);
            --border-color: rgba(255, 255, 255, 0.1);
            --text-primary: #F3F4F6;
            --text-secondary: #9CA3AF;
            --accent-green: #00ff88;
            --accent-cyan: #00d4ff;
            --accent-red: #ff4d4d;
        }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: var(--border-color); border-radius: 3px; }

        body { font-family: 'Inter', sans-serif; background-color: var(--bg-primary); color: var(--text-primary); }
        .main-container { max-width: 1600px; margin-left: auto; margin-right: auto; padding: 1.5rem; }
        .tech-bg { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; background: radial-gradient(circle at 20% 80%, rgba(0, 212, 255, 0.05) 0%, transparent 40%), radial-gradient(circle at 80% 20%, rgba(0, 255, 136, 0.05) 0%, transparent 40%), var(--bg-primary); }

        /* === Control Bar (Header/Nav) === */
        .control-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1.5rem;
            background-color: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            margin-bottom: 1.5rem;
        }
        .control-bar-title { font-size: 1.25rem; font-weight: 600; display: flex; align-items: center; gap: 0.75rem; }
        .control-bar-nav a { color: var(--text-secondary); text-decoration: none; font-weight: 500; padding: 0.5rem 1rem; border-radius: 8px; transition: all 0.3s ease; }
        .control-bar-nav a:hover { background-color: rgba(255, 255, 255, 0.1); color: var(--text-primary); }
        .control-bar-nav a.active { color: var(--accent-green); }

        /* === Dashboard Card (untuk Konten) === */
        .dashboard-card { background-color: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: 16px; padding: 1.5rem; margin-bottom: 1.5rem; }
        .card-title { font-weight: 600; font-size: 1.1rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; }
        
        /* === Filter & Action Controls === */
        .filter-controls { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; }
        .filter-group { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; }
        
        /* === Styling untuk Form Elements (Input, Select, Button) === */
        .form-input, .form-select {
            background-color: var(--bg-primary);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            padding: 0.5rem 0.75rem;
            border-radius: 8px;
            transition: border-color 0.3s ease;
        }
        .form-input:focus, .form-select:focus {
            outline: none;
            border-color: var(--accent-cyan);
        }
        .search-input {
            padding-right: 2.5rem; /* Space for search button */
        }
        .btn {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .btn-green { background-color: var(--accent-green); color: var(--bg-primary); }
        .btn-green:hover { filter: brightness(1.1); }
        .btn-cyan { background-color: var(--accent-cyan); color: var(--bg-primary); }
        .btn-cyan:hover { filter: brightness(1.1); }
        .btn-red { background-color: var(--accent-red); color: var(--text-primary); }
        .btn-red:hover { filter: brightness(1.2); }

        /* === Table Styling === */
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        thead th { color: var(--text-secondary); font-weight: 600; font-size: 0.875rem; text-transform: uppercase; }
        tbody tr { transition: background-color 0.2s ease; }
        tbody tr:hover { background-color: var(--bg-secondary); }
        .filename-cell { max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .table-link { color: var(--accent-cyan); text-decoration: none; }
        .table-link:hover { text-decoration: underline; }

        /* === Pagination === */
        .pagination { display: flex; justify-content: center; align-items: center; gap: 0.5rem; margin-top: 1.5rem; }
        .pagination a, .pagination span {
            padding: 0.5rem 0.8rem;
            border-radius: 8px;
            color: var(--text-secondary);
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .pagination a:hover { background-color: var(--border-color); color: var(--text-primary); }
        .pagination .active { background-color: var(--accent-green); color: var(--bg-primary); }
        .pagination .disabled { cursor: not-allowed; opacity: 0.5; }

        @media (max-width: 768px) {
            .control-bar { flex-direction: column; align-items: flex-start; gap: 1rem; }
            .control-bar-nav { display: flex; flex-wrap: wrap; gap: 0.5rem; }
            .control-bar-nav a { padding: 0.4rem 0.8rem; }
        }
    </style>
</head>
<body>
    <div class="tech-bg"></div>
    <div class="main-container">
        
        <header class="control-bar">
            <h1 class="control-bar-title"><i class="fas fa-skull text-green-400"></i>Dochi.co Panel</h1>
            <nav class="control-bar-nav">
                <a href="/admin">Dashboard</a>
                <a href="manage_videos.php" class="active">Manage Videos</a>
                <a href="cache_purge.php">CF Cache Purge</a>
                <a href="seo.php">SEO</a>
                <a href="ads.php">Ads</a>
                <a href="general.php">General</a>
                <a href="../logout.php">
                    <i class="fa-solid fa-right-from-bracket text-red-500"></i> Logout
                </a>
            </nav>
        </header>

        <div class="dashboard-card">
            <h2 class="card-title"><i class="bi bi-camera-reels-fill text-cyan-400"></i> Video Management</h2>
            
            <div class="filter-controls mb-6">
                <div class="filter-group">
                    <form method="GET" class="flex items-center gap-2">
                        <div class="relative">
                            <input type="text" name="search" value="<?= htmlspecialchars($search_query) ?>" placeholder="Search ID or Filename..." class="form-input search-input">
                        </div>
                        <button type="submit" class="btn btn-green">Search</button>
                    </form>
                </div>
                <div class="filter-group">
                    <label for="sort" class="text-sm font-medium text-gray-400">Sort By:</label>
                    <select id="sort" name="sort" onchange="applySort()" class="form-select">
                        <option value="newest" <?= $sort_order === 'newest' ? 'selected' : '' ?>>Newest</option>
                        <option value="oldest" <?= $sort_order === 'oldest' ? 'selected' : '' ?>>Oldest</option>
                        <option value="most_views" <?= $sort_order === 'most_views' ? 'selected' : '' ?>>Most Views</option>
                        <option value="least_views" <?= $sort_order === 'least_views' ? 'selected' : '' ?>>Least Views</option>
                    </select>
                    
                    <label for="rows_per_page" class="text-sm font-medium text-gray-400">Show:</label>
                    <select id="rows_per_page" name="rows_per_page" onchange="applyRowsPerPage()" class="form-select">
                        <option value="10" <?= $videos_per_page == 10 ? 'selected' : '' ?>>10</option>
                        <option value="20" <?= $videos_per_page == 20 ? 'selected' : '' ?>>20</option>
                        <option value="50" <?= $videos_per_page == 50 ? 'selected' : '' ?>>50</option>
                    </select>

                    <button id="copyAllLinks" class="btn btn-cyan"><i class="bi bi-clipboard-check"></i> Copy All Links</button>
                </div>
            </div>

            <div class="table-container">
                <table class="w-full text-sm">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Filename</th>
                            <th>Upload Time</th>
                            <th>Views</th>
                            <th>IP Address</th>
                            <th>Uploader</th> 
                            <th>URL</th>
                            <th>Location</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($videos)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-8 text-gray-500">No videos found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($videos as $video): ?>
                            <tr>
                                <td class="font-mono"><?= htmlspecialchars($video['id']) ?></td>
                                <td class="filename-cell" title="<?= htmlspecialchars($video['filename']) ?>">
                                    <?= htmlspecialchars($video['filename']) ?>
                                </td>
                                <td><?= date('Y-m-d H:i:s', $video['upload_date']) ?></td>
                                <td><?= number_format($video['views']) ?></td>
                                <td class="font-mono"><?= htmlspecialchars($video['ip_address'] ?? 'N/A') ?></td>
                                <td><?= $video['uploader_type'] ?></td> <td>
                                    <a href="<?= htmlspecialchars($video['url']) ?>" target="_blank" class="table-link">View Video</a>
                                </td>

                                <td>
                                    <?php if (isset($video['latitude']) && isset($video['longitude']) && $video['latitude'] !== null && $video['longitude'] !== null): ?>
                                        <?php 
                                            $latitude = htmlspecialchars($video['latitude']); 
                                            $longitude = htmlspecialchars($video['longitude']); 
                                            // Link Google Maps yang benar
                                            $googleMapsLink = "https://www.google.com/maps?q={$latitude},{$longitude}"; 
                                        ?>
                                        <a href="<?= htmlspecialchars($googleMapsLink) ?>" target="_blank" class="table-link">View Map</a>
                                    <?php else: ?>
                                        <span class="text-gray-500">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" onsubmit="return confirm('Are you sure you want to permanently delete this video and its files? This action cannot be undone.')">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="filename" value="<?= htmlspecialchars($video['filename']) ?>">
                                        <button type="submit" class="btn btn-red text-xs"><i class="bi bi-trash3-fill"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <a href="<?= $page > 1 ? '?page='.($page-1).'&search='.urlencode($search_query).'&sort='.$sort_order.'&rows_per_page='.$videos_per_page : '#' ?>"
                   class="<?= $page <= 1 ? 'disabled' : '' ?>">
                   <i class="bi bi-arrow-left"></i>
                </a>

                <?php
                $window = 2;
                for ($i = 1; $i <= $total_pages; $i++):
                    if ($i == 1 || $i == $total_pages || ($i >= $page - $window && $i <= $page + $window)): ?>
                        <a href="?page=<?= $i ?>&search=<?= urlencode($search_query) ?>&sort=<?= $sort_order ?>&rows_per_page=<?= $videos_per_page ?>"
                           class="<?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php elseif ($i == $page - $window - 1 || $i == $page + $window + 1): ?>
                        <span class="disabled">...</span>
                    <?php endif;
                endfor; ?>

                <a href="<?= $page < $total_pages ? '?page='.($page+1).'&search='.urlencode($search_query).'&sort='.$sort_order.'&rows_per_page='.$videos_per_page : '#' ?>"
                   class="<?= $page >= $total_pages ? 'disabled' : '' ?>">
                   <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <?php endif; ?>

        </div> </div> <script>
    function applySort() {
        const sort = document.getElementById('sort').value;
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set('sort', sort);
        urlParams.set('page', 1);
        window.location.search = urlParams.toString();
    }

    function applyRowsPerPage() {
        const rows = document.getElementById('rows_per_page').value;
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set('rows_per_page', rows);
        urlParams.set('page', 1);
        window.location.search = urlParams.toString();
    }
    
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('copyAllLinks').addEventListener('click', function() {
            const urlLinks = document.querySelectorAll('table tbody tr td:nth-child(6) a');
            if (urlLinks.length === 0) {
                alert('No links to copy.');
                return;
            }
            const urls = Array.from(urlLinks).map(link => link.href);
            const urlsText = urls.join('\n');
            navigator.clipboard.writeText(urlsText).then(function() {
                alert(urls.length + ' URLs have been copied to clipboard!');
            }).catch(function(error) {
                console.error('Failed to copy URLs: ', error);
                alert('Failed to copy URLs.');
            });
        });
    });
    </script>
</body>
</html>