<?php
// Membuat koneksi ke Redis
$redis = new Redis();

try {
    // Hubungkan ke Redis server (default: 127.0.0.1:6379)
    $redis->connect('127.0.0.1', 6379);

    // Masukkan password Redis (ganti 'your_redis_password' dengan password Redis Anda)
    $redis->auth('##2jandamuda!!@@');

    // Set dan ambil nilai dari Redis
    $redis->set('test_key', 'Redis bekerja!');
    $value = $redis->get('test_key');

    echo "Nilai dari Redis: " . $value;
} catch (Exception $e) {
    echo "Redis tidak berfungsi: " . $e->getMessage();
}
?>
