<?php
require_once '../database/config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$current_user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$notif_stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
$notif_stmt->bind_param("i", $user_id);
$notif_stmt->execute();
$notif_count = $notif_stmt->get_result()->fetch_assoc()['count'];
$notif_stmt->close();

$notif_list_stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$notif_list_stmt->bind_param("i", $user_id);
$notif_list_stmt->execute();
$notifications = $notif_list_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$notif_list_stmt->close();

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Management System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="wrapper">
    
    <div class="sidebar">
        <div class="logo">
            <h2>LoanSystem</h2>
            <small>Management Portal</small>
        </div>
        <nav>
            <?php if (isAdmin()): ?>
               
                <div class="nav-section">Admin Panel</div>
                <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">📊 Dashboard</a>
                <a href="users.php" class="<?= $current_page == 'users.php' ? 'active' : '' ?>">👥 Users</a>
                <a href="registrations.php" class="<?= $current_page == 'registrations.php' ? 'active' : '' ?>">📋 Registrations</a>
                <a href="loans.php" class="<?= $current_page == 'loans.php' ? 'active' : '' ?>">💰 Loans</a>
                <a href="savings.php" class="<?= $current_page == 'savings.php' ? 'active' : '' ?>">🏦 Savings</a>
                <a href="billing.php" class="<?= $current_page == 'billing.php' ? 'active' : '' ?>">📄 Billing</a>
                <a href="earnings.php" class="<?= $current_page == 'earnings.php' ? 'active' : '' ?>">📈 Company Earnings</a>
            <?php else: ?>

                <div class="nav-section">Main Menu</div>
                <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">📊 Dashboard</a>
                <a href="loans.php" class="<?= $current_page == 'loans.php' ? 'active' : '' ?>">💰 My Loans</a>
                <a href="billing.php" class="<?= $current_page == 'billing.php' ? 'active' : '' ?>">📄 Billing</a>
                <?php if ($current_user['account_type'] == 'Premium'): ?>
                    <a href="savings.php" class="<?= $current_page == 'savings.php' ? 'active' : '' ?>">🏦 Savings</a>
                    <a href="money_back.php" class="<?= $current_page == 'money_back.php' ? 'active' : '' ?>">💵 Money Back</a>
                <?php endif; ?>
                <div class="nav-section">Account</div>
                <a href="profile.php" class="<?= $current_page == 'profile.php' ? 'active' : '' ?>">👤 My Profile</a>
            <?php endif; ?>

            <div class="nav-section">Session</div>
            <a href="../logout.php">🚪 Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <div class="topbar">
            <h1><?= isset($page_title) ? $page_title : 'Dashboard' ?></h1>
            <div class="user-info">
                <div class="notif-wrapper">
                    <button class="notif-btn" onclick="toggleNotifications()">
                        🔔
                        <?php if ($notif_count > 0): ?>
                            <span class="notif-count"><?= $notif_count ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="notif-dropdown" id="notif-dropdown">
                        <?php if (empty($notifications)): ?>
                            <div class="notif-item">No notifications</div>
                        <?php else: ?>
                            <?php foreach ($notifications as $notif): ?>
                                <div class="notif-item <?= $notif['is_read'] ? '' : 'unread' ?>">
                                    <?= sanitize($notif['message']) ?>
                                    <div class="notif-time"><?= date('M d, Y h:i A', strtotime($notif['created_at'])) ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <span><?= sanitize($current_user['name']) ?></span>
                <span class="badge <?= isAdmin() ? 'admin' : '' ?>">
                    <?= isAdmin() ? 'Admin' : $current_user['account_type'] ?>
                </span>
            </div>
        </div>

        <div class="page-content">
            <?php
            $flash = getFlash();
            if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>">
                    <?= $flash['message'] ?>
                </div>
            <?php endif; ?>