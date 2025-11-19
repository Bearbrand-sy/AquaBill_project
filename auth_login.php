<?php
// auth_login.php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$ip = $_SERVER['REMOTE_ADDR'] ?? null;

if (!$email || !$password) {
    header('Location: login.php?error=Missing+credentials');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
$stmt->execute([$email]);
$admin = $stmt->fetch();

if ($admin && password_verify($password, $admin['password'])) {
    $_SESSION['admin'] = [
        'id' => $admin['id'],
        'name' => $admin['name'],
        'email' => $admin['email'],
        'role' => $admin['role']
    ];

    // audit log
    $log = $pdo->prepare("INSERT INTO audit_logs (admin_id, action, details, ip) VALUES (?,?,?,?)");
    $log->execute([$admin['id'], 'login_success', "Login successful for {$email}", $ip]);

    header('Location: admin_dashboard.php');
    exit;
} else {
    $adminId = $admin['id'] ?? null;
    $log = $pdo->prepare("INSERT INTO audit_logs (admin_id, action, details, ip) VALUES (?,?,?,?)");
    $log->execute([$adminId, 'login_failed', "Login failed for {$email}", $ip]);

    header('Location: login.php?error=Invalid+login+credentials');
    exit;
}
