<?php

$page_title = 'Dashboard';
require_once '../includes/header.php';

if (isAdmin()) {
    redirect('../admin/dashboard.php');
}

$user_id = $_SESSION['user_id'];

$loan_stmt = $conn->prepare("SELECT COALESCE(SUM(loan_amount), 0) as total_loans, COUNT(*) as loan_count FROM loans WHERE user_id = ? AND status = 'Approved'");
$loan_stmt->bind_param("i", $user_id);
$loan_stmt->execute();
$loan_data = $loan_stmt->get_result()->fetch_assoc();
$loan_stmt->close();

$bill_stmt = $conn->prepare("SELECT COUNT(*) as count, COALESCE(SUM(total_due), 0) as total FROM billing WHERE user_id = ? AND status IN ('Pending', 'Overdue')");
$bill_stmt->bind_param("i", $user_id);
$bill_stmt->execute();
$bill_data = $bill_stmt->get_result()->fetch_assoc();
$bill_stmt->close();

$savings_balance = 0;
if ($current_user['account_type'] === 'Premium') {
    $sav_stmt = $conn->prepare("SELECT COALESCE(balance, 0) as balance FROM savings WHERE user_id = ?");
    $sav_stmt->bind_param("i", $user_id);
    $sav_stmt->execute();
    $sav_result = $sav_stmt->get_result()->fetch_assoc();
    $savings_balance = $sav_result ? $sav_result['balance'] : 0;
    $sav_stmt->close();
}

$recent_loans = $conn->prepare("SELECT * FROM loans WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$recent_loans->bind_param("i", $user_id);
$recent_loans->execute();
$recent_loan_list = $recent_loans->get_result()->fetch_all(MYSQLI_ASSOC);
$recent_loans->close();
?>

<div class="stats-row">
    <div class="stat-card">
        <div class="stat-value"><?= formatMoney($loan_data['total_loans']) ?></div>
        <div class="stat-label">Total Loans (<?= $loan_data['loan_count'] ?> active)</div>
    </div>
    <div class="stat-card <?= $bill_data['total'] > 0 ? 'red' : '' ?>">
        <div class="stat-value"><?= formatMoney($bill_data['total']) ?></div>
        <div class="stat-label">Pending Bills (<?= $bill_data['count'] ?>)</div>
    </div>
    <?php if ($current_user['account_type'] === 'Premium'): ?>
    <div class="stat-card green">
        <div class="stat-value"><?= formatMoney($savings_balance) ?></div>
        <div class="stat-label">Savings Balance</div>
    </div>
    <?php endif; ?>
    <div class="stat-card">
        <div class="stat-value"><?= formatMoney($current_user['max_loan_amount']) ?></div>
        <div class="stat-label">Max Loan Limit</div>
    </div>
</div>

<div class="card">
    <h3>Account Information</h3>
    <table>
        <tr><td><strong>Name:</strong></td><td><?= sanitize($current_user['name']) ?></td></tr>
        <tr><td><strong>Account Type:</strong></td><td><span class="status status-active"><?= $current_user['account_type'] ?></span></td></tr>
        <tr><td><strong>Status:</strong></td><td><span class="status status-<?= strtolower($current_user['status']) ?>"><?= $current_user['status'] ?></span></td></tr>
        <tr><td><strong>Max Loan Amount:</strong></td><td><?= formatMoney($current_user['max_loan_amount']) ?></td></tr>
        <tr><td><strong>Max Payable Months:</strong></td><td><?= $current_user['max_payable_months'] ?> months</td></tr>
        <?php if ($current_user['is_verified']): ?>
            <tr><td><strong>Verified:</strong></td><td><span style="color:green;">✓ Verified</span></td></tr>
        <?php endif; ?>
    </table>
</div>

<div class="card">
    <h3>Recent Loan Applications</h3>
    <?php if (empty($recent_loan_list)): ?>
        <div class="empty-state">
            <div class="icon">💰</div>
            <p>No loan applications yet. <a href="loans.php">Apply for a loan</a></p>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Transaction ID</th>
                        <th>Amount</th>
                        <th>Received</th>
                        <th>Months</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_loan_list as $loan): ?>
                    <tr>
                        <td><?= sanitize($loan['transaction_id']) ?></td>
                        <td><?= formatMoney($loan['loan_amount']) ?></td>
                        <td><?= formatMoney($loan['received_amount']) ?></td>
                        <td><?= $loan['payable_months'] ?> mos</td>
                        <td><span class="status status-<?= strtolower($loan['status']) ?>"><?= $loan['status'] ?></span></td>
                        <td><?= date('M d, Y', strtotime($loan['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>