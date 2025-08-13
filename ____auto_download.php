<?php

// Konfigurasi
$upload_directory = './uploads/';

// Fungsi untuk mengunduh video dari URL videy.co
function downloadVideyVideo($videy_id, $upload_directory) {
    $cdn_url = "https://cdn.videy.co/" . $videy_id . ".mp4";
    $destination = $upload_directory . $videy_id . ".mp4";

    // periksa apakah direktori upload ada
    if (!is_dir($upload_directory)) {
        mkdir($upload_directory, 0777, true);
    }

    // inisialisasi curl
    $ch = curl_init($cdn_url);

    // set opsi curl
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/58.0.3029.110 Safari/537.36');
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

    // eksekusi curl
    $data = curl_exec($ch);

    // dapatkan informasi dan error
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    // tutup curl
    curl_close($ch);

    // cek error berdasarkan http code
    if ($httpCode != 200) {
        error_log("Gagal mengunduh video dari $cdn_url. Kode HTTP: $httpCode, CURL Error: $curlError");
        return false;
    }

    // cek error berdasarkan data curl
    if ($data === false) {
        error_log("CURL gagal mengunduh data dari $cdn_url. CURL Error: $curlError");
        return false;
    }

    // tulis file
    $result = file_put_contents($destination, $data);

    // cek error berdasarkan result file_put_contents
    if ($result === FALSE) {
        error_log("Gagal menyimpan video ke $destination");
        return false;
    }

    // simple check untuk file size
    if(filesize($destination) == 0) {
      error_log("File size is zero, download failed.");
      unlink($destination); // Delete the empty file
      return false;
    }

    // jika tidak ada masalah maka kembalikan nilai true
    return $destination; // Kembalikan path file jika berhasil
}

// ID video dari videy.co
$videy_id = "vsq9oIDa1";

// download video
$download_result = downloadVideyVideo($videy_id, $upload_directory);

// cek hasil download
if ($download_result) {
    echo "Video berhasil diunduh dan disimpan ke: " . $download_result;
} else {
    echo "Video gagal diunduh.";
}

?>
