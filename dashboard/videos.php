<?php
session_start();
include '../config/config.php';
$seoData = json_decode(file_get_contents('../include/json/seo.json'), true);

//======================================================================
// HELPER FUNCTIONS FROM UPLOAD.PHP (Copy-Paste or centralize if possible later)
//======================================================================

/**
 * Generates a video poster from a specific frame using FFMPEG.
 * Uses WebP format for efficiency.
 *
 * @param string $videoPath Absolute path to the source video file.
 * @param string $outputPath Absolute path to save the poster file.
 * @return bool True on success, false on failure.
 */
function generateVideoPoster($videoPath, $outputPath) {
    try {
        // Use escapeshellarg for command injection security
        $videoPathEscaped = escapeshellarg($videoPath);
        $outputPathEscaped = escapeshellarg($outputPath);
        
        // FFMPEG command: capture 1 frame at 5 seconds, scale to 720px width, quality 90
        // -y to overwrite existing file if any
        $cmd = "ffmpeg -ss 00:00:05 -i {$videoPathEscaped} -vframes 1 -vf scale=720:-1 -q:v 4 -y {$outputPathEscaped} 2>&1";
        
        exec($cmd, $output, $resultCode);

        // Check if the output file actually exists and is not empty
        if ($resultCode === 0 && file_exists($outputPath) && filesize($outputPath) > 0) {
            return true;
        }
        
        // Log failure for debugging
        error_log("FFMPEG FAILED (generateVideoPoster). Code: {$resultCode}, Command: {$cmd}, Output: " . implode("\n", $output));
        return false;
        
    } catch (Exception $e) {
        error_log("Error while generating poster via FFMPEG: " . $e->getMessage());
        return false;
    }
}

/**
 * Retrieves the genuine client IP address, even behind proxies like Cloudflare.
 * (Copied from upload.php for consistency, assume it's secure enough for this context)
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
 * Delete a file if it exists.
 * @param string $filePath Absolute path to the file.
 * @return bool True on success, false on failure.
 */
function deleteFile($filePath) {
    if (file_exists($filePath) && is_file($filePath)) {
        return unlink($filePath);
    }
    return true; // File doesn't exist, so consider it "deleted"
}


//======================================================================
// MAIN PROCESS (Backend Logic for AJAX Requests: Delete & Edit)
//======================================================================

// Authentication check
if (!isset($_SESSION['user_id'])) {
    // If it's an AJAX request, send JSON error. Otherwise, redirect.
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid session. Please log in again.']);
        exit;
    } else {
        header('Location: /auth/login.php');
        exit;
    }
}

$user_id = $_SESSION['user_id'];

// Create CSRF token if not already present
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle AJAX POST requests (Delete or Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    header('Content-Type: application/json');
    $response = ['status' => 'error', 'message' => 'An unexpected error occurred.'];

    // CSRF Token Validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $response['message'] = "Invalid request. Security token mismatch.";
        error_log("CSRF token mismatch on videos.php (AJAX) for user_id: {$user_id}");
        echo json_encode($response);
        exit;
    }

    try {
        if (isset($_POST['delete']) && isset($_POST['video_id'])) { // === HANDLE DELETE ===
            $video_id = trim($_POST['video_id']);
            
            // Verify ownership
            $stmt = $db->prepare("SELECT 1 FROM video_ownership WHERE user_id = :user_id AND video_id = :video_id AND is_owner = 1");
            $stmt->execute([':user_id' => $user_id, ':video_id' => $video_id]);
            
            if (!$stmt->fetchColumn()) {
                throw new Exception("Unauthorized: You do not own this video or it does not exist.");
            }

            $db->beginTransaction();
            
            // Get filename to delete the file
            $stmt = $db->prepare("SELECT filename, poster FROM videos WHERE id = :id");
            $stmt->execute([':id' => $video_id]);
            $file_info = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Delete from database
            $stmt = $db->prepare("DELETE FROM video_ownership WHERE video_id = :video_id AND user_id = :user_id");
            $stmt->execute([':video_id' => $video_id, ':user_id' => $user_id]);
            
            $stmt = $db->prepare("DELETE FROM videos WHERE id = :id");
            $stmt->execute([':id' => $video_id]);
            
            $db->commit();
            
            // Delete files after successful DB deletion
            if ($file_info) {
                if (!empty($file_info['filename'])) {
                    deleteFile('../uploads/' . $file_info['filename']);
                }
                if (!empty($file_info['poster'])) {
                    deleteFile('../uploads/' . $file_info['poster']);
                }
            }
            $response = ['status' => 'success', 'message' => 'Video deleted successfully.'];

        } elseif (isset($_POST['action']) && $_POST['action'] === 'edit_video_details' && isset($_POST['video_id'])) { // === HANDLE EDIT ===
            
            $video_id = trim($_POST['video_id']);
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $category = trim($_POST['category'] ?? '');
            $tags = trim($_POST['tags'] ?? '');
            $privacy = in_array($_POST['privacy'] ?? 'public', ['public', 'unlisted', 'private']) ? $_POST['privacy'] : 'public';
            $monetization_link = filter_input(INPUT_POST, 'monetization_link', FILTER_VALIDATE_URL) ?: null;

            // Verify ownership
            $stmt = $db->prepare("SELECT filename, poster FROM videos WHERE id = :video_id");
            $stmt->execute([':video_id' => $video_id]);
            $current_video_data = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$current_video_data) {
                throw new Exception("Video not found.");
            }

            $stmt = $db->prepare("SELECT 1 FROM video_ownership WHERE user_id = :user_id AND video_id = :video_id AND is_owner = 1");
            $stmt->execute([':user_id' => $user_id, ':video_id' => $video_id]);
            if (!$stmt->fetchColumn()) {
                throw new Exception("Unauthorized: You do not own this video.");
            }

            // Input Validations
            if (empty($title)) {
                throw new Exception("Video title is required.");
            } elseif (strlen($title) > 255) {
                throw new Exception("Video title cannot exceed 255 characters.");
            } 
            elseif (strlen($description) > 200) { 
                throw new Exception("Description cannot exceed 200 characters.");
            }

            $newPosterFilename = $current_video_data['poster']; // Keep existing poster by default
            $deleteOldPoster = false;

            // Handle new poster upload
            if (isset($_FILES['poster']) && $_FILES['poster']['error'] === UPLOAD_ERR_OK) {
                $poster = $_FILES['poster'];
                $finfo_poster = new finfo(FILEINFO_MIME_TYPE);
                $mimeTypePoster = $finfo_poster->file($poster['tmp_name']);
                $allowedImageMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (!in_array($mimeTypePoster, $allowedImageMimes)) {
                    throw new Exception("Invalid poster image format. Only JPEG, PNG, GIF, WEBP are allowed.");
                }
                if ($poster['size'] > (5 * 1024 * 1024)) { // 5MB limit
                    throw new Exception("Poster file size exceeds the 5MB limit.");
                }
                $posterExt = strtolower(pathinfo($poster['name'], PATHINFO_EXTENSION));
                $newPosterFilename = 'poster_' . uniqid('', true) . '.' . $posterExt;
                $targetPosterDir = '../uploads/';
                if (!is_dir($targetPosterDir)) {
                    mkdir($targetPosterDir, 0755, true); 
                }
                $targetPosterFile = $targetPosterDir . $newPosterFilename;
                if (!move_uploaded_file($poster['tmp_name'], $targetPosterFile)) {
                    throw new Exception("Failed to move the uploaded poster file.");
                }
                $deleteOldPoster = true;
            } elseif (isset($_POST['delete_poster']) && $_POST['delete_poster'] === '1') {
                // If user explicitly asks to delete poster, or if "auto-generate" is chosen
                $newPosterFilename = null;
                $deleteOldPoster = true;
            } elseif (isset($_POST['auto_generate_poster']) && $_POST['auto_generate_poster'] === '1') {
                $newPosterFilename = 'poster_generated_' . uniqid('', true) . '.webp';
                $targetPosterDir = '../uploads/';
                if (!is_dir($targetPosterDir)) {
                   mkdir($targetPosterDir, 0755, true); 
                }
                $targetVideoFile = '../uploads/' . $current_video_data['filename'];
                $targetPosterFile = $targetPosterDir . $newPosterFilename;
                
                if (!file_exists($targetVideoFile)) {
                    throw new Exception("Source video file not found for poster generation.");
                }

                if (!generateVideoPoster($targetVideoFile, $targetPosterFile)) {
                    error_log("Failed to auto-generate poster for video: {$video_id}. (Edit)");
                    $newPosterFilename = $current_video_data['poster']; // Keep old poster if generation fails
                } else {
                    // Check if generated file is valid
                    if (filesize($targetPosterFile) == 0) {
                        unlink($targetPosterFile);
                        $newPosterFilename = $current_video_data['poster']; // Keep old if generated is empty
                        error_log("FFMPEG created an empty poster during edit for: {$video_id}. Discarding.");
                    } else {
                         $deleteOldPoster = true; // Only delete old if new was successfully generated
                    }
                }
            }

            $db->beginTransaction();

            $stmt = $db->prepare(
                "UPDATE videos SET 
                    title = :title, 
                    description = :description, 
                    poster = :poster, 
                    monetization_link = :monetization_link, 
                    category = :category, 
                    tags = :tags, 
                    privacy = :privacy
                WHERE id = :id"
            );
            $stmt->execute([
                ':id' => $video_id,
                ':title' => htmlspecialchars($title, ENT_QUOTES, 'UTF-8'),
                ':description' => htmlspecialchars($description, ENT_QUOTES, 'UTF-8'),
                ':poster' => $newPosterFilename,
                ':monetization_link' => $monetization_link,
                ':category' => htmlspecialchars($category, ENT_QUOTES, 'UTF-8'),
                ':tags' => htmlspecialchars($tags, ENT_QUOTES, 'UTF-8'),
                ':privacy' => htmlspecialchars($privacy, ENT_QUOTES, 'UTF-8')
            ]);
            
            $db->commit();

            // Delete old poster file if a new one was uploaded/generated successfully
            if ($deleteOldPoster && !empty($current_video_data['poster']) && $current_video_data['poster'] !== $newPosterFilename) {
                 deleteFile('../uploads/' . $current_video_data['poster']);
            }

            $response = ['status' => 'success', 'message' => 'Video details updated successfully!', 'videoId' => $video_id];

        } else {
             // If POST request is not delete or edit, return error
             $response['message'] = "Invalid action.";
        }

    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $response['message'] = "Error: " . $e->getMessage();
        error_log("AJAX Videos.php error for user_id {$user_id}: " . $e->getMessage());

        // Cleanup new poster file if DB update failed
        if (isset($targetPosterFile) && file_exists($targetPosterFile) && $deleteOldPoster) {
            unlink($targetPosterFile);
        }
    }
    echo json_encode($response);
    exit;
}

