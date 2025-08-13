<?php
// telegram_bot.php
// Webhook endpoint untuk Bot Verifikasi Telegram

// 1. Load Konfigurasi & Database
// Pastikan path ini benar sesuai dengan struktur folder Anda
require_once __DIR__ . '/../config/config.php';

// 2. Definisi Konstanta Bot
// Sangat disarankan untuk menyimpan token ini di file config.php atau environment variable
define('BOT_TOKEN', '7855535599:AAG_k6-6ZjXWNLmztB9yiNvV3o7Smu1GamQ');
define('API_URL', 'https://api.telegram.org/bot' . BOT_TOKEN . '/');

/**
 * Fungsi untuk mengirim pesan ke pengguna melalui Telegram API.
 * @param string $chat_id ID unik chat pengguna.
 * @param string $message Teks pesan yang akan dikirim.
 * @return void
 */
function sendMessage($chat_id, $message) {
    $url = API_URL . "sendMessage?chat_id=" . $chat_id . "&text=" . urlencode($message);
    
    // Menggunakan file_get_contents untuk request sederhana, bisa diganti cURL jika perlu
    $response = @file_get_contents($url);
    if ($response === false) {
        error_log("Telegram Bot: Failed to send message to chat_id: $chat_id");
    }
}

/**
 * Fungsi utama untuk memproses pesan yang masuk dari pengguna.
 * @param array $message Objek pesan dari update Telegram.
 * @return void
 */
function processMessage($message) {
    global $db; // Menggunakan koneksi database dari config.php

    $chat_id = $message['chat']['id'];
    $text = $message['text'];
    $telegram_username = $message['from']['username'] ?? null;

    // Hanya proses jika pengguna mengirim perintah /start dan memiliki username
    if ($text === '/start' && !empty($telegram_username)) {
        try {
            // Cek apakah ada akun PENDING yang cocok dengan username Telegram ini
            $stmt = $db->prepare(
                "SELECT id, status FROM users WHERE telegram_username = :telegram_username AND status = 'pending' LIMIT 1"
            );
            $stmt->execute([':telegram_username' => $telegram_username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // --- KASUS 1: Akun Ditemukan & Masih Pending ---
                // Aktifkan akun dan simpan chat_id untuk keperluan mendatang (misal: reset password)
                $updateStmt = $db->prepare(
                    "UPDATE users SET status = 'active', email_verified = 1, telegram_chat_id = :chat_id WHERE id = :id"
                );
                $updateStmt->execute([
                    ':chat_id' => $chat_id,
                    ':id'      => $user['id']
                ]);

                sendMessage($chat_id, "✅ Welcome aboard, @{$telegram_username}! Your Dochi.co account is now active. Log in here to get started: https://dochi.co/auth/login.php");

            } else {
                // --- KASUS 2: Akun Pending Tidak Ditemukan ---
                // Cek apakah akunnya sudah aktif sebelumnya
                $stmt_active = $db->prepare(
                    "SELECT id FROM users WHERE telegram_username = :telegram_username AND status = 'active' LIMIT 1"
                );
                $stmt_active->execute([':telegram_username' => $telegram_username]);
                
                if ($stmt_active->fetch()) {
                    // Akun sudah ada dan aktif, cukup kirim sapaan
                    sendMessage($chat_id, "Hello, @{$telegram_username}! Your account is already active.");
                } else {
                    // Akun sama sekali tidak ditemukan di database
                    sendMessage($chat_id, "Hello, @{$telegram_username}! We couldn't find a pending account associated with this Telegram username. Please register on our website first.");
                }
            }

        } catch (PDOException $e) {
            // Tangani error database
            error_log("Telegram Bot - Database Error: " . $e->getMessage());
            sendMessage($chat_id, "Sorry, a server error occurred. Please try again in a few moments.");
        }
    } else {
        // --- KASUS 3: Pengguna mengirim pesan selain /start ---
        sendMessage($chat_id, "Hello! Please press 'Start' to verify your account after registering on our website.");
    }
}

// 6. Menerima Update dari Telegram (Webhook)
$content = file_get_contents("php://input");
$update = json_decode($content, true);

if ($update && isset($update['message'])) {
    processMessage($update['message']);
}

// Respon OK ke Telegram untuk menandakan webhook diterima
http_response_code(200);
?>