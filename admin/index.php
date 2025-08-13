<?php
session_start();

// ====== KEAMANAN & INISIALISASI =============================================
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: /battleground.php');
    exit;
}
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
    session_unset(); session_destroy(); header("Location: /battleground.php"); exit;
}
$_SESSION['last_activity'] = time();

header("X-Robots-Tag: noindex, nofollow", true);
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');

include '../config/config.php';

// ====== PENGAMBILAN DATA DARI DATABASE =======================================
$totalVideos = $db->query("SELECT COUNT(*) FROM videos")->fetchColumn() ?: 0;
$totalToday = $db->query("SELECT COUNT(*) FROM videos WHERE DATE(created_at) = CURDATE()")->fetchColumn() ?: 0;
$totalViews = $db->query("SELECT SUM(views) FROM videos")->fetchColumn() ?: 0;

// Statistik Upload 7 Hari Terakhir (untuk Chart) - (REVISI)
$statsData = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $statsData[$date] = 0;
}

// Perbaikan 1: Mengubah query agar konsisten mengambil 7 hari data (bukan 8)
$queryStats = "SELECT DATE(created_at) AS date, COUNT(*) AS count FROM videos WHERE created_at >= CURDATE() - INTERVAL 6 DAY GROUP BY DATE(created_at)";

foreach ($db->query($queryStats) as $row) {
    // Perbaikan 2: Memastikan data dimasukkan ke tanggal yang benar
    if (array_key_exists($row['date'], $statsData)) {
        $statsData[$row['date']] = (int)$row['count'];
    }
}

// Perbaikan 3: Mengubah format kunci array menjadi 'Bulan Tgl' untuk label chart
$chartLabels = array_map(fn($date) => date('M d', strtotime($date)), array_keys($statsData));
$chartData = array_values($statsData);

$topVideos = $db->query("SELECT id, title, views FROM videos ORDER BY views DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
$newVideos = $db->query("SELECT id, title, created_at FROM videos ORDER BY created_at DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Admin Panel</title>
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

        /* === Stat Cards === */
        .stat-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(12px);
            transition: all 0.3s ease;
        }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
        .stat-card-header { display: flex; align-items: center; justify-content: space-between; color: var(--text-secondary); }
        .stat-card-value { font-size: 2.5rem; font-weight: 700; margin-top: 0.5rem; }
        .stat-card-label { color: var(--text-secondary); }
        .stat-card-icon { font-size: 1.75rem; }
        
        /* === Dashboard Cards === */
        .dashboard-card { background-color: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: 16px; padding: 1.5rem; }
        .card-title { font-weight: 600; font-size: 1.1rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; }
        
        /* === Tabbed List Card === */
        .list-tabs { display: flex; border-bottom: 1px solid var(--border-color); margin-bottom: 1rem; }
        .list-tab-btn { background: none; border: none; color: var(--text-secondary); padding: 0.75rem 1rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; border-bottom: 2px solid transparent; }
        .list-tab-btn.active { color: var(--accent-green); border-bottom-color: var(--accent-green); }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        
        /* === Data List (for Top & New Videos) === */
        .data-list ul { list-style: none; padding: 0; }
        .data-list li { display: flex; justify-content: space-between; align-items: center; padding: 0.8rem 0.5rem; border-bottom: 1px solid var(--border-color); transition: background-color 0.2s ease; border-radius: 8px; }
        .data-list li:last-child { border-bottom: none; }
        .data-list li:hover { background-color: rgba(255, 255, 255, 0.05); }
        .data-list .item-main { display: flex; align-items: center; gap: 1rem; overflow: hidden; }
        .data-list .item-rank { font-size: 0.8rem; color: var(--text-secondary); width: 20px; text-align: center; }
        .data-list .item-title { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--text-primary); text-decoration: none; }
        .data-list a.item-title:hover { color: var(--accent-cyan); }
        .data-list .item-meta { color: var(--text-secondary); font-weight: 500; flex-shrink: 0; }
    </style>
