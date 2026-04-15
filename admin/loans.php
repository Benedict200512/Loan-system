<?php
// ============================================
// ADMIN - LOANS MANAGEMENT
// ============================================
$page_title = 'Loan Management';
require_once '../includes/header.php';

if (!isAdmin()) { redirect('../user/dashboard.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_loan'])) {
    $loan_id = intval($_POST['loan_id']);

    $loan = $conn->query("SELECT * FROM loans WHERE id = $loan_id AND status = 'Pending'")->fetch_assoc();
    if ($loan) {
    
        $stmt = $conn->prepare("UPDATE loans SET status = 'Approved', approved_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $loan_id);
        $stmt->execute();
        $stmt->close();

        $monthly_payment = $loan['loan_amount'] / $loan['payable_months'];
        $interest_per_month = $loan['interest_amount'] / $loan['payable_months'];
        $today = date('Y-m-d');

        for ($i = 1; $i <= $loan['payable_months']; $i++) {
            $due_date = date('Y-m-d', strtotime("+{$i} months", strtotime($today)));
            if ($i == 1) {
                $due_date = date('Y-m-d', strtotime('+28 days', strtotime($today)));
            } else {
                $due_date = date('Y-m-d', strtotime('+28 days', strtotime("+".($i-1)." months", strtotime($today))));
            }

            $total_due = $monthly_payment + $interest_per_month;

            $bill = $conn->prepare("INSERT INTO billing (loan_id, user_id, billing_month, date_generated, due_date, amount_due, interest, penalty, total_due, status) VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, 'Pending')");
            $bill->bind_param("iiissddd", $loan_id, $loan['user_id'], $i, $today, $due_date, $monthly_payment, $interest_per_month, $total_due);
            $bill->execute();
            $bill->close();
        }

        $msg = "Your loan (TXN: {$loan['transaction_id']}) of " . formatMoney($loan['loan_amount']) . " has been approved! You will receive " . formatMoney($loan['received_amount']) . " via bank transfer.";
        $notif = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
        $notif->bind_param("is", $loan['user_id'], $msg);
        $notif->execute();
        $notif->close();

        setFlash('success', 'Loan approved and billing schedule generated.');
    }
    redirect('loans.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_loan'])) {
    $loan_id = intval($_POST['loan_id']);
    $reason = sanitize($_POST['reject_reason'] ?? 'No reason provided.');

    $loan = $conn->query("SELECT * FROM loans WHERE id = $loan_id")->fetch_assoc();
    if ($loan) {
        $stmt = $conn->prepare("UPDATE loans SET status = 'Rejected', reject_reason = ? WHERE id = ?");
        $stmt->bind_param("si", $reason, $loan_id);
        $stmt->execute();
        $stmt->close();

        $msg = "Your loan (TXN: {$loan['transaction_id']}) has been rejected. Reason: $reason";
        $notif = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
        $notif->bind_param("is", $loan['user_id'], $msg);
        $notif->execute();
        $notif->close();

        setFlash('success', 'Loan rejected.');
    }
    redirect('loans.php');
}

$filter_status = sanitize($_GET['status'] ?? 'all');
$where = "";
if ($filter_status !== 'all') {
    $where = "WHERE l.status = '" . $conn->real_escape_string($filter_status) . "'";
}

$loans = $conn->query("SELECT l.*, u.name, u.email, u.account_type, u.bank_name, u.bank_account_number FROM loans l JOIN users u ON l.user_id = u.id $where ORDER BY l.created_at DESC")->fetch_all(MYSQLI_ASSOC);

$pending_count = $conn->query("SELECT COUNT(*) as c FROM loans WHERE status = 'Pending'")->fetch_assoc()['c'];
$approved_count = $conn->query("SELECT COUNT(*) as c FROM loans WHERE status = 'Approved'")->fetch_assoc()['c'];
$rejected_count = $conn->query("SELECT COUNT(*) as c FROM loans WHERE status = 'Rejected'")->fetch_assoc()['c'];
?>

