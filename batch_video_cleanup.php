<?php
// cleanup_videos_batch.php
// Script untuk menghapus video dan record database secara otomatis
// berdasarkan tanggal updated_at yang lebih lama dari N hari.
// Dijalankan sebagai cron job.
// Menggunakan pendekatan batch processing untuk efisiensi.

// --- Pengaturan Skrip ---

// Mode Error: Pastikan error dicatat ke log, JANGAN ditampilkan di output standar.
// Output standar dari cron job biasanya dikirim sebagai email, jadi error sensitif
// BISA bocor jika display_errors 1.
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Ganti dengan path log error yang sesuai di server Anda. Pastikan direktori ini bisa ditulis
// Direktori log ini relatif terhadap LOKASI SKRIP (/scripts/)
$error_log_file = dirname(__FILE__) . '/logs/cleanup_errors.log';
ini_set('error_log', $error_log_file);

// Log output dari skrip (status proses, jumlah yang dihapus, dll.)
// Penting untuk memantau cron job. Ganti dengan path log yang sesuai.
// Direktori log ini relatif terhadap LOKASI SKRIP (/scripts/)
$cron_log_file = dirname(__FILE__) . '/logs/cleanup_cron_output.log';
function log_cron_message($message) {
    global $cron_log_file; // Menggunakan global agar bisa mengakses $cron_log_file
    // Pastikan direktori log ada
    $log_dir = dirname($cron_log_file);
    if (!is_dir($log_dir)) {
        // Mode 0775 memungkinkan pemilik dan grup untuk menulis, orang lain hanya membaca dan eksekusi
        // Sesuaikan mode sesuai kebutuhan security server Anda
        mkdir($log_dir, 0775, true);
        // Jika mkdir gagal, fallback ke error_log bawaan PHP
        if (!is_dir($log_dir)) {
             error_log("Failed to create log directory: " . $log_dir);
             // Jika gagal membuat direktori log kustom, tulis ke error log PHP
             error_log(date('[Y-m-d H:i:s]') . ' ' . $message);
             return;
        }
    }
    // Tambahkan timestamp ke setiap entri log dan tulis ke file
    file_put_contents($cron_log_file, date('[Y-m-d H:i:s]') . ' ' . $message . "\n", FILE_APPEND);
}

log_cron_message("--- Starting video cleanup script (Batch Process) ---");
log_cron_message("Script path: " . __FILE__);

// Pencegahan Akses Web: Pastikan skrip ini dijalankan dari command line/cron, BUKAN dari browser.
if (isset($_SERVER['HTTP_USER_AGENT']) || (php_sapi_name() !== 'cli')) {
    log_cron_message("Access denied: Script executed via web or non-CLI SAPI.");
    die("This script cannot be accessed via a web browser or non-CLI interface.");
}

// --- Konfigurasi ---

// Waktu Kritis: Hapus video yang updated_at lebih tua dari X hari dari sekarang
$days_old = 150;

// Direktori tempat file video dan poster disimpan.
// !!! PATH ABSOLUT SESUAI STRUKTUR SERVER ANDA !!!
// INI KOREKSI DARI KODE SEBELUMNYA
$upload_directory = '/www/wwwroot/videohosting/dochi.co/uploads/';
// Pastikan path ini diakhiri dengan slash '/'.

// Validasi direktori: Pastikan ada dan dapat ditulis oleh user yang menjalankan cron.
if (!is_dir($upload_directory) || !is_writable($upload_directory)) {
     $error_message = "Upload directory not found or not writable: " . $upload_directory;
     error_log($error_message); // Log ke log error PHP
     log_cron_message("FATAL ERROR: " . $error_message); // Log ke log cron script
     exit(1); // Keluar dengan kode error
} else {
     log_cron_message("Upload directory validated: " . $upload_directory);
}

// Ukuran Batch: Jumlah video yang akan diproses dalam satu iterasi loop.
// Ukuran yang lebih kecil mengurangi penggunaan memori, ukuran yang lebih besar mengurangi overhead query batch.
// Sesuaikan berdasarkan pengujian server Anda. 100-1000 adalah titik awal yang baik.
$chunk_size = 100;

// --- Koneksi Database ---

