<?php
// TAMBAHKAN 3 BARIS INI UNTUK DEBUGGING
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include '../config/config.php';
$seoData = json_decode(file_get_contents('../include/json/seo.json'), true);

if (!isset($_SESSION['user_id'])) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Authentication required.']);
        exit;
    }
    header('Location: /auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Konfigurasi Penarikan
define('MINIMUM_WITHDRAWAL', 10.00);
define('WITHDRAWAL_FEE_PERCENTAGE', 5); // 5% fee

// ======================================================================
// AJAX HANDLER UNTUK PERMINTAAN PENARIKAN
// ======================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');
    $response = ['status' => 'error', 'message' => 'An unexpected error occurred.'];

    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        $response['message'] = "Invalid security token.";
        echo json_encode($response);
        exit;
    }

    try {
        // Ambil saldo terakhir dari DB untuk validasi
        $stmt = $db->prepare("SELECT available_balance FROM users WHERE id = :user_id FOR UPDATE");
        $stmt->execute([':user_id' => $user_id]);
        $user_balance = (float)$stmt->fetchColumn();

        // Validasi Input
        $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
        $payment_method = trim($_POST['payment_method'] ?? '');
        $payment_details = trim($_POST['payment_details'] ?? '');

        if (!$amount || empty($payment_method) || empty($payment_details)) {
            throw new Exception("Please fill all required fields.");
        }
        if ($amount < MINIMUM_WITHDRAWAL) {
            throw new Exception("Minimum withdrawal amount is $" . number_format(MINIMUM_WITHDRAWAL, 2));
        }
        if ($amount > $user_balance) {
            throw new Exception("Withdrawal amount cannot exceed your available balance.");
        }

        // Kalkulasi biaya
        $fee = ($amount * WITHDRAWAL_FEE_PERCENTAGE) / 100;
        $net_amount = $amount - $fee;

        // Proses Transaksi Database
        $db->beginTransaction();

        // 1. Kurangi saldo pengguna
        $new_balance = $user_balance - $amount;
        $stmt = $db->prepare("UPDATE users SET available_balance = :new_balance WHERE id = :user_id");
        $stmt->execute([':new_balance' => $new_balance, ':user_id' => $user_id]);

        // 2. Catat permintaan penarikan
        $stmt = $db->prepare(
            "INSERT INTO withdrawals (user_id, amount, fee, payment_method, payment_details) VALUES (:user_id, :amount, :fee, :method, :details)"
        );
        $stmt->execute([
            ':user_id' => $user_id,
            ':amount' => $amount,
            ':fee' => $fee,
            ':method' => $payment_method,
            ':details' => $payment_details
        ]);
        $last_id = $db->lastInsertId();
        
        $db->commit();

        $response = [
            'status' => 'success',
            'message' => 'Withdrawal request submitted successfully!',
            'new_balance' => number_format($new_balance, 2),
            'new_request' => [
                'id' => $last_id,
                'requested_at' => date('M d, Y'),
                'amount' => number_format($amount, 2),
                'fee' => number_format($fee, 2),
                'status' => 'pending',
                'payment_method' => htmlspecialchars($payment_method)
            ]
        ];

    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        $response['message'] = $e->getMessage();
    }

    echo json_encode($response);
    exit;
}

