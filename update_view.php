<?php
error_reporting(0);
ini_set('display_errors', 0);

include 'config/config.php';
header('Content-Type: application/json');

$redis = new Redis();
try {
    $redis->pconnect('127.0.0.1', 6379);
    $redis->auth('##2jandamuda!!@@');
} catch (Exception $e) {
    error_log("Redis error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Redis connection failed']);
    exit;
}

// Menggunakan SCAN untuk mendapatkan semua key view_count_
$keys = [];
$iterator = null;
do {
    $result = $redis->scan($iterator, 'view_count_*', 1000);
    if ($result !== false) {
        $keys = array_merge($keys, $result);
    }
} while ($iterator > 0);

if (empty($keys)) {
    echo json_encode(['status' => 'success', 'message' => 'No view counts to update']);
    exit;
}

// Ekstrak dan validasi video_id dari key
$video_ids = [];
foreach ($keys as $key) {
    $video_id = str_replace('view_count_', '', $key);
    if (preg_match('/^[a-zA-Z0-9_-]+$/', $video_id)) {
        $video_ids[] = $video_id;
    }
}

if (empty($video_ids)) {
    echo json_encode(['status' => 'success', 'message' => 'No valid video IDs']);
    exit;
}

// Cek video yang ada di database dalam satu query
$placeholders = implode(',', array_fill(0, count($video_ids), '?'));
$check_stmt = $db->prepare("SELECT id FROM videos WHERE id IN ($placeholders)");
$check_stmt->execute($video_ids);
$existing_ids = $check_stmt->fetchAll(PDO::FETCH_COLUMN);

if (empty($existing_ids)) {
    echo json_encode(['status' => 'success', 'message' => 'No existing videos found']);
    exit;
}

// Kumpulkan view count dengan GETSET (atomic reset)
$counts = [];
foreach ($existing_ids as $video_id) {
    $key = "view_count_$video_id";
    $count = $redis->getSet($key, 0);
    if ($count !== false && $count > 0) {
        $counts[$video_id] = (int)$count;
    }
}

if (empty($counts)) {
    echo json_encode(['status' => 'success', 'message' => 'No views to update']);
    exit;
}

// Update batch menggunakan temporary table
try {
    $db->beginTransaction();

    // Buat temporary table
    $db->exec("CREATE TEMPORARY TABLE temp_view_counts (
        video_id VARCHAR(255) PRIMARY KEY,
        count INT
    )");

    // Insert data ke temporary table
    $insertStmt = $db->prepare("INSERT INTO temp_view_counts (video_id, count) VALUES (?, ?)");
    foreach ($counts as $video_id => $count) {
        $insertStmt->execute([$video_id, $count]);
    }

    // Lakukan update massal
    $updateStmt = $db->prepare("
        UPDATE videos v
        JOIN temp_view_counts t ON v.id = t.video_id
        SET v.views = v.views + t.count
    ");
    $updateStmt->execute();

    $db->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'View counts updated successfully',
        'updated' => count($counts)
    ]);
} catch (PDOException $e) {
    $db->rollBack();
    error_log("PDO Error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
} catch (Exception $e) {
    $db->rollBack();
    error_log("Error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Server error']);
}

try {
    $redis->ping();
    error_log("Redis connected successfully");
} catch (Exception $e) {
    error_log("Redis connection failed: " . $e->getMessage()); 
}

?>