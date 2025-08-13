<?php
// Pastikan sesi dimulai untuk mengakses $_SESSION
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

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

// ======================= KODE YANG DIPERBAIKI =======================
// Query mengambil data video dan pemiliknya.
// Kondisi "AND vo.is_owner = 1" telah DIHAPUS untuk memastikan query tidak gagal.
$stmt = $db->prepare(
    "SELECT
        v.id, v.filename, v.title, v.description, v.views, v.poster, v.privacy,
        vo.user_id as owner_id
    FROM videos v
    LEFT JOIN video_ownership vo ON v.id = vo.video_id
    WHERE v.id = :id
    LIMIT 1"
);
// ===================== AKHIR KODE YANG DIPERBAIKI ===================

$stmt->execute([':id' => $videoId]);
$videoData = $stmt->fetch(PDO::FETCH_ASSOC);

// Jika video dengan ID yang diminta tidak ditemukan di database
if (!$videoData) {
    error_log("Video dengan ID '{$videoId}' tidak ditemukan. Mengarahkan ke halaman 404.");
    header('Location: /page/404.php');
    exit;
}

// Dapatkan ID pengguna yang sedang login, jika ada.
$current_user_id = $_SESSION['user_id'] ?? null;

// Terapkan aturan berdasarkan status privasi video
switch ($videoData['privacy']) {
    case 'private':
        // Jika video bersifat 'private', hanya pemilik yang boleh melihat.
        // Pengecekan ini sekarang aman karena query di atas sudah tidak gagal.
        if ($current_user_id === null || $current_user_id != $videoData['owner_id']) {
            // Catat upaya akses tidak sah dan arahkan ke 404.
            error_log("Akses DITOLAK (private): User '{$current_user_id}' mencoba mengakses video '{$videoId}' milik '{$videoData['owner_id']}'.");
            header('Location: /page/404.php');
            exit;
        }
        break;

    case 'unlisted':
        // Tidak ada pembatasan untuk akses langsung.
        break;

    case 'public':
    default:
        // Tidak ada pembatasan, semua orang boleh melihat.
        break;
}

// --- Mulai dari sini, sisa skrip hanya akan berjalan jika akses DIIZINKAN ---
// Cek Cache Metadata Video
$cacheKey = "video_metadata_$videoId";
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

// Hanya increment view jika video dapat diakses
$viewCountKey = "view_count_$videoId";
$redis->incr($viewCountKey);

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$currentURL = htmlspecialchars($protocol . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], ENT_QUOTES, 'UTF-8');

// Set data video sebagai variabel global untuk digunakan di video.php
$GLOBALS['videoData'] = $videoData;
?>