<?php

// Tambahkan header keamanan
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
header("Content-Security-Policy: frame-ancestors 'self';");
header_remove('X-Powered-By');
header_remove('Server');

// Redirect jika parameter 'go' tidak ada
if (!isset($_GET['go'])) {
    header('Location: index.php');
    exit;
}

// Ambil dan validasi videoId
$videoId = $_GET['go'] ?? '';
if (!preg_match('/^[a-zA-Z0-9_-]+$/', $videoId)) {
    header('Location: page-not-found.php');
    exit;
}

$videoId = htmlspecialchars($videoId, ENT_QUOTES, 'UTF-8');

// Koneksi Redis persisten
$redis = new Redis();
try {
    $redis->pconnect('127.0.0.1', 6379);
    $redis->auth('6f54ad4088b16db5');
} catch (Exception $e) {
    error_log("Redis error: " . $e->getMessage());
    header('HTTP/1.1 503 Service Unavailable');
    exit('Service Unavailable');
}

// Cek Cache Metadata Video
$cacheKey = "video_metadata_$videoId";
$videoData = $redis->get($cacheKey);

if (!$videoData) {
    // Ambil metadata video dari database termasuk title dan description
    $stmt = $db->prepare("SELECT filename, title, description FROM videos WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $videoId]);
    $videoData = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$videoData) {
        header('Location: page-not-found.php');
        exit;
    }

    // Simpan metadata ke Redis
    $redis->setex($cacheKey, 86400, json_encode($videoData)); // Cache 24 jam
    error_log("Data dari DB: " . json_encode($videoData));
} else {
    $videoData = json_decode($videoData, true);
    error_log("Data dari Redis: " . json_encode($videoData));
}

// Ambil path video, title, dan description
$videoPath = './uploads/' . $videoData['filename'];
$title = $videoData['title'] ?? '';
$description = $videoData['description'] ?? '';

// Debugging untuk memastikan nilai variabel
error_log("Title: $title");
error_log("Description: $description");

// Update Views di Redis
$viewsCacheKey = "video_views_$videoId";
$redis->incr($viewsCacheKey);

// Validasi Keberadaan File
$fileExistsKey = "file_exists_$videoId";
$fileExists = $redis->get($fileExistsKey);

if ($fileExists === false) {
    $fileExists = file_exists($videoPath) ? 1 : 0;
    $redis->setex($fileExistsKey, 86400, $fileExists);
}

if (!$fileExists) {
    header('Location: page-not-found.php');
    exit;
}

// Generate URL saat ini
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$currentURL = htmlspecialchars($protocol . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], ENT_QUOTES, 'UTF-8');

?>
