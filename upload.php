<?php
/**
 * upload.php - Skrip untuk menangani unggahan video di lingkungan produksi.
 *
 * VERSI REVISI: Termasuk manajemen User Token yang canggih untuk pelacakan.
 * Fokus pada keamanan, stabilitas, dan penanganan error yang senyap.
 */

session_start();

// ====== KONFIGURASI DAN INISIALISASI =========================================

// Set header untuk JSON response.
header('Content-Type: application/json');

// KRUSIAL UNTUK PRODUKSI: Jangan pernah tampilkan error ke pengguna.
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Muat konfigurasi database dan aplikasi.
// Pastikan path ini sesuai dengan struktur server Anda.
require __DIR__ . '/config/config.php';


// ====== FUNGSI BANTU (HELPER FUNCTIONS) =====================================

/**
 * Menghasilkan ID pendek yang aman secara kriptografis dan URL-friendly.
 */
function generateSafeShortId($byteLength = 8) {
    $randomBytes = random_bytes($byteLength);
    $urlSafeString = strtr(base64_encode($randomBytes), '+/', '-_');
    return rtrim($urlSafeString, '=');
}

/**
 * Menghasilkan poster video menggunakan ffmpeg dengan aman.
 */
function generateVideoPoster($videoPath, $outputPath) {
    try {
        $videoPathEscaped = escapeshellarg($videoPath);
        $outputPathEscaped = escapeshellarg($outputPath);
        $resolution = 720;
        
        $cmd = "ffmpeg -ss 10 -i {$videoPathEscaped} -vframes 1 -vf scale={$resolution}:-1 -quality 100 -f webp {$outputPathEscaped}";

        exec($cmd, $output, $resultCode);

        if ($resultCode === 0) {
            return true;
        }
        
        error_log("FFmpeg GAGAL. Kode: {$resultCode}, Perintah: {$cmd}");
        return false;
        
    } catch (Exception $e) {
        error_log("Error saat generate poster: " . $e->getMessage());
        return false;
    }
}

/**
 * Mengambil alamat IP asli pengguna.
 */
function get_client_ip() {
    $ip_keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
    foreach ($ip_keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = explode(',', $_SERVER[$key])[0];
            if (filter_var(trim($ip), FILTER_VALIDATE_IP)) {
                return trim($ip);
            }
        }
    }
    return '0.0.0.0'; // Fallback
}

/**
 * Membuat hash dari alamat IP untuk anonimisasi.
 */
function hash_ip($ip) {
    return substr(hash('sha256', $ip . '_dochi_salt_#2024'), 0, 8);
}


// ====== KEAMANAN: CORS & CSRF ===============================================

// Konfigurasi CORS hanya untuk domain produksi.
$allowedOrigins = ['https://dochi.co']; // Ganti dengan domain Anda
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: " . $origin);
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
    header('Access-Control-Allow-Credentials: true');
} else {
    // Tolak request jika origin tidak diizinkan.
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

// Handle pre-flight request (OPTIONS).
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Validasi CSRF Token.
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF token validation failed.']);
    exit;
}


// ====== PROSES UTAMA UNGGAHAN ===============================================

// Validasi File Upload.
if (!isset($_FILES['video']) || $_FILES['video']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No video file was uploaded or an error occurred.']);
    exit;
}

// Validasi Ukuran & Tipe File.
$maxFileSize = 100 * 1024 * 1024; // 100 MB
if ($_FILES['video']['size'] > $maxFileSize) {
    echo json_encode(['success' => false, 'message' => 'File size exceeds the 100MB limit.']);
    exit;
}

$allowedMimeTypes = ['video/mp4'];
if (!in_array(mime_content_type($_FILES['video']['tmp_name']), $allowedMimeTypes)) {
    echo json_encode(['success' => false, 'message' => 'Only MP4 videos are allowed.']);
    exit;
}

// Persiapan Direktori.
$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
    error_log("KRITIS: Gagal membuat direktori unggahan: {$uploadDir}");
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server configuration error.']);
    exit;
}

// Buat Identifier Unik.
$ipAddress = get_client_ip();
$hashedIP = hash_ip($ipAddress);

// ====== MANAJEMEN USER TOKEN & DEVICE FINGERPRINTING (REVISI) =================
// Tujuan: Melacak pengguna unik untuk setiap unggahan, bahkan jika IP berubah.

$cookieToken = null;
$userIdentifier = 'guest'; // Default identifier adalah 'guest'

// 1. Periksa apakah pengguna sudah login (asumsi: $_SESSION['user_id'] berisi ID pengguna).
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    // Jika sudah login, gunakan ID pengguna sebagai identifier utama.
    $userIdentifier = $_SESSION['user_id']; 
}