// Include file konfigurasi database.
// File ini diharapkan mendefinisikan konstanta DB_HOST, DB_NAME, DB_USER, DB_PASS
// dan/atau sudah membuat objek koneksi PDO $db menggunakan konstanta tersebut.
// !!! PATH ABSOLUT SESUAI STRUKTUR SERVER ANDA !!!
// INI KOREKSI DARI KODE SEBELUMNYA
$config_path = '/www/wwwroot/videohosting/dochi.co/config/config.php';
if (!file_exists($config_path)) {
    $error_message = "Database configuration file not found at: " . $config_path;
    error_log($error_message); // Log ke log error PHP
    log_cron_message("FATAL ERROR: " . $error_message); // Log ke log cron script
    exit(1); // Keluar dengan kode error
}
include $config_path;


// Asumsikan objek koneksi PDO tersedia sebagai $db dari file config.php
if (!isset($db) || !$db instanceof PDO) {
    $error_message = "Database connection failed: PDO object \$db not found or invalid after including config.";
    error_log($error_message); // Log ke log error PHP
    log_cron_message("FATAL ERROR: " . $error_message); // Log ke log cron script
    exit(1); // Keluar dengan kode error
}

// Atur mode error PDO agar melempar Exception saat terjadi error database
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
// Atur fetching mode default jika diperlukan (opsional)
// $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

log_cron_message("Database connection successful.");

// --- Proses Penghapusan Batch ---

$total_videos_found = 0; // Total video yang memenuhi kriteria (estimasi awal)
$total_deleted_db = 0;   // Total record DB yang BERHASIL dihapus
$total_deleted_files = 0; // Total file (video/poster) yang BERHASIL dihapus
$total_failed_file_delete = 0; // Total file yang GAGAL dihapus
$total_failed_db_delete_ids = []; // Daftar ID record DB yang GAGAL dihapus

$offset = 0; // Offset untuk pagination chunk

