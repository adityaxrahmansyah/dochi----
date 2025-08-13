<?php
session_start();
include '../config/config.php';
$seoData = json_decode(file_get_contents('../include/json/seo.json'), true);

// Authentication check
if (!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get statistics
// 1. Total videos
$stmt = $db->prepare("SELECT COUNT(*) FROM video_ownership WHERE user_id = :user_id AND is_owner = 1");
$stmt->execute([':user_id' => $user_id]);
$total_videos = $stmt->fetchColumn();

// 2. Total views & earnings
$stmt = $db->prepare("
    SELECT SUM(vt.views) as total_views, SUM(vt.earnings) as total_earnings 
    FROM video_ownership vo 
    JOIN video_traffic vt ON vo.video_id = vt.video_id 
    WHERE vo.user_id = :user_id
");
$stmt->execute([':user_id' => $user_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
$total_views = $stats['total_views'] ?? 0;
$total_earnings = $stats['total_earnings'] ?? 0;

// 3. Top videos
$stmt = $db->prepare("
    SELECT v.id, v.title, v.views, SUM(vt.earnings) as earnings 
    FROM video_ownership vo 
    JOIN videos v ON vo.video_id = v.id 
    LEFT JOIN video_traffic vt ON v.id = vt.video_id 
    WHERE vo.user_id = :user_id 
    GROUP BY v.id 
    ORDER BY v.views DESC 
    LIMIT 5
");
$stmt->execute([':user_id' => $user_id]);
$top_videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Recent traffic data for chart
$stmt = $db->prepare("
    SELECT DATE(vt.view_date) as date, SUM(vt.views) as views, SUM(vt.earnings) as earnings 
    FROM video_ownership vo 
    JOIN video_traffic vt ON vo.video_id = vt.video_id 
    WHERE vo.user_id = :user_id 
    GROUP BY DATE(vt.view_date) 
    ORDER BY vt.view_date DESC 
    LIMIT 7
");
$stmt->execute([':user_id' => $user_id]);
$traffic_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
$traffic_data = array_reverse($traffic_data); // Show oldest to newest

// Format data for chart
$dates = [];
$views = [];
$earnings = [];
foreach ($traffic_data as $data) {
    $dates[] = date('M d', strtotime($data['date']));
    $views[] = (int)$data['views'];
    $earnings[] = (float)$data['earnings'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo htmlspecialchars($seoData['title']); ?></title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <link rel="stylesheet" href="css/main.css?v=0.002">
    <link rel="stylesheet" href="css/pages/index.css?v=0.001">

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
                Dashboard Overview
            </h1>
            
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Videos Card -->
                <div class="dashboard-card p-6">
                    <div class="flex items-center">
                        <div class="stat-icon videos">
                            <i class="bi bi-collection-play"></i>
                        </div>
                        <div>
                            <div class="stat-value"><?= number_format($total_videos) ?></div>
                            <div class="stat-label">Total Videos</div>
                        </div>
                    </div>
                </div>
                
                <!-- Views Card -->
                <div class="dashboard-card p-6">
                    <div class="flex items-center">
                        <div class="stat-icon views">
                            <i class="bi bi-eye"></i>
                        </div>
                        <div>
                            <div class="stat-value"><?= number_format($total_views) ?></div>
                            <div class="stat-label">Total Views</div>
                        </div>
                    </div>
                </div>
                
                <!-- Earnings Card -->
                <div class="dashboard-card p-6">
                    <div class="flex items-center">
                        <div class="stat-icon earnings">
                            <i class="bi bi-cash"></i>
                        </div>
                        <div>
                            <div class="stat-value">$<?= number_format($total_earnings, 2) ?></div>
                            <div class="stat-label">Total Earnings</div>
                        </div>
                    </div>
                </div>
                
                <!-- Balance Card -->
                <div class="dashboard-card p-6">
                    <div class="flex items-center">
                        <div class="stat-icon balance">
                            <i class="bi bi-wallet2"></i>
                        </div>
                        <div>
                            <div class="stat-value">$<?= number_format($user['available_balance'], 2) ?></div>
                            <div class="stat-label">Available Balance</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <a href="upload.php" class="quick-action">
                    <i class="bi bi-cloud-upload"></i>
                    <h3>Upload New Video</h3>
                    <p>Share your content and start earning</p>
                </a>
                
                <a href="affiliate.php" class="quick-action">
                    <i class="bi bi-share"></i>
                    <h3>Invite & Earn</h3>
                    <p>Share your affiliate link</p>
                </a>
                
                <a href="withdraw.php" class="quick-action">
                    <i class="bi bi-cash-coin"></i>
                    <h3>Withdraw Earnings</h3>
                    <p>Get paid for your videos</p>
                </a>
            </div>
            
            <!-- Chart and Top Videos -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- Traffic Chart -->
                <div class="lg:col-span-2 chart-container">
                    <h2 class="text-lg font-semibold mb-4 text-white">Views & Earnings (Last 7 Days)</h2>
                    <canvas id="trafficChart" height="250"></canvas>
                </div>
                
                <!-- Top Videos -->
                <div class="dashboard-card">
                    <div class="p-6 border-b border-gray-700">
                        <h2 class="text-lg font-semibold">Top Videos</h2>
                    </div>
                    
                    <?php if (empty($top_videos)): ?>
                        <div class="p-6 text-center">
                            <i class="bi bi-collection-play text-4xl text-gray-500 mb-4"></i>
                            <p class="text-gray-400 mb-4">No videos uploaded yet.</p>
                            <a href="upload.php" class="text-cyan-400 hover:text-cyan-300 font-semibold">
                                Upload your first video
                            </a>
                        </div>
                    <?php else: ?>
                        <div>
                            <?php foreach ($top_videos as $video): ?>
                                <div class="video-item">
                                    <div class="flex justify-between items-center">
                                        <div class="flex-1">
                                            <h3 class="font-medium text-white"><?= htmlspecialchars($video['title'] ?: 'Untitled Video') ?></h3>
                                            <div class="flex mt-1 text-sm text-gray-400 space-x-4">
                                                <span class="flex items-center">
                                                    <i class="bi bi-eye mr-1"></i> <?= number_format($video['views']) ?>
                                                </span>
                                                <span class="flex items-center">
                                                    <i class="bi bi-cash mr-1"></i> $<?= number_format($video['earnings'], 2) ?>
                                                </span>
                                            </div>
                                        </div>
                                        <a href="/v?go=<?= htmlspecialchars($video['id']) ?>" target="_blank" class="text-cyan-400 hover:text-cyan-300">
                                            <i class="bi bi-box-arrow-up-right"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
        </main>
    </div>
    
    <!-- Chart Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Mobile menu toggle
            const mobileMenuBtn = document.getElementById('mobile-menu-btn');
            const sidebar = document.getElementById('sidebar');
            
            mobileMenuBtn.addEventListener('click', function() {
                sidebar.classList.toggle('open');
            });

            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', function(e) {
                if (window.innerWidth <= 768 && !sidebar.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
                    sidebar.classList.remove('open');
                }
            });

            // Traffic Chart
            const ctx = document.getElementById('trafficChart').getContext('2d');
            
            const dates = <?= json_encode($dates) ?>;
            const views = <?= json_encode($views) ?>;
            const earnings = <?= json_encode($earnings) ?>;
            
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: dates,
                    datasets: [
                        {
                            label: 'Views',
                            data: views,
                            backgroundColor: 'rgba(0, 212, 255, 0.1)',
                            borderColor: '#00d4ff',
                            borderWidth: 3,
                            tension: 0.4,
                            yAxisID: 'y',
                            pointBackgroundColor: '#00d4ff',
                            pointBorderColor: '#00d4ff',
                            pointBorderWidth: 2,
                            pointRadius: 5
                        },
                        {
                            label: 'Earnings ($)',
                            data: earnings,
                            backgroundColor: 'rgba(0, 255, 136, 0.1)',
                            borderColor: '#00ff88',
                            borderWidth: 3,
                            tension: 0.4,
                            yAxisID: 'y1',
                            pointBackgroundColor: '#00ff88',
                            pointBorderColor: '#00ff88',
                            pointBorderWidth: 2,
                            pointRadius: 5
                        }
                    ]
                },
                options: {
                    responsive: true,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            labels: {
                                color: '#ffffff'
                            }
                        }
                    },
                    scales: {
                        x: {
                            ticks: {
                                color: '#a0a0a0'
                            },
                            grid: {
                                color: 'rgba(0, 212, 255, 0.1)'
                            }
                        },
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            beginAtZero: true,
                            ticks: {
                                color: '#a0a0a0'
                            },
                            grid: {
                                color: 'rgba(0, 212, 255, 0.1)'
                            }
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            beginAtZero: true,
                            ticks: {
                                color: '#a0a0a0'
                            },
                            grid: {
                                drawOnChartArea: false,
                            }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>
