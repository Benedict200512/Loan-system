<?php

$page_title = 'Savings';
require_once '../includes/header.php';

if (isAdmin()) { redirect('../admin/savings.php'); }


if ($current_user['account_type'] !== 'Premium') {
    setFlash('error', 'Savings is only available for Premium accounts.');
    redirect('user/dashboard.php');
}

$user_id = $_SESSION['user_id'];

$sav_stmt = $conn->prepare("SELECT * FROM savings WHERE user_id = ?");
$sav_stmt->bind_param("i", $user_id);
$sav_stmt->execute();
$savings = $sav_stmt->get_result()->fetch_assoc();
$sav_stmt->close();

if (!$savings) {
    $conn->prepare("INSERT INTO savings (user_id, balance) VALUES (?, 0)")->execute() || null;
    $create = $conn->prepare("INSERT INTO savings (user_id, balance) VALUES (?, 0)");
    $create->bind_param("i", $user_id);
    $create->execute();
    $create->close();
    $savings = ['balance' => 0, 'user_id' => $user_id];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deposit'])) {
    $amount = floatval($_POST['amount']);

    if ($amount < 100) {
        setFlash('error', 'Minimum deposit is ₱100.');
    } elseif ($amount > 1000) {
        setFlash('error', 'Maximum deposit is ₱1,000 per transaction.');
    } elseif (($savings['balance'] + $amount) > 100000) {
        setFlash('error', 'Savings cannot exceed ₱100,000. Current balance: ' . formatMoney($savings['balance']));
    } else {
        $txn_id = generateTransactionId();
        $new_balance = $savings['balance'] + $amount;

        $upd = $conn->prepare("UPDATE savings SET balance = ?, last_activity_date = CURDATE(), zero_balance_since = NULL WHERE user_id = ?");
        $upd->bind_param("di", $new_balance, $user_id);
        $upd->execute();
        $upd->close();

        $txn = $conn->prepare("INSERT INTO savings_transactions (transaction_id, user_id, category, amount, status, processed_at) VALUES (?, ?, 'Deposit', ?, 'Completed', NOW())");
        $txn->bind_param("sid", $txn_id, $user_id, $amount);
        $txn->execute();
        $txn->close();

        setFlash('success', "Deposit of " . formatMoney($amount) . " successful! Transaction ID: $txn_id");
    }
    redirect('../user/savings.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['withdraw'])) {
    $amount = floatval($_POST['amount']);

    $today_count = $conn->prepare("SELECT COUNT(*) as count FROM savings_transactions WHERE user_id = ? AND category = 'Withdrawal' AND DATE(created_at) = CURDATE()");
    $today_count->bind_param("i", $user_id);
    $today_count->execute();
    $withdraw_count = $today_count->get_result()->fetch_assoc()['count'];
    $today_count->close();

    if ($withdraw_count >= 5) {
        setFlash('error', 'You have reached the maximum 5 withdrawals per day.');
    } elseif ($amount < 500) {
        setFlash('error', 'Minimum withdrawal is ₱500.');
    } elseif ($amount > 5000) {
        setFlash('error', 'Maximum withdrawal is ₱5,000 per transaction.');
    } elseif ($amount > $savings['balance']) {
        setFlash('error', 'Insufficient savings balance.');
    } else {
        $txn_id = generateTransactionId();

        $txn = $conn->prepare("INSERT INTO savings_transactions (transaction_id, user_id, category, amount, status) VALUES (?, ?, 'Withdrawal', ?, 'Pending')");
        $txn->bind_param("sid", $txn_id, $user_id, $amount);
        $txn->execute();
        $txn->close();

        setFlash('success', "Withdrawal request of " . formatMoney($amount) . " submitted. Transaction ID: $txn_id. Awaiting admin approval.");
    }
    redirect('../user/savings.php');
}

$sav_stmt = $conn->prepare("SELECT * FROM savings WHERE user_id = ?");
$sav_stmt->bind_param("i", $user_id);
$sav_stmt->execute();
$savings = $sav_stmt->get_result()->fetch_assoc();
$sav_stmt->close();

$filter_category = sanitize($_GET['category'] ?? 'all');
$search_txn = sanitize($_GET['search'] ?? '');

$where = "WHERE user_id = $user_id";
if ($filter_category === 'Deposit') $where .= " AND category = 'Deposit'";
if ($filter_category === 'Withdrawal') $where .= " AND category = 'Withdrawal'";
if (!empty($search_txn)) $where .= " AND transaction_id LIKE '%" . $conn->real_escape_string($search_txn) . "%'";

$txns = $conn->query("SELECT * FROM savings_transactions $where ORDER BY created_at DESC");
$transactions = $txns->fetch_all(MYSQLI_ASSOC);
?>

<div class="stats-row">
    <div class="stat-card green">
        <div class="stat-value"><?= formatMoney($savings['balance']) ?></div>
        <div class="stat-label">Current Savings Balance</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= formatMoney(100000 - $savings['balance']) ?></div>
        <div class="stat-label">Remaining Capacity (Max ₱100,000)</div>
    </div>
</div>

<div class="card">
    <h3>Deposit to Savings</h3>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label>Amount (₱) <span class="required">*</span></label>
                <input type="number" name="amount" id="savings_amount" required min="100" max="1000" step="0.01"
                       placeholder="Min ₱100, Max ₱1,000">
                <div class="hint">Minimum: ₱100 | Maximum: ₱1,000 per transaction</div>
            </div>
            <div class="form-group" style="display:flex; align-items:flex-end;">
                <button type="submit" name="deposit" class="btn btn-success">Deposit</button>
            </div>
        </div>
    </form>
</div>

<div class="card">
    <h3>Request Withdrawal</h3>
    <div class="alert alert-info">
        Withdrawal requests require admin approval. You can withdraw up to 5 times per day.
        Min: ₱500 | Max: ₱5,000 per transaction.
    </div>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label>Amount (₱) <span class="required">*</span></label>
                <input type="number" name="amount" required min="500" max="5000" step="0.01"
                       placeholder="Min ₱500, Max ₱5,000">
            </div>
            <div class="form-group" style="display:flex; align-items:flex-end;">
                <button type="submit" name="withdraw" class="btn btn-primary"
                        onclick="return confirm('Submit withdrawal request?')">Request Withdrawal</button>
            </div>
        </div>
    </form>
</div>

<div class="card">
    <h3>Savings Transactions</h3>

    <form method="GET" class="filter-bar">
        <input type="text" name="search" placeholder="Search by Transaction ID"
               value="<?= sanitize($search_txn) ?>">
        <select name="category">
            <option value="all" <?= $filter_category == 'all' ? 'selected' : '' ?>>All Transactions</option>
            <option value="Deposit" <?= $filter_category == 'Deposit' ? 'selected' : '' ?>>Deposits Only</option>
            <option value="Withdrawal" <?= $filter_category == 'Withdrawal' ? 'selected' : '' ?>>Withdrawals Only</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Search</button>
        <a href="savings.php" class="btn btn-secondary btn-sm">Reset</a>
    </form>

    <?php if (empty($transactions)): ?>
        <div class="empty-state">
            <div class="icon">🏦</div>
            <p>No transactions found.</p>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Transaction ID</th>
                        <th>Category</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Note</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($transactions as $txn): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= sanitize($txn['transaction_id']) ?></td>
                        <td>
                            <span style="color: <?= $txn['category'] == 'Deposit' ? '#2ecc71' : '#e74c3c' ?>">
                                <?= $txn['category'] ?>
                            </span>
                        </td>
                        <td><?= formatMoney($txn['amount']) ?></td>
                        <td><span class="status status-<?= strtolower($txn['status']) ?>"><?= $txn['status'] ?></span></td>
                        <td><?= date('M d, Y h:i A', strtotime($txn['created_at'])) ?></td>
                        <td><?= $txn['admin_note'] ? sanitize($txn['admin_note']) : '-' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>