try {
    // --- Step 1: Hitung total video yang memenuhi kriteria (estimasi, opsional tapi berguna) ---
    // Ini hanya estimasi awal, jumlah sebenarnya bisa berbeda karena ada kemungkinan data baru masuk
    // atau data dihapus oleh proses lain saat skrip berjalan.
    try {
        $sql_count = "SELECT COUNT(*) FROM videos WHERE updated_at < DATE_SUB(NOW(), INTERVAL :days DAY)";
        $stmt_count = $db->prepare($sql_count);
        $stmt_count->bindParam(':days', $days_old, PDO::PARAM_INT);
        $stmt_count->execute();
        $total_videos_found = $stmt_count->fetchColumn();
        log_cron_message("Query found approximately " . $total_videos_found . " videos older than " . $days_old . " days based on updated_at.");
    } catch (PDOException $e) {
         error_log("Database error during initial count: " . $e->getMessage());
         log_cron_message("WARNING: Could not get initial video count. Proceeding with cleanup anyway. Error: " . $e->getMessage());
         $total_videos_found = -1; // Tandai bahwa hitungan gagal
    }


    // --- Step 2: Proses penghapusan dalam Batch ---

    while (true) {
        // A. Ambil satu CHUNK video yang memenuhi kriteria
        // Mengambil hanya ID dan nama file yang dibutuhkan.
        // TIDAK menggunakan OFFSET dalam query SELECT karena potensi "skips" atau "duplicates"
        // jika data dihapus oleh proses lain antara pengambilan chunk.
        // Lebih aman adalah mengambil video TERLAMA (berdasarkan updated_at) di setiap iterasi
        // sampai tidak ada lagi yang tua. Ini memastikan tidak ada video yang terlewat
        // atau ditangani dua kali karena perubahan data saat skrip berjalan.

        $sql_select_chunk = "SELECT id, filename, poster FROM videos
                             WHERE updated_at < DATE_SUB(NOW(), INTERVAL :days DAY)
                             ORDER BY updated_at ASC, id ASC -- Order by updated_at (oldest first) and then ID for consistent chunking
                             LIMIT :limit";

        $stmt_chunk = $db->prepare($sql_select_chunk);
        $stmt_chunk->bindParam(':days', $days_old, PDO::PARAM_INT);
        $stmt_chunk->bindParam(':limit', $chunk_size, PDO::PARAM_INT);
        // Tidak perlu offset lagi dengan strategi "delete oldest N"
        $stmt_chunk->execute();

        $videos_chunk = $stmt_chunk->fetchAll(PDO::FETCH_ASSOC);

        if (empty($videos_chunk)) {
            // Tidak ada video lagi yang diambil, keluar dari loop batch
            log_cron_message("No more video chunks found for deletion criteria.");
            break; // Keluar dari loop batch
        }

        log_cron_message("Processing chunk of " . count($videos_chunk) . " videos.");
        // log_cron_message("First video ID in chunk: " . $videos_chunk[0]['id'] . ", last: " . $videos_chunk[count($videos_chunk)-1]['id']); // Opsional info debug

        $ids_to_delete_in_db_this_chunk = []; // ID yang akan dihapus dari DB di batch ini
        // failed_file_delete_count_this_chunk tidak perlu direset di sini, karena total_failed_file_delete adalah akumulasi

        $db->beginTransaction(); // Mulai transaksi untuk batch ini - File delete + DB delete harus atomic per batch

        // B. Loop melalui video dalam chunk untuk menghapus file
        foreach ($videos_chunk as $video) {
            $video_id = $video['id'];
            $video_filename = $video['filename'];
            $poster_filename = $video['poster'];

            // --- Keamanan File Path ---
            // Sanitasi dasar nama file sebelum membangun path
            // Ini adalah lapisan pertahanan tambahan, BUKAN pengganti sanitasi saat upload.
            // Pastikan data di database sudah bersih dari path traversal dsb.
            try {
                $video_filename_clean = basename($video_filename); // Hanya nama file
                // Cek apakah path yang dibangun masih dalam upload_directory yang seharusnya
                $potential_video_filepath = $upload_directory . $video_filename_clean;
                 if (strpos($potential_video_filepath, $upload_directory) !== 0 || strpos($video_filename, '..') !== false) {
                     // Jika basename + upload_directory tidak dimulai dengan upload_directory path yang benar,
                     // atau jika nama file asli mengandung '..', ini mungkin percobaan path traversal
                     log_cron_message("  - SECURITY ALERT: Potential path traversal attempt detected for video ID " . $video_id . ". Filename: " . $video_filename . ". Skipping file deletion for this video.");
                     error_log("SECURITY ALERT: Potential path traversal attempt blocked. Video ID: " . $video_id . ", Filename: " . $video_filename);
                     $total_failed_file_delete++; // Dianggap gagal menghapus file karena ALASAN KEAMANAN
                     continue; // Skip file & DB deletion for this specific video
                 }
                 $video_filepath = $potential_video_filepath; // Path aman untuk dihapus

                $poster_filepath = null;
                if (!empty($poster_filename)) {
                    $poster_filename_clean = basename($poster_filename);
                    $potential_poster_filepath = $upload_directory . $poster_filename_clean;
                    if (strpos($potential_poster_filepath, $upload_directory) !== 0 || strpos($poster_filename, '..') !== false) {
                        log_cron_message("  - SECURITY ALERT: Potential path traversal attempt detected for poster ID " . $video_id . ". Poster filename: " . $poster_filename . ". Skipping poster file deletion.");
                        error_log("SECURITY ALERT: Potential path traversal attempt blocked (poster). Video ID: " . $video_id . ", Poster Filename: " . $poster_filename);
                        // Gagal menghapus poster karena alasan keamanan, tapi TEPATkan status file_delete_successful
                        // Kita akan lanjutkan mencoba menghapus file video utama.
                    } else {
                         $poster_filepath = $potential_poster_filepath; // Path aman untuk dihapus
                    }
                }

            } catch (Exception $e) {
                 // Tangani error jika sanitasi basename/path menimbulkan isu tak terduga
                 error_log("Error during path sanitization for video ID " . $video_id . ": " . $e->getMessage());
                 log_cron_message("  - ERROR during path sanitization for video ID " . $video_id . ": " . $e->getMessage() . ". Skipping file deletion.");
                 $total_failed_file_delete++;
                 continue; // Skip file & DB deletion for this specific video
            }
            // --- End Keamanan File Path ---


            $file_delete_successful = true; // Asumsi sukses sampai gagal menghapus file video utama

            // Hapus file video utama
            if (file_exists($video_filepath)) {
                // @unlink digunakan untuk menekan error jika file tidak bisa dihapus (misal karena izin)
                if (@unlink($video_filepath)) {
                    log_cron_message("  - Deleted video file: " . $video_filepath);
                    $total_deleted_files++;
                } else {
                    error_log("Failed to delete video file (check permissions): " . $video_filepath);
                    log_cron_message("  - FAILED to delete video file: " . $video_filepath);
                    $total_failed_file_delete++; // Akumulasi kegagalan
                    $file_delete_successful = false; // Gagal menghapus file utama
                }
            } else {
                log_cron_message("  - Video file not found (already deleted?): " . $video_filepath);
                // Jika file tidak ada, anggap sukses menghapus file (karena targetnya menghilang)
                // Jika tujuannya memastikan record DB hanya dihapus kalau file ada, ubah logika ini.
                // Dengan logika saat ini (file_delete_successful = true), record DB akan tetap dihapus.
            }

            // Hapus file poster (hanya jika file video berhasil dihapus atau memang sudah tidak ada)
            if ($file_delete_successful && $poster_filepath && file_exists($poster_filepath)) {
                 if (@unlink($poster_filepath)) { // @unlink untuk menekan error
                     log_cron_message("  - Deleted poster file: " . $poster_filepath);
                     $total_deleted_files++;
                 } else {
                      error_log("Failed to delete poster file (check permissions): " . $poster_filepath);
                      log_cron_message("  - FAILED to delete poster file: " . $poster_filepath);
                      $total_failed_file_delete++; // Akumulasi kegagalan
                      // Gagal menghapus poster tidak menghentikan penghapusan record DB untuk video ini
                 }
            } elseif ($file_delete_successful && $poster_filepath) {
                 log_cron_message("  - Poster file not found (already deleted?): " . $poster_filepath);
            }

            // Jika file video utama berhasil dihapus (atau tidak ada), tambahkan ID ke daftar untuk dihapus dari DB
            if ($file_delete_successful) {
                $ids_to_delete_in_db_this_chunk[] = $video_id;
            }
            // Note: Jika file video utama GAGAL dihapus karena izin, record DB TIDAK akan dihapus di batch ini.
            // Ini disengaja agar ada record DB yang tersisa untuk video yang file-nya tidak bisa dihapus,
            // sehingga memudahkan debugging dan intervensi manual.

        } // End foreach video in chunk


        // C. Hapus record dari database dalam BATCH untuk ID yang file-nya berhasil ditangani
        if (!empty($ids_to_delete_in_db_this_chunk)) {
            $placeholders = implode(',', array_fill(0, count($ids_to_delete_in_db_this_chunk), '?'));
            $sql_delete_batch = "DELETE FROM videos WHERE id IN ($placeholders)";

            try {
                $delete_batch_stmt = $db->prepare($sql_delete_batch);
                // PDO akan secara otomatis mengikat array $ids_to_delete_in_db_this_chunk ke placeholder '?'
                $delete_batch_stmt->execute($ids_to_delete_in_db_this_chunk);

                $deleted_rows_count = $delete_batch_stmt->rowCount();
                log_cron_message("  - Deleted " . $deleted_rows_count . " records from database (batch).");
                $total_deleted_db += $deleted_rows_count;

                 // Catat ID mana yang mungkin gagal dihapus dari DB di batch ini (jika jumlah rowCount tidak sesuai)
                 // Ini skenario jarang tapi mungkin.
                 if ($deleted_rows_count !== count($ids_to_delete_in_db_this_chunk)) {
                     $failed_ids_this_batch = array_diff($ids_to_delete_in_db_this_chunk, $db->query("SELECT id FROM videos WHERE id IN ('" . implode("','", $ids_to_delete_in_db_this_chunk) . "')")->fetchAll(PDO::FETCH_COLUMN));
                      if (!empty($failed_ids_this_batch)) {
                          error_log("Database batch delete row count mismatch for chunk. Failed IDs: " . implode(',', $failed_ids_this_batch));
                          log_cron_message("  - WARNING: Database batch delete row count mismatch. " . count($failed_ids_this_batch) . " IDs failed DB delete.");
                          $total_failed_db_delete_ids = array_merge($total_failed_db_delete_ids, $failed_ids_this_batch);
                      }
                 }

            } catch (PDOException $e) {
                error_log("Failed to delete database batch records: " . $e->getMessage() . "\nAttempted IDs: " . implode(',', $ids_to_delete_in_db_this_chunk));
                log_cron_message("  - FAILED to delete " . count($ids_to_delete_in_db_this_chunk) . " database records (batch). Error: " . $e->getMessage());
                // Tambahkan semua ID dari batch ini ke daftar global yang gagal dihapus dari DB
                $total_failed_db_delete_ids = array_merge($total_failed_db_delete_ids, $ids_to_delete_in_db_this_chunk);
            }
        } else {
            log_cron_message("  - No database records to delete in this chunk.");
        }

        // D. Commit transaksi untuk chunk ini
        try {
            $db->commit();
            log_cron_message("Chunk committed.");
        } catch (PDOException $e) {
            // Jika commit gagal, rollBack mungkin tidak membantu, dan datanya tidak konsisten untuk batch ini
             error_log("FATAL Database COMIT error for chunk: " . $e->getMessage());
             log_cron_message("FATAL Database COMIT error for chunk: " . $e->getMessage());
             // Tidak bisa melanjutkan proses jika commit gagal
             exit(1);
        }


        // Opsional: Tambahkan jeda singkat antar chunk jika server masih terasa terbebani
        // usleep(100000); // Jeda 100ms (100000 mikrodetik)
        // Perlu diingat bahwa jeda ini akan memperpanjang waktu total eksekusi skrip.
        // Gunakan jika perlu untuk menghindari spike resource.

    } // End while(true) batch loop

    log_cron_message("Batch cleanup process completed.");

} catch (PDOException $e) {
    // Rollback transaksi jika terjadi error PDO fatal di luar transaksi chunk
    if ($db->inTransaction()) {
        $db->rollBack();
        log_cron_message("Database transaction rolled back due to a fatal PDO error.");
    }
    error_log("FATAL Database error during cleanup process: " . $e->getMessage());
    log_cron_message("FATAL Database error: " . $e->getMessage());
    exit(1); // Keluar dengan kode error
} catch (Exception $e) {
    // Rollback transaksi jika terjadi error fatal lainnya
     if ($db->inTransaction()) {
        $db->rollBack();
        log_cron_message("Database transaction rolled back due to an unexpected fatal error.");
    }
    error_log("FATAL Unexpected error during cleanup: " . $e->getMessage());
    log_cron_message("FATAL Unexpected error: " . $e->getMessage());
    exit(1); // Keluar dengan kode error
}

