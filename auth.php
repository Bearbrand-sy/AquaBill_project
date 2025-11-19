<?php
session_start();
require "includes/db.php";

if (isset($_POST['login'])) {

    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // SERVER-SIDE VALIDATION
    if (empty($username) || empty($password)) {
        $_SESSION['error'] = "All fields are required.";
        header("Location: login.php");
        exit();
    }

    // FETCH USER
    $stmt = $conn->prepare("SELECT * FROM admins WHERE username=? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        $_SESSION['error'] = "Incorrect username or password.";
        header("Location: login.php");
        exit();
    }

    $admin = $result->fetch_assoc();

    // VERIFY PASSWORD
    if (!password_verify($password, $admin['password'])) {
        $_SESSION['error'] = "Incorrect username or password.";
        header("Location: login.php");
        exit();
    }

    // SET SESSION
    $_SESSION['admin'] = [
        'id' => $admin['id'],
        'username' => $admin['username'],
        'role' => $admin['role']
    ];

    // AUDIT LOG
    $act = "Admin login: " . $admin['username'];
    $admin_id = $admin['id'];

    $log = $conn->prepare("INSERT INTO audit_logs(admin_id, action) VALUES (?,?)");
    $log->bind_param("is", $admin_id, $act);
    $log->execute();

    header("Location: admin/dashboard.php");
    exit();
}

header("Location: login.php");
exit();
?>
