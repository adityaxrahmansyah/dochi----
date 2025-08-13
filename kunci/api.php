<?php
// Set header untuk output sebagai teks biasa dan izinkan CORS (untuk pengembangan)
header('Content-Type: text/plain; charset=utf-8');
header('Access-Control-Allow-Origin: *'); // Izinkan dari semua origin
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Tangani pre-flight request untuk CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$action = isset($_GET['action']) ? trim($_GET['action']) : '';
$jsCode = file_get_contents('php://input');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo 'Metode permintaan tidak valid. Hanya POST yang diizinkan.';
    exit;
}

if (empty(trim((string)$jsCode))) {
    http_response_code(400); // Bad Request
    echo 'Tidak ada kode yang diberikan atau format salah.';
    exit;
}

try {
    switch ($action) {
        case 'obfuscate_sfc': // String.fromCharCode
            $charCodes = [];
            for ($i = 0; $i < strlen($jsCode); $i++) {
                $charCodes[] = ord($jsCode[$i]);
            }
            $obfuscatedCode = 'eval(String.fromCharCode(' . implode(',', $charCodes) . '))';
            echo $obfuscatedCode;
            break;

        case 'obfuscate_b64': // Base64 (menggunakan atob() di sisi klien)
            $base64Encoded = base64_encode($jsCode);
            // Pastikan tidak ada karakter yang akan merusak string JS
            $obfuscatedCode = "eval(atob('" . $base64Encoded . "'))";
            echo $obfuscatedCode;
            break;

        case 'deobfuscate':
            $deobfuscatedCode = "// Pola obfuskasi tidak dikenal atau tidak dapat dideobfuskasi oleh alat ini.\n// Kode asli yang diterima:\n" . $jsCode;
            $success = false;

            // Coba deobfuskasi pola eval(String.fromCharCode(...))
            // Regex lebih toleran: eval\s*\(\s*String\.fromCharCode\s*\(([\d\s,]+)\)\s*\)
            if (preg_match('/^eval\s*\(\s*String\.fromCharCode\s*\(([\d\s,]+)\)\s*\)$/i', $jsCode, $sfcMatches)) {
                if (!empty($sfcMatches[1])) {
                    $charNumStrings = explode(',', $sfcMatches[1]);
                    $originalString = '';
                    $isValidSFC = true;
                    foreach ($charNumStrings as $numStr) {
                        $trimmedNumStr = trim($numStr);
                        if ($trimmedNumStr === '') continue; // Abaikan jika ada koma ekstra yang menghasilkan string kosong

                        if (!ctype_digit($trimmedNumStr) && !(substr($trimmedNumStr, 0, 1) === '-' && ctype_digit(substr($trimmedNumStr, 1)))) {
                             // Jika bukan digit (atau bukan digit negatif)
                             $isValidSFC = false;
                             break;
                        }
                        $num = intval($trimmedNumStr);
                        $originalString .= chr($num);
                    }
                    if ($isValidSFC) {
                        $deobfuscatedCode = $originalString;
                        $success = true;
                    }
                }
            }

            // Jika belum berhasil, coba deobfuskasi pola eval(atob("..."))
            // Regex lebih toleran: eval\s*\(\s*atob\s*\(\s*['"](.*?)['"]\s*\)\s*\)
            if (!$success) {
                if (preg_match('/^eval\s*\(\s*atob\s*\(\s*[\'"](.*?)[\'"]\s*\)\s*\)$/i', $jsCode, $atobMatches)) {
                    if (isset($atobMatches[1])) {
                        $decoded = base64_decode($atobMatches[1], true); // true untuk mode strict
                        if ($decoded !== false) {
                            $deobfuscatedCode = $decoded;
                            $success = true;
                        } else {
                            $deobfuscatedCode = "// Gagal mendekode Base64 dari pola atob().\n// Kode asli yang diterima:\n" . $jsCode;
                        }
                    }
                }
            }
            echo $deobfuscatedCode;
            break;

        default:
            http_response_code(400); // Bad Request
            echo 'Aksi tidak valid.';
            exit;
    }
} catch (Exception $e) {
    http_response_code(500); // Internal Server Error
    // Sebaiknya log error ini di sisi server daripada menampilkannya langsung ke klien untuk produksi
    error_log("Error in api.php: Action: $action - Message: " . $e->getMessage());
    echo 'Terjadi error internal pada server: ' . htmlspecialchars($e->getMessage());
    exit;
}
?>