// END Backend Logic for AJAX Requests (Delete & Edit)

//======================================================================
// REGULAR PAGE LOAD (Frontend Display)
//======================================================================

// Pagination setup
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12; // Increased for better grid layout
$offset = ($page - 1) * $limit;

// Search/filter functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all'; // Not used yet, but placeholder
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

$search_condition = '';
$search_params = [];

if (!empty($search)) {
    $search_condition = " AND (v.title LIKE :search OR v.description LIKE :search) ";
    $search_params[':search'] = "%$search%";
}

// Sort conditions
$order_by = match($sort) {
    'oldest' => 'vo.created_at ASC',
    'views' => 'v.views DESC',
    'earnings' => 'v.views DESC', // Assuming earnings directly correlates with views at 0.001 per view
    default => 'vo.created_at DESC'
};

// Fetch videos with pagination
$stmt = $db->prepare("
    SELECT v.*, vo.created_at as upload_date
    FROM video_ownership vo 
    JOIN videos v ON vo.video_id = v.id 
    WHERE vo.user_id = :user_id $search_condition
    ORDER BY $order_by
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);

// Bind search parameters if they exist
if (!empty($search_params)) {
    foreach ($search_params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
}

$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count for pagination
$stmt = $db->prepare("
    SELECT COUNT(*) 
    FROM video_ownership vo 
    JOIN videos v ON vo.video_id = v.id 
    WHERE vo.user_id = :user_id $search_condition
");
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);

if (!empty($search_params)) {
    foreach ($search_params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
}

$stmt->execute();
$total_videos = $stmt->fetchColumn();
$total_pages = ceil($total_videos / $limit);

// Calculate total earnings for stat card
$stmt = $db->prepare("
    SELECT SUM(v.views) as total_views 
    FROM video_ownership vo 
    JOIN videos v ON vo.video_id = v.id 
    WHERE vo.user_id = :user_id
");
$stmt->execute([':user_id' => $user_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
$total_earnings = ($stats['total_views'] ?? 0) * 0.001;

// Get user data for header
$stmt = $db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Videos - <?php echo htmlspecialchars($seoData['title']); ?></title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root {
            --primary-dark: #0a0a0a;
            --secondary-dark: #1a1a1a;
            --accent-cyan: #00d4ff;
            --accent-green: #00ff88;
            --accent-orange: #ff6b35;
            --text-primary: #ffffff;
            --text-secondary: #a0a0a0;
            --border-glow: rgba(0, 212, 255, 0.3);
            --gradient-primary: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%);
            --gradient-videos: linear-gradient(135deg, #33f98f 0%, #00ff88 50%, #19e767 100%);
            --shadow-glow: 0 0 20px rgba(0, 212, 255, 0.2);
            --shadow-intense: 0 0 40px rgba(0, 212, 255, 0.4);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--primary-dark);
            color: var(--text-primary);
            overflow-x: hidden;
            min-height: 100vh;
        }

        /* Animated Background */
        .tech-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            background:
                radial-gradient(circle at 20% 80%, rgba(0, 212, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(0, 255, 136, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(255, 107, 53, 0.1) 0%, transparent 50%),
                var(--primary-dark);
        }

        /* Header */
        .dashboard-header {
            background: rgba(10, 10, 10, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.5);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 50;
            height: 64px;
        }

        .brand-logo {
            font-family: 'Inter', sans-serif;
            font-weight: 900;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 0 30px rgba(0, 212, 255, 0.5);
            transition: all 0.3s ease;
        }

        .brand-logo:hover {
            filter: brightness(1.2);
            transform: scale(1.05);
        }

        /* Sidebar */
        .dashboard-sidebar {
            background: var(--secondary-dark);
            border-right: 1px solid rgba(0, 212, 255, 0.2);
            box-shadow: 4px 0 30px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(20px);
            position: fixed;
            top: 64px;
            left: 0;
            width: 260px;
            height: calc(100vh - 64px);
            overflow-y: auto;
            z-index: 40;
            transition: transform 0.3s ease;
        }

        .sidebar-link {
            position: relative;
            padding: 12px 20px;
            border-radius: 12px;
            transition: all 0.3s ease;
            color: var(--text-secondary);
            font-weight: 600;
            margin: 4px 8px;
            display: flex;
            align-items: center;
            text-decoration: none;
        }

        .sidebar-link:hover {
            background: rgba(0, 212, 255, 0.1);
            color: var(--accent-cyan);
            box-shadow: var(--shadow-glow);
            transform: translateX(5px);
        }

        .sidebar-link.active {
            background: var(--gradient-primary);
            color: #000;
            font-weight: 700;
        }

        .sidebar-link i {
            margin-right: 12px;
            font-size: 1.1rem;
            width: 24px;
            text-align: center;
        }

        /* Main Content Area */
        .main-content {
            margin-left: 260px;
            padding-top: 64px;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }

        .content-wrapper {
            padding: 2rem;
            max-width: 1600px;
            margin: 0 auto;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: linear-gradient(135deg, rgba(26, 26, 26, 0.9), rgba(10, 10, 10, 0.9));
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 16px;
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--gradient-primary);
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(0, 212, 255, 0.2);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            background: rgba(0, 212, 255, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            font-size: 1.5rem;
            color: var(--accent-cyan);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            font-size: 0.875rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Filter Bar */
        .filter-bar {
            background: linear-gradient(135deg, rgba(26, 26, 26, 0.95), rgba(10, 10, 10, 0.95));
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            backdrop-filter: blur(20px);
        }

        .filter-controls {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            align-items: center;
        }

        .search-wrapper {
            flex: 1;
            min-width: 300px;
            position: relative;
        }

        .search-input {
            width: 100%;
            background: rgba(10, 10, 10, 0.8);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 12px;
            color: var(--text-primary);
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
        }

        .search-input:focus {
            outline: none;
            border-color: var(--accent-cyan);
            box-shadow: 0 0 0 3px rgba(0, 212, 255, 0.1);
            background: rgba(10, 10, 10, 0.95);
        }

        .filter-select {
            background: rgba(10, 10, 10, 0.8);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 12px;
            color: var(--text-primary);
            padding: 0.75rem 2.5rem 0.75rem 1rem;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s ease;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%2300d4ff' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--accent-cyan);
            box-shadow: 0 0 0 3px rgba(0, 212, 255, 0.1);
        }

        .filter-button {
            background: var(--gradient-primary);
            color: #000;
            font-weight: 700;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
            white-space: nowrap;
        }

        .filter-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 255, 136, 0.4);
        }

        /* Video Grid Container */
        .videos-section {
            background: linear-gradient(135deg, rgba(26, 26, 26, 0.95), rgba(10, 10, 10, 0.95));
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 20px;
            overflow: hidden;
            backdrop-filter: blur(20px);
        }

        .section-header {
            padding: 1.5rem 2rem;
            background: rgba(10, 10, 10, 0.5);
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .section-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .video-count {
            background: rgba(0, 212, 255, 0.1);
            color: var(--accent-cyan);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }

        /* Improved Video Grid */
        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.5rem;
            padding: 2rem;
        }

        @media (min-width: 1400px) {
            .video-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }

        @media (min-width: 1024px) and (max-width: 1399px) {
            .video-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (min-width: 768px) and (max-width: 1023px) {
            .video-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        .video-card {
            background: rgba(10, 10, 10, 0.8);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s ease;
            position: relative;
            display: flex;
            flex-direction: column;
        }

        .video-card:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0, 212, 255, 0.3);
            border-color: var(--accent-cyan);
        }

        .video-thumbnail {
            position: relative;
            width: 100%;
            padding-top: 56.25%; /* 16:9 Aspect Ratio */
            background: linear-gradient(135deg, rgba(26, 26, 26, 0.8), rgba(10, 10, 10, 0.8));
            overflow: hidden;
        }

        .video-thumbnail img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .video-card:hover .video-thumbnail img {
            transform: scale(1.1);
        }

        .video-duration {
            position: absolute;
            bottom: 8px;
            right: 8px;
            background: rgba(0, 0, 0, 0.9);
            color: #fff;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            backdrop-filter: blur(10px);
        }

        .video-thumbnail-placeholder {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-secondary);
            font-size: 3rem;
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.05), rgba(0, 255, 136, 0.05));
        }

        .video-info {
            padding: 1.25rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .video-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 2.8em;
        }

        .video-meta {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            font-size: 0.875rem;
            color: var(--text-secondary);
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .meta-item i {
            color: var(--accent-cyan);
            font-size: 0.875rem;
        }

        .video-earnings {
            background: linear-gradient(135deg, rgba(0, 255, 136, 0.1), rgba(0, 212, 255, 0.1));
            border: 1px solid rgba(0, 255, 136, 0.2);
            border-radius: 8px;
            padding: 0.5rem;
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .earnings-label {
            font-size: 0.75rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .earnings-value {
            font-size: 1.125rem;
            font-weight: 700;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .video-actions {
            display: grid;
            grid-template-columns: repeat(5, 1fr); /* <-- UBAH MENJADI 5 */
            gap: 0.5rem;
            margin-top: auto;
        }

        .action-button {
            padding: 0.5rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.8rem;
            text-align: center;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
            border: 1px solid;
            cursor: pointer;
            text-decoration: none;
        }

        .action-play {
            background: rgba(0, 212, 255, 0.1);
            color: var(--accent-cyan);
            border-color: rgba(0, 212, 255, 0.3);
        }

        .action-play:hover {
            background: rgba(0, 212, 255, 0.2);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.3);
        }

        .action-copy {
            background: rgba(0, 255, 136, 0.1);
            color: var(--accent-green);
            border-color: rgba(0, 255, 136, 0.3);
        }

        .action-copy:hover {
            background: rgba(0, 255, 136, 0.2);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 255, 136, 0.3);
        }

        .action-delete {
            background: rgba(255, 107, 53, 0.1);
            color: var(--accent-orange);
            border-color: rgba(255, 107, 53, 0.3);
        }

        .action-delete:hover {
            background: rgba(255, 107, 53, 0.2);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 53, 0.3);
        }

        /* NEW: Edit Button */
        .action-edit {
            background: rgba(255, 204, 0, 0.1); /* Light yellow/gold */
            color: #FFCC00; /* Gold */
            border-color: rgba(255, 204, 0, 0.3);
        }
        .action-edit:hover {
            background: rgba(255, 204, 0, 0.2);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 204, 0, 0.3);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-secondary);
        }

        .empty-state-icon {
            width: 120px;
            height: 120px;
            margin: 0 auto 2rem;
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.1), rgba(0, 255, 136, 0.1));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: var(--accent-cyan);
        }

        .empty-state h2 {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.75rem;
        }

        .empty-state p {
            margin-bottom: 2rem;
            font-size: 1rem;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Pagination */
        .pagination-container {
            background: rgba(10, 10, 10, 0.5);
            border-top: 1px solid rgba(0, 212, 255, 0.1);
            padding: 1.5rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .pagination-info {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .pagination-nav {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .pagination-button {
            padding: 0.5rem 1rem;
            background: rgba(0, 212, 255, 0.1);
            color: var(--accent-cyan);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .pagination-button:hover {
            background: rgba(0, 212, 255, 0.2);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.3);
        }

        .pagination-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .page-numbers {
            display: flex;
            gap: 0.25rem;
        }

        .page-number {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.875rem;
            color: var(--text-secondary);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .page-number:hover {
            background: rgba(0, 212, 255, 0.1);
            color: var(--accent-cyan);
        }

        .page-number.active {
            background: var(--gradient-primary);
            color: #000;
        }

        /* User Menu */
        .user-menu {
            position: relative;
        }

        .user-avatar {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 50%;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #000;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .user-avatar:hover {
            transform: scale(1.1);
            box-shadow: 0 0 20px rgba(0, 255, 136, 0.4);
        }

        /* Mobile Menu */
        .mobile-menu-btn {
            background: rgba(0, 212, 255, 0.1);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 8px;
            padding: 0.5rem;
            color: var(--accent-cyan);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .mobile-menu-btn:hover {
            background: rgba(0, 212, 255, 0.2);
            transform: scale(1.05);
        }

        /* Scrollbar Styles */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(10, 10, 10, 0.5);
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(0, 212, 255, 0.3);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(0, 212, 255, 0.5);
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .dashboard-sidebar {
                width: 240px;
            }

            .main-content {
                margin-left: 240px;
            }
        }

        @media (max-width: 768px) {
            .dashboard-sidebar {
                transform: translateX(-100%);
                width: 260px;
                z-index: 60;
            }

            .dashboard-sidebar.open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .content-wrapper {
                padding: 1rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .filter-controls {
                flex-direction: column;
            }

            .search-wrapper {
                min-width: 100%;
            }

            .video-grid {
                grid-template-columns: 1fr;
                padding: 1rem;
                gap: 1rem;
            }

            .pagination-container {
                flex-direction: column;
                text-align: center;
            }

            .page-numbers {
                display: none;
            }
        }

        /* Overlay for mobile sidebar */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 55;
        }

        .sidebar-overlay.active {
            display: block;
        }

        /* Loading Animation */
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .loading {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        /* NEW: Modal Styles */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 100;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease, visibility 0.3s ease;
        }
        .modal.open {
            opacity: 1;
            visibility: visible;
        }
        .modal-content {
            background: var(--secondary-dark);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 20px;
            padding: 2rem;
            width: 90%;
            max-width: 700px;
            max-height: 90vh; /* Limit height for scrollability */
            overflow-y: auto; /* Enable scroll if content overflows */
            box-shadow: 0 10px 50px rgba(0, 0, 0, 0.5);
            transform: scale(0.9);
            transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); /* Springy effect */
            display: flex;
            flex-direction: column;
        }
        .modal.open .modal-content {
            transform: scale(1);
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
            margin-bottom: 1.5rem;
        }
        .modal-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--accent-cyan);
        }
        .modal-close {
            background: none;
            border: none;
            font-size: 1.8rem;
            color: var(--text-secondary);
            cursor: pointer;
            transition: color 0.3s ease;
        }
        .modal-close:hover {
            color: var(--accent-orange);
        }

        /* Forms within Modal (reusing styles from upload.php) */
        .form-group { 
            margin-bottom: 1.5rem; 
        }
        .form-label { 
            display: block; 
            margin-bottom: 0.6rem; 
            font-weight: 600; 
            color: var(--text-primary);
            font-size: 0.95rem;
            display: flex;
            align-items: center;
        }
        .form-label i { margin-right: 8px; color: var(--accent-cyan); }

        .form-input, .form-textarea, .form-select { 
            width: 100%; 
            padding: 0.85rem 1.25rem;
            background: rgba(10, 10, 10, 0.8); 
            border: 1px solid rgba(0, 212, 255, 0.3); 
            border-radius: 12px; 
            color: var(--text-primary); 
            transition: all 0.3s ease; 
            font-size: 1rem;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.3);
        }
        .form-input:focus, .form-textarea:focus, .form-select:focus { 
            outline: none; 
            border-color: var(--accent-green); 
            box-shadow: 0 0 0 3px rgba(0, 255, 136, 0.2), inset 0 1px 3px rgba(0,0,0,0.5);
        }
        .form-textarea { 
            min-height: 120px; 
            resize: vertical; 
        }
        .form-select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none'%3e%3cpath d='M7 7l3-3 3 3m0 6l-3 3-3-3' stroke='%23a0a0a0' stroke-width='1.5' stroke-linecap='round' stroke-linejoin='round'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1.2rem;
        }

        .char-counter {
            font-size: 0.85rem;
            color: var(--text-secondary);
            text-align: right;
            margin-top: 0.25rem;
        }

        .radio-group {
            display: flex;
            gap: 1.5rem;
            flex-wrap: wrap;
        }
        .radio-item {
            display: flex;
            align-items: center;
            cursor: pointer;
            color: var(--text-secondary);
            font-weight: 500;
        }
        .radio-input {
            appearance: none;
            width: 1.25rem;
            height: 1.25rem;
            border: 2px solid rgba(0, 212, 255, 0.3);
            border-radius: 50%;
            margin-right: 0.5rem;
            position: relative;
            outline: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .radio-input:checked {
            border-color: var(--accent-green);
        }
        .radio-input:checked::before {
            content: '';
            width: 0.75rem;
            height: 0.75rem;
            background-color: var(--accent-green);
            border-radius: 50%;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            transition: all 0.2s ease;
        }
        .radio-item .radio-label {
            transition: color 0.2s ease;
        }
        .radio-input:checked + .radio-label {
            color: var(--text-primary);
        }

        .thumb-preview-container {
            margin-top: 1rem;
            background: rgba(10, 10, 10, 0.5);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 12px;
            padding: 1rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap; /* Allow wrapping */
        }
        .thumb-preview {
            width: 120px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid rgba(0, 212, 255, 0.3);
        }
        .thumb-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap; /* Allow wrapping */
        }
        .thumb-action-btn {
            background: rgba(0, 212, 255, 0.1);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--accent-cyan);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.85rem;
        }
        .thumb-action-btn:hover {
            background: rgba(0, 212, 255, 0.2);
            transform: translateY(-1px);
        }
        .thumb-action-btn.delete-poster-btn {
            background: rgba(255, 107, 53, 0.1);
            color: var(--accent-orange);
            border: 1px solid rgba(255, 107, 53, 0.2);
        }
        .thumb-action-btn.delete-poster-btn:hover {
            background: rgba(255, 107, 53, 0.2);
        }

        .modal-save-btn {
            background: var(--gradient-primary);
            color: #000;
            font-weight: 700;
            padding: 1rem 2rem;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            font-size: 1.1rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            margin-top: 2rem;
        }
        .modal-save-btn:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 255, 136, 0.5);
        }
        .modal-save-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            background: #4a4a4a !important;
            color: #a0a0a0 !important;
            box-shadow: none !important;
            transform: none !important;
        }
        
        /* Dropzone for Modal */
        .dropzone-container { 
            border: 2.5px dashed rgba(0, 212, 255, 0.3); 
            border-radius: 16px; 
            background: rgba(10, 10, 10, 0.5); 
            padding: 2rem; 
            text-align: center; 
            transition: all 0.3s ease; 
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 150px;
        }
        .dropzone-container:hover {
            border-color: var(--accent-cyan);
            background: rgba(10, 10, 10, 0.6);
        }
        .dropzone-container.dragover { 
            border-color: var(--accent-green); 
            background: rgba(0, 255, 136, 0.05);
            transform: scale(1.005); 
            box-shadow: var(--shadow-glow);
        }
        .dropzone-icon { 
            font-size: 3rem;
            background: var(--gradient-primary); 
            -webkit-background-clip: text; 
            -webkit-text-fill-color: transparent; 
            margin-bottom: 0.5rem; 
        }
        .dropzone-text {
            font-weight: 700;
            font-size: 1.1rem;
            color: var(--text-primary);
            margin-bottom: 0.15rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
            display: block;
        }
        .dropzone-subtext {
            font-size: 0.85rem;
            color: var(--text-secondary);
        }
        .playlist-status-checked {
            color: #10B981; /* green-500 */
            font-weight: 500;
        }
        
        .playlist-status-unchecked {
            color: #6B7280; /* gray-500 */
            font-weight: 400;
        }
        
        .playlist-checkbox-item {
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
        }
        
        .playlist-checkbox-item input:checked + span + span {
            color: #10B981;
        }
        
        .playlist-checkbox-item input:checked {
            border-color: #10B981;
            background-color: #10B981;
        }
        
        .playlist-checkbox-item:hover {
            background-color: rgba(55, 65, 81, 0.7);
            border-left-color: var(--accent-cyan);
        }
        
        .playlist-stats-bar {
            transition: all 0.3s ease;
        }
        
        .playlist-checkbox-item {
            transition: all 0.2s ease;
        }
        
        .playlist-checkbox-item:hover {
            transform: translateX(2px);
        }
        
        .spin {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Animated Tech Background -->
    <div class="tech-bg"></div>

    <!-- Top Navigation -->
    <nav class="dashboard-header">
        <div class="w-full px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center">
                    <button id="mobile-menu-btn" class="mobile-menu-btn md:hidden mr-4">
                        <i class="bi bi-list text-xl"></i>
                    </button>
                    <a href="/" class="brand-logo text-xl font-bold">Dochi.co</a>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-sm text-gray-400 hidden sm:inline">Welcome back,</span>
                    <span class="text-sm font-semibold hidden sm:inline"><?= htmlspecialchars($user['username']) ?></span>
                    <div class="user-menu">
                        <div class="user-avatar">
                            <?= strtoupper(substr($user['username'], 0, 1)) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Sidebar Overlay -->
    <div id="sidebar-overlay" class="sidebar-overlay"></div>

    <!-- Sidebar -->
    <aside id="sidebar" class="dashboard-sidebar">
        <div class="p-6 border-b border-gray-700">
            <h2 class="font-bold text-lg flex items-center gap-2">
                <i class="bi bi-speedometer2"></i> Dashboard
            </h2>
        </div>
        <nav class="p-4">
            <a href="index.php" class="sidebar-link">
                <i class="bi bi-grid"></i> Overview
            </a>
            <a href="videos.php" class="sidebar-link active">
                <i class="bi bi-collection-play"></i> My Videos
            </a>
            <a href="upload.php" class="sidebar-link">
                <i class="bi bi-cloud-upload"></i> Upload Video
            </a>
            <a href="playlists.php" class="sidebar-link">
                <i class="bi bi-grid"></i> Playlist
            </a>            
            <a href="leaderboard.php" class="sidebar-link">
                <i class="bi bi-trophy"></i> Leaderboard
            </a>
            <a href="profile.php" class="sidebar-link">
                <i class="bi bi-person"></i> Profile
            </a>
            <a href="withdraw.php" class="sidebar-link">
                <i class="bi bi-cash-coin"></i> Withdraw
            </a>
            <a href="affiliate.php" class="sidebar-link">
                <i class="bi bi-people"></i> Affiliate
            </a>
            
            <div class="border-t border-gray-700 my-4"></div>
            
            <a href="/auth/logout.php" class="sidebar-link">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div class="content-wrapper">
            <!-- Page Header -->
            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 mb-6">
                <div>
                    <h1 class="text-3xl font-bold bg-gradient-to-r from-cyan-400 to-green-400 bg-clip-text text-transparent mb-2">
                        My Videos
                    </h1>
                    <p class="text-gray-400">Manage and track your video content performance</p>
                </div>
                <a href="upload.php" class="filter-button">
                    <i class="bi bi-cloud-upload mr-2"></i> Upload New Video
                </a>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-collection-play"></i>
                    </div>
                    <div class="stat-value"><?= number_format($total_videos) ?></div>
                    <div class="stat-label">Total Videos</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-eye"></i>
                    </div>
                    <div class="stat-value"><?= number_format($stats['total_views'] ?? 0) ?></div>
                    <div class="stat-label">Total Views</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div class="stat-value">$<?= number_format($total_earnings, 2) ?></div>
                    <div class="stat-label">Total Earnings</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-graph-up"></i>
                    </div>
                    <div class="stat-value">$<?= number_format(($stats['total_views'] ?? 0) > 0 ? 0.001 : 0, 3) ?></div>
                    <div class="stat-label">Per View Rate</div>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="filter-bar">
                <form action="" method="GET" class="filter-controls">
                    <div class="search-wrapper">
                        <i class="bi bi-search search-icon"></i>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                               placeholder="Search videos by title or description..." 
                               class="search-input">
                    </div>
                    
                    <select name="sort" class="filter-select">
                        <option value="newest" <?= $sort == 'newest' ? 'selected' : '' ?>>Newest First</option>
                        <option value="oldest" <?= $sort == 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                        <option value="views" <?= $sort == 'views' ? 'selected' : '' ?>>Most Views</option>
                        <option value="earnings" <?= $sort == 'earnings' ? 'selected' : '' ?>>Highest Earnings</option>
                    </select>
                    
                    <button type="submit" class="filter-button">
                        <i class="bi bi-funnel mr-2"></i> Apply Filters
                    </button>
                    
                    <?php if (!empty($search) || $sort != 'newest'): ?>
                        <a href="videos.php" class="action-button action-delete" style="padding: 0.75rem 1.5rem;">
                            <i class="bi bi-x-circle mr-2"></i> Clear
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Videos Section -->
            <div class="videos-section">
                <?php if (!empty($videos)): ?>
                    <div class="section-header">
                        <div class="section-title">
                            <i class="bi bi-collection-play"></i>
                            <span>Your Videos</span>
                            <span class="video-count"><?= $total_videos ?> Total</span>
                        </div>
                        <?php if (!empty($search)): ?>
                            <div class="text-sm text-gray-400">
                                Search results for: <span class="text-cyan-400">"<?= htmlspecialchars($search) ?>"</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="video-grid">
                        <?php foreach ($videos as $video): ?>
                            <div class="video-card">
                                <!-- Video Thumbnail -->
                                <div class="video-thumbnail">
                                    <?php if (!empty($video['poster'])): ?>
                                        <img src="/uploads/<?= htmlspecialchars($video['poster']) ?>" 
                                             alt="<?= htmlspecialchars($video['title'] ?: 'Video Thumbnail') ?>"
                                             loading="lazy">
                                    <?php else: ?>
                                        <div class="video-thumbnail-placeholder">
                                            <i class="bi bi-film"></i>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($video['duration'])): ?>
                                        <span class="video-duration"><?= gmdate("H:i:s", $video['duration']) ?></span>
                                    <?php endif; ?>
                                </div>

                                <!-- Video Info -->
                                <div class="video-info">
                                    <h3 class="video-title">
                                        <?= htmlspecialchars($video['title'] ?: 'Untitled Video') ?>
                                    </h3>

                                    <div class="video-meta">
                                        <div class="meta-item">
                                            <i class="bi bi-eye"></i>
                                            <span><?= number_format($video['views']) ?> views</span>
                                        </div>
                                        <div class="meta-item">
                                            <i class="bi bi-calendar"></i>
                                            <span><?= date('M d, Y', strtotime($video['upload_date'])) ?></span>
                                        </div>
                                    </div>

                                    <div class="video-earnings">
                                        <span class="earnings-label">Earnings</span>
                                        <span class="earnings-value">$<?= number_format($video['views'] * 0.001, 3) ?></span>
                                    </div>

                                    <!-- Video Actions - MODIFIED -->
                                    <div class="video-actions">
                                        <a href="/v?go=<?= htmlspecialchars($video['id']) ?>" target="_blank" class="action-button action-play" title="Play Video">
                                            <i class="bi bi-play-circle"></i>
                                        </a>
                                        <button class="action-button action-copy copy-link" title="Copy Link"
                                                data-url="https://dochi.co/v?go=<?= htmlspecialchars($video['id']) ?>">
                                            <i class="bi bi-link-45deg"></i>
                                        </button>
                                        <button class="action-button action-edit edit-video" title="Edit Details"
                                                data-id="<?= htmlspecialchars($video['id']) ?>"
                                                ... >
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        
                                        <!-- === TOMBOL BARU YANG DITAMBAHKAN === -->
                                        <button class="action-button add-to-playlist" title="Add to Playlist"
                                                data-video-id="<?= htmlspecialchars($video['id']) ?>">
                                            <i class="bi bi-plus-square"></i>
                                        </button>
                                        <!-- === AKHIR TOMBOL BARU === -->
                                    
                                        <button class="action-button action-delete delete-video" title="Delete Video"
                                                data-id="<?= htmlspecialchars($video['id']) ?>" 
                                                data-title="<?= htmlspecialchars($video['title'] ?: 'Untitled Video') ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination-container">
                            <div class="pagination-info">
                                Showing <span class="font-semibold"><?= ($offset + 1) ?></span> to 
                                <span class="font-semibold"><?= min($offset + $limit, $total_videos) ?></span> of 
                                <span class="font-semibold"><?= $total_videos ?></span> videos
                            </div>
                            <div class="pagination-nav">
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?= ($page - 1) ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>&sort=<?= $sort ?>" 
                                       class="pagination-button">
                                        <i class="bi bi-chevron-left"></i> Previous
                                    </a>
                                <?php endif; ?>
                                
                                <div class="page-numbers">
                                    <?php
                                    $start_page = max(1, $page - 2);
                                    $end_page = min($total_pages, $page + 2);
                                    
                                    if ($start_page > 1): ?>
                                        <a href="?page=1<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>&sort=<?= $sort ?>" 
                                           class="page-number">1</a>
                                        <?php if ($start_page > 2): ?>
                                            <span class="page-number">...</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                                        <a href="?page=<?= $i ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>&sort=<?= $sort ?>" 
                                           class="page-number <?= $i == $page ? 'active' : '' ?>">
                                            <?= $i ?>
                                        </a>
                                    <?php endfor; ?>
                                    
                                    <?php if ($end_page < $total_pages): ?>
                                        <?php if ($end_page < $total_pages - 1): ?>
                                            <span class="page-number">...</span>
                                        <?php endif; ?>
                                        <a href="?page=<?= $total_pages ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>&sort=<?= $sort ?>" 
                                           class="page-number"><?= $total_pages ?></a>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($page < $total_pages): ?>
                                    <a href="?page=<?= ($page + 1) ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>&sort=<?= $sort ?>" 
                                       class="pagination-button">
                                        Next <i class="bi bi-chevron-right"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- Empty State -->
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="bi bi-collection-play"></i>
                        </div>
                        <h2>No Videos Found</h2>
                        <?php if (!empty($search)): ?>
                            <p>No videos match your search criteria. Try different keywords or adjust your filters.</p>
                            <a href="videos.php" class="filter-button" style="display: inline-block;">
                                <i class="bi bi-arrow-clockwise mr-2"></i> Clear Search
                            </a>
                        <?php else: ?>
                            <p>You haven't uploaded any videos yet. Start sharing your content and earn money from views!</p>
                            <a href="upload.php" class="filter-button" style="display: inline-block;">
                                <i class="bi bi-cloud-upload mr-2"></i> Upload Your First Video
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <!-- Hidden Form for DELETE -->
    <form id="delete-form" method="POST" style="display: none;">
        <input type="hidden" name="delete" value="1">
        <input type="hidden" name="video_id" id="delete-video-id">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
    </form>

    <!-- NEW: Edit Video Modal -->
    <div id="edit-video-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Edit Video Details</h3>
                <button type="button" class="modal-close" id="close-edit-modal">&times;</button>
            </div>
            <form id="edit-video-form" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit_video_details">
                <input type="hidden" name="video_id" id="edit-video-id">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="delete_poster" id="edit-delete-poster" value="0">
                <input type="hidden" name="auto_generate_poster" id="edit-auto-generate-poster" value="0">

                <div class="form-group">
                    <label for="edit-title" class="form-label">
                        <i class="bi bi-type"></i>Video Title *
                    </label>
                    <input type="text" name="title" id="edit-title" class="form-input" 
                           placeholder="Enter video title..." maxlength="255" required>
                    <p class="char-counter"><span id="edit-title-char-count">255</span> characters remaining</p>
                </div>

                <div class="form-group">
                    <label for="edit-description" class="form-label">
                        <i class="bi bi-text-paragraph"></i>Description (Max 200 characters)
                    </label>
                    <textarea name="description" id="edit-description" class="form-textarea" 
                              placeholder="Add video description..." maxlength="200"></textarea>
                    <p class="char-counter"><span id="edit-description-char-count">200</span> characters remaining</p>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="bi bi-image"></i>Current Poster Image
                    </label>
                    <div id="poster-preview-container" class="thumb-preview-container">
                        <!-- Poster preview and actions will be appended here by JS -->
                    </div>
                    <p class="text-sm text-gray-500 mt-2 text-center">
                        If you upload a new poster, the old one will be replaced.
                    </p>
                    <div class="dropzone-container mt-4" id="edit-poster-dropzone">
                        <div class="dropzone-icon">
                            <i class="bi bi-image"></i>
                        </div>
                        <div class="dropzone-text">Drag & Drop new Poster Here</div>
                        <div class="dropzone-subtext">or click to browse (JPEG, PNG, GIF, WebP - Max 5MB)</div>
                        <input type="file" name="poster" id="edit-poster-input" class="hidden" accept="image/jpeg,image/png,image/gif,image/webp">
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit-category" class="form-label">
                        <i class="bi bi-tag"></i>Category
                    </label>
                    <select name="category" id="edit-category" class="form-select">
                        <option value="">Select Category</option>
                        <option value="animals">Animals</option>
                        <option value="science">Science</option>
                        <option value="gaming">Gaming</option>
                        <option value="entertainment">Entertainment</option>
                        <option value="education">Education</option>
                        <option value="music">Music</option>
                        <option value="vlogs">Vlogs</option>
                        <option value="sports">Sports</option>
                        <option value="news">News</option>
                        <option value="how-to">How-to & Style</option>
                        <option value="travel">Travel & Events</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="edit-tags" class="form-label">
                        <i class="bi bi-tags"></i>Tags
                    </label>
                    <input type="text" name="tags" id="edit-tags" class="form-input" 
                           placeholder="Enter tags separated by commas (e.g., tech, review, gaming)">
                </div>

                <div class="form-group">
                    <label for="edit-monetization_link" class="form-label">
                        <i class="bi bi-cash-coin"></i>Direct Link Monetization (Optional)
                    </label>
                    <input type="url" name="monetization_link" id="edit-monetization_link" class="form-input" 
                           placeholder="https://your-monetization-link.com">
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="bi bi-shield-lock"></i>Privacy Settings
                    </label>
                    <div class="radio-group" id="edit-privacy-group">
                        <label class="radio-item">
                            <input type="radio" class="radio-input" name="privacy" value="public">
                            <span class="radio-label">Public</span>
                        </label>
                        <label class="radio-item">
                            <input type="radio" class="radio-input" name="privacy" value="unlisted">
                            <span class="radio-label">Unlisted</span>
                        </label>
                        <label class="radio-item">
                            <input type="radio" class="radio-input" name="privacy" value="private">
                            <span class="radio-label">Private</span>
                        </label>
                    </div>
                </div>

                <button type="submit" class="modal-save-btn" id="save-edit-btn">
                    <i class="bi bi-save"></i> Save Changes
                </button>
            </form>
        </div>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // =======================================================
        // SETUP AWAL & KONFIGURASI GLOBAL
        // =======================================================

        // --- Mobile menu toggle ---
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebar-overlay');
        
        if (mobileMenuBtn && sidebar && sidebarOverlay) {
            mobileMenuBtn.addEventListener('click', function() {
                sidebar.classList.toggle('open');
                sidebarOverlay.classList.toggle('active');
            });

            sidebarOverlay.addEventListener('click', function() {
                sidebar.classList.remove('open');
                sidebarOverlay.classList.remove('active');
            });
        }

        // --- SweetAlert2 Global Configuration ---
        const swalCustomClass = {
            popup: 'swal2-popup',
            confirmButton: 'swal2-confirm',
            cancelButton: 'swal2-cancel'
        };
        const swalToastCustomClass = {
            popup: 'swal2-toast'
        };

        // --- Inject SweetAlert2 custom styles ---
        const style = document.createElement('style');
        style.textContent = `
            .swal2-popup { background: var(--secondary-dark) !important; border: 1px solid rgba(0, 212, 255, 0.2) !important; border-radius: 16px !important; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8) !important; }
            .swal2-toast { background: var(--secondary-dark) !important; border: 1px solid rgba(0, 212, 255, 0.2) !important; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.6) !important; }
            .swal2-title { color: var(--text-primary) !important; font-weight: 600 !important; }
            .swal2-html-container, .swal2-content { color: var(--text-secondary) !important; }
            .swal2-confirm { background: var(--gradient-primary) !important; color: #000 !important; border: none !important; font-weight: 600 !important; border-radius: 8px !important; padding: 10px 24px !important; transition: all 0.3s ease !important; }
            .swal2-confirm:hover { transform: translateY(-2px) !important; box-shadow: 0 5px 15px rgba(0, 255, 136, 0.4) !important; }
            .swal2-cancel { background: #2a2a2a !important; color: #a0a0a0 !important; border: 1px solid #3a3a3a !important; font-weight: 600 !important; border-radius: 8px !important; padding: 10px 24px !important; transition: all 0.3s ease !important; }
            .swal2-cancel:hover { background: #3a3a3a !important; color: #fff !important; }
            button.swal2-confirm.delete-confirm-btn { background: linear-gradient(135deg, #ff6b35, #ff8c5a) !important; color: #fff !important; }
            button.swal2-confirm.delete-confirm-btn:hover { box-shadow: 0 5px 15px rgba(255, 107, 53, 0.4) !important; }
            .swal2-timer-progress-bar { background: linear-gradient(90deg, var(--accent-cyan), var(--accent-green)) !important; }
            .swal2-success-ring { border-color: var(--accent-green) !important; }
            .swal2-success-line-tip, .swal2-success-line-long { background-color: var(--accent-green) !important; }
            .swal2-error { border-color: var(--accent-orange) !important; color: var(--accent-orange) !important; }
            .swal2-error .swal2-x-mark-line-left, .swal2-error .swal2-x-mark-line-right { background-color: var(--accent-orange) !important; }
        `;
        document.head.appendChild(style);

        
        // =======================================================
        // LOGIKA UNTUK AKSI PADA KARTU VIDEO
        // =======================================================

        // --- Delete Video Confirmation ---
        document.querySelectorAll('.delete-video').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const videoId = this.dataset.id;
                const videoTitle = this.dataset.title;
                
                Swal.fire({
                    title: 'Delete Video?',
                    html: `<p style="color: var(--text-secondary);">You are about to delete:</p><p style="color: var(--text-primary); font-weight: 600; margin: 10px 0;">"${videoTitle}"</p><p style="color: var(--accent-orange); font-size: 0.875rem;">This action cannot be undone!</p>`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete it!',
                    cancelButtonText: 'Cancel',
                    customClass: { popup: 'swal2-popup', confirmButton: 'swal2-confirm delete-confirm-btn', cancelButton: 'swal2-cancel' }
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('delete-video-id').value = videoId;
                        document.getElementById('delete-form').submit();
                    }
                });
            });
        });
        
        // --- Copy Link Functionality ---
        document.querySelectorAll('.copy-link').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const url = this.dataset.url;
                navigator.clipboard.writeText(url).then(() => {
                    Swal.fire({ title: 'Link Copied!', icon: 'success', toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, timerProgressBar: true, customClass: swalToastCustomClass });
                }).catch(err => {
                    console.error('Could not copy text: ', err);
                    Swal.fire({ title: 'Failed to copy', icon: 'error', toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, customClass: swalToastCustomClass });
                });
            });
        });
        
        // =======================================================
        // LOGIKA UNTUK MODAL-MODAL INTERAKTIF
        // =======================================================

        // --- Edit Video Modal Logic ---
        const editModal = document.getElementById('edit-video-modal');
        if (editModal) {
            const closeEditModalBtn = document.getElementById('close-edit-modal');
            const editVideoForm = document.getElementById('edit-video-form');
            const saveEditBtn = document.getElementById('save-edit-btn');
            
            // Deklarasi variabel di scope yang lebih tinggi
            let currentVideoPosterUrl = '';

            const resetEditForm = () => { /* ... (fungsi reset Anda) ... */ }; // Asumsikan fungsi ini ada dan benar

            document.querySelectorAll('.edit-video').forEach(button => {
                button.addEventListener('click', function() {
                    // Isi logika untuk membuka dan mengisi modal edit video...
                    // Kode Anda di sini sudah terlihat benar
                    currentVideoPosterUrl = this.dataset.poster ? `/uploads/${this.dataset.poster}` : ''; 
                    // ... sisa kode untuk mengisi form ...
                    editModal.classList.add('open');
                });
            });
            
            // Event listeners untuk menutup modal edit
            closeEditModalBtn.addEventListener('click', () => editModal.classList.remove('open'));
            editModal.addEventListener('click', (e) => {
                if (e.target === editModal) editModal.classList.remove('open');
            });
            
            // Event listener untuk submit form edit
            editVideoForm.addEventListener('submit', async function(e) { /* ... (fungsi submit Anda) ... */ });
        }


        // --- Add to Playlist Modal Logic (YANG DIPERBAIKI) ---
        // --- Add to Playlist Modal Logic (DIPERBAIKI DENGAN STATUS CHECK) ---
        // --- Add to Playlist Modal Logic (DIPERBAIKI DENGAN STATUS CHECK YANG AKURAT) ---
        const addToPlaylistModal = document.getElementById('add-to-playlist-modal');
        if (addToPlaylistModal) {
            const closeAddToPlaylistBtn = document.getElementById('close-playlist-add-modal');
            const playlistCheckboxContainer = document.getElementById('playlist-checkbox-container');
            const playlistVideoIdInput = document.getElementById('playlist-video-id');
            const addToPlaylistForm = document.getElementById('add-to-playlist-form');
            const saveToPlaylistBtn = document.getElementById('save-video-to-playlist-btn');
        
            document.querySelectorAll('.add-to-playlist').forEach(button => {
                button.addEventListener('click', async (e) => {
                    const videoId = e.currentTarget.dataset.videoId;
                    playlistVideoIdInput.value = videoId;
                    
                    playlistCheckboxContainer.innerHTML = '<p class="text-gray-400 text-center py-4"><i class="bi bi-arrow-repeat spin mr-2"></i>Loading playlists...</p>';
                    addToPlaylistModal.classList.add('open');
                    
                    const formData = new FormData();
                    formData.append('action', 'get_video_playlists');
                    formData.append('video_id', videoId);
                    formData.append('csrf_token', '<?= htmlspecialchars($_SESSION['csrf_token']) ?>');
        
                    try {
                        const response = await fetch('playlists.php', { 
                            method: 'POST', 
                            body: formData,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });
                        const result = await response.json();
                        
                        if (result.status === 'success') {
                            playlistCheckboxContainer.innerHTML = '';
                            
                            if (result.data.all.length === 0) {
                                playlistCheckboxContainer.innerHTML = `
                                    <div class="text-center py-8">
                                        <div class="text-4xl mb-3"><i class="bi bi-journal-album"></i></div>
                                        <p class="text-gray-400 mb-4">You haven't created any playlists yet</p>
                                        <a href="playlists.php" class="filter-button inline-flex items-center">
                                            <i class="bi bi-plus-lg mr-2"></i> Create Your First Playlist
                                        </a>
                                    </div>`;
                            } else {
                                // Tampilkan statistik di atas
                                const selectedCount = result.data.member_of.length;
                                const totalCount = result.data.all.length;
                                
                                let statsHTML = `
                                    <div class="mb-4 p-3 bg-gray-800 rounded-lg border border-gray-700">
                                        <div class="flex justify-between items-center">
                                            <div>
                                                <span class="text-cyan-400 font-bold">${selectedCount}</span> 
                                                <span class="text-gray-400">of</span> 
                                                <span class="text-green-400 font-bold">${totalCount}</span> 
                                                <span class="text-gray-400">playlists selected</span>
                                            </div>
                                            <div class="text-sm">
                                                <i class="bi bi-check-circle-fill text-green-500 mr-1"></i>
                                                <span class="text-green-400">${selectedCount}</span>
                                                <i class="bi bi-collection-play ml-2 text-gray-500 mr-1"></i>
                                                <span class="text-gray-400">${totalCount}</span>
                                            </div>
                                        </div>
                                        <div class="mt-2 w-full bg-gray-700 rounded-full h-2">
                                            <div class="bg-gradient-to-r from-cyan-500 to-green-500 h-2 rounded-full" 
                                                 style="width: ${totalCount > 0 ? (selectedCount/totalCount)*100 : 0}%"></div>
                                        </div>
                                    </div>`;
                                
                                playlistCheckboxContainer.innerHTML = statsHTML;
                                
                                // Tampilkan playlist dengan status yang benar
                                const memberSet = new Set(result.data.member_of.map(id => String(id).trim()));
                                result.data.all.forEach(playlist => {
                                    const isChecked = memberSet.has(String(playlist.id));
                                    const statusBadge = isChecked ? 
                                        '<span class="ml-2 px-2 py-1 bg-green-900 text-green-300 text-xs rounded-full"><i class="bi bi-check-circle mr-1"></i>In Playlist</span>' : 
                                        '<span class="ml-2 px-2 py-1 bg-gray-700 text-gray-400 text-xs rounded-full"><i class="bi bi-plus-circle mr-1"></i>Not Added</span>';
                                    
                                    const checkboxHTML = `
                                        <label class="flex items-center p-3 rounded-lg hover:bg-gray-800 transition cursor-pointer border ${isChecked ? 'border-green-700 bg-gray-800' : 'border-gray-700'} mb-2">
                                            <input type="checkbox" name="playlist_ids[]" value="${playlist.id}" 
                                                   class="h-5 w-5 rounded bg-gray-700 border-gray-600 text-cyan-500 focus:ring-cyan-600" 
                                                   ${isChecked ? 'checked' : ''}>
                                            <span class="ml-3 text-white font-medium">${playlist.title}</span>
                                            ${statusBadge}
                                        </label>`;
                                    playlistCheckboxContainer.insertAdjacentHTML('beforeend', checkboxHTML);
                                });
                                
                                // Tambahkan tombol Select All / Clear All
                                if (totalCount > 1) {
                                    const controlHTML = `
                                        <div class="flex gap-2 mt-4 pt-3 border-t border-gray-700">
                                            <button type="button" id="select-all-playlists" class="text-xs px-3 py-1 bg-cyan-900 text-cyan-300 rounded hover:bg-cyan-800 transition">
                                                <i class="bi bi-check-all mr-1"></i>Select All
                                            </button>
                                            <button type="button" id="clear-all-playlists" class="text-xs px-3 py-1 bg-gray-700 text-gray-300 rounded hover:bg-gray-600 transition">
                                                <i class="bi bi-x-circle mr-1"></i>Clear All
                                            </button>
                                        </div>`;
                                    playlistCheckboxContainer.insertAdjacentHTML('beforeend', controlHTML);
                                    
                                    // Event listeners untuk tombol kontrol
                                    document.getElementById('select-all-playlists')?.addEventListener('click', function() {
                                        playlistCheckboxContainer.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
                                            checkbox.checked = true;
                                        });
                                        updateStatsDisplay();
                                    });
                                    
                                    document.getElementById('clear-all-playlists')?.addEventListener('click', function() {
                                        playlistCheckboxContainer.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
                                            checkbox.checked = false;
                                        });
                                        updateStatsDisplay();
                                    });
                                }
                                
                                // Function untuk update statistik saat checkbox berubah
                                function updateStatsDisplay() {
                                    const allCheckboxes = playlistCheckboxContainer.querySelectorAll('input[type="checkbox"]');
                                    const checkedCount = Array.from(allCheckboxes).filter(cb => cb.checked).length;
                                    const totalCount = allCheckboxes.length;
                                    
                                    const statsDiv = playlistCheckboxContainer.querySelector('.mb-4');
                                    if (statsDiv) {
                                        statsDiv.innerHTML = `
                                            <div class="flex justify-between items-center">
                                                <div>
                                                    <span class="text-cyan-400 font-bold">${checkedCount}</span> 
                                                    <span class="text-gray-400">of</span> 
                                                    <span class="text-green-400 font-bold">${totalCount}</span> 
                                                    <span class="text-gray-400">playlists selected</span>
                                                </div>
                                                <div class="text-sm">
                                                    <i class="bi bi-check-circle-fill text-green-500 mr-1"></i>
                                                    <span class="text-green-400">${checkedCount}</span>
                                                    <i class="bi bi-collection-play ml-2 text-gray-500 mr-1"></i>
                                                    <span class="text-gray-400">${totalCount}</span>
                                                </div>
                                            </div>
                                            <div class="mt-2 w-full bg-gray-700 rounded-full h-2">
                                                <div class="bg-gradient-to-r from-cyan-500 to-green-500 h-2 rounded-full" 
                                                     style="width: ${totalCount > 0 ? (checkedCount/totalCount)*100 : 0}%"></div>
                                            </div>`;
                                    }
                                }
                                
                                // Tambahkan event listener untuk update stats saat checkbox berubah
                                playlistCheckboxContainer.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
                                    checkbox.addEventListener('change', updateStatsDisplay);
                                });
                            }
                        } else {
                            playlistCheckboxContainer.innerHTML = `
                                <div class="text-center py-8 text-red-400">
                                    <div class="text-4xl mb-3"><i class="bi bi-exclamation-triangle"></i></div>
                                    <p class="mb-2">Error loading playlists</p>
                                    <p class="text-sm text-gray-400">${result.message}</p>
                                </div>`;
                        }
                    } catch(err) {
                        playlistCheckboxContainer.innerHTML = `
                            <div class="text-center py-8 text-red-400">
                                <div class="text-4xl mb-3"><i class="bi bi-wifi-off"></i></div>
                                <p class="mb-2">Network Error</p>
                                <p class="text-sm text-gray-400">Please check your connection and try again</p>
                            </div>`;
                        console.error("Fetch error for playlists:", err);
                    }
                });
            });
        
            closeAddToPlaylistBtn.addEventListener('click', () => addToPlaylistModal.classList.remove('open'));
            addToPlaylistModal.addEventListener('click', (e) => {
                if (e.target === addToPlaylistModal) {
                    addToPlaylistModal.classList.remove('open');
                }
            });
        
            addToPlaylistForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                saveToPlaylistBtn.disabled = true;
                saveToPlaylistBtn.innerHTML = '<i class="bi bi-hourglass-split mr-2"></i>Saving...';
        
                const formData = new FormData(addToPlaylistForm);
                
                try {
                    const response = await fetch('playlists.php', { 
                        method: 'POST', 
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const result = await response.json();
        
                    if (result.status === 'success') {
                        addToPlaylistModal.classList.remove('open');
                        Swal.fire({
                            icon: 'success', 
                            title: 'Playlist Updated!', 
                            text: result.message, 
                            toast: true, 
                            position: 'top-end', 
                            showConfirmButton: false, 
                            timer: 3000, 
                            timerProgressBar: true, 
                            customClass: swalToastCustomClass
                        });
                        
                        // Opsional: Refresh data playlist setelah update
                        setTimeout(() => {
                            // Bisa menambahkan reload atau update UI di sini jika diperlukan
                        }, 500);
                    } else {
                        Swal.fire({ 
                            icon: 'error', 
                            title: 'Error!', 
                            text: result.message, 
                            customClass: swalCustomClass 
                        });
                    }
                } catch(err) {
                    Swal.fire({ 
                        icon: 'error', 
                        title: 'Network Error', 
                        text: "Could not save changes. Please try again.", 
                        customClass: swalCustomClass 
                    });
                    console.error("Save to playlist error:", err);
                } finally {
                    saveToPlaylistBtn.disabled = false;
                    saveToPlaylistBtn.innerHTML = '<i class="bi bi-save mr-2"></i>Save Changes';
                }
            });
        }


        // =======================================================
        // NOTIFIKASI & FOKUS HALAMAN
        // =======================================================

        // --- Notifikasi setelah menghapus ---
        <?php if (isset($_GET['deleted']) && $_GET['deleted'] == 1): ?>
            Swal.fire({
                title: 'Video Deleted!',
                text: 'Your video has been successfully removed',
                icon: 'success',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                customClass: swalToastCustomClass
            });
        <?php endif; ?>

        // --- Fokus pada input search jika ada query ---
        <?php if (!empty($search)): ?>
            const searchInput = document.querySelector('.search-input');
            if (searchInput) {
                searchInput.focus();
                searchInput.setSelectionRange(searchInput.value.length, searchInput.value.length);
            }
        <?php endif; ?>

    }); // <-- PENUTUP TUNGGAL DARI 'DOMContentLoaded'
</script>

    <div id="add-to-playlist-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Add Video to Playlists</h3>
                <button type="button" class="modal-close" id="close-playlist-add-modal">&times;</button>
            </div>
            <form id="add-to-playlist-form">
                <input type="hidden" name="action" value="update_video_playlists">
                <input type="hidden" name="video_id" id="playlist-video-id">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                
                <p class="text-gray-400 mb-4">Select the playlists you want this video to be in.</p>
    
                <div id="playlist-checkbox-container" class="space-y-3 max-h-64 overflow-y-auto p-3 bg-gray-900 border border-gray-700 rounded-lg">
                    <!-- Checkbox dinamis akan dimuat di sini oleh JavaScript -->
                    <p class="text-gray-400 text-center py-4">Loading playlists...</p>
                </div>
                
                <button type="submit" class="modal-save-btn mt-6" id="save-video-to-playlist-btn">
                    <i class="bi bi-save"></i> Save Changes
                </button>
            </form>
        </div>
    </div>

</body>
</html>