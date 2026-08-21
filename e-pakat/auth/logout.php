<?php
session_start();
require_once '../config/db.php';

if (isset($_SESSION['user_id'])) {
    // Log activity
    try {
        $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
        $logStmt->execute([$_SESSION['user_id'], 'Logout', 'User logout']);
    } catch (\PDOException $e) {
        // Ignore logging error if DB is down
    }
}

session_unset();
session_destroy();
header("Location: login.php");
exit();
?>
