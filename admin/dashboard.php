<?php

$page_title = 'Admin Dashboard';
require_once '../includes/header.php';

if (!isAdmin()) { redirect('../user/dashboard.php'); }

$total_users = $conn->query("SELECT COUNT(*) as c FROM users WHERE is_admin = 0")->fetch_assoc()['c'];
$active_users = $conn->query("SELECT COUNT(*) as c FROM users WHERE is_admin = 0 AND status = 'Active'")->fetch_assoc()['c'];
$pending_users = $conn->query("SELECT COUNT(*) as c FROM users WHERE status = 'Pending'")->fetch_assoc()['c'];
$premium_users = $conn->query("SELECT COUNT(*) as c FROM users WHERE account_type = 'Premium' AND is_admin = 0")->fetch_assoc()['c'];

$pending_loans = $conn->query("SELECT COUNT(*) as c FROM loans WHERE status = 'Pending'")->fetch_assoc()['c'];
$total_loaned = $conn->query("SELECT COALESCE(SUM(loan_amount), 0) as t FROM loans WHERE status = 'Approved'")->fetch_assoc()['t'];
$total_interest = $conn->query("SELECT COALESCE(SUM(interest_amount), 0) as t FROM loans WHERE status = 'Approved'")->fetch_assoc()['t'];

$overdue_bills = $conn->query("SELECT COUNT(*) as c FROM billing WHERE status = 'Overdue'")->fetch_assoc()['c'];
$total_penalties = $conn->query("SELECT COALESCE(SUM(penalty), 0) as t FROM billing WHERE penalty > 0")->fetch_assoc()['t'];

$pending_withdrawals = $conn->query("SELECT COUNT(*) as c FROM savings_transactions WHERE category = 'Withdrawal' AND status = 'Pending'")->fetch_assoc()['c'];
$total_savings = $conn->query("SELECT COALESCE(SUM(balance), 0) as t FROM savings")->fetch_assoc()['t'];

$total_earnings = $total_interest + $total_penalties;
?>

<div class="stats-row">
    <div class="stat-card">
        <div class="stat-value"><?= $total_users ?></div>
        <div class="stat-label">Total Users (<?= $active_users ?> active)</div>
    </div>
    <div class="stat-card" style="border-left: 3px solid #f39c12;">
        <div class="stat-value" style="color:#f39c12;"><?= $pending_users ?></div>
        <div class="stat-label">Pending Registrations</div>
    </div>
    <div class="stat-card" style="border-left: 3px solid #f39c12;">
        <div class="stat-value" style="color:#f39c12;"><?= $pending_loans ?></div>
        <div class="stat-label">Pending Loan Requests</div>
    </div>
    <div class="stat-card" style="border-left: 3px solid #f39c12;">
        <div class="stat-value" style="color:#f39c12;"><?= $pending_withdrawals ?></div>
        <div class="stat-label">Pending Withdrawals</div>
    </div>
</div>

<div class="stats-row">
    <div class="stat-card green">
        <div class="stat-value"><?= formatMoney($total_loaned) ?></div>
        <div class="stat-label">Total Loaned Amount</div>
    </div>
    <div class="stat-card green">
        <div class="stat-value"><?= formatMoney($total_interest) ?></div>
        <div class="stat-label">Interest Earned (3%)</div>
    </div>
    <div class="stat-card red">
        <div class="stat-value"><?= formatMoney($total_penalties) ?></div>
        <div class="stat-label">Penalties Collected (2%)</div>
    </div>
    <div class="stat-card" style="border-left: 3px solid #2ecc71;">
        <div class="stat-value" style="color:#2ecc71;"><?= formatMoney($total_earnings) ?></div>
        <div class="stat-label">Total Company Earnings</div>
    </div>
</div>

<div class="stats-row">
    <div class="stat-card">
        <div class="stat-value"><?= $premium_users ?>/50</div>
        <div class="stat-label">Premium Members</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= formatMoney($total_savings) ?></div>
        <div class="stat-label">Total Savings (all users)</div>
    </div>
    <div class="stat-card red">
        <div class="stat-value"><?= $overdue_bills ?></div>
        <div class="stat-label">Overdue Bills</div>
    </div>
</div>

<div class="card">
    <h3>Quick Actions</h3>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a href="registrations.php" class="btn btn-primary">Review Registrations (<?= $pending_users ?>)</a>
        <a href="loans.php" class="btn btn-primary">Review Loans (<?= $pending_loans ?>)</a>
        <a href="savings.php" class="btn btn-primary">Review Withdrawals (<?= $pending_withdrawals ?>)</a>
        <a href="users.php" class="btn btn-secondary">Manage Users</a>
        <a href="earnings.php" class="btn btn-success">View Earnings</a>
    </div>
</div>

<div class="card">
    <h3>Recent Loan Applications</h3>
    <?php
    $recent = $conn->query("SELECT l.*, u.name, u.account_type FROM loans l JOIN users u ON l.user_id = u.id ORDER BY l.created_at DESC LIMIT 10");
    $recent_list = $recent->fetch_all(MYSQLI_ASSOC);
    ?>
    <?php if (empty($recent_list)): ?>
        <div class="empty-state"><p>No loan applications yet.</p></div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Transaction ID</th>
                        <th>Borrower</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Months</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_list as $r): ?>
                    <tr>
                        <td><?= sanitize($r['transaction_id']) ?></td>
                        <td><?= sanitize($r['name']) ?></td>
                        <td><span class="status status-active"><?= $r['account_type'] ?></span></td>
                        <td><?= formatMoney($r['loan_amount']) ?></td>
                        <td><?= $r['payable_months'] ?> mos</td>
                        <td><span class="status status-<?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
                        <td><?= date('M d, Y', strtotime($r['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>