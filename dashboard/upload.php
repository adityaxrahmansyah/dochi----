<?php
session_start();
include '../config/config.php';
$seoData = json_decode(file_get_contents('../include/json/seo.json'), true);

// --- BEST PRACTICE REFACTORING ---
// 1. Helper functions (generateVideoPoster, get_client_ip) are removed.
//    They should be placed in a central file like /include/functions.php
//    and loaded via config.php to avoid code duplication.
// 2. Hardcoded limits and MIME types are now variables for easy management.

// Configuration Variables (ideally from config.php)
$allowedVideoMimes = ['video/mp4', 'video/webm', 'video/quicktime', 'video/x-matroska'];
$allowedImageMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$maxVideoSize = 100 * 1024 * 1024; // 100MB
$maxPosterSize = 5 * 1024 * 1024;  // 5MB
$uploadDir = '../uploads/';


// --- AJAX HANDLER FOR UPLOAD PROCESS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');
    $response = ['status' => 'error', 'message' => 'An unexpected error occurred.'];

    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        $response['message'] = 'Authentication required.';
        echo json_encode($response);
        exit;
    }
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        $response['message'] = "Invalid security token.";
        echo json_encode($response);
        exit;
    }

    $user_id = $_SESSION['user_id'];
    $targetVideoFile = null;
    $targetPosterFile = null;

    try {
        $db->beginTransaction();

        // 1. Validate Inputs
        $title = trim($_POST['title'] ?? '');
        if (empty($title) || strlen($title) > 255) {
            throw new Exception("Video title is required and must be under 255 characters.");
        }
        $description = trim($_POST['description'] ?? '');
        if (strlen($description) > 5000) { // Increased limit
            throw new Exception("Description cannot exceed 5000 characters.");
        }

        // 2. Validate Video File
        if (!isset($_FILES['video']) || $_FILES['video']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("Video file is missing or contains errors.");
        }
        $video = $_FILES['video'];
        $finfo_video = new finfo(FILEINFO_MIME_TYPE);
        if (!in_array($finfo_video->file($video['tmp_name']), $allowedVideoMimes)) {
            throw new Exception("Invalid video format. Allowed: MP4, WebM, MOV, MKV.");
        }
        if ($video['size'] > $maxVideoSize) {
            throw new Exception("Video file size exceeds the 100MB limit.");
        }

        // 3. Move Video File
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $fileExt = strtolower(pathinfo($video['name'], PATHINFO_EXTENSION));
        $newVideoFilename = 'video_' . uniqid('', true) . '.' . $fileExt;
        $targetVideoFile = $uploadDir . $newVideoFilename;
        if (!move_uploaded_file($video['tmp_name'], $targetVideoFile)) {
            throw new Exception("Failed to save the video file.");
        }

        // 4. Handle Poster Image
        $newPosterFilename = null;
        $poster = $_FILES['poster'] ?? null;
        if ($poster && $poster['error'] === UPLOAD_ERR_OK) {
            $finfo_poster = new finfo(FILEINFO_MIME_TYPE);
            if (!in_array($finfo_poster->file($poster['tmp_name']), $allowedImageMimes)) {
                throw new Exception("Invalid poster format. Allowed: JPG, PNG, GIF, WebP.");
            }
            if ($poster['size'] > $maxPosterSize) {
                throw new Exception("Poster file size exceeds the 5MB limit.");
            }
            $posterExt = strtolower(pathinfo($poster['name'], PATHINFO_EXTENSION));
            $newPosterFilename = 'poster_' . uniqid('', true) . '.' . $posterExt;
            $targetPosterFile = $uploadDir . $newPosterFilename;
            if (!move_uploaded_file($poster['tmp_name'], $targetPosterFile)) {
                throw new Exception("Failed to save the poster file.");
            }
        } else {
            // Auto-generate poster if not provided (assuming function exists)
            $newPosterFilename = 'poster_generated_' . uniqid('', true) . '.webp';
            $targetPosterFile = $uploadDir . $newPosterFilename;
            if (!function_exists('generateVideoPoster') || !generateVideoPoster($targetVideoFile, $targetPosterFile)) {
                error_log("Failed to auto-generate poster for video: {$newVideoFilename}.");
                $newPosterFilename = null; // Proceed without poster
                if (file_exists($targetPosterFile)) unlink($targetPosterFile);
            }
        }

        // 5. Save to Database
        $videoId = bin2hex(random_bytes(8)); // 16-char public ID
        $ipAddress = function_exists('get_client_ip') ? get_client_ip() : '0.0.0.0';
        $stmt = $db->prepare(
            "INSERT INTO videos (id, filename, title, description, ip_address, user_id, poster, monetization_link, category, tags, privacy) 
             VALUES (:id, :filename, :title, :description, :ip, :user_id, :poster, :monetization_link, :category, :tags, :privacy)"
        );
        $stmt->execute([
            ':id' => $videoId,
            ':filename' => $newVideoFilename,
            ':title' => htmlspecialchars($title),
            ':description' => htmlspecialchars($description),
            ':ip' => $ipAddress,
            ':user_id' => $user_id,
            ':poster' => $newPosterFilename,
            ':monetization_link' => filter_input(INPUT_POST, 'monetization_link', FILTER_VALIDATE_URL) ?: null,
            ':category' => htmlspecialchars($_POST['category'] ?? ''),
            ':tags' => htmlspecialchars($_POST['tags'] ?? ''),
            ':privacy' => in_array($_POST['privacy'], ['public', 'unlisted', 'private']) ? $_POST['privacy'] : 'public'
        ]);
        
        $stmt = $db->prepare("INSERT INTO video_ownership (user_id, video_id) VALUES (:user_id, :video_id)");
        $stmt->execute([':user_id' => $user_id, ':video_id' => $videoId]);
        
        $db->commit();
        $response = ['status' => 'success', 'message' => "Video uploaded successfully!", 'videoId' => $videoId];

    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        $response['message'] = $e->getMessage();
        // Clean up partially uploaded files on failure
        if ($targetVideoFile && file_exists($targetVideoFile)) unlink($targetVideoFile);
        if ($targetPosterFile && file_exists($targetPosterFile)) unlink($targetPosterFile);
    }
    echo json_encode($response);
    exit;
}


