<?php
$pin = 'gangtidenganpinkamu'; // Ganti dengan PIN Anda
$hashedPin = password_hash($pin, PASSWORD_DEFAULT);
echo "Hashed PIN: " . $hashedPin . "\n";
$pin2 = 'gangtidenganpinkamu';
$hashedPin2 = password_hash($pin2, PASSWORD_DEFAULT);
echo "Hashed PIN: " . $hashedPin2 . "\n";

$pin3 = 'gangtidenganpinkamu!!';
$hashedPin3 = password_hash($pin3, PASSWORD_DEFAULT);
echo "Hashed PIN: " . $hashedPin3 . "\n";
?>