<div class="stats-row">
    <div class="stat-card" style="border-left:3px solid #f39c12;">
        <div class="stat-value" style="color:#f39c12;"><?= $pending_count ?></div>
        <div class="stat-label">Pending</div>
    </div>
    <div class="stat-card green">
        <div class="stat-value"><?= $approved_count ?></div>
        <div class="stat-label">Approved</div>
    </div>
    <div class="stat-card red">
        <div class="stat-value"><?= $rejected_count ?></div>
        <div class="stat-label">Rejected</div>
    </div>
</div>

<div class="tabs">
    <a href="loans.php" class="<?= $filter_status == 'all' ? 'active' : '' ?>">All</a>
    <a href="loans.php?status=Pending" class="<?= $filter_status == 'Pending' ? 'active' : '' ?>">Pending (<?= $pending_count ?>)</a>
    <a href="loans.php?status=Approved" class="<?= $filter_status == 'Approved' ? 'active' : '' ?>">Approved</a>
    <a href="loans.php?status=Rejected" class="<?= $filter_status == 'Rejected' ? 'active' : '' ?>">Rejected</a>
</div>

<div class="card">
    <h3>Loan Applications</h3>
    <?php if (empty($loans)): ?>
        <div class="empty-state"><p>No loan applications found.</p></div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>TXN ID</th>
                        <th>Borrower</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Interest</th>
                        <th>Received</th>
                        <th>Months</th>
                        <th>Monthly</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($loans as $l): ?>
                    <tr>
                        <td><?= sanitize($l['transaction_id']) ?></td>
                        <td>
                            <?= sanitize($l['name']) ?><br>
                            <small style="color:#888;"><?= sanitize($l['email']) ?></small>
                        </td>
                        <td><span class="status status-active"><?= $l['account_type'] ?></span></td>
                        <td><?= formatMoney($l['loan_amount']) ?></td>
                        <td><?= formatMoney($l['interest_amount']) ?></td>
                        <td><?= formatMoney($l['received_amount']) ?></td>
                        <td><?= $l['payable_months'] ?></td>
                        <td><?= formatMoney($l['monthly_payment']) ?></td>
                        <td><span class="status status-<?= strtolower($l['status']) ?>"><?= $l['status'] ?></span></td>
                        <td><?= date('M d, Y', strtotime($l['created_at'])) ?></td>
                        <td>
                            <?php if ($l['status'] === 'Pending'): ?>
                          
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="loan_id" value="<?= $l['id'] ?>">
                                    <button type="submit" name="approve_loan" class="btn btn-success btn-sm"
                                            onclick="return confirm('Approve this loan? Billing will be generated and money should be sent to:\nBank: <?= sanitize($l['bank_name']) ?>\nAccount: <?= sanitize($l['bank_account_number']) ?>')">
                                        Approve
                                    </button>
                                </form>
                               
                                <button class="btn btn-danger btn-sm" onclick="showModal('reject-<?= $l['id'] ?>')">Reject</button>

                              
                                <div class="modal-overlay" id="reject-<?= $l['id'] ?>">
                                    <div class="modal">
                                        <h3>Reject Loan: <?= sanitize($l['transaction_id']) ?></h3>
                                        <form method="POST">
                                            <input type="hidden" name="loan_id" value="<?= $l['id'] ?>">
                                            <div class="form-group">
                                                <label>Reason for Rejection <span class="required">*</span></label>
                                                <textarea name="reject_reason" rows="3" required
                                                          placeholder="Provide a reason why this loan is rejected..."></textarea>
                                            </div>
                                            <div class="modal-actions">
                                                <button type="button" class="btn btn-secondary" onclick="hideModal('reject-<?= $l['id'] ?>')">Cancel</button>
                                                <button type="submit" name="reject_loan" class="btn btn-danger">Reject Loan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            <?php elseif ($l['status'] === 'Rejected' && $l['reject_reason']): ?>
                                <small style="color:#e74c3c;">Reason: <?= sanitize($l['reject_reason']) ?></small>
                            <?php else: ?>
                                <a href="user_details.php?id=<?= $l['user_id'] ?>" class="btn btn-secondary btn-sm">View User</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>