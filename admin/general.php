<?php
session_start();

// Pengecekan session dengan session timeout
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: https://ohbro.co/');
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

// Handle form submission
if (isset($_POST['saveConfig'])) {
    $maxFileSizeMB = $_POST['maxFileSize'];
    $maxFileSizeBytes = $maxFileSizeMB * 1024 * 1024; // Convert MB back to bytes
    $fileSizeLimitText = $_POST['fileSizeLimitText'];
    $titleHeader = $_POST['titleHeader'];
    $titleHeaderTiny = $_POST['titleHeaderTiny'];
    $emailReport = $_POST['emailReport'];

    // Prepare the new config content
    $configContent = "<?php\n\n";
    $configContent .= "// General Settings\n";
    $configContent .= "\$maxFileSize = " . $maxFileSizeBytes . "; // " . $maxFileSizeMB . " MB\n";
    $configContent .= "\$fileSizeLimitText = \"" . addslashes($fileSizeLimitText) . "\";\n";
    $configContent .= "\$titleHeader = \"" . addslashes($titleHeader) . "\";\n";
    $configContent .= "\$titleHeaderTiny = \"" . addslashes($titleHeaderTiny) . "\";\n";
    $configContent .= "\$emailReport = \"" . addslashes($emailReport) . "\";\n";
    $configContent .= "\n?>";

    // Save the new config to the config.php file
    if (file_put_contents('../config/config.php', $configContent) !== false) {
        $update_message = "Settings saved successfully! The page will refresh in 3 seconds to apply changes.";
        $message_type = 'success';
        // Refresh a variabel-variabel yang sedang digunakan di halaman ini
        $maxFileSize = $maxFileSizeBytes;
        $fileSizeLimitText = $_POST['fileSizeLimitText'];
        $titleHeader = $_POST['titleHeader'];
        $titleHeaderTiny = $_POST['titleHeaderTiny'];
        $emailReport = $_POST['emailReport'];
        header("Refresh: 3;");
    } else {
        $update_message = "Failed to save configuration. Please check file permissions on config.php.";
        $message_type = 'error';
    }
}

// Konversi max file size ke MB untuk ditampilkan di form
$maxFileSizeMB_display = isset($maxFileSize) ? $maxFileSize / (1024 * 1024) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>General | Admin Panel</title>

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
      .control-bar {
          display: flex;
          justify-content: space-between;
          align-items: center;
          padding: 1rem 1.5rem;
          background-color: var(--bg-secondary);
          border: 1px solid var(--border-color);
          border-radius: 16px;
          margin-bottom: 1.5rem;
      }
      .control-bar-title { font-size: 1.25rem; font-weight: 600; display: flex; align-items: center; gap: 0.75rem; }
      .control-bar-nav a { color: var(--text-secondary); text-decoration: none; font-weight: 500; padding: 0.5rem 1rem; border-radius: 8px; transition: all 0.3s ease; }
      .control-bar-nav a:hover { background-color: rgba(255, 255, 255, 0.1); color: var(--text-primary); }
      .control-bar-nav a.active { color: var(--accent-green); }

      /* === Dashboard Card === */
      .dashboard-card { background-color: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: 16px; padding: 2rem; }
      .card-title { font-weight: 600; font-size: 1.25rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; }
      
      /* === Form Elements === */
      .form-label { display: block; color: var(--text-secondary); font-weight: 500; margin-bottom: 0.5rem; }
      .form-input {
          width: 100%;
          background-color: var(--bg-primary);
          border: 1px solid var(--border-color);
          color: var(--text-primary);
          padding: 0.75rem 1rem;
          border-radius: 8px;
          transition: border-color 0.3s ease;
      }
      .form-input:focus { outline: none; border-color: var(--accent-cyan); }
      .btn {
          padding: 0.75rem 1.5rem;
          border-radius: 8px;
          font-weight: 600;
          cursor: pointer;
          transition: all 0.3s ease;
          border: none;
          display: inline-flex;
          align-items: center;
          justify-content: center;
          gap: 0.5rem;
      }
      .btn-green { background-color: var(--accent-green); color: var(--bg-primary); }
      .btn-green:hover { filter: brightness(1.1); }
      
      /* === Sub-navigation Tabs === */
      .sub-nav { border-bottom: 1px solid var(--border-color); margin-bottom: 1.5rem; }
      .sub-nav a {
          display: inline-block;
          padding: 0.75rem 0.25rem;
          margin-right: 1.5rem;
          margin-bottom: -1px;
          color: var(--text-secondary);
          text-decoration: none;
          font-weight: 600;
          border-bottom: 2px solid transparent;
          transition: all 0.3s ease;
      }
      .sub-nav a:hover { color: var(--text-primary); }
      .sub-nav a.active { color: var(--accent-green); border-bottom-color: var(--accent-green); }

      /* === Status Messages === */
      .status-message {
          text-align: center;
          padding: 1rem;
          margin-bottom: 1.5rem;
          border-radius: 8px;
          font-weight: 500;
      }
      .status-success {
          background-color: rgba(0, 255, 136, 0.1);
          border: 1px solid rgba(0, 255, 136, 0.3);
          color: var(--accent-green);
      }
      .status-error {
          background-color: rgba(255, 77, 77, 0.1);
          border: 1px solid rgba(255, 77, 77, 0.3);
          color: var(--accent-red);
      }
  </style>
</head>
<body>
    <div class="tech-bg"></div>
    <div class="main-container">

        <header class="control-bar">
            <h1 class="control-bar-title"><i class="fas fa-skull text-green-400"></i>Dochi.co Panel</h1>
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
                <a href="general.php" class="active">General</a>
                <a href="views.php">Fake Views</a>
                <a href="reset.php">Reset PIN</a>
            </div>

            <?php if (!empty($update_message)): ?>
                <div class="status-message <?= $message_type === 'success' ? 'status-success' : 'status-error' ?>">
                    <?= htmlspecialchars($update_message) ?>
                </div>
            <?php endif; ?>

            <form method="post" action="">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="titleHeader" class="form-label">Title Header Nav</label>
                        <input type="text" id="titleHeader" name="titleHeader" class="form-input" value="<?= htmlspecialchars($titleHeader ?? '') ?>" required>
                    </div>
                    <div>
                        <label for="titleHeaderTiny" class="form-label">Domain</label>
                        <input type="text" id="titleHeaderTiny" name="titleHeaderTiny" class="form-input" value="<?= htmlspecialchars($titleHeaderTiny ?? '') ?>" required>
                    </div>
                    <div>
                        <label for="emailReport" class="form-label">Report Email</label>
                        <input type="email" id="emailReport" name="emailReport" class="form-input" value="<?= htmlspecialchars($emailReport ?? '') ?>" required>
                    </div>
                    <div>
                        <label for="maxFileSize" class="form-label">Max Upload File Size (MB)</label>
                        <input type="number" id="maxFileSize" name="maxFileSize" class="form-input" value="<?= htmlspecialchars($maxFileSizeMB_display) ?>" required>
                    </div>
                    <div class="md:col-span-2">
                        <label for="fileSizeLimitText" class="form-label">File Size Limit Text Alert</label>
                        <input type="text" id="fileSizeLimitText" name="fileSizeLimitText" class="form-input" value="<?= htmlspecialchars($fileSizeLimitText ?? '') ?>" required>
                    </div>
                </div>

                <div class="mt-8 text-right">
                    <button type="submit" name="saveConfig" class="btn btn-green">
                        <i class="bi bi-check-circle-fill"></i> Save Configuration
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>