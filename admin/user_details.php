<?php

$page_title = 'User Details';
require_once '../includes/header.php';

if (!isAdmin()) { redirect('../user/dashboard.php'); }

$uid = intval($_GET['id'] ?? 0);
if ($uid == 0) { redirect('users.php'); }

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND is_admin = 0");
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    setFlash('error', 'User not found.');
    redirect('users.php');
}

$loans = $conn->query("SELECT * FROM loans WHERE user_id = $uid ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);

$billing = $conn->query("SELECT b.*, l.transaction_id as loan_txn FROM billing b JOIN loans l ON b.loan_id = l.id WHERE b.user_id = $uid ORDER BY b.date_generated DESC")->fetch_all(MYSQLI_ASSOC);

$savings = $conn->query("SELECT * FROM savings WHERE user_id = $uid")->fetch_assoc();
$sav_txns = $conn->query("SELECT * FROM savings_transactions WHERE user_id = $uid ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);

$increases = $conn->query("SELECT * FROM loan_increase_transactions WHERE user_id = $uid ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>

<a href="users.php" class="btn btn-secondary btn-sm mb-20">&larr; Back to Users</a>

<div class="card">
    <h3>User Information <?= $user['is_verified'] ? '<span style="color:green;">✓ Verified</span>' : '' ?></h3>
    <div class="form-row">
        <div>
            <table>
                <tr><td><strong>Name:</strong></td><td><?= sanitize($user['name']) ?></td></tr>
                <tr><td><strong>Username:</strong></td><td><?= sanitize($user['username']) ?></td></tr>
                <tr><td><strong>Email:</strong></td><td><?= sanitize($user['email']) ?></td></tr>
                <tr><td><strong>Phone:</strong></td><td><?= sanitize($user['contact_number']) ?></td></tr>
                <tr><td><strong>Address:</strong></td><td><?= sanitize($user['address']) ?></td></tr>
                <tr><td><strong>Gender:</strong></td><td><?= $user['gender'] ?: 'N/A' ?></td></tr>
                <tr><td><strong>Birthday:</strong></td><td><?= date('M d, Y', strtotime($user['birthday'])) ?> (Age: <?= $user['age'] ?>)</td></tr>
                <tr><td><strong>Account Type:</strong></td><td><span class="status status-active"><?= $user['account_type'] ?></span></td></tr>
                <tr><td><strong>Status:</strong></td><td><span class="status status-<?= strtolower($user['status']) ?>"><?= $user['status'] ?></span></td></tr>
            </table>
        </div>
        <div>
            <table>
                <tr><td><strong>Bank:</strong></td><td><?= sanitize($user['bank_name']) ?></td></tr>
                <tr><td><strong>Account #:</strong></td><td><?= sanitize($user['bank_account_number']) ?></td></tr>
                <tr><td><strong>Card Holder:</strong></td><td><?= sanitize($user['card_holder_name']) ?></td></tr>
                <tr><td><strong>TIN:</strong></td><td><?= sanitize($user['tin_number']) ?></td></tr>
                <tr><td><strong>Company:</strong></td><td><?= sanitize($user['company_name']) ?></td></tr>
                <tr><td><strong>Company Phone:</strong></td><td><?= sanitize($user['company_phone']) ?></td></tr>
                <tr><td><strong>Position:</strong></td><td><?= sanitize($user['position']) ?></td></tr>
                <tr><td><strong>Monthly Earnings:</strong></td><td><?= formatMoney($user['monthly_earnings']) ?></td></tr>
                <tr><td><strong>Max Loan:</strong></td><td><?= formatMoney($user['max_loan_amount']) ?></td></tr>
                <tr><td><strong>Max Months:</strong></td><td><?= $user['max_payable_months'] ?> months</td></tr>
            </table>
        </div>
    </div>

    <h3 style="margin-top:15px;">Uploaded Documents</h3>
    <div style="display:flex; gap:15px; flex-wrap:wrap;">
        <?php if ($user['proof_of_billing']): ?>
            <a href="../<?= $user['proof_of_billing'] ?>" target="_blank" class="btn btn-secondary btn-sm">📄 Proof of Billing</a>
        <?php endif; ?>
        <?php if ($user['valid_id_primary']): ?>
            <a href="../<?= $user['valid_id_primary'] ?>" target="_blank" class="btn btn-secondary btn-sm">🪪 Valid ID</a>
        <?php endif; ?>
        <?php if ($user['coe_file']): ?>
            <a href="../<?= $user['coe_file'] ?>" target="_blank" class="btn btn-secondary btn-sm">📋 COE</a>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <h3>Loans (<?= count($loans) ?>)</h3>
    <?php if (empty($loans)): ?>
        <p>No loans.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr><th>TXN ID</th><th>Amount</th><th>Interest</th><th>Received</th><th>Months</th><th>Status</th><th>Date</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($loans as $l): ?>
                    <tr>
                        <td><?= sanitize($l['transaction_id']) ?></td>
                        <td><?= formatMoney($l['loan_amount']) ?></td>
                        <td><?= formatMoney($l['interest_amount']) ?></td>
                        <td><?= formatMoney($l['received_amount']) ?></td>
                        <td><?= $l['payable_months'] ?></td>
                        <td><span class="status status-<?= strtolower($l['status']) ?>"><?= $l['status'] ?></span></td>
                        <td><?= date('M d, Y', strtotime($l['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Billing (<?= count($billing) ?>)</h3>
    <?php if (empty($billing)): ?>
        <p>No billing records.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr><th>Loan</th><th>Month</th><th>Due Date</th><th>Amount</th><th>Interest</th><th>Penalty</th><th>Total</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($billing as $b): ?>
                    <tr>
                        <td><?= sanitize($b['loan_txn']) ?></td>
                        <td><?= $b['billing_month'] ?></td>
                        <td><?= date('M d, Y', strtotime($b['due_date'])) ?></td>
                        <td><?= formatMoney($b['amount_due']) ?></td>
                        <td><?= formatMoney($b['interest']) ?></td>
                        <td><?= $b['penalty'] > 0 ? formatMoney($b['penalty']) : '-' ?></td>
                        <td><?= formatMoney($b['total_due']) ?></td>
                        <td><span class="status status-<?= strtolower($b['status']) ?>"><?= $b['status'] ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if ($user['account_type'] === 'Premium'): ?>
<div class="card">
    <h3>Savings (Balance: <?= $savings ? formatMoney($savings['balance']) : '₱0.00' ?>)</h3>
    <?php if (empty($sav_txns)): ?>
        <p>No savings transactions.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr><th>TXN ID</th><th>Category</th><th>Amount</th><th>Status</th><th>Date</th><th>Note</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($sav_txns as $st): ?>
                    <tr>
                        <td><?= sanitize($st['transaction_id']) ?></td>
                        <td><?= $st['category'] ?></td>
                        <td><?= formatMoney($st['amount']) ?></td>
                        <td><span class="status status-<?= strtolower($st['status']) ?>"><?= $st['status'] ?></span></td>
                        <td><?= date('M d, Y', strtotime($st['created_at'])) ?></td>
                        <td><?= $st['admin_note'] ? sanitize($st['admin_note']) : '-' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if (!empty($increases)): ?>
<div class="card">
    <h3>Loan Limit Increase History</h3>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>TXN ID</th><th>Old Max</th><th>New Max</th><th>Old Months</th><th>New Months</th><th>Date</th></tr>
            </thead>
            <tbody>
                <?php foreach ($increases as $inc): ?>
                <tr>
                    <td><?= sanitize($inc['transaction_id']) ?></td>
                    <td><?= formatMoney($inc['old_max_amount']) ?></td>
                    <td><?= formatMoney($inc['new_max_amount']) ?></td>
                    <td><?= $inc['old_max_months'] ?></td>
                    <td><?= $inc['new_max_months'] ?></td>
                    <td><?= date('M d, Y', strtotime($inc['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>