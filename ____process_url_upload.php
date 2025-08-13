<?php
session_start();
header('Content-Type: application/json');

// Konfigurasi
$upload_directory = './uploads/'; // Pastikan direktori ini ada dan dapat ditulis
$max_urls = 1; // Untuk pengujian, batasi hanya 1 URL pada satu waktu


// Fungsi untuk validasi URL
function isValidURL($url) {
    return filter_var($url, FILTER_VALIDATE_URL);
}

// Fungsi untuk mengunduh video (Robust)
function downloadVideo($url, $destination) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/58.0.3029.110 Safari/537.36');
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

  $data = curl_exec($ch);
  $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $curlError = curl_error($ch);

  curl_close($ch);

  if ($httpCode != 200) {
      error_log("Gagal mengunduh video dari $url. Kode HTTP: $httpCode, CURL Error: $curlError");
      return false;
  }

  if ($data === false) {
      error_log("CURL gagal mengunduh data dari $url. CURL Error: $curlError");
      return false;
  }

  $result = file_put_contents($destination, $data);
  if ($result === FALSE) {
      error_log("Gagal menyimpan video ke $destination");
      return false;
  }

  // Simple check to see if anything at all was downloaded.
  if(filesize($destination) == 0) {
    error_log("File size is zero, download failed.");
    unlink($destination); // Delete the empty file
    return false;
  }

  return true;
}


