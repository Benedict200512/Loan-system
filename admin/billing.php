<?php

$page_title = 'Billing Management';
require_once '../includes/header.php';

if (!isAdmin()) { redirect('../user/dashboard.php'); }

$today = date('Y-m-d');
$overdue_check = $conn->query("SELECT * FROM billing WHERE status = 'Pending' AND due_date < '$today'");
while ($bill = $overdue_check->fetch_assoc()) {
    $penalty = $bill['amount_due'] * 0.02;
    $new_total = $bill['amount_due'] + $bill['interest'] + $penalty;
    $conn->query("UPDATE billing SET status = 'Overdue', penalty = $penalty, total_due = $new_total WHERE id = {$bill['id']}");

    $msg = "Your bill for Month {$bill['billing_month']} is now OVERDUE. A 2% penalty of " . formatMoney($penalty) . " has been applied. New total: " . formatMoney($new_total);
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    $stmt->bind_param("is", $bill['user_id'], $msg);
    $stmt->execute();
    $stmt->close();
}

$three_months_ago = date('Y-m-d', strtotime('-3 months'));
$zero_savings = $conn->query("SELECT s.user_id FROM savings s JOIN users u ON s.user_id = u.id WHERE s.balance = 0 AND s.zero_balance_since IS NOT NULL AND s.zero_balance_since <= '$three_months_ago' AND u.account_type = 'Premium' AND u.is_admin = 0");
while ($row = $zero_savings->fetch_assoc()) {
    $conn->query("UPDATE users SET account_type = 'Basic' WHERE id = {$row['user_id']}");
    $msg = "Your account has been downgraded to Basic because your savings balance has been ₱0 for 3 months.";
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    $stmt->bind_param("is", $row['user_id'], $msg);
    $stmt->execute();
    $stmt->close();
}

$failed_users = $conn->query("SELECT DISTINCT b.user_id FROM billing b WHERE b.status = 'Overdue' AND DATEDIFF('$today', b.due_date) > 30");
while ($row = $failed_users->fetch_assoc()) {
    $check = $conn->query("SELECT status FROM users WHERE id = {$row['user_id']}")->fetch_assoc();
    if ($check && $check['status'] === 'Active') {
        $conn->query("UPDATE users SET status = 'Disabled' WHERE id = {$row['user_id']}");
        $msg = "Your account has been disabled due to failure to settle loan payments after the interim period.";
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
        $stmt->bind_param("is", $row['user_id'], $msg);
        $stmt->execute();
        $stmt->close();
    }
}

$filter_status = sanitize($_GET['status'] ?? 'all');
$where = "";
if ($filter_status !== 'all') {
    $where = "AND b.status = '" . $conn->real_escape_string($filter_status) . "'";
}

$bills = $conn->query("SELECT b.*, u.name, u.account_type, l.transaction_id as loan_txn FROM billing b JOIN users u ON b.user_id = u.id JOIN loans l ON b.loan_id = l.id WHERE 1=1 $where ORDER BY b.due_date DESC LIMIT 200")->fetch_all(MYSQLI_ASSOC);

$total_pending = $conn->query("SELECT COUNT(*) as c FROM billing WHERE status = 'Pending'")->fetch_assoc()['c'];
$total_overdue = $conn->query("SELECT COUNT(*) as c FROM billing WHERE status = 'Overdue'")->fetch_assoc()['c'];
$total_completed = $conn->query("SELECT COUNT(*) as c FROM billing WHERE status = 'Completed'")->fetch_assoc()['c'];
?>

<div class="stats-row">
    <div class="stat-card" style="border-left:3px solid #f39c12;">
        <div class="stat-value" style="color:#f39c12;"><?= $total_pending ?></div>
        <div class="stat-label">Pending Bills</div>
    </div>
    <div class="stat-card red">
        <div class="stat-value"><?= $total_overdue ?></div>
        <div class="stat-label">Overdue Bills</div>
    </div>
    <div class="stat-card green">
        <div class="stat-value"><?= $total_completed ?></div>
        <div class="stat-label">Completed Bills</div>
    </div>
</div>

<div class="alert alert-info">
    <strong>Auto-checks run on page load:</strong> Overdue bills get 2% penalty applied. Accounts with 30+ days overdue get disabled. Premium accounts with 3 months of ₱0 savings get downgraded to Basic.
</div>

<div class="tabs">
    <a href="billing.php" class="<?= $filter_status == 'all' ? 'active' : '' ?>">All</a>
    <a href="billing.php?status=Pending" class="<?= $filter_status == 'Pending' ? 'active' : '' ?>">Pending (<?= $total_pending ?>)</a>
    <a href="billing.php?status=Overdue" class="<?= $filter_status == 'Overdue' ? 'active' : '' ?>">Overdue (<?= $total_overdue ?>)</a>
    <a href="billing.php?status=Completed" class="<?= $filter_status == 'Completed' ? 'active' : '' ?>">Completed</a>
</div>

<div class="card">
    <h3>Billing Records</h3>
    <?php if (empty($bills)): ?>
        <div class="empty-state"><p>No billing records found.</p></div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Loan TXN</th>
                        <th>Borrower</th>
                        <th>Type</th>
                        <th>Month #</th>
                        <th>Generated</th>
                        <th>Due Date</th>
                        <th>Amount</th>
                        <th>Interest</th>
                        <th>Penalty</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bills as $b): ?>
                    <tr style="<?= $b['status'] == 'Overdue' ? 'background:#fff5f5;' : '' ?>">
                        <td><?= sanitize($b['loan_txn']) ?></td>
                        <td><?= sanitize($b['name']) ?></td>
                        <td><?= $b['account_type'] ?></td>
                        <td><?= $b['billing_month'] ?></td>
                        <td><?= date('M d, Y', strtotime($b['date_generated'])) ?></td>
                        <td><?= date('M d, Y', strtotime($b['due_date'])) ?></td>
                        <td><?= formatMoney($b['amount_due']) ?></td>
                        <td><?= formatMoney($b['interest']) ?></td>
                        <td><?= $b['penalty'] > 0 ? formatMoney($b['penalty']) : '-' ?></td>
                        <td><strong><?= formatMoney($b['total_due']) ?></strong></td>
                        <td><span class="status status-<?= strtolower($b['status']) ?>"><?= $b['status'] ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>