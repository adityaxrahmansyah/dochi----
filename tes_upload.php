<?php

echo "Pengguna Web Server adalah: <strong>" . exec('whoami') . "</strong><br><br>";

// Mengaktifkan semua laporan error agar tampil di layar
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Tes Upload Sederhana</h1>";

// Cek apakah folder uploads dapat ditulis oleh server
$uploadDir = __DIR__ . '/uploads/';
echo "Mengecek direktori: " . $uploadDir . "<br>";
if (is_writable($uploadDir)) {
    echo "<strong style='color:green;'>Folder 'uploads' SIAP menerima file.</strong><br><br>";
} else {
    echo "<strong style='color:red;'>Folder 'uploads' TIDAK BISA DITULIS oleh server. Ini masalahnya!</strong><br>";
    echo "Jalankan perintah ini di terminal: <pre>sudo chmod 777 " . $uploadDir . "</pre><br><br>";
}

// Proses form jika ada file yang di-submit
if (isset($_FILES['video'])) {
    echo "<h2>Hasil Upload:</h2>";

    $file = $_FILES['video'];

    // Cek apakah ada error dari PHP saat upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo "<strong style='color:red;'>UPLOAD GAGAL!</strong><br>";
        echo "PHP memberikan kode error: <strong>" . $file['error'] . "</strong><br>";

        echo "<br><strong>Arti Kode Error:</strong><br>";
        switch ($file['error']) {
            case UPLOAD_ERR_INI_SIZE:
                echo "File terlalu besar, melebihi batas `upload_max_filesize` di php.ini.";
                break;
            case UPLOAD_ERR_FORM_SIZE:
                echo "File terlalu besar, melebihi batas yang ditentukan di form HTML.";
                break;
            case UPLOAD_ERR_PARTIAL:
                echo "File hanya ter-upload sebagian.";
                break;
            case UPLOAD_ERR_NO_FILE:
                echo "Tidak ada file yang di-upload.";
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                echo "Folder temporary (sementara) tidak ditemukan di server.";
                break;
            case UPLOAD_ERR_CANT_WRITE:
                echo "Gagal menulis file ke disk. Kemungkinan disk penuh atau masalah izin folder temporary.";
                break;
            default:
                echo "Terjadi error yang tidak diketahui.";
                break;
        }
    } else {
        // Jika tidak ada error, coba pindahkan file
        $destination = $uploadDir . basename($file['name']);
        echo "Mencoba memindahkan file dari: " . $file['tmp_name'] . "<br>";
        echo "Ke tujuan: " . $destination . "<br>";

        if (move_uploaded_file($file['tmp_name'], $destination)) {
            echo "<h2 style='color:green;'>BERHASIL!</h2>";
            echo "File " . htmlspecialchars($file['name']) . " berhasil diunggah.";
        } else {
            echo "<h2 style='color:red;'>GAGAL MEMINDAHKAN FILE!</h2>";
            echo "Fungsi `move_uploaded_file` gagal. Ini biasanya karena masalah izin pada folder 'uploads' atau konfigurasi keamanan server (seperti open_basedir).";
        }
    }
    exit; // Hentikan skrip setelah menampilkan hasil
}

?>

<form action="tes_upload.php" method="post" enctype="multipart/form-data">
  <h3>Pilih video KECIL untuk diunggah:</h3>
  <input type="file" name="video" id="video">
  <br><br>
  <input type="submit" value="Upload Video" name="submit">
</form>