// --- REGULAR PAGE LOAD ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
if (!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}
$stmt = $db->prepare("SELECT username FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Video - <?php echo htmlspecialchars($seoData['title']); ?></title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <link rel="stylesheet" href="css/main.css?v=1.001">
    <link rel="stylesheet" href="css/pages/upload.css">
</head>
<body>
    <!-- Animated Tech Background -->
    <div class="tech-bg"></div>

    <!-- Top Navigation -->
    <?php include 'include/navbar.php'; ?>

    <div class="flex">
        
    <!-- Sidebar -->
    <?php include 'include/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content p-6 lg:p-8">

                <h1 class="text-3xl font-bold mb-8 bg-gradient-to-r from-cyan-400 to-green-400 bg-clip-text text-transparent">
                    <i class="bi bi-cloud-arrow-up-fill mr-3"></i>Upload Video
                </h1>

                <div class="universal-card p-6 md:p-8">
                    <form id="upload-form" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                            <div>
                                <div class="form-group">
                                    <label class="form-label"><i class="bi bi-camera-video-fill"></i>Video File *</label>
                                    <div class="dropzone-container" id="video-dropzone">
                                        <div class="dropzone-icon"><i class="bi bi-cloud-arrow-up"></i></div>
                                        <div class="dropzone-text">Drag & Drop Video Here</div>
                                        <div class="dropzone-subtext">or click to browse (MP4, WebM - Max 100MB)</div>
                                        <input type="file" name="video" id="video" class="hidden" accept="<?= implode(',', $allowedVideoMimes) ?>" required>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label"><i class="bi bi-image-fill"></i>Poster Image (Optional)</label>
                                    <div class="dropzone-container" id="poster-dropzone">
                                        <div class="dropzone-icon"><i class="bi bi-image"></i></div>
                                        <div class="dropzone-text">Drag & Drop Poster Here</div>
                                        <div class="dropzone-subtext">Auto-generated if empty (JPG, PNG, WebP)</div>
                                        <input type="file" name="poster" id="poster" class="hidden" accept="<?= implode(',', $allowedImageMimes) ?>">
                                    </div>
                                </div>
                            </div>
                            <div>
                                <div class="form-group">
                                    <label for="title" class="form-label"><i class="bi bi-type"></i>Video Title *</label>
                                    <input type="text" name="title" id="title" class="form-input" placeholder="Enter an engaging title..." maxlength="255" required>
                                </div>
                                <div class="form-group">
                                    <label for="description" class="form-label"><i class="bi bi-text-paragraph"></i>Description</label>
                                    <textarea name="description" id="description" class="form-textarea" placeholder="Tell viewers about your video..." maxlength="5000" rows="6"></textarea>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="form-group">
                                        <label for="category" class="form-label"><i class="bi bi-tag"></i>Category</label>
                                        <select name="category" id="category" class="form-select">
                                            <option value="">Select Category</option>
                                            <option value="entertainment">Entertainment</option>
                                            <option value="education">Education</option>
                                            <option value="gaming">Gaming</option>
                                            <option value="music">Music</option>
                                            <option value="technology">Technology</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="privacy" class="form-label"><i class="bi bi-shield-lock"></i>Privacy</label>
                                        <select name="privacy" id="privacy" class="form-select">
                                            <option value="public" selected>Public</option>
                                            <option value="unlisted">Unlisted</option>
                                            <option value="private">Private</option>
                                        </select>
                                    </div>
                                </div>
                                 <div class="form-group">
                                    <label for="tags" class="form-label"><i class="bi bi-tags"></i>Tags</label>
                                    <input type="text" name="tags" id="tags" class="form-input" placeholder="tag1, tag2, another tag (comma separated)">
                                </div>
                                <div class="form-group">
                                    <label for="monetization_link" class="form-label"><i class="bi bi-cash-coin"></i>Monetization Link (Optional)</label>
                                    <input type="url" name="monetization_link" id="monetization_link" class="form-input" placeholder="https://your-direct-link.com">
                                </div>
                            </div>
                        </div>
                        <div id="upload-progress-container">
                            <h3 id="progress-title" class="text-lg font-bold text-accent-cyan mb-2">Uploading...</h3>
                            <div id="progress-bar-wrap"><div id="upload-progress-bar"></div></div>
                            <p id="progress-text" class="text-base mt-2">0%</p>
                        </div>
                        <button type="submit" class="primary-button w-full mt-8 text-lg py-3" id="submit-btn">
                            <i class="bi bi-cloud-upload-fill mr-2"></i>Start Upload
                        </button>
                    </form>
                </div>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Mobile Menu
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.createElement('div');
        sidebarOverlay.className = 'sidebar-overlay';
        document.body.appendChild(sidebarOverlay);
        mobileMenuBtn.addEventListener('click', () => { sidebar.classList.toggle('open'); sidebarOverlay.classList.toggle('active'); });
        sidebarOverlay.addEventListener('click', () => { sidebar.classList.remove('open'); sidebarOverlay.classList.remove('active'); });

        // Dropzone Logic
        function setupDropzone(containerId, inputId) {
            const container = document.getElementById(containerId);
            const input = document.getElementById(inputId);
            const textEl = container.querySelector('.dropzone-text');
            const originalText = textEl.textContent;

            container.addEventListener('click', () => input.click());
            container.addEventListener('dragover', (e) => { e.preventDefault(); container.classList.add('dragover'); });
            container.addEventListener('dragleave', () => container.classList.remove('dragover'));
            container.addEventListener('drop', (e) => {
                e.preventDefault();
                container.classList.remove('dragover');
                if (e.dataTransfer.files.length) {
                    input.files = e.dataTransfer.files;
                    const event = new Event('change');
                    input.dispatchEvent(event);
                }
            });
            input.addEventListener('change', () => {
                textEl.textContent = input.files.length ? input.files[0].name : originalText;
                container.style.borderColor = input.files.length ? 'var(--accent-green)' : 'var(--border-secondary)';
            });
        }
        setupDropzone('video-dropzone', 'video');
        setupDropzone('poster-dropzone', 'poster');

        // AJAX Form Submission
        const form = document.getElementById('upload-form');
        const submitBtn = document.getElementById('submit-btn');
        const progressContainer = document.getElementById('upload-progress-container');
        const progressBar = document.getElementById('upload-progress-bar');
        const progressText = document.getElementById('progress-text');
        
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="bi bi-hourglass-split animate-spin mr-2"></i>Uploading...';
            progressContainer.style.display = 'block';

            const formData = new FormData(form);
            const xhr = new XMLHttpRequest();

            xhr.open('POST', '', true);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

            xhr.upload.addEventListener('progress', function(e) {
                if (e.lengthComputable) {
                    const percentComplete = Math.round((e.loaded / e.total) * 100);
                    progressBar.style.width = percentComplete + '%';
                    progressText.textContent = `${percentComplete}%`;
                }
            });

            xhr.onload = function() {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="bi bi-cloud-upload-fill mr-2"></i>Start Upload';

                if (xhr.status >= 200 && xhr.status < 300) {
                    const response = JSON.parse(xhr.responseText);
                    if (response.status === 'success') {
                        Swal.fire({
                            icon: 'success', title: 'Upload Complete!', text: response.message,
                            willClose: () => { window.location.href = 'videos.php?status=uploaded'; }
                        });
                    } else {
                        Swal.fire({ icon: 'error', title: 'Upload Failed', text: response.message });
                        progressContainer.style.display = 'none';
                    }
                } else {
                    Swal.fire({ icon: 'error', title: 'Server Error', text: 'An unexpected error occurred. Please try again.' });
                    progressContainer.style.display = 'none';
                }
            };
            
            xhr.onerror = function() {
                 Swal.fire({ icon: 'error', title: 'Network Error', text: 'Could not connect to the server.' });
                 progressContainer.style.display = 'none';
                 submitBtn.disabled = false;
                 submitBtn.innerHTML = '<i class="bi bi-cloud-upload-fill mr-2"></i>Start Upload';
            };

            xhr.send(formData);
        });
    });
    </script>
</body>
</html>