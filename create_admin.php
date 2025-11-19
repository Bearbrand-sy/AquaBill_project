<?php
// create_admin.php
require 'config.php';

// <-- Change these values before running -->
$email = 'super@example.com';
$password = 'superpassword';
$name = 'Super Admin';
$role = 'superadmin'; // superadmin|admin|viewer

if (!in_array($role, ['superadmin','admin','viewer'])) {
    die("Invalid role");
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo "Admin already exists.";
    exit;
}

$ins = $pdo->prepare("INSERT INTO admins (name, email, password, role) VALUES (?,?,?,?)");
$ins->execute([$name, $email, $hash, $role]);

$adminId = $pdo->lastInsertId();

// Audit log of creation (no admin_id because manual)
$ip = $_SERVER['REMOTE_ADDR'] ?? null;
$log = $pdo->prepare("INSERT INTO audit_logs (admin_id, action, table_name, record_id, details, ip) VALUES (?,?,?,?,?,?)");
$log->execute([null, 'create_initial_admin', 'admins', $adminId, "created $email as $role", $ip]);

echo "Admin created. Email: $email  Password: $password Role: $role";
