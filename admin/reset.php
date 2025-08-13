<?php
session_start();

// Pengecekan session dengan session timeout
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: https://pidey.co/');
    exit;
}

// Tambahkan sesi timeout
if (!isset($_SESSION['last_activity'])) {
    $_SESSION['last_activity'] = time();
} elseif (time() - $_SESSION['last_activity'] > 1800) { // 30 menit timeout
    session_unset();
    session_destroy();
    header("Location: /login.php");
    exit;
}
$_SESSION['last_activity'] = time();

// Cegah indeksasi oleh mesin pencari
header("X-Robots-Tag: noindex, nofollow", true);
// Tambahkan header keamanan
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer-when-downgrade');

include '../config/config.php';

$update_message = '';
$message_type = '';

// Handle form submission untuk menyimpan PIN baru
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['new_pin'])) {
    $newPIN = $_POST['new_pin'];

    // Validasi PIN (harus numerik)
    if (ctype_digit($newPIN)) {
        // Enkripsi PIN menggunakan Argon2
        $hashedPIN = password_hash($newPIN, PASSWORD_ARGON2I);

        // Simpan hashed PIN ke dalam pin.php
        $pinFile = '../include/pin.php';
        $contentToWrite = "<?php\n\n// Admin PIN - Hashed with Argon2i\n\$adminPIN = '" . $hashedPIN . "';\n\n?>";

        if (file_put_contents($pinFile, $contentToWrite) !== false) {
            $update_message = "PIN successfully updated!";
            $message_type = 'success';
        } else {
            $update_message = "Save attempt failed. Unable to write to pin.php!";
            $message_type = 'error';
        }
    } else {
        $update_message = "Invalid PIN format. Please use numbers only.";
        $message_type = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset PIN | Admin Panel</title>

    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">

    <link rel="icon" type="image/png" href="https://dochi.co/assets/img/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="https://dochi.co/assets/img/favicon.svg" />
    <link rel="shortcut icon" href="https://dochi.co/assets/img/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="https://dochi.co/assets/img/apple-touch-icon.png" />
    <link rel="manifest" href="https://dochi.co/assets/img/site.webmanifest" />

    <style>
        :root {
            --bg-primary: #0A0A0A;
            --bg-secondary: #101010;
            --bg-card: rgba(20, 20, 20, 0.7);
            --border-color: rgba(255, 255, 255, 0.1);
            --text-primary: #F3F4F6;
            --text-secondary: #9CA3AF;
            --accent-green: #00ff88;
            --accent-cyan: #00d4ff;
            --accent-red: #ff4d4d;
        }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: var(--border-color); border-radius: 3px; }

        body { font-family: 'Inter', sans-serif; background-color: var(--bg-primary); color: var(--text-primary); }
        .main-container { max-width: 1600px; margin-left: auto; margin-right: auto; padding: 1.5rem; }
        .tech-bg { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; background: radial-gradient(circle at 20% 80%, rgba(0, 212, 255, 0.05) 0%, transparent 40%), radial-gradient(circle at 80% 20%, rgba(0, 255, 136, 0.05) 0%, transparent 40%), var(--bg-primary); }

        /* === Control Bar === */
        .control-bar { display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.5rem; background-color: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: 16px; margin-bottom: 1.5rem; }
        .control-bar-title { font-size: 1.25rem; font-weight: 600; display: flex; align-items: center; gap: 0.75rem; }
        .control-bar-nav a { color: var(--text-secondary); text-decoration: none; font-weight: 500; padding: 0.5rem 1rem; border-radius: 8px; transition: all 0.3s ease; }
        .control-bar-nav a:hover { background-color: rgba(255, 255, 255, 0.1); color: var(--text-primary); }
        .control-bar-nav a.active { color: var(--accent-green); }

        /* === Dashboard Card === */
        .dashboard-card { background-color: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: 16px; padding: 2rem; max-width: 700px; margin: 2rem auto; }
        .card-title { font-weight: 600; font-size: 1.25rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; }
        
        /* === Form Elements === */
        .form-label { display: block; color: var(--text-secondary); font-weight: 500; margin-bottom: 0.5rem; }
        .form-input { width: 100%; background-color: var(--bg-primary); border: 1px solid var(--border-color); color: var(--text-primary); padding: 0.75rem 1rem; border-radius: 8px; transition: border-color 0.3s ease; }
        .form-input:focus { outline: none; border-color: var(--accent-cyan); }
        .btn { padding: 0.75rem 1.5rem; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; border: none; display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; }
        .btn-green { background-color: var(--accent-green); color: var(--bg-primary); }
        .btn-green:hover { filter: brightness(1.1); }
        .btn-red { background-color: var(--accent-red); color: var(--text-primary); }
        .btn-red:hover { filter: brightness(1.2); }
        .btn-secondary { background-color: var(--border-color); color: var(--text-primary); }
        .btn-secondary:hover { background-color: rgba(255, 255, 255, 0.2); }
        
        /* === Sub-navigation Tabs === */
        .sub-nav { border-bottom: 1px solid var(--border-color); margin-bottom: 1.5rem; }
        .sub-nav a { display: inline-block; padding: 0.75rem 0.25rem; margin-right: 1.5rem; margin-bottom: -1px; color: var(--text-secondary); text-decoration: none; font-weight: 600; border-bottom: 2px solid transparent; transition: all 0.3s ease; }
        .sub-nav a:hover { color: var(--text-primary); }
        .sub-nav a.active { color: var(--accent-green); border-bottom-color: var(--accent-green); }

        /* === Status Messages === */
        .status-message { text-align: center; padding: 1rem; margin-top: 1.5rem; border-radius: 8px; font-weight: 500; }
        .status-success { background-color: rgba(0, 255, 136, 0.1); border: 1px solid rgba(0, 255, 136, 0.3); color: var(--accent-green); }
        .status-error { background-color: rgba(255, 77, 77, 0.1); border: 1px solid rgba(255, 77, 77, 0.3); color: var(--accent-red); }

        /* === Confirmation Modal === */
        .modal-backdrop { display: none; position: fixed; inset: 0; background-color: rgba(0,0,0,0.7); z-index: 50; align-items: center; justify-content: center; backdrop-filter: blur(4px); }
        .modal-content { background-color: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: 16px; padding: 2rem; max-width: 400px; width: 90%; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
    </style>
</head>
<body>
    <div class="tech-bg"></div>
    <div class="main-container">

        <header class="control-bar">
            <h1 class="control-bar-title"><i class="fas fa-skull text-green-400"></i> Dochi.co Panel</h1>
            <nav class="control-bar-nav">
                <a href="/admin">Dashboard</a>
                <a href="manage_videos.php">Manage Videos</a>
                <a href="cache_purge.php">CF Cache Purge</a>
                <a href="seo.php">SEO</a>
                <a href="ads.php">Ads</a>
                <a href="general.php" class="active">General</a>
                <a href="../logout.php">
                    <i class="fa-solid fa-right-from-bracket text-red-500"></i> Logout
                </a>
            </nav>
        </header>


        <div class="dashboard-card">
            <h2 class="card-title"><i class="bi bi-gear-fill text-cyan-400"></i>General Settings</h2>
            
            <div class="sub-nav">
                <a href="general.php">General</a>
                <a href="views.php">Fake Views</a>
                <a href="reset.php" class="active">Reset PIN</a>            
            </div>

            <div class="text-center p-4 border border-dashed border-gray-600 rounded-lg mb-6">
                <p class="text-gray-400">Default Admin PIN for new installations is: <strong class="text-green-400 font-mono">1234</strong>. It is highly recommended to change it.</p>
            </div>
            
            <form action="" method="POST" id="resetForm" class="space-y-4">
                <div>
                    <label for="new_pin" class="form-label">New Admin PIN</label>
                    <input type="password" name="new_pin" id="new_pin" required placeholder="Use numbers only" pattern="\d*" inputmode="numeric" class="form-input text-center text-2xl tracking-widest">
                </div>
                <button type="button" onclick="openModal()" class="w-full btn btn-green">
                    <i class="bi bi-shield-lock-fill"></i>Save New PIN
                </button>
            </form>
             
            <?php if (!empty($update_message)): ?>
                <div class="status-message <?= $message_type === 'success' ? 'status-success' : 'status-error' ?>">
                    <?= htmlspecialchars($update_message) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div id="confirmationModal" class="modal-backdrop">
        <div class="modal-content space-y-4">
            <h3 class="text-xl font-bold">Confirm PIN Change</h3>
            <p class="text-gray-400">Are you sure you want to set a new PIN? Make sure you remember it.</p>
            <div class="flex justify-center gap-4 pt-4">
                <button onclick="cancelSave()" class="btn btn-secondary">Cancel</button>
                <button onclick="proceedSave()" class="btn btn-red">Yes, Save PIN</button>
            </div>
        </div>
    </div>

    <script>
        function openModal() {
            // Validasi input sebelum membuka modal
            const newPinInput = document.getElementById('new_pin');
            if (!newPinInput.value || !/^\d+$/.test(newPinInput.value)) {
                alert('Please enter a valid PIN using numbers only.');
                return;
            }
            document.getElementById('confirmationModal').style.display = 'flex';
        }

        function cancelSave() {
            document.getElementById('confirmationModal').style.display = 'none';
        }

        function proceedSave() {
            document.getElementById('resetForm').submit();
        }
    </script>
</body>
</html>