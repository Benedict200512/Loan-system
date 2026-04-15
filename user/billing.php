<?php

$page_title = 'Billing';
require_once '../includes/header.php';

if (isAdmin()) { redirect('../admin/billing.php'); }

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_bill'])) {
    $bill_id = intval($_POST['bill_id']);

    $bill_stmt = $conn->prepare("SELECT * FROM billing WHERE id = ? AND user_id = ? AND status IN ('Pending', 'Overdue')");
    $bill_stmt->bind_param("ii", $bill_id, $user_id);
    $bill_stmt->execute();
    $bill = $bill_stmt->get_result()->fetch_assoc();
    $bill_stmt->close();

    if ($bill) {
        $update = $conn->prepare("UPDATE billing SET status = 'Completed', paid_at = NOW() WHERE id = ?");
        $update->bind_param("i", $bill_id);
        if ($update->execute()) {
            setFlash('success', 'Bill payment recorded successfully!');

            $loan_id = $bill['loan_id'];
            $pending = $conn->prepare("SELECT COUNT(*) as count FROM billing WHERE loan_id = ? AND status != 'Completed'");
            $pending->bind_param("i", $loan_id);
            $pending->execute();
            $pending_count = $pending->get_result()->fetch_assoc()['count'];
            $pending->close();

            if ($pending_count == 0) {
                $user_stmt = $conn->prepare("SELECT max_loan_amount, max_payable_months FROM users WHERE id = ?");
                $user_stmt->bind_param("i", $user_id);
                $user_stmt->execute();
                $u = $user_stmt->get_result()->fetch_assoc();
                $user_stmt->close();

                $old_max = $u['max_loan_amount'];
                $old_months = $u['max_payable_months'];
                $new_max = min($old_max + 5000, 50000);  
                $new_months = min($old_months + 3, 32);    

                if ($new_max > $old_max || $new_months > $old_months) {
                    $upd = $conn->prepare("UPDATE users SET max_loan_amount = ?, max_payable_months = ? WHERE id = ?");
                    $upd->bind_param("dii", $new_max, $new_months, $user_id);
                    $upd->execute();
                    $upd->close();

                    $txn_id = generateTransactionId();
                    $inc = $conn->prepare("INSERT INTO loan_increase_transactions (transaction_id, user_id, old_max_amount, new_max_amount, old_max_months, new_max_months) VALUES (?, ?, ?, ?, ?, ?)");
                    $inc->bind_param("siddii", $txn_id, $user_id, $old_max, $new_max, $old_months, $new_months);
                    $inc->execute();
                    $inc->close();

                    $msg = "Congratulations! Your loan limit has been increased to " . formatMoney($new_max) . " and payable months to $new_months months.";
                    $notif = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                    $notif->bind_param("is", $user_id, $msg);
                    $notif->execute();
                    $notif->close();
                }
            }
        } else {
            setFlash('error', 'Failed to record payment.');
        }
        $update->close();
    }
    redirect('../user/billing.php');
}

$current_bills = $conn->prepare("SELECT b.*, l.transaction_id as loan_txn_id FROM billing b JOIN loans l ON b.loan_id = l.id WHERE b.user_id = ? AND b.status IN ('Pending', 'Overdue') ORDER BY b.due_date ASC");
$current_bills->bind_param("i", $user_id);
$current_bills->execute();
$current_bill_list = $current_bills->get_result()->fetch_all(MYSQLI_ASSOC);
$current_bills->close();

$history = $conn->prepare("SELECT b.*, l.transaction_id as loan_txn_id FROM billing b JOIN loans l ON b.loan_id = l.id WHERE b.user_id = ? ORDER BY b.date_generated DESC");
$history->bind_param("i", $user_id);
$history->execute();
$all_bills = $history->get_result()->fetch_all(MYSQLI_ASSOC);
$history->close();

$billing_tree = [];
foreach ($all_bills as $bill) {
    $year = date('Y', strtotime($bill['date_generated']));
    $month = date('F', strtotime($bill['date_generated']));
    $billing_tree[$year][$month][] = $bill;
}
?>

