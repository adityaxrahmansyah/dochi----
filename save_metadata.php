<?php
include './config/config.php';

// Ambil data JSON dari input
$data = json_decode(file_get_contents('php://input'), true);

// Validasi input
if (!isset($data['videoId'], $data['title'], $data['description'], $data['duration'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input.']);
    exit;
}

$videoId = $data['videoId'];
$title = $data['title'];
$description = $data['description'];
$duration = (int)$data['duration'];
$expiration = $duration > 0 ? date('Y-m-d H:i:s', strtotime("+$duration days")) : null;

// Perbarui metadata di database
try {
    $stmt = $db->prepare("UPDATE videos 
        SET title = :title, description = :description, duration = :duration, expiration = :expiration 
        WHERE id = :id");

    $stmt->execute([
        ':id' => $videoId,
        ':title' => $title,
        ':description' => $description,
        ':duration' => $duration,
        ':expiration' => $expiration,
    ]);

    // Periksa apakah ada baris yang diperbarui
    if ($stmt->rowCount() > 0) {
        $videoUrl = 'v?go=' . urlencode($videoId);
        echo json_encode(['success' => true, 'url' => $videoUrl]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Video not found or no changes made.']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error updating metadata: ' . $e->getMessage()]);
}
?>
