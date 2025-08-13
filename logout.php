<?php
require_once __DIR__ . '/include/auth.php';

Auth::logout();
header('Location: /battleground.php');
exit;
?>