<?php
error_reporting(0);
ini_set('display_errors', 0);
include 'config/config.php';

try {
    $db->beginTransaction();

    // Reset views_monthly ke 0
    $stmt = $db->prepare("UPDATE videos SET views_monthly = 0");
    $stmt->execute();

    $db->commit();
    error_log("Monthly views reset successfully.");
} catch (PDOException $e) {
    $db->rollBack();
    error_log("Database error: " . $e->getMessage());
} catch (Exception $e) {
    error_log("Server error: " . $e->getMessage());
}
?>