</head>
<body>
    <div class="tech-bg"></div>
    <div class="main-container">
        
        <header class="control-bar">
            <h1 class="control-bar-title"><i class="fas fa-skull text-green-400"></i>Dochi.co Panel</h1>
            <nav class="control-bar-nav hidden md:block">
                <a href="/admin" class="active">Dashboard</a>
                <a href="manage_videos.php">Manage Videos</a>
                <a href="cache_purge.php">CF Cache Purge</a>
                <a href="seo.php">SEO</a>
                <a href="ads.php">Ads</a>
                <a href="general.php">General</a>
                <a href="../logout.php">
                    <i class="fa-solid fa-right-from-bracket text-red-500"></i> Logout
                </a>
            </nav>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
            <div class="stat-card">
                <div class="stat-card-header">
                    <span>Total Videos</span>
                    <i class="bi bi-film stat-card-icon text-purple-400"></i>
                </div>
                <div class="stat-value"><?= number_format($totalVideos) ?></div>
            </div>
            <div class="stat-card">
                 <div class="stat-card-header">
                    <span>Total Views</span>
                    <i class="bi bi-eye-fill stat-card-icon text-cyan-400"></i>
                </div>
                <div class="stat-value"><?= number_format($totalViews) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-card-header">
                    <span>Uploads Today</span>
                    <i class="bi bi-arrow-up-right-circle-fill stat-card-icon text-green-400"></i>
                </div>
                <div class="stat-value"><?= number_format($totalToday) ?></div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <div class="dashboard-card lg:col-span-2">
                <h2 class="card-title"><i class="bi bi-bar-chart-line-fill text-green-400"></i> Weekly Uploads</h2>
                <div style="height: 400px;">
                    <canvas id="videoChart"></canvas>
                </div>
            </div>

            <div class="dashboard-card data-list">
                <div class="list-tabs">
                    <button class="list-tab-btn active" data-tab="top-videos"><i class="bi bi-trophy-fill"></i> Top</button>
                    <button class="list-tab-btn" data-tab="new-videos"><i class="bi bi-clock-history"></i> Newest</button>
                </div>

                <div id="top-videos" class="tab-content active">
                    <ul>
                        <?php foreach (array_slice($topVideos, 0, 7) as $index => $video): ?>
                        <li>
                            <div class="item-main">
                                <span class="item-rank">#<?= $index + 1 ?></span>
                                <a href="https://dochi.co/v?go=<?= urlencode($video['id']) ?>" target="_blank" class="item-title" title="<?= htmlspecialchars($video['title'] ?? 'Untitled') ?>"><?= htmlspecialchars($video['title'] ?? 'Untitled') ?></a>
                            </div>
                            <span class="item-meta"><?= number_format($video['views']) ?> views</span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <div id="new-videos" class="tab-content">
                    <ul>
                        <?php foreach (array_slice($newVideos, 0, 7) as $video): ?>
                        <li>
                            <div class="item-main">
                                <span class="item-rank"><i class="bi bi-plus-circle-fill text-green-400"></i></span>
                                <a href="https://dochi.co/v?go=<?= urlencode($video['id']) ?>" target="_blank" class="item-title" title="<?= htmlspecialchars($video['title'] ?? 'Untitled') ?>"><?= htmlspecialchars($video['title'] ?? 'Untitled') ?></a>
                            </div>
                            <span class="item-meta"><?= date('M d', strtotime($video['created_at'])) ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Chart.js Logic
            const statsData = <?php echo json_encode(array_values($statsData)); ?>;
            const labels = <?php echo json_encode(array_keys($statsData)); ?>;
            const chartCanvas = document.getElementById('videoChart');

            if (chartCanvas) {
                const ctx = chartCanvas.getContext('2d');
                const gradient = ctx.createLinearGradient(0, 0, 0, 400);
                gradient.addColorStop(0, 'rgba(0, 255, 136, 0.4)');
                gradient.addColorStop(1, 'rgba(0, 255, 136, 0)');

                new Chart(ctx, {
    type: 'line',
    data: {
        labels: labels,
        datasets: [{
            label: 'Uploads',
            data: statsData,
            // DIUBAH: Warna area di bawah grafik kembali ke hijau
            backgroundColor: 'rgba(0, 255, 136, 0.25)',
            // DIUBAH: Warna garis grafik kembali ke hijau
            borderColor: 'var(--accent-green)',
            borderWidth: 2.5,
            pointBackgroundColor: 'var(--bg-primary)',
            // DIUBAH: Warna titik pada grafik kembali ke hijau
            pointBorderColor: 'var(--accent-green)',
            pointHoverBackgroundColor: 'var(--accent-green)',
            pointHoverBorderColor: 'var(--bg-primary)',
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { 
            legend: { display: false }, 
            tooltip: {
                backgroundColor: 'rgba(10, 10, 10, 0.8)', 
                titleFont: { size: 14 }, 
                bodyFont: { size: 12 }, 
                padding: 10, 
                cornerRadius: 8,
                titleColor: 'var(--text-primary)',
                bodyColor: 'var(--text-secondary)'
            }
        },
        scales: {
            x: { 
                ticks: { color: 'var(--text-primary)' }, 
                grid: { display: false } 
            },
            y: { 
                beginAtZero: true, 
                ticks: { 
                    color: 'var(--text-primary)', 
                    precision: 0 
                }, 
                grid: { color: 'rgba(255, 255, 255, 0.15)' } 
            }
        },
        interaction: { intersect: false, mode: 'index' }
    }
});

            }

            // Tab Logic
            const tabButtons = document.querySelectorAll('.list-tab-btn');
            const tabContents = document.querySelectorAll('.tab-content');
            tabButtons.forEach(button => {
                button.addEventListener('click', () => {
                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    button.classList.add('active');
                    const tabId = button.getAttribute('data-tab');
                    tabContents.forEach(content => {
                        content.id === tabId ? content.classList.add('active') : content.classList.remove('active');
                    });
                });
            });
        });
    </script>
</body>
</html>