// Fungsi untuk get client ip
function get_client_ip() {
    $ip_keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR', 'HTTP_CF_CONNECTING_IP'];
    foreach ($ip_keys as $key) {
        if (!empty($_SERVER[$key])) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// Fungsi untuk hash ip
function hash_ip($ip) {
    return substr(hash('sha256', $ip), 0, 8);
}
// Validasi CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
  error_log("CSRF token tidak valid. Halaman: process_url_upload.php IP: " . $_SERVER['REMOTE_ADDR']);
  http_response_code(403);
  echo json_encode(['success' => false, 'message' => 'CSRF token validation failed.', 'video_id' => null]);
  exit;
}

include './config/config.php';

// Ambil daftar URL dari POST
$video_urls_string = $_POST['video_urls'] ?? '';

// Memastikan bahwa string URL tidak kosong
if (empty(trim($video_urls_string))) {
    echo json_encode(['success' => false, 'message' => 'Tidak ada URL video yang diberikan.', 'video_id' => null]);
    exit;
}

// Ambil user ip
$ipAddress = get_client_ip();
$hashedIP = hash_ip($ipAddress);

// Dapatkan atau buat user_token dari cookie
if (!isset($_COOKIE['user_token'])) {
  $userToken = bin2hex(random_bytes(6));
  setcookie('user_token', $userToken, time() + (365 * 24 * 60 * 60), "/", "", true, true);
  } else {
  $userToken = preg_replace('/[^a-zA-Z0-9_-]/', '', $_COOKIE['user_token']);
}

// Split URL menjadi array
$video_urls = explode(',', $video_urls_string);

// Filter URL untuk menghapus spasi dan data yang kosong
$video_urls = array_map('trim', $video_urls);
$video_urls = array_filter($video_urls);

// Validasi jumlah URL
if (count($video_urls) > $max_urls) {
    echo json_encode(['success' => false, 'message' => 'Anda hanya dapat mengunggah maksimal ' . $max_urls . ' video sekaligus.', 'video_id' => null]);
    exit;
}

$success_count = 0;
$error_count = 0;
$uploaded_files = [];
$videoId = null; // Inisialisasi di sini

foreach ($video_urls as $video_url) {
    // Try direct download URL for videy.co

    // Try direct download URL for videy.co
     $cdnUrl = str_replace('videy.co/v/?id=', 'cdn.videy.co/', $video_url) . ".mp4";
        if (@get_headers($cdnUrl)[0] != 'HTTP/1.1 404 Not Found') {
            $video_url = $cdnUrl;
        }

    // Validasi URL

    if (!isValidURL($video_url)) {
        error_log("URL tidak valid: $video_url. IP: " . $_SERVER['REMOTE_ADDR']);
        $error_count++;
        //Continue ke URL berikutnya
        $videoId = null;
        continue;
    }

    // Generate filename unik
    $uniqueId = bin2hex(random_bytes(4));
    $safeFilename = "{$uniqueId}_{$userToken}_{$hashedIP}_url_upload.mp4";
    $uploadFile = $upload_directory . $safeFilename;

  // Download video
  if (downloadVideo($video_url, $uploadFile)) {
      $fileSize = filesize($uploadFile);
      if ($fileSize < 1024 * 100) { // minimal 100KB
          error_log("File too small (" . $fileSize . " bytes), download failed.");
          unlink($uploadFile); // VERY important to delete the file
          $error_count++;
          //Continue ke URL berikutnya
          $videoId = null;
          continue;
      }

    // Basic thumbnail generation
    $posterPath = $upload_directory . $uniqueId . ".jpg";
    $posterGenerated = false;
        try {
            $cmd = "ffmpeg -ss 10 -i " . escapeshellarg($uploadFile) . " -vframes 1 -vf scale=320:-1 -f image2 -vcodec mjpeg " . escapeshellarg($posterPath);
              exec($cmd, $output, $resultCode);

            if ($resultCode === 0) {
                $posterGenerated = true;
            } else {
                error_log("FFmpeg poster generation failed: " . implode("\n", $output) . " Code: " . $resultCode);
            }
        } catch (Exception $e) {
            error_log("FFmpeg exception: " . $e->getMessage());
        }

    // Now, create the DB entry
                $metadata = [
                'id' => $uniqueId,
                'filename' => $safeFilename,
                'original_filename' => "url_upload",
                'upload_date' => date("Y-m-d H:i:s"),
                'title' => 'Video Uploaded from URL',
                'description' => 'This video was uploaded automatically from URL: ' . htmlspecialchars($video_url, ENT_QUOTES, 'UTF-8'),
                'duration' => null,
                'expiration' => null,
                'ip_address' => $ipAddress,
                'views' => 0,
                'user_token' => $userToken,
                'hashed_ip' => $hashedIP,
                'latitude' => null,
                'longitude' => null,
                'poster' => $posterGenerated ? "$uniqueId.jpg" : null,
            ];

            try {
                $stmt = $db->prepare("INSERT INTO videos (id, filename, original_filename, upload_date, title, description, duration, expiration, ip_address, views, user_token, hashed_ip, latitude, longitude, poster) 
                                      VALUES (:id, :filename, :original_filename, :upload_date, :title, :description, :duration, :expiration, :ip_address, :views, :user_token, :hashed_ip, :latitude, :longitude, :poster)");
                $stmt->bindValue(':id', $metadata['id'], PDO::PARAM_STR);
                $stmt->bindValue(':filename', $metadata['filename'], PDO::PARAM_STR);
                $stmt->bindValue(':original_filename', $metadata['original_filename'], PDO::PARAM_STR);
                $stmt->bindValue(':upload_date', $metadata['upload_date'], PDO::PARAM_STR);
                $stmt->bindValue(':title', $metadata['title'], PDO::PARAM_STR);
                $stmt->bindValue(':description', $metadata['description'], PDO::PARAM_STR);
                $stmt->bindValue(':duration', $metadata['duration'], PDO::PARAM_INT);
                $stmt->bindValue(':expiration', $metadata['expiration'], PDO::PARAM_STR);
                $stmt->bindValue(':ip_address', $metadata['ip_address'], PDO::PARAM_STR);
                $stmt->bindValue(':views', $metadata['views'], PDO::PARAM_INT);
                $stmt->bindValue(':user_token', $metadata['user_token'], PDO::PARAM_STR);
                $stmt->bindValue(':hashed_ip', $metadata['hashed_ip'], PDO::PARAM_STR);
                $stmt->bindValue(':latitude', $metadata['latitude'], PDO::PARAM_STR);
                $stmt->bindValue(':longitude', $metadata['longitude'], PDO::PARAM_STR);
                $stmt->bindValue(':poster', $metadata['poster'], PDO::PARAM_STR);
                $stmt->execute();

                $success_count++;
                $uploaded_files[] = $safeFilename;
                $videoId = $uniqueId; // Set the video ID upon successful upload!

            } catch (PDOException $e) {
                error_log("Database insertion error: " . $e->getMessage());
                unlink($uploadFile); // Delete on DB error too
                $error_count++;
                $videoId = null;
            }

        } else {
            $error_count++;
             $videoId = null; // Ensure it's null on failure too
        }

}

$message = "Berhasil diunggah: " . $success_count . ", Gagal diunggah: " . $error_count;

if ($success_count > 0) {
  $message .= "<br>File yang berhasil diunggah: " . implode(", ", $uploaded_files);
}

// JSON response
echo json_encode(['success' => ($success_count > 0), 'message' => $message, 'video_id' => $videoId]);
exit;
?>