// --- Output Ringkasan Akhir ---

log_cron_message("--- Video Cleanup Summary ---");
log_cron_message("Days old criteria: " . $days_old . " days");
if ($total_videos_found !== -1) {
    log_cron_message("Approximate total videos found meeting criteria: " . $total_videos_found);
} else {
     log_cron_message("Total videos meeting criteria: (Unable to get initial count)");
}

log_cron_message("Total records successfully deleted from database: " . $total_deleted_db);
log_cron_message("Total files (video/poster) successfully deleted: " . $total_deleted_files);
log_cron_message("Total files (video/poster) failed to delete (due to permissions, not found, security): " . $total_failed_file_delete);

if (!empty($total_failed_db_delete_ids)) {
    log_cron_message("Total database records failed to delete: " . count($total_failed_db_delete_ids));
    // Berhati-hatilah mencetak semua ID jika jumlahnya sangat banyak
    // log_cron_message("IDs that failed database deletion: " . implode(', ', $total_failed_db_delete_ids));
    // Log ke error log PHP untuk detail (kurang terlihat oleh orang tak berwenang)
    error_log("IDs that failed database deletion: " . implode(', ', $total_failed_db_delete_ids));
} else {
    log_cron_message("All database records processed were successfully deleted.");
}

log_cron_message("--- Cleanup script finished ---");

exit(0); // Keluar dengan kode sukses

?>
