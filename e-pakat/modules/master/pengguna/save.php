<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../../auth/login.php");
    exit();
}
require_once '../../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $name = trim($_POST['name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $status = $_POST['status'];
    
    // Validate email and username uniqueness
    try {
        if ($id > 0) {
            $check = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
            $check->execute([$username, $email, $id]);
        } else {
            $check = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $check->execute([$username, $email]);
        }
        
        if ($check->rowCount() > 0) {
            die("Username atau Email sudah digunakan.");
        }

        if ($id > 0) {
            if (!empty($_POST['password'])) {
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET name=?, username=?, email=?, password=?, role=?, status=? WHERE id=?");
                $stmt->execute([$name, $username, $email, $password, $role, $status, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET name=?, username=?, email=?, role=?, status=? WHERE id=?");
                $stmt->execute([$name, $username, $email, $role, $status, $id]);
            }
        } else {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, username, email, password, role, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $username, $email, $password, $role, $status]);
        }

        header("Location: index.php");
        exit();

    } catch (\PDOException $e) {
        die("Terjadi kesalahan pada database: " . htmlspecialchars($e->getMessage()));
    }
} else {
    header("Location: index.php");
    exit();
}
?>
