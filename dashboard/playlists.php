<?php
// dashboard/playlists.php

session_start();
include '../config/config.php';
$seoData = json_decode(file_get_contents('../include/json/seo.json'), true);

// Authentication check: Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Create CSRF token if one doesn't exist for the session
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ======================================================================
// AJAX HANDLER FOR ALL PLAYLIST-RELATED ACTIONS
// ======================================================================
// This block executes only for AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    header('Content-Type: application/json');
    $response = ['status' => 'error', 'message' => 'An unexpected error occurred.'];

    // CSRF Token Validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $response['message'] = "Invalid request. Security token mismatch.";
        error_log("CSRF token mismatch on playlists.php for user_id: {$user_id}");
        echo json_encode($response);
        exit;
    }

    $action = $_POST['action'] ?? '';

    try {
        // Use a switch for cleaner action handling
        switch ($action) {
            
            // --- ACTION: CREATE A NEW PLAYLIST ---
            case 'create_playlist':
                $title = trim($_POST['title'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $privacy = in_array($_POST['privacy'], ['public', 'unlisted']) ? $_POST['privacy'] : 'public';
                
                if (empty($title) || strlen($title) > 255) {
                    throw new Exception("Title is required and must be under 255 characters.");
                }

                $db->beginTransaction();
                $public_id = bin2hex(random_bytes(8)); // 16-char public ID, URL-safe
                $stmt = $db->prepare(
                    "INSERT INTO playlists (public_id, user_id, title, description, privacy) VALUES (:public_id, :user_id, :title, :description, :privacy)"
                );
                $stmt->execute([
                    ':public_id' => $public_id,
                    ':user_id' => $user_id,
                    ':title' => htmlspecialchars($title, ENT_QUOTES, 'UTF-8'),
                    ':description' => htmlspecialchars($description, ENT_QUOTES, 'UTF-8'),
                    ':privacy' => $privacy
                ]);

                $db->commit();
                $response = ['status' => 'success', 'message' => 'Playlist created successfully!'];
                break;

            // --- ACTION: EDIT AN EXISTING PLAYLIST ---
            case 'edit_playlist':
                $playlist_id = filter_input(INPUT_POST, 'playlist_id', FILTER_VALIDATE_INT);
                $title = trim($_POST['title'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $privacy = in_array($_POST['privacy'], ['public', 'unlisted']) ? $_POST['privacy'] : 'public';

                if (!$playlist_id) throw new Exception("Invalid Playlist ID.");
                if (empty($title) || strlen($title) > 255) {
                    throw new Exception("Title is required and must be under 255 characters.");
                }
                
                $stmt = $db->prepare(
                    "UPDATE playlists SET title = :title, description = :description, privacy = :privacy WHERE id = :id AND user_id = :user_id"
                );
                $stmt->execute([
                    ':title' => htmlspecialchars($title, ENT_QUOTES, 'UTF-8'),
                    ':description' => htmlspecialchars($description, ENT_QUOTES, 'UTF-8'),
                    ':privacy' => $privacy,
                    ':id' => $playlist_id,
                    ':user_id' => $user_id
                ]);

                if ($stmt->rowCount() > 0) {
                     $response = ['status' => 'success', 'message' => 'Playlist updated successfully.'];
                } else {
                    // This could mean no changes were made, or no permission. Treat as success if no error.
                    $response = ['status' => 'success', 'message' => 'Playlist updated.'];
                }
                break;

            // --- ACTION: DELETE A PLAYLIST ---
            case 'delete_playlist':
                $playlist_id = filter_input(INPUT_POST, 'playlist_id', FILTER_VALIDATE_INT);
                if (!$playlist_id) throw new Exception("Invalid Playlist ID.");

                // ON DELETE CASCADE in the database will handle removing entries from `playlist_videos`
                $stmt = $db->prepare("DELETE FROM playlists WHERE id = :id AND user_id = :user_id");
                $stmt->execute([':id' => $playlist_id, ':user_id' => $user_id]);
                
                if ($stmt->rowCount() > 0) {
                    $response = ['status' => 'success', 'message' => 'Playlist deleted successfully.'];
                } else {
                    throw new Exception("Playlist not found or you don't have permission to delete it.");
                }
                break;
            
            // --- ACTION: GET PLAYLISTS FOR A SPECIFIC VIDEO (used in videos.php modal) ---
            case 'get_video_playlists':
                $video_id = trim($_POST['video_id'] ?? '');
                if (empty($video_id)) throw new Exception("Video ID is required.");
                
                // Get all playlists owned by the current user
                $stmt = $db->prepare("SELECT id, title FROM playlists WHERE user_id = :user_id ORDER BY title ASC");
                $stmt->execute([':user_id' => $user_id]);
                $all_playlists = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
                // Get playlists this specific video is already a member of
                // PERBAIKAN: Pastikan query ini menggunakan video_id yang benar (VARCHAR)
                $stmt = $db->prepare("SELECT playlist_id FROM playlist_videos WHERE video_id = :video_id");
                $stmt->execute([':video_id' => $video_id]);
                $member_of_ids = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
            
                $response = ['status' => 'success', 'data' => ['all' => $all_playlists, 'member_of' => $member_of_ids]];
                break;
            
            // --- ACTION: UPDATE A VIDEO'S MEMBERSHIP IN PLAYLISTS ---
            case 'update_video_playlists':
                $video_id = trim($_POST['video_id'] ?? ''); // Ini adalah string VARCHAR(32)
                $playlist_ids = $_POST['playlist_ids'] ?? []; 
                if (empty($video_id)) throw new Exception("Video ID is required.");
                
                // Security check: Verify user owns the video they are trying to manage
                $stmt = $db->prepare(
                    "SELECT 1 FROM video_ownership vo 
                     INNER JOIN videos v ON vo.video_id = v.id 
                     WHERE v.id = :video_id 
                     AND vo.user_id = :user_id 
                     AND vo.is_owner = 1 
                     LIMIT 1"
                );
                $stmt->execute([':video_id' => $video_id, ':user_id' => $user_id]);
                if (!$stmt->fetchColumn()) {
                    throw new Exception("Unauthorized: You do not own this video.");
                }
            
                // Fetch user playlists for ownership verification
                $stmt = $db->prepare("SELECT id FROM playlists WHERE user_id = :user_id");
                $stmt->execute([':user_id' => $user_id]);
                $valid_playlist_ids = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
            
                // Filter submitted playlist_ids based on what belongs to the user
                $user_valid_playlist_ids = array_intersect(array_map('intval', $playlist_ids), $valid_playlist_ids);
                
                $db->beginTransaction();
                
                // Step 1: Remove the video from all playlists owned by this user
                $stmt = $db->prepare(
                    "DELETE pv FROM playlist_videos pv 
                     INNER JOIN playlists p ON pv.playlist_id = p.id 
                     WHERE pv.video_id = :video_id 
                     AND p.user_id = :user_id"
                );
                $stmt->execute([':video_id' => $video_id, ':user_id' => $user_id]);
            
                // Step 2: Insert the video into selected valid playlists
                if (!empty($user_valid_playlist_ids)) {
                    $display_order = 0;
                    $stmt = $db->prepare(
                        "INSERT INTO playlist_videos (playlist_id, video_id, display_order) 
                         VALUES (:playlist_id, :video_id, :display_order)"
                    );
                    
                    foreach ($user_valid_playlist_ids as $p_id) {
                        $stmt->execute([
                            ':playlist_id' => $p_id,
                            ':video_id' => $video_id,
                            ':display_order' => $display_order++
                        ]);
                    }
                }
                
                $db->commit();
                $response = ['status' => 'success', 'message' => "Playlist assignments updated successfully!"];
                break;
            
            default:
                $response['message'] = "The specified action is invalid.";
                break;
        }
    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        $response['message'] = $e->getMessage();
        error_log("AJAX Error in playlists.php: " . $e->getMessage());
    }
    
    echo json_encode($response);
    exit;
}

// ======================================================================
// REGULAR PAGE LOAD LOGIC (for displaying the page)
// ======================================================================

// Fetch all of the user's playlists, including a video count and a thumbnail from the first video
$stmt = $db->prepare("
    SELECT 
        p.id, p.public_id, p.title, p.description, p.privacy, p.updated_at,
        COUNT(pv.video_id) as video_count,
        (SELECT v.poster FROM playlist_videos pv_thumb 
         JOIN videos v ON pv_thumb.video_id = v.id
         WHERE pv_thumb.playlist_id = p.id ORDER BY pv_thumb.display_order ASC, pv_thumb.added_at ASC LIMIT 1) as first_poster
    FROM playlists p
    LEFT JOIN playlist_videos pv ON p.id = pv.playlist_id
    WHERE p.user_id = :user_id
    GROUP BY p.id
    ORDER BY p.updated_at DESC
");
$stmt->execute(['user_id' => $user_id]);
$playlists = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user data for the header
$stmt = $db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Playlists - <?php echo htmlspecialchars($seoData['title']); ?></title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <link rel="stylesheet" href="css/main.css?v=1.001">
    <link rel="stylesheet" href="css/pages/playlists.css">
</head>
<body>
    <!-- Animated Tech Background -->
    <div class="tech-bg"></div>

    <!-- Top Navigation -->
    <?php include 'include/navbar.php'; ?>

    <div class="flex">
        
    <!-- Sidebar -->
    <?php include 'include/sidebar.php'; ?>

        <main class="main-content p-6 lg:p-8">
             
                 <div class="max-w-screen-2xl mx-auto flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 mb-8" style="padding-top: 15px;">
                    <div>
                        <h1 class="text-3xl font-bold bg-gradient-to-r from-cyan-400 to-green-400 bg-clip-text mb-2">My Playlists</h1>
                        <p class="text-gray-400">Group your videos into shareable collections.</p>
                    </div>
                    <button id="create-playlist-btn" class="primary-button">
                        <i class="bi bi-plus-lg mr-2"></i> Create Playlist
                    </button>
                </div>
            
                 <div class="universal-card p-0">
                     <?php if (empty($playlists)): ?>
                        <div class="empty-state">
                            <div class="text-5xl mb-4"><i class="bi bi-journals"></i></div>
                            <h2 class="text-2xl font-bold text-white mb-2">No Playlists Yet</h2>
                            <p class="mb-6 text-lg">Create your first playlist to organize and share your videos.</p>
                            <button id="create-playlist-btn-empty" class="primary-button">Create Your First Playlist</button>
                        </div>
                    <?php else: ?>
                        <div class="playlist-grid">
                            <?php foreach ($playlists as $playlist): ?>
                                <div class="playlist-card">
                                    <div class="playlist-thumbnail">
                                        <?php if (!empty($playlist['first_poster'])): ?>
                                            <img src="/uploads/<?= htmlspecialchars($playlist['first_poster']) ?>" alt="Playlist thumbnail" loading="lazy">
                                        <?php else: ?>
                                            <div class="video-thumbnail-placeholder"><i class="bi bi-film"></i></div>
                                        <?php endif; ?>
                                        <div class="playlist-overlay">
                                            <div class="playlist-video-count">
                                                <i class="bi bi-list-ol"></i>
                                                <span><?= $playlist['video_count'] ?> Videos</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="playlist-info">
                                        <h3 class="playlist-title" title="<?= htmlspecialchars($playlist['title']) ?>"><?= htmlspecialchars($playlist['title']) ?></h3>
                                        <p class="playlist-description"><?= htmlspecialchars($playlist['description'] ?: 'No description.') ?></p>
                                        <div class="playlist-actions">
                                            <a href="/p/<?= htmlspecialchars($playlist['public_id']) ?>" target="_blank" class="action-button action-play" title="View Playlist"><i class="bi bi-eye"></i> View</a>
                                            <button class="action-button action-copy" title="Copy Share Link" data-url="https://dochi.co/playlist/<?= htmlspecialchars($playlist['public_id']) ?>"><i class="bi bi-link-45deg"></i> Share</button>
                                            <button class="action-button action-edit edit-playlist" title="Edit Playlist" data-id="<?= $playlist['id'] ?>" data-title="<?= htmlspecialchars($playlist['title']) ?>" data-description="<?= htmlspecialchars($playlist['description']) ?>" data-privacy="<?= $playlist['privacy'] ?>"><i class="bi bi-pencil"></i> Edit</button>
                                            <button class="action-button action-delete delete-playlist" title="Delete Playlist" data-id="<?= $playlist['id'] ?>" data-title="<?= htmlspecialchars($playlist['title']) ?>"><i class="bi bi-trash"></i> Delete</button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

        </main>
    </div>
    
    <div id="playlist-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modal-title" class="modal-title">Create New Playlist</h3>
                <button type="button" class="modal-close" id="close-playlist-modal">&times;</button>
            </div>
            <form id="playlist-form">
                <input type="hidden" name="action" id="playlist-action">
                <input type="hidden" name="playlist_id" id="playlist-id-input">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <div class="form-group">
                    <label for="playlist-title-input" class="form-label">Title *</label>
                    <input type="text" id="playlist-title-input" name="title" class="form-input" required maxlength="255">
                </div>
                <div class="form-group">
                    <label for="playlist-description-input" class="form-label">Description</label>
                    <textarea id="playlist-description-input" name="description" class="form-textarea" rows="4"></textarea>
                </div>
                <div class="form-group">
                    <label for="playlist-privacy-select" class="form-label">Privacy</label>
                    <select id="playlist-privacy-select" name="privacy" class="form-select">
                        <option value="public">Public</option>
                        <option value="unlisted">Unlisted</option>
                    </select>
                </div>
                <button type="submit" class="modal-save-btn" id="save-playlist-btn">Save Playlist</button>
            </form>
        </div>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- SweetAlert2 Global Configuration ---
        const swalCustomClass = { popup: 'swal2-popup', confirmButton: 'swal2-confirm', cancelButton: 'swal2-cancel' };
        const style = document.createElement('style');
        style.textContent = `.swal2-popup { background: var(--secondary-dark) !important; border-radius: 16px !important; } .swal2-title, .swal2-html-container { color: #fff !important; } .swal2-confirm { background: var(--gradient-primary) !important; color: #000 !important; } button.swal2-confirm.delete-confirm-btn { background: linear-gradient(135deg, #ff6b35, #ff8c5a) !important; color: #fff !important; }`;
        document.head.appendChild(style);

        // --- Playlist Modal Logic (Create & Edit) ---
        const playlistModal = document.getElementById('playlist-modal');
        const closeModalBtn = document.getElementById('close-playlist-modal');
        const playlistForm = document.getElementById('playlist-form');
        const modalTitle = document.getElementById('modal-title');
        
        // Form Inputs
        const actionInput = document.getElementById('playlist-action');
        const idInput = document.getElementById('playlist-id-input');
        const titleInput = document.getElementById('playlist-title-input');
        const descriptionInput = document.getElementById('playlist-description-input');
        const privacySelect = document.getElementById('playlist-privacy-select');
        
        const openModal = () => playlistModal.classList.add('open');
        const closeModal = () => {
            playlistModal.classList.remove('open');
            playlistForm.reset();
        };

        const setupCreateModal = () => {
             modalTitle.textContent = 'Create New Playlist';
             actionInput.value = 'create_playlist';
             idInput.value = '';
             openModal();
        };
        
        // Event listeners for "Create" buttons
        const createBtn = document.getElementById('create-playlist-btn');
        const createBtnEmpty = document.getElementById('create-playlist-btn-empty');
        if(createBtn) createBtn.addEventListener('click', setupCreateModal);
        if(createBtnEmpty) createBtnEmpty.addEventListener('click', setupCreateModal);

        // Event listeners for "Edit" buttons
        document.querySelectorAll('.edit-playlist').forEach(button => {
            button.addEventListener('click', (e) => {
                const data = e.currentTarget.dataset;
                modalTitle.textContent = 'Edit Playlist';
                actionInput.value = 'edit_playlist';
                idInput.value = data.id;
                titleInput.value = data.title;
                descriptionInput.value = data.description;
                privacySelect.value = data.privacy;
                openModal();
            });
        });

        closeModalBtn.addEventListener('click', closeModal);
        window.addEventListener('click', (e) => e.target === playlistModal ? closeModal() : null);

        // --- Form Submission (Create/Edit) ---
        playlistForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(playlistForm);
            
            try {
                const response = await fetch('playlists.php', { method: 'POST', body: formData, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const result = await response.json();
                
                if (result.status === 'success') {
                    closeModal();
                    Swal.fire({ icon: 'success', title: result.message, showConfirmButton: false, timer: 1500, customClass: swalCustomClass })
                        .then(() => window.location.reload());
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: result.message, customClass: swalCustomClass });
                }
            } catch (err) {
                 Swal.fire({ icon: 'error', title: 'Network Error', text: 'Could not reach server.', customClass: swalCustomClass });
            }
        });
        
        // --- Delete Playlist Logic ---
        document.querySelectorAll('.delete-playlist').forEach(button => {
            button.addEventListener('click', (e) => {
                const playlistId = e.currentTarget.dataset.id;
                const playlistTitle = e.currentTarget.dataset.title;
                 Swal.fire({
                    title: `Delete Playlist?`,
                    html: `You are about to delete "<strong>${playlistTitle}</strong>".<br>This action cannot be undone.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete it!',
                    customClass: { confirmButton: 'swal2-confirm delete-confirm-btn', popup: 'swal2-popup', cancelButton: 'swal2-cancel' }
                }).then(async (result) => {
                    if (result.isConfirmed) {
                        const formData = new FormData();
                        formData.append('action', 'delete_playlist');
                        formData.append('playlist_id', playlistId);
                        formData.append('csrf_token', '<?= htmlspecialchars($_SESSION['csrf_token']) ?>');

                        const response = await fetch('playlists.php', { method: 'POST', body: formData, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                        const resData = await response.json();
                        
                        if (resData.status === 'success') {
                             Swal.fire({ icon: 'success', title: 'Deleted!', text: resData.message, showConfirmButton: false, timer: 1500, customClass: swalCustomClass })
                                .then(() => window.location.reload());
                        } else {
                             Swal.fire({ icon: 'error', title: 'Error', text: resData.message, customClass: swalCustomClass });
                        }
                    }
                });
            });
        });
        
        // --- Copy Link Logic ---
        document.querySelectorAll('.action-copy').forEach(button => {
            button.addEventListener('click', function(e) {
                navigator.clipboard.writeText(this.dataset.url).then(() => {
                    Swal.fire({ title: 'Link Copied!', icon: 'success', toast: true, position: 'top-end', showConfirmButton: false, timer: 2000 });
                });
            });
        });
    });
    </script>
</body>
</html>