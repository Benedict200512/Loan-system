<?php

require_once 'database/config.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        redirect('admin/dashboard.php');
    } else {
        redirect('user/dashboard.php');
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (strlen($username) < 6) {
        $error = 'Username must be at least 6 characters.';
    } elseif (empty($password)) {
        $error = 'Password is required.';
    } else {
        
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND status != 'Pending'");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            
            if ($user['status'] === 'Disabled') {
                $error = 'Your account has been disabled. Please contact admin.';
            } else {
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['is_admin'] = $user['is_admin'];
                $_SESSION['account_type'] = $user['account_type'];

                $conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = {$user['id']}");

                if ($user['is_admin']) {
                    redirect('admin/dashboard.php');
                } else {
                    redirect('user/dashboard.php');
                }
            }
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Loan Management System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-box">
        <h2>LoanSystem</h2>
        <p class="subtitle">Login to your account</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>

        <?php
        $flash = getFlash();
        if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" id="username" required
                       placeholder="Enter username (min 6 characters)"
                       value="<?= isset($username) ? sanitize($username) : '' ?>">
                <div class="hint">You can use your email address as username</div>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" id="password" required
                       placeholder="Enter your password">
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary" style="width:100%;">Login</button>
            </div>
        </form>

        <div class="auth-footer">
            Don't have an account? <a href="register.php">Register here</a>
        </div>
    </div>
</div>
<script src="js/script.js"></script>
</body>
</html>