<div class="card">
    <h3>Current Bills Due</h3>
    <?php if (empty($current_bill_list)): ?>
        <div class="empty-state">
            <div class="icon">✅</div>
            <p>No bills to pay</p>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Loan ID</th>
                        <th>Month #</th>
                        <th>Due Date</th>
                        <th>Amount Due</th>
                        <th>Interest (3%)</th>
                        <th>Penalty (2%)</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($current_bill_list as $bill): ?>
                    <tr>
                        <td><?= sanitize($bill['loan_txn_id']) ?></td>
                        <td><?= $bill['billing_month'] ?></td>
                        <td><?= date('M d, Y', strtotime($bill['due_date'])) ?></td>
                        <td><?= formatMoney($bill['amount_due']) ?></td>
                        <td><?= formatMoney($bill['interest']) ?></td>
                        <td><?= $bill['penalty'] > 0 ? formatMoney($bill['penalty']) : '-' ?></td>
                        <td><strong><?= formatMoney($bill['total_due']) ?></strong></td>
                        <td><span class="status status-<?= strtolower($bill['status']) ?>"><?= $bill['status'] ?></span></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="bill_id" value="<?= $bill['id'] ?>">
                                <button type="submit" name="pay_bill" class="btn btn-success btn-sm"
                                        onclick="return confirm('Confirm payment of <?= formatMoney($bill['total_due']) ?>?')">
                                    Pay Now
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if (!empty($current_bill_list)): ?>
<div class="card">
    <h3>Billing Statement</h3>
    <?php $first_bill = $current_bill_list[0]; ?>
    <table>
        <tr><td><strong>Date Generated:</strong></td><td><?= date('M d, Y', strtotime($first_bill['date_generated'])) ?></td></tr>
        <tr><td><strong>Borrower:</strong></td><td><?= sanitize($current_user['name']) ?></td></tr>
        <tr><td><strong>Account Type:</strong></td><td><?= $current_user['account_type'] ?></td></tr>
        <tr><td><strong>Due Date:</strong></td><td><?= date('M d, Y', strtotime($first_bill['due_date'])) ?></td></tr>
        <tr><td><strong>Amount Due (without interest):</strong></td><td><?= formatMoney($first_bill['amount_due']) ?></td></tr>
        <tr><td><strong>Interest (3%):</strong></td><td><?= formatMoney($first_bill['interest']) ?></td></tr>
        <tr><td><strong>Penalty (2%):</strong></td><td><?= formatMoney($first_bill['penalty']) ?></td></tr>
        <tr><td><strong>Total:</strong></td><td><strong style="color:#e74c3c;"><?= formatMoney($first_bill['total_due']) ?></strong></td></tr>
    </table>
</div>
<?php endif; ?>

<div class="card">
    <h3>Billing History</h3>
    <?php if (empty($billing_tree)): ?>
        <div class="empty-state">
            <div class="icon">📄</div>
            <p>No billing history yet.</p>
        </div>
    <?php else: ?>
        <div class="billing-tree">
            <?php foreach ($billing_tree as $year => $months): ?>
                <div class="year-item">
                    <div class="year-header" onclick="toggleYear('<?= $year ?>')">
                        📅 <?= $year ?> (<?= array_sum(array_map('count', $months)) ?> bills)
                    </div>
                    <div class="month-list" id="months-<?= $year ?>">
                        <?php foreach ($months as $month => $bills): ?>
                            <div class="month-item" onclick="toggleYear('<?= $year ?>-<?= $month ?>')">
                                <strong><?= $month ?></strong> (<?= count($bills) ?> bills)
                            </div>
                            <div class="month-list" id="months-<?= $year ?>-<?= $month ?>" style="padding-left:15px;">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Loan</th>
                                            <th>Due</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($bills as $b): ?>
                                        <tr>
                                            <td><?= sanitize($b['loan_txn_id']) ?></td>
                                            <td><?= date('M d', strtotime($b['due_date'])) ?></td>
                                            <td><?= formatMoney($b['total_due']) ?></td>
                                            <td><span class="status status-<?= strtolower($b['status']) ?>"><?= $b['status'] ?></span></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>