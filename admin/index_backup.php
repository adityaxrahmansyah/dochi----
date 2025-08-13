<?php

session_start();
    if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
        header('LOCATION:https://ohbro.co/');
        die();
    }
    
// Cegah indeksasi oleh mesin pencari
header("X-Robots-Tag: noindex, nofollow", true);
// Tambahkan header keamanan
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer-when-downgrade');



include '../config/config.php';

// Popular Video
try {
    // Fetch 4 popular videos
    $queryPopular = "
        SELECT v.id, v.title, vw.views
        FROM videos v
        INNER JOIN views vw ON v.id = vw.video_id
        ORDER BY vw.views DESC
        LIMIT 10";
    $stmtPopular = $db->query($queryPopular);
    $popularVideos = $stmtPopular->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $popularVideos = []; // Fallback if query fails
    error_log("Error fetching popular videos: " . $e->getMessage());
}

// New Videos
$queryNewVideos = "SELECT id, title FROM videos ORDER BY upload_date DESC LIMIT 10";
$stmtNewVideos = $db->query($queryNewVideos);
$newVideos = [];
while ($row = $stmtNewVideos->fetch(PDO::FETCH_ASSOC)) {
    // Pastikan title dan id valid
    $id = $row['id'];
    $title = $row['title'] ?? 'Untitled Video';
    $newVideos[] = [
        'id' => htmlspecialchars($id, ENT_QUOTES, 'UTF-8'),
        'title' => htmlspecialchars($title, ENT_QUOTES, 'UTF-8'),
        'url' => "/v?go=" . urlencode($id),
    ];
}


// Total Videos Uploaded
$queryTotalVideos = "SELECT COUNT(*) AS total FROM videos";
$stmtTotal = $db->query($queryTotalVideos);
$totalVideos = $stmtTotal->fetch(PDO::FETCH_ASSOC)['total'];

// Statistics Over Time
$queryStats = "
    SELECT DATE(upload_date) AS date, COUNT(*) AS count
    FROM videos
    WHERE upload_date >= CURDATE() - INTERVAL 7 DAY
    GROUP BY DATE(upload_date)";
$stmtStats = $db->query($queryStats);
$statsData = [];

// Data default untuk 7 hari terakhir
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $statsData[$date] = 0; // Default 0 uploads
}

// Overwrite dengan data dari database
while ($row = $stmtStats->fetch(PDO::FETCH_ASSOC)) {
    $statsData[$row['date']] = (int)$row['count'];
}



