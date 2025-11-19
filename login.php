<?php 
session_start();
if (isset($_SESSION['admin'])) {
    header("Location: admin/dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>AquaBill – Admin Login</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="login-body">

<div class="login-container">
    <h2>AquaBill Admin Login</h2>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="error-box">
            <?php 
                echo $_SESSION['error']; 
                unset($_SESSION['error']);
            ?>
        </div>
    <?php endif; ?>

    <form action="auth.php" method="POST">

        <label>Username</label>
        <input type="text" name="username" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit" name="login" class="btn-login">Login</button>
    </form>
</div>

</body>
</html>
