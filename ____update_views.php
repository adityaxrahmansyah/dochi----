<?php
// update_views.php
header('Content-Type: application/json');
session_start();

// Cek apakah ada sesi atau tidak, jika tidak buat sesi baru

include 'config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    if (!isset($data['video_id'])) {
        echo json_encode(['success' => false, 'message' => 'Video ID is required.']);
        exit;
    }

    $video_id = trim($data['video_id']);

    // Validasi video_id
    if (!preg_match('/^[a-f0-9]+$/i', $video_id)) {
        echo json_encode(['success' => false, 'message' => 'Invalid Video ID.']);
        exit;
    }

    // Gunakan session untuk menghindari peningkatan tampilan berulang kali oleh pengguna yang sama
    $session_view_key = 'viewed_' . $video_id;
    if (isset($_SESSION[$session_view_key]) && $_SESSION[$session_view_key] === true) {
        // Pengguna sudah melihat video ini dalam sesi ini
        echo json_encode(['success' => false, 'message' => 'View count already updated for this session.']);
        exit;
    }

    try {
        $stmt = $db->prepare("UPDATE videos SET views = views + 1 WHERE id = :id");
        $stmt->bindValue(':id', $video_id, PDO::PARAM_STR);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            // Tandai video sebagai sudah dilihat dalam sesi ini
            $_SESSION[$session_view_key] = true;

            // Ambil jumlah tampilan yang telah diperbarui
            $stmt = $db->prepare("SELECT views FROM videos WHERE id = :id");
            $stmt->bindValue(':id', $video_id, PDO::PARAM_STR);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $views = $result['views'];

            echo json_encode(['success' => true, 'message' => 'View count updated.', 'views' => $views]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Video not found.']);
        }
    } catch (PDOException $e) {
        error_log("Error updating views: " . $e->getMessage()); // Log error ke server
        echo json_encode(['success' => false, 'message' => 'Failed to update view count.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>