// 2. Periksa, buat, dan kelola cookie 'user_token'
if (isset($_COOKIE['user_token'])) {
    // Jika cookie sudah ada, cukup baca dan sanitasi nilainya.
    $cookieToken = preg_replace('/[^a-zA-Z0-9_-]/', '', $_COOKIE['user_token']);
} else {
    // Jika cookie belum ada, buat token acak yang kuat sebagai penanda perangkat/browser.
    $cookieToken = bin2hex(random_bytes(6)); // Menghasilkan 12 karakter acak

    // Atur cookie untuk disimpan di browser pengguna selama 1 tahun.
    setcookie('user_token', $cookieToken, [
        'expires' => time() + (365 * 24 * 60 * 60), // Waktu kedaluwarsa: 1 tahun
        'path' => '/',                               // Berlaku di seluruh domain
        'secure' => true,                            // Hanya kirim melalui HTTPS
        'httponly' => true,                          // Tidak bisa diakses oleh JavaScript (mencegah XSS)
        'samesite' => 'Strict'                       // Mencegah pengiriman cookie dari situs lain (mencegah CSRF)
    ]);
}

// 3. Gabungkan identifier dengan token untuk membentuk userToken final.
$userToken = $userIdentifier . '_' . $cookieToken;

// ================= AKHIR DARI MANAJEMEN USER TOKEN ==========================

// Persiapan Nama File Unik. Menciptakan [ID Baru] _ [Token Baru] _ [IP Baru] _ [Nama File Lama yang Ternyata Sudah Mengandung Token & IP Lama] //

$uniqueId = generateSafeShortId();
$sanitizedFilename = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($_FILES['video']['name'], PATHINFO_FILENAME));
$safeFilename = "{$uniqueId}_{$userToken}_{$hashedIP}_{$sanitizedFilename}.mp4";
$uploadFile = $uploadDir . $safeFilename;


// Proses Pemindahan File.
if (move_uploaded_file($_FILES['video']['tmp_name'], $uploadFile)) {
    
    // Generate poster.
    $posterFilename = $uniqueId . ".webp";
    $posterPath = $uploadDir . $posterFilename;
    $posterGenerated = generateVideoPoster($uploadFile, $posterPath);

    // Siapkan metadata.
    $metadata = [
        'id' => $uniqueId,
        'filename' => $safeFilename,
        'poster' => $posterGenerated ? $posterFilename : null,
        'title' => null, 'description' => null, 'duration' => 0, 'expiration' => null
    ];
    if (isset($_POST['metadata']) && $userMetadata = json_decode($_POST['metadata'], true)) {
        $metadata['title'] = htmlspecialchars($userMetadata['title'] ?? null, ENT_QUOTES, 'UTF-8');
        $metadata['description'] = htmlspecialchars($userMetadata['description'] ?? null, ENT_QUOTES, 'UTF-8');
        $metadata['duration'] = (int)($userMetadata['duration'] ?? 0);
        if ($metadata['duration'] > 0) {
            $metadata['expiration'] = date('Y-m-d H:i:s', strtotime("+{$metadata['duration']} days"));
        }
    }
    
    // Simpan Metadata ke Database.
    try {
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $stmt = $db->prepare(
            "INSERT INTO videos (id, filename, original_filename, upload_date, title, description, duration, expiration, ip_address, views, user_token, hashed_ip, poster) 
             VALUES (:id, :filename, :original_filename, NOW(), :title, :description, :duration, :expiration, :ip_address, 0, :user_token, :hashed_ip, :poster)"
        );
        
        $stmt->execute([
            ':id' => $metadata['id'],
            ':filename' => $metadata['filename'],
            ':original_filename' => $_FILES['video']['name'],
            ':title' => $metadata['title'],
            ':description' => $metadata['description'],
            ':duration' => $metadata['duration'],
            ':expiration' => $metadata['expiration'],
            ':ip_address' => $ipAddress,
            ':user_token' => $userToken, // Menyimpan user token yang sudah direvisi
            ':hashed_ip' => $hashedIP,
            ':poster' => $metadata['poster']
        ]);

        // Kirim response sukses.
        echo json_encode(['success' => true, 'url' => 'v?go=' . urlencode($uniqueId), 'id' => $uniqueId]);

    } catch (PDOException $e) {
        // Jika gagal, hapus file yang sudah diunggah untuk menjaga konsistensi.
        unlink($uploadFile);
        if ($posterGenerated) unlink($posterPath);
        error_log("PDO Exception: Gagal menyimpan metadata. " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to save video metadata.']);
    }
} else {
    error_log("Gagal memindahkan file unggahan. IP: " . get_client_ip());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to process the uploaded file.']);
}
exit;
?>