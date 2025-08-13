<?php
// Tambahkan header keamanan
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
header("Content-Security-Policy: frame-ancestors 'self';");
header_remove('X-Powered-By');
header_remove('Server');

require_once './config/config.php';

// Redirect jika parameter 'go' tidak ada
if (!isset($_GET['go'])) {
    header('Location: index.php');
    exit;
}

// Ambil dan validasi videoId asli yang diminta
$originalVideoId = $_GET['go'] ?? '';
// Validasi yang sedikit lebih longgar di awal karena ID mungkin memang tidak valid
if (empty($originalVideoId)) {
    header('Location: /page/404.php');
    exit;
}
$videoId = htmlspecialchars($originalVideoId, ENT_QUOTES, 'UTF-8');

// Koneksi Redis persisten
$redis = new Redis();
try {
    $redis->pconnect('127.0.0.1', 6379);
    $redis->auth('##2jandamuda!!@@');
} catch (Exception $e) {
    error_log("Redis error: " . $e->getMessage());
    header('HTTP/1.1 503 Service Unavailable');
    exit('Service Unavailable');
}

/**
 * Fungsi untuk mencari video pengganti yang SUDAH TERSIMPAN di Redis.
 * Key-nya adalah ID video yang tidak valid.
 * @param Redis $redis
 * @param string $invalidVideoId
 * @return string|null
 */
function findSavedReplacement(Redis $redis, string $invalidVideoId): ?string
{
    $replacementKey = "replacement_video:$invalidVideoId";
    $replacementVideoId = $redis->get($replacementKey);

    // Pastikan ID pengganti yang didapat dari redis valid
    if ($replacementVideoId && preg_match('/^[a-zA-Z0-9_-]+$/', $replacementVideoId)) {
        return htmlspecialchars($replacementVideoId, ENT_QUOTES, 'UTF-8');
    }

    return null;
}

// **Validasi Keberadaan Video di Database**
$stmt = $db->prepare("SELECT id, filename, title, description, views, poster FROM videos WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $videoId]);
$videoData = $stmt->fetch(PDO::FETCH_ASSOC);

// #################### AWAL BLOK LOGIKA BARU ####################
// Jika video dengan ID yang diminta tidak ditemukan di database
if (!$videoData) {
    error_log("Video dengan ID '{$videoId}' tidak ditemukan. Memulai proses pencarian pengganti.");

    // 1. Cek apakah kita sudah pernah mencarikan pengganti untuk ID salah ini sebelumnya.
    $savedReplacementId = findSavedReplacement($redis, $videoId);
    if ($savedReplacementId) {
        error_log("Pengganti yang tersimpan ditemukan untuk ID '{$videoId}'. Redirect ke '{$savedReplacementId}'.");
        header("Location: video.php?go=$savedReplacementId");
        exit;
    }

    // 2. Jika belum ada pengganti yang tersimpan, cari pengganti baru secara acak.
    error_log("Tidak ada pengganti tersimpan. Mencari pengganti acak baru...");
    $newReplacementId = null;

    // Coba dari Redis Set 'all_video_ids' terlebih dahulu
    $randomIdFromRedis = $redis->srandmember('all_video_ids');
    if ($randomIdFromRedis) {
        $newReplacementId = $randomIdFromRedis;
        error_log("Menemukan ID pengganti acak dari Redis: {$newReplacementId}");
    } else {
        // Jika Redis gagal, coba dari database
        error_log("ID acak tidak ditemukan di Redis. Mengambil dari database.");
        $stmt_random = $db->query("SELECT id FROM videos ORDER BY RAND() LIMIT 1");
        $random_row = $stmt_random->fetch(PDO::FETCH_ASSOC);
        
        if ($random_row && isset($random_row['id'])) {
            $newReplacementId = $random_row['id'];
            error_log("Menemukan ID pengganti acak dari DB: {$newReplacementId}");
        }
    }

    // 3. Jika berhasil menemukan pengganti baru
    if ($newReplacementId) {
        // Simpan pilihan ini di Redis agar konsisten di masa depan.
        // Key: ID yang salah, Value: ID pengganti yang benar.
        // TTL 7 hari (604800 detik), agar tidak menumpuk selamanya.
        $redis->setex("replacement_video:$videoId", 604800, $newReplacementId);
        error_log("Menyimpan pilihan pengganti: '{$videoId}' -> '{$newReplacementId}' di Redis selama 7 hari.");

        // Lakukan redirect ke URL video pengganti yang benar.
        header("Location: video.php?go=$newReplacementId");
        exit;
    } else {
        // 4. Jika benar-benar tidak ada video sama sekali di sistem (DB & Redis kosong).
        error_log("FATAL: Tidak ada video sama sekali di sistem untuk dijadikan pengganti.");
        header('Location: /page/404.php');
        exit;
    }
}
// #################### AKHIR BLOK LOGIKA BARU ###################

// --- Mulai dari sini, sisa skrip hanya akan berjalan jika videoData DITEMUKAN pada percobaan pertama ---
// Cek Cache Metadata Video
$cacheKey = "video_metadata_$videoId";
// ... sisa kode tidak perlu diubah ...
$cachedVideoData = $redis->get($cacheKey);

// Flag untuk validasi data
$validData = false;

if ($cachedVideoData) {
    $cachedVideoData = json_decode($cachedVideoData, true);
    if (is_array($cachedVideoData) && isset($cachedVideoData['id'], $cachedVideoData['filename'])) {
        $validData = true;
    } else {
        error_log("Data Redis korup untuk ID: $videoId");
        $cachedVideoData = null;
    }
}

if ($validData) {
    $videoData = $cachedVideoData;
}

$requiredKeys = ['id', 'filename', 'title', 'description', 'poster', 'views'];
foreach ($requiredKeys as $key) {
    if (!isset($videoData[$key])) {
        $videoData[$key] = ''; // Set default value
    }
}

$videoPath = './uploads/' . $videoData['filename'];
if (empty($videoData['filename']) || !preg_match('/^[a-zA-Z0-9_\-\.]+$/', $videoData['filename'])) {
    error_log("Nama file tidak valid untuk ID '{$videoId}': " . $videoData['filename']);
    header('Location: /page/404.php');
    exit;
}

$fileExistsKey = "file_exists_$videoId";
$fileExists = $redis->get($fileExistsKey);
if ($fileExists === false) {
    $fileExists = file_exists($videoPath) ? 1 : 0;
    $redis->setex($fileExistsKey, 86400, $fileExists);
}

if (!$fileExists) {
    error_log("File tidak ditemukan untuk ID '{$videoId}': $videoPath");
    header('Location: /page/404.php');
    exit;
}

$viewCountKey = "view_count_$videoId";
$redis->incr($viewCountKey);

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$currentURL = htmlspecialchars($protocol . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], ENT_QUOTES, 'UTF-8');

$GLOBALS['videoData'] = $videoData;
?>