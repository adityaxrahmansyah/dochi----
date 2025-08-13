<?php
// TAMBAHKAN 3 BARIS INI UNTUK DEBUGGING
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include '../config/config.php';
$seoData = json_decode(file_get_contents('../include/json/seo.json'), true);

if (!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}
$user_id = $_SESSION['user_id'];

// ======================================================================
// LOGIKA UNTUK MENAMPILKAN HALAMAN (PAGE LOAD)
// ======================================================================

// 1. Ambil data pengguna, termasuk kode afiliasi
$stmt = $db->prepare("SELECT username, affiliate_code FROM users WHERE id = :id");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// 2. Jika pengguna belum punya kode afiliasi, buatkan satu
if (empty($user['affiliate_code'])) {
    $new_code = strtoupper(bin2hex(random_bytes(6))); // e.g., A1B2C3D4E5F6
    
    // Simpan kode baru ke database
    $stmt_update = $db->prepare("UPDATE users SET affiliate_code = :code WHERE id = :id");
    $stmt_update->execute([':code' => $new_code, ':id' => $user_id]);
    
    // Update variabel user saat ini
    $user['affiliate_code'] = $new_code;
}
$affiliate_link = "https://dochi.co/auth/register.php?ref=" . $user['affiliate_code'];

// 3. Ambil statistik afiliasi (Versi Kompatibel dengan PHP 7.x)
$stmt_stats = $db->prepare("
    SELECT 
        status, 
        COUNT(id) as referral_count, 
        COALESCE(SUM(commission), 0) as total_commission
    FROM affiliate_conversions 
    WHERE referrer_id = :user_id 
    GROUP BY status
");
$stmt_stats->execute([':user_id' => $user_id]);
$stats_from_db = $stmt_stats->fetchAll(PDO::FETCH_ASSOC);

// Kelompokkan hasil secara manual untuk meniru PDO::FETCH_KEY_GROUP
$stats_raw = [];
foreach ($stats_from_db as $row) {
    $stats_raw[$row['status']][] = $row;
}

$stats = [
    'total_referrals' => 0,
    'pending_commission' => 0.00,
    'approved_commission' => 0.00,
    'paid_commission' => 0.00
];

if(isset($stats_raw['pending'])) {
    $stats['pending_commission'] = $stats_raw['pending'][0]['total_commission'];
    $stats['total_referrals'] += $stats_raw['pending'][0]['referral_count'];
}
if(isset($stats_raw['approved'])) {
    $stats['approved_commission'] = $stats_raw['approved'][0]['total_commission'];
    $stats['total_referrals'] += $stats_raw['approved'][0]['referral_count'];
}
if(isset($stats_raw['paid'])) {
    $stats['paid_commission'] = $stats_raw['paid'][0]['total_commission'];
    $stats['total_referrals'] += $stats_raw['paid'][0]['referral_count'];
}

// 4. Ambil riwayat konversi afiliasi
$stmt_history = $db->prepare("
    SELECT ac.created_at, ac.commission, ac.status, u.username as referred_username
    FROM affiliate_conversions ac
    JOIN users u ON ac.referred_id = u.id
    WHERE ac.referrer_id = :user_id
    ORDER BY ac.created_at DESC
    LIMIT 20
");
$stmt_history->execute([':user_id' => $user_id]); // <-- PERBAIKAN: Tambahkan titik dua (:)
$history = $stmt_history->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale-1.0">
    <title>Affiliate Program - <?php echo htmlspecialchars($seoData['title']); ?></title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <link rel="stylesheet" href="css/main.css?v=1.002">
    <link rel="stylesheet" href="css/pages/affiliate.css?v=1.002">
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
                <h1 class="text-3xl font-bold mb-2 bg-gradient-to-r from-cyan-400 to-green-400 bg-clip-text text-transparent"><i class="bi bi-people-fill mr-3"></i>Affiliate Program</h1>
                <p class="text-gray-400 mb-8">Invite new users and earn commissions from their activities.</p>

                <div class="universal-card p-6 md:p-8 mb-8">
                    <h3 class="text-xl font-bold mb-4 text-white">Your Unique Affiliate Link</h3>
                    <p class="text-gray-400 mb-4">Share this link with others. When they sign up, you'll earn a commission!</p>
                    <div class="affiliate-link-box">
                        <span id="affiliate-link" class="affiliate-link-text"><?= htmlspecialchars($affiliate_link) ?></span>
                        <button id="copy-link-btn" class="primary-button flex-shrink-0"><i class="bi bi-clipboard-check-fill mr-2"></i>Copy Link</button>
                    </div>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-person-plus-fill"></i></div>
                        <div class="flex-grow"> <div class="stat-value"><?= number_format($stats['total_referrals']) ?></div>
                            <div class="stat-label">Total Referrals</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
                            <div class="stat-value">$<?= number_format($stats['pending_commission'], 2) ?></div>
                            <div class="stat-label">Pending Commission</div>
                    </div>
                     <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-patch-check-fill"></i></div>
                        <div>
                            <div class="stat-value">$<?= number_format($stats['approved_commission'], 2) ?></div>
                            <div class="stat-label">Approved Commission</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                        <div>
                            <div class="stat-value">$<?= number_format($stats['paid_commission'], 2) ?></div>
                            <div class="stat-label">Total Commission Paid</div>
                        </div>
                    </div>
                </div>

                <div class="universal-card p-6 md:p-8 mt-8">
                    <h3 class="text-xl font-bold mb-6 text-white">Referral History</h3>
                    <div class="overflow-x-auto">
                        <table class="affiliate-history-table">
                            <thead>
                                <tr><th>Date</th><th>Referred User</th><th>Commission</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($history)): ?>
                                    <tr><td colspan="4" class="text-center text-gray-500 py-8">You have no referral history yet.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($history as $item): ?>
                                    <tr>
                                        <td class="text-gray-400"><?= date('M d, Y', strtotime($item['created_at'])) ?></td>
                                        <td class="font-semibold text-white">@<?= htmlspecialchars($item['referred_username']) ?></td>
                                        <td class="font-bold text-green-400">$<?= number_format($item['commission'], 2) ?></td>
                                        <td><span class="commission-badge status-<?= $item['status'] ?>"><?= htmlspecialchars($item['status']) ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- MOBILE MENU ---
        // (kode JS untuk mobile menu)

        // --- COPY LINK BUTTON ---
        const copyBtn = document.getElementById('copy-link-btn');
        const linkText = document.getElementById('affiliate-link').textContent;

        copyBtn.addEventListener('click', function() {
            navigator.clipboard.writeText(linkText).then(() => {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Affiliate link copied!',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true
                });
            }).catch(err => {
                console.error('Failed to copy text: ', err);
                Swal.fire({ icon: 'error', title: 'Oops...', text: 'Failed to copy the link.' });
            });
        });
    });
    </script>
</body>
</html>