?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.0/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <title>Dashboard</title>
</head>
<body class="bg-gray-100">
    <?php include 'include/header.php'; ?>
    <div class="container mx-auto p-4">
        <h1 class="text-3xl font-extrabold text-center mb-8 text-gray-800">Dashboard</h1>

        <div class="flex justify-center mb-8">
            <div class="bg-white shadow rounded-lg p-1">
                <ul class="flex space-x-1">
                    <li class="tab-item active">
                        <a href="/admin" class="py-3 px-4 block text-blue-600 font-semibold transition duration-300">Dashboard</a>
                    </li>
                    <li class="tab-item">
                        <a href="manage_videos.php" class="py-3 px-4 block text-gray-600 font-semibold">Manage</a>
                    </li>
                    <li class="tab-item">
                        <a href="cache_purge.php" class="py-3 px-4 block text-gray-600 font-semibold">CF Cache Purge</a>
                    </li>
                    <li class="tab-item">
                        <a href="seo.php" class="py-3 px-4 block text-gray-600 font-semibold">SEO</a>
                    </li>
                    <li class="tab-item">
                        <a href="ads.php" class="py-3 px-4 block text-gray-600 font-semibold">Ads</a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
            <!-- Kolom 1 -->
            <div>
                <div class="relative bg-gradient-to-r from-purple-600 to-pink-600 text-white shadow-lg rounded-lg p-8">
                    <div class="flex items-center mb-4">
                        <i class="bi bi-star text-5xl mr-4 bg-white bg-opacity-20 rounded-full p-4"></i>
                        <div>
                            <h2 class="text-2xl font-bold">Popular Videos</h2>
                            <p class="text-sm text-gray-200 opacity-75">Most Viewed Videos</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <ul class="list-disc pl-5">
                            <?php 
                            // Membagi array menjadi dua bagian
                            if (!empty($popularVideos)) {
                                $firstColumn = array_slice($popularVideos, 0, 5);
                                $secondColumn = array_slice($popularVideos, 5);
            
                                foreach ($firstColumn as $video): ?>
                                    <li>
                                        <a href="/v?go=<?php echo urlencode($video['id']); ?>" class="text-white hover:underline">
                                            <?php echo htmlspecialchars($video['title']); ?> (<?php echo $video['views']; ?> Views)
                                        </a>
                                    </li>
                                <?php endforeach; 
                            } else { ?>
                                <li>No popular videos available.</li>
                            <?php } ?>
                        </ul>
                        <ul class="list-disc pl-5">
                            <?php 
                            if (!empty($popularVideos)) {
                                foreach ($secondColumn as $video): ?>
                                    <li>
                                        <a href="/v?go=<?php echo urlencode($video['id']); ?>" class="text-white hover:underline">
                                            <?php echo htmlspecialchars($video['title']); ?> (<?php echo $video['views']; ?> Views)
                                        </a>
                                    </li>
                                <?php endforeach;
                            } ?>
                        </ul>
                    </div>
                </div>
                <br>
                <div class="relative bg-gradient-to-r from-green-600 to-teal-600 text-white shadow-lg rounded-lg p-8 mb-4">
                    <div class="flex items-center mb-4">
                        <i class="bi bi-file-earmark-text text-5xl mr-4 bg-white bg-opacity-20 rounded-full p-4"></i>
                        <div>
                            <h2 class="text-2xl font-bold">10 New Videos</h2>
                            <p class="text-sm text-gray-200 opacity-75">Latest Uploads</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <!-- Kolom 1 -->
                        <ul class="list-disc pl-5">
                            <?php 
                            $firstColumn = array_slice($newVideos, 0, 5);
                            foreach ($firstColumn as $video): ?>
                                <li>
                                    <a href="<?php echo $video['url']; ?>" class="text-white hover:underline">
                                        <?php echo $video['id']; ?> - <?php echo $video['title']; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <!-- Kolom 2 -->
                        <ul class="list-disc pl-5">
                            <?php 
                            $secondColumn = array_slice($newVideos, 5);
                            foreach ($secondColumn as $video): ?>
                                <li>
                                    <a href="<?php echo $video['url']; ?>" class="text-white hover:underline">
                                        <?php echo $video['id']; ?> - <?php echo $video['title']; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

            </div>

            <!-- Kolom 2 -->
            <div>
                <div class="relative bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-lg rounded-lg p-8 mb-4">
                    <div class="flex items-center mb-4">
                        <i class="bi bi-film text-5xl mr-4 bg-white bg-opacity-20 rounded-full p-4"></i>
                        <div>
                            <h2 class="text-2xl font-bold">Total Videos Uploaded</h2>
                            <p class="text-sm text-gray-200 opacity-75">Uploads and Activity</p>
                        </div>
                    </div>
                    <p id="totalVideos" class="text-4xl font-extrabold text-white">
                        <?php echo $totalVideos; ?> Videos
                    </p>
                </div>
                
                <!-- Statistics Chart -->
                <div class="bg-white shadow-lg rounded-lg p-8">
                    
                    <canvas id="videoChart" class="w-full h-64"></canvas>
                </div>
            </div>
        </div>
    </div>
<?php include 'include/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const statsData = <?php echo json_encode($statsData); ?>;
    </script>
    <script src="assets/js/script.js?v=1.36"></script>
</body>
</html>
