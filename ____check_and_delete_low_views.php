<?php
error_reporting(0);
ini_set('display_errors', 0);
include 'config/config.php';

try {
    $db->beginTransaction();

    // Ambil video dengan views_monthly < 10
    $stmt = $db->prepare("SELECT id, filename FROM videos WHERE views_monthly < 10");
    $stmt->execute();
    $videosToDelete = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($videosToDelete as $video) {
        $videoId = $video['id'];
        $filename = $video['filename'];

        // Hapus file video
        $videoPath = "./uploads/$filename";
        if (file_exists($videoPath)) {
            unlink($videoPath);
            error_log("Deleted video file: $videoPath");
        }

        // Hapus cache Redis
        $redis = new Redis();
        try {
            $redis->pconnect('127.0.0.1', 6379);
            $redis->auth('##2jandamuda!!@@');

            $cacheKeys = [
                "video_metadata_$videoId",
                "view_count_$videoId",
                "file_exists_$videoId"
            ];

            foreach ($cacheKeys as $key) {
                if ($redis->exists($key)) {
                    $redis->del($key);
                    error_log("Deleted Redis key: $key");
                }
            }
        } catch (Exception $e) {
            error_log("Redis error: " . $e->getMessage());
        }

        // Hapus video dari database
        $deleteStmt = $db->prepare("DELETE FROM videos WHERE id = ?");
        $deleteStmt->execute([$videoId]);
        error_log("Deleted video from database: $videoId");
    }

    $db->commit();
    error_log("Completed deletion of low-view videos.");
} catch (PDOException $e) {
    $db->rollBack();
    error_log("Database error: " . $e->getMessage());
} catch (Exception $e) {
    error_log("Server error: " . $e->getMessage());
}
?>
