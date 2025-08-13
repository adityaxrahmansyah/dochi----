<?php
session_start();
include '../config/config.php';
$seoData = json_decode(file_get_contents('../include/json/seo.json'), true);

// Authentication check
if (!isset($_SESSION['user_id'])) {
    // If AJAX, send error. Otherwise, redirect.
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Authentication required.']);
        exit;
    }
    header('Location: /auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Create CSRF token if one doesn't exist for the session
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


// --- AJAX HANDLER FOR PROFILE & PASSWORD UPDATES ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');
    $response = ['status' => 'error', 'message' => 'An unexpected error occurred.'];

    // CSRF Token Validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $response['message'] = "Invalid request. Security token mismatch.";
        http_response_code(403);
        echo json_encode($response);
        exit;
    }

    try {
        // Handle Profile Information Update
        if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
            $username = trim($_POST['username']);
            $email = trim($_POST['email']);
            $full_name = trim($_POST['full_name']);
            $bio = trim($_POST['bio']);
            $website = filter_input(INPUT_POST, 'website', FILTER_VALIDATE_URL) ?: '';
            $location = trim($_POST['location']);

            if (empty($username) || empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Username and a valid email are required.");
            }

            $stmt = $db->prepare("SELECT id FROM users WHERE (username = :username OR email = :email) AND id != :user_id");
            $stmt->execute([':username' => $username, ':email' => $email, ':user_id' => $user_id]);
            if ($stmt->fetchColumn()) {
                throw new Exception("Username or email is already in use by another account.");
            }

            $stmt = $db->prepare(
                "UPDATE users SET username = :username, email = :email, full_name = :full_name, bio = :bio, website = :website, location = :location, updated_at = NOW() WHERE id = :user_id"
            );
            $stmt->execute([
                ':username' => $username, ':email' => $email, ':full_name' => $full_name,
                ':bio' => $bio, ':website' => $website, ':location' => $location, ':user_id' => $user_id
            ]);
            $_SESSION['username'] = $username;
            $response = ['status' => 'success', 'message' => 'Profile updated successfully!'];
        }
        // Handle Password Change
        elseif (isset($_POST['action']) && $_POST['action'] === 'change_password') {
            $current_password = $_POST['current_password'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];

            if (empty($current_password) || empty($new_password) || $new_password !== $confirm_password || strlen($new_password) < 6) {
                throw new Exception("Please check your password fields. New passwords must match and be at least 6 characters long.");
            }

            $stmt = $db->prepare("SELECT password FROM users WHERE id = :user_id");
            $stmt->execute([':user_id' => $user_id]);
            if (!password_verify($current_password, $stmt->fetchColumn())) {
                throw new Exception("Your current password is incorrect.");
            }

            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password = :password, updated_at = NOW() WHERE id = :user_id");
            $stmt->execute([':password' => $hashed_password, ':user_id' => $user_id]);
            $response = ['status' => 'success', 'message' => 'Password changed successfully!'];
        } else {
            throw new Exception("Invalid action.");
        }
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
    echo json_encode($response);
    exit;
}


// --- REGULAR PAGE LOAD DATA FETCHING ---

