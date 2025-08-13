<?php

// Tambahkan header keamanan
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');


// Redirect jika parameter 'go' tidak ada
if (!isset($_GET['go'])) {
    header('Location: index.php');
    exit;
}

// Ambil ID video dari parameter URL dan validasi
$videoId = $_GET['go'] ?? '';
if (!preg_match('/^[a-zA-Z0-9_-]+$/', $videoId)) {
    header('Location: page-not-found.php');
    exit;
}

// Inisialisasi Redis
$redis = new Redis();
try {
    $redis->connect('127.0.0.1', 6379);
    $redis->auth('6f54ad4088b16db5');
} catch (Exception $e) {
    error_log("[" . date('Y-m-d H:i:s') . "] Redis error: " . $e->getMessage() . " - Request: " . $_SERVER['REQUEST_URI']);
    header('Location: error.php');
    exit;
}

$videoPath = '';
$views = 0;

try {
    /**
     * ✅ 1. Cek Cache Redis untuk Metadata Video
     */
    $cacheKey = "video_metadata_$videoId";
    $videoData = $redis->get($cacheKey);

    if (!$videoData) {
        // Jika cache tidak ada, ambil dari database
        $stmt = $db->prepare("SELECT filename FROM videos WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $videoId]);
        $videoData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$videoData) {
            header('Location: page-not-found.php');
            exit;
        }

        // Simpan metadata ke Redis
        $redis->setex($cacheKey, 3600, json_encode($videoData)); // TTL: 1 jam
    } else {
        $videoData = json_decode($videoData, true);
    }

    $videoPath = './uploads/' . $videoData['filename'];

    /**
     * ✅ 2. Update Views dan Cek Cache Redis
     */
    $viewsCacheKey = "video_views_$videoId";
    $views = $redis->get($viewsCacheKey);

    if (!$views) {
        // Jika cache views tidak ada, ambil dari database
        $stmt = $db->prepare("SELECT views FROM views WHERE video_id = :video_id");
        $stmt->execute([':video_id' => $videoId]);
        $views = $stmt->fetchColumn() ?? 0;

        // Simpan views ke Redis
        $redis->setex($viewsCacheKey, 3600, $views); // TTL: 1 jam
    }

    // Update views di database
    $stmt = $db->prepare(
        "INSERT INTO views (video_id, views) 
         VALUES (:video_id, 1) 
         ON DUPLICATE KEY UPDATE views = views + 1"
    );
    $stmt->execute([':video_id' => $videoId]);

    // Increment views di Redis
    $redis->incr($viewsCacheKey);

    /**
     * ✅ 3. Periksa Keberadaan File Video dengan Cache Redis
     */
    $fileExistsKey = "file_exists_$videoId";
    $fileExists = $redis->get($fileExistsKey);

    if ($fileExists === false) {
        $fileExists = file_exists($videoPath) ? 1 : 0;
        $redis->setex($fileExistsKey, 3600, $fileExists); // TTL: 1 jam
    }

    if (!$fileExists) {
        header('Location: page-not-found.php');
        exit;
    }

} catch (PDOException $e) {
    error_log("[" . date('Y-m-d H:i:s') . "] Database error: " . $e->getMessage() . " - Request: " . $_SERVER['REQUEST_URI']);
    header('Location: error.php');
    exit;
} catch (Exception $e) {
    error_log("[" . date('Y-m-d H:i:s') . "] Redis error: " . $e->getMessage() . " - Request: " . $_SERVER['REQUEST_URI']);
    header('Location: error.php');
    exit;
}

/**
 * ✅ 4. Generate URL saat ini
 */
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$currentURL = htmlspecialchars($protocol . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], ENT_QUOTES, 'UTF-8');

?>