// ======================================================================
// LOGIKA UNTUK MENAMPILKAN HALAMAN (PAGE LOAD)
// ======================================================================
// Ambil data pengguna (termasuk saldo)
$stmt = $db->prepare("SELECT username, available_balance FROM users WHERE id = :id");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Ambil riwayat penarikan
$stmt = $db->prepare("SELECT * FROM withdrawals WHERE user_id = :user_id ORDER BY requested_at DESC");
$stmt->execute([':user_id' => $user_id]); 
$withdrawals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil statistik tambahan
$stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) as total, status FROM withdrawals WHERE user_id = :user_id GROUP BY status");
$stmt->execute([':user_id' => $user_id]);
$stats_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stats = ['pending' => 0.00, 'completed' => 0.00];
foreach($stats_raw as $stat) {
    if (isset($stats[$stat['status']])) {
        $stats[$stat['status']] = $stat['total'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdraw - <?php echo htmlspecialchars($seoData['title']); ?></title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <link rel="stylesheet" href="css/main.css?v=1.001">
    <link rel="stylesheet" href="css/pages/withdraw.css?v=1.002">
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
            
                <h1 class="text-3xl font-bold mb-8 bg-gradient-to-r from-cyan-400 to-green-400 bg-clip-text text-transparent"><i class="bi bi-cash-coin mr-3"></i>Withdraw Earnings</h1>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-wallet2"></i></div>
                        <div id="display-balance" class="stat-value">$<?= number_format($user['available_balance'], 2) ?></div>
                        <div class="stat-label">Available Balance</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
                        <div class="stat-value">$<?= number_format($stats['pending'], 2) ?></div>
                        <div class="stat-label">Pending Withdrawals</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
                        <div class="stat-value">$<?= number_format($stats['completed'], 2) ?></div>
                        <div class="stat-label">Total Withdrawn</div>
                    </div>
                </div>

                <div class="universal-card p-6 md:p-8">
                    <div class="withdraw-layout">
                        <div>
                            <h3 class="text-xl font-bold mb-6 text-white">Request a New Withdrawal</h3>
                            <form id="withdraw-form">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                <div class="form-group">
                                    <label for="amount" class="form-label">Amount (USD)</label>
                                    <input type="number" name="amount" id="amount" class="form-input" placeholder="e.g., 50.00" step="0.01" required>
                                </div>
                                <div class="form-group">
                                    <label for="payment_method" class="form-label">Payment Method</label>
                                    <select name="payment_method" id="payment_method" class="form-select" required>
                                        <option value="">-- Select a method --</option>
                                        <option value="paypal">PayPal</option>
                                        <option value="bank_transfer">Bank Transfer</option>
                                        <option value="usdt_trc20">USDT (TRC-20)</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="payment_details" class="form-label">Payment Details</label>
                                    <textarea name="payment_details" id="payment_details" class="form-textarea" rows="4" placeholder="Enter your PayPal email, bank account details, or USDT wallet address." required></textarea>
                                </div>
                                <button type="submit" class="primary-button w-full text-lg py-3"><i class="bi bi-send-check mr-2"></i>Submit Request</button>
                            </form>
                        </div>
                        <div class="info-box">
                            <h4><i class="bi bi-info-circle-fill mr-2"></i>Information</h4>
                            <ul>
                                <li><i class="bi bi-tag-fill"></i><div><strong>Minimum Withdrawal:</strong> $<?= number_format(MINIMUM_WITHDRAWAL, 2) ?></div></li>
                                <li><i class="bi bi-percent"></i><div><strong>Withdrawal Fee:</strong> <?= WITHDRAWAL_FEE_PERCENTAGE ?>%</div></li>
                                <li><i class="bi bi-clock-history"></i><div><strong>Processing Time:</strong> 1-3 business days.</div></li>
                                <li><i class="bi bi-shield-check"></i><div>Please double-check your payment details before submitting.</div></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="universal-card p-6 md:p-8 mt-8">
                    <h3 class="text-xl font-bold mb-6 text-white">Withdrawal History</h3>
                    <div class="overflow-x-auto">
                        <table class="withdraw-history-table">
                            <thead>
                                <tr><th>Date</th><th>Amount</th><th>Fee</th><th>Status</th><th>Method</th></tr>
                            </thead>
                            <tbody id="history-table-body">
                                <?php if (empty($withdrawals)): ?>
                                    <tr><td colspan="5" class="text-center text-gray-500 py-8">No withdrawal history found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($withdrawals as $w): ?>
                                    <tr>
                                        <td class="text-gray-400"><?= date('M d, Y', strtotime($w['requested_at'])) ?></td>
                                        <td class="font-bold text-white">$<?= number_format($w['amount'], 2) ?></td>
                                        <td class="text-red-400">-$<?= number_format($w['fee'], 2) ?></td>
                                        <td><span class="status-badge status-<?= $w['status'] ?>"><i class="bi bi-dot"></i><?= htmlspecialchars($w['status']) ?></span></td>
                                        <td class="text-gray-300"><?= htmlspecialchars($w['payment_method']) ?></td>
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

        const withdrawForm = document.getElementById('withdraw-form');
        withdrawForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const button = this.querySelector('button[type="submit"]');
            const originalButtonHTML = button.innerHTML;
            button.disabled = true;
            button.innerHTML = `<i class="bi bi-hourglass-split animate-spin mr-2"></i>Processing...`;

            try {
                const formData = new FormData(this);
                const response = await fetch('', {
                    method: 'POST',
                    body: formData,
                    headers: {'X-Requested-With': 'XMLHttpRequest'}
                });
                const result = await response.json();

                if (!response.ok) throw new Error(result.message || 'An network error occurred.');
                
                Swal.fire({ icon: 'success', title: 'Success!', text: result.message, timer: 2000, showConfirmButton: false });
                
                // Update UI dynamically
                document.getElementById('display-balance').textContent = '$' + result.new_balance;
                const historyBody = document.getElementById('history-table-body');
                
                // Hapus pesan 'empty' jika ada
                const emptyRow = historyBody.querySelector('td[colspan="5"]');
                if (emptyRow) emptyRow.parentElement.remove();

                const newRow = document.createElement('tr');
                newRow.innerHTML = `
                    <td class="text-gray-400">${result.new_request.requested_at}</td>
                    <td class="font-bold text-white">$${result.new_request.amount}</td>
                    <td class="text-red-400">-$${result.new_request.fee}</td>
                    <td><span class="status-badge status-pending"><i class="bi bi-dot"></i>${result.new_request.status}</span></td>
                    <td class="text-gray-300">${result.new_request.payment_method}</td>
                `;
                historyBody.prepend(newRow); // Tambahkan ke paling atas
                this.reset();

            } catch (error) {
                Swal.fire({ icon: 'error', title: 'Oops...', text: error.message });
            } finally {
                button.disabled = false;
                button.innerHTML = originalButtonHTML;
            }
        });
    });
    </script>
</body>
</html>