// Get user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get user statistics
// CRITICAL BUG FIX: Switched from calculating earnings via `v.views` to `vt.earnings` for consistency across the dashboard.
$stmt = $db->prepare("
    SELECT 
        COUNT(DISTINCT vo.video_id) as total_videos,
        COALESCE(SUM(vt.views), 0) as total_views,
        COALESCE(SUM(vt.earnings), 0) as total_earnings
    FROM video_ownership vo 
    LEFT JOIN video_traffic vt ON vo.video_id = vt.video_id
    WHERE vo.user_id = :user_id AND vo.is_owner = 1
");
$stmt->execute([':user_id' => $user_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - <?php echo htmlspecialchars($seoData['title']); ?></title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <link rel="stylesheet" href="css/main.css?v=1.001">
    <link rel="stylesheet" href="css/pages/profile.css">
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
                    <i class="bi bi-person-circle mr-3"></i>Profile Settings
                </h1>

                <div class="profile-card">
                    <div class="profile-header">
                        <div class="profile-avatar">
                            <?= strtoupper(substr($user['username'], 0, 1)) ?>
                        </div>
                        <div class="profile-info">
                            <h2 id="display-name"><?= htmlspecialchars($user['full_name'] ?: $user['username']) ?></h2>
                            <p>@<?= htmlspecialchars($user['username']) ?> • Member since <?= date('M Y', strtotime($user['created_at'])) ?></p>
                            <?php if ($user['bio']): ?>
                                <p class="mt-2" id="display-bio"><?= htmlspecialchars($user['bio']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="bi bi-collection-play"></i></div>
                            <div class="stat-value"><?= number_format($stats['total_videos']) ?></div>
                            <div class="stat-label">Total Videos</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="bi bi-eye"></i></div>
                            <div class="stat-value"><?= number_format($stats['total_views']) ?></div>
                            <div class="stat-label">Total Views</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                            <div class="stat-value">$<?= number_format($stats['total_earnings'], 2) ?></div>
                            <div class="stat-label">Total Earnings</div>
                        </div>
                    </div>
                </div>

                <div class="profile-card">
                    <h3 class="text-xl font-bold mb-6 text-white"><i class="bi bi-pencil-square mr-2"></i>Edit Information</h3>
                    <form id="profile-form">
                        <input type="hidden" name="action" value="update_profile">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="form-group"><label class="form-label">Username *</label><input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" class="form-input" required></div>
                            <div class="form-group"><label class="form-label">Email Address *</label><input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" class="form-input" required></div>
                            <div class="form-group"><label class="form-label">Full Name</label><input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" class="form-input"></div>
                            <div class="form-group"><label class="form-label">Location</label><input type="text" name="location" value="<?= htmlspecialchars($user['location'] ?? '') ?>" class="form-input" placeholder="City, Country"></div>
                            <div class="form-group md:col-span-2"><label class="form-label">Website</label><input type="url" name="website" value="<?= htmlspecialchars($user['website'] ?? '') ?>" class="form-input" placeholder="https://yourwebsite.com"></div>
                            <div class="form-group md:col-span-2"><label class="form-label">Bio</label><textarea name="bio" class="form-textarea" placeholder="Tell us about yourself..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea></div>
                        </div>
                        <div class="flex justify-end mt-4">
                            <button type="submit" class="primary-button form-button"><i class="bi bi-check-lg mr-2"></i>Update Profile</button>
                        </div>
                    </form>
                </div>

                <div class="profile-card">
                    <h3 class="text-xl font-bold mb-6 text-white"><i class="bi bi-shield-lock mr-2"></i>Change Password</h3>
                    <form id="password-form">
                        <input type="hidden" name="action" value="change_password">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="form-group md:col-span-2"><label class="form-label">Current Password *</label><input type="password" name="current_password" class="form-input" required></div>
                            <div class="form-group"><label class="form-label">New Password *</label><input type="password" name="new_password" class="form-input" minlength="6" required></div>
                            <div class="form-group"><label class="form-label">Confirm New Password *</label><input type="password" name="confirm_password" class="form-input" minlength="6" required></div>
                        </div>
                        <div class="flex justify-end mt-4">
                            <button type="submit" class="primary-button form-button danger"><i class="bi bi-key mr-2"></i>Change Password</button>
                        </div>
                    </form>
                </div>

        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Mobile Menu Logic
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.createElement('div');
        sidebarOverlay.className = 'sidebar-overlay';
        document.body.appendChild(sidebarOverlay);
        mobileMenuBtn.addEventListener('click', () => { sidebar.classList.toggle('open'); sidebarOverlay.classList.toggle('active'); });
        sidebarOverlay.addEventListener('click', () => { sidebar.classList.remove('open'); sidebarOverlay.classList.remove('active'); });

        // Generic AJAX form handler
        const handleFormSubmit = async (form, e) => {
            e.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            const originalButtonHTML = button.innerHTML;
            button.disabled = true;
            button.innerHTML = `<i class="bi bi-hourglass-split animate-spin mr-2"></i>Processing...`;

            try {
                const formData = new FormData(form);
                const response = await fetch('', { method: 'POST', body: formData, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const result = await response.json();

                if (response.ok && result.status === 'success') {
                    Swal.fire({ icon: 'success', title: 'Success!', text: result.message, timer: 2000, showConfirmButton: false });
                    // Reset password form if it was a success
                    if (form.id === 'password-form') {
                        form.reset();
                    }
                } else {
                    throw new Error(result.message || 'An unknown error occurred.');
                }
            } catch (error) {
                Swal.fire({ icon: 'error', title: 'Oops...', text: error.message });
            } finally {
                button.disabled = false;
                button.innerHTML = originalButtonHTML;
            }
        };

        const profileForm = document.getElementById('profile-form');
        const passwordForm = document.getElementById('password-form');

        if (profileForm) profileForm.addEventListener('submit', (e) => handleFormSubmit(profileForm, e));
        if (passwordForm) passwordForm.addEventListener('submit', (e) => handleFormSubmit(passwordForm, e));
    });
    </script>
</body>
</html>