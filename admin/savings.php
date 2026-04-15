<?php

$page_title = 'Savings Management';
require_once '../includes/header.php';

if (!isAdmin()) { redirect('../user/dashboard.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_withdrawal'])) {
    $txn_id = intval($_POST['txn_id']);

    $txn = $conn->query("SELECT * FROM savings_transactions WHERE id = $txn_id AND status = 'Pending' AND category = 'Withdrawal'")->fetch_assoc();
    if ($txn) {
   
        $savings = $conn->query("SELECT balance FROM savings WHERE user_id = {$txn['user_id']}")->fetch_assoc();
        if ($savings && $savings['balance'] >= $txn['amount']) {
           
            $new_balance = $savings['balance'] - $txn['amount'];
            $conn->query("UPDATE savings SET balance = $new_balance, last_activity_date = CURDATE() WHERE user_id = {$txn['user_id']}");

            if ($new_balance == 0) {
                $conn->query("UPDATE savings SET zero_balance_since = CURDATE() WHERE user_id = {$txn['user_id']}");
            }

            $conn->query("UPDATE savings_transactions SET status = 'Completed', processed_at = NOW() WHERE id = $txn_id");

            $msg = "Your withdrawal request of " . formatMoney($txn['amount']) . " (TXN: {$txn['transaction_id']}) has been approved. You will receive the amount within the day via your bank account.";
            $notif = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
            $notif->bind_param("is", $txn['user_id'], $msg);
            $notif->execute();
            $notif->close();

            setFlash('success', 'Withdrawal approved. Send money manually to user\'s bank account.');
        } else {
            setFlash('error', 'Insufficient savings balance for this withdrawal.');
        }
    }
    redirect('savings.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_withdrawal'])) {
    $txn_id = intval($_POST['txn_id']);
    $note = sanitize($_POST['admin_note'] ?? 'Insufficient balance or request rejected.');

    $txn = $conn->query("SELECT * FROM savings_transactions WHERE id = $txn_id AND status = 'Pending'")->fetch_assoc();
    if ($txn) {
        $stmt = $conn->prepare("UPDATE savings_transactions SET status = 'Rejected', admin_note = ?, processed_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $note, $txn_id);
        $stmt->execute();
        $stmt->close();

        $msg = "Your withdrawal request (TXN: {$txn['transaction_id']}) has been rejected. Reason: $note";
        $notif = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
        $notif->bind_param("is", $txn['user_id'], $msg);
        $notif->execute();
        $notif->close();

        setFlash('success', 'Withdrawal rejected.');
    }
    redirect('savings.php');
}

$pending = $conn->query("SELECT st.*, u.name, u.email, u.bank_name, u.bank_account_number, s.balance FROM savings_transactions st JOIN users u ON st.user_id = u.id LEFT JOIN savings s ON st.user_id = s.user_id WHERE st.category = 'Withdrawal' AND st.status = 'Pending' ORDER BY st.created_at ASC")->fetch_all(MYSQLI_ASSOC);

$filter = sanitize($_GET['filter'] ?? 'all');
$search = sanitize($_GET['search'] ?? '');

$where = "WHERE 1=1";
if ($filter === 'Deposit') $where .= " AND st.category = 'Deposit'";
if ($filter === 'Withdrawal') $where .= " AND st.category = 'Withdrawal'";
if (!empty($search)) $where .= " AND st.transaction_id LIKE '%" . $conn->real_escape_string($search) . "%'";

$all_txns = $conn->query("SELECT st.*, u.name FROM savings_transactions st JOIN users u ON st.user_id = u.id $where ORDER BY st.created_at DESC LIMIT 100")->fetch_all(MYSQLI_ASSOC);
?>

<div class="card">
    <h3>Pending Withdrawal Requests (<?= count($pending) ?>)</h3>
    <?php if (empty($pending)): ?>
        <div class="empty-state"><p>No pending withdrawal requests.</p></div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>TXN ID</th>
                        <th>User</th>
                        <th>Amount</th>
                        <th>Current Balance</th>
                        <th>Bank</th>
                        <th>Account #</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending as $p): ?>
                    <tr>
                        <td><?= sanitize($p['transaction_id']) ?></td>
                        <td><?= sanitize($p['name']) ?><br><small><?= sanitize($p['email']) ?></small></td>
                        <td><strong><?= formatMoney($p['amount']) ?></strong></td>
                        <td><?= formatMoney($p['balance']) ?>
                            <?php if ($p['balance'] < $p['amount']): ?>
                                <br><span style="color:red; font-size:11px;">Insufficient!</span>
                            <?php endif; ?>
                        </td>
                        <td><?= sanitize($p['bank_name']) ?></td>
                        <td><?= sanitize($p['bank_account_number']) ?></td>
                        <td><?= date('M d, Y h:i A', strtotime($p['created_at'])) ?></td>
                        <td>
                            <?php if ($p['balance'] >= $p['amount']): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="txn_id" value="<?= $p['id'] ?>">
                                    <button type="submit" name="approve_withdrawal" class="btn btn-success btn-sm"
                                            onclick="return confirm('Approve withdrawal? Send <?= formatMoney($p['amount']) ?> to <?= sanitize($p['bank_name']) ?> - <?= sanitize($p['bank_account_number']) ?>')">
                                        Approve
                                    </button>
                                </form>
                            <?php endif; ?>
                            <button class="btn btn-danger btn-sm" onclick="showModal('rej-<?= $p['id'] ?>')">Reject</button>

                            <div class="modal-overlay" id="rej-<?= $p['id'] ?>">
                                <div class="modal">
                                    <h3>Reject Withdrawal</h3>
                                    <form method="POST">
                                        <input type="hidden" name="txn_id" value="<?= $p['id'] ?>">
                                        <div class="form-group">
                                            <label>Reason</label>
                                            <textarea name="admin_note" rows="3" required placeholder="Reason for rejection..."></textarea>
                                        </div>
                                        <div class="modal-actions">
                                            <button type="button" class="btn btn-secondary" onclick="hideModal('rej-<?= $p['id'] ?>')">Cancel</button>
                                            <button type="submit" name="reject_withdrawal" class="btn btn-danger">Reject</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h3>All Savings Transactions</h3>

    <form method="GET" class="filter-bar">
        <input type="text" name="search" placeholder="Search by Transaction ID" value="<?= sanitize($search) ?>">
        <select name="filter">
            <option value="all" <?= $filter == 'all' ? 'selected' : '' ?>>All</option>
            <option value="Deposit" <?= $filter == 'Deposit' ? 'selected' : '' ?>>Deposits Only</option>
            <option value="Withdrawal" <?= $filter == 'Withdrawal' ? 'selected' : '' ?>>Withdrawals Only</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="savings.php" class="btn btn-secondary btn-sm">Reset</a>
    </form>

    <?php if (empty($all_txns)): ?>
        <div class="empty-state"><p>No transactions found.</p></div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>TXN ID</th>
                        <th>User</th>
                        <th>Category</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($all_txns as $t): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= sanitize($t['transaction_id']) ?></td>
                        <td><?= sanitize($t['name']) ?></td>
                        <td>
                            <span style="color: <?= $t['category'] == 'Deposit' ? '#2ecc71' : '#e74c3c' ?>">
                                <?= $t['category'] ?>
                            </span>
                        </td>
                        <td><?= formatMoney($t['amount']) ?></td>
                        <td><span class="status status-<?= strtolower($t['status']) ?>"><?= $t['status'] ?></span></td>
                        <td><?= date('M d, Y h:i A', strtotime($t['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>