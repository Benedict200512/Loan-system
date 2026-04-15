<?php

$page_title = 'My Loans';
require_once '../includes/header.php';

if (isAdmin()) { redirect('../admin/loans.php'); }

$user_id = $_SESSION['user_id'];

$total_stmt = $conn->prepare("SELECT COALESCE(SUM(loan_amount), 0) as total FROM loans WHERE user_id = ? AND status = 'Approved'");
$total_stmt->bind_param("i", $user_id);
$total_stmt->execute();
$total_loaned = $total_stmt->get_result()->fetch_assoc()['total'];
$total_stmt->close();

$max_loan = $current_user['max_loan_amount'];
$remaining_limit = $max_loan - $total_loaned;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_loan'])) {
    $loan_amount = intval($_POST['loan_amount']);
    $payable_months = intval($_POST['payable_months']);
    $allowed_months = [1, 3, 6, 12];

    $all_months = [1, 3, 6, 12, 15, 18, 21, 24, 27, 30, 32];
    $allowed_months = array_filter($all_months, function($m) use ($current_user) {
        return $m <= $current_user['max_payable_months'];
    });

    $errors = [];

    if ($loan_amount < 5000) {
        $errors[] = 'Minimum loan amount is ₱5,000.';
    }
    if ($loan_amount % 1000 !== 0) {
        $errors[] = 'Loan amount must be in thousands (e.g., 5000, 6000).';
    }
    if ($loan_amount > $remaining_limit) {
        $errors[] = 'Loan amount exceeds your remaining limit of ' . formatMoney($remaining_limit) . '.';
    }
    if (!in_array($payable_months, $all_months)) {
        $errors[] = 'Invalid payable months selected.';
    }

    if (empty($errors)) {
       
        $interest = $loan_amount * 0.03;
        $received_amount = $loan_amount - $interest;
        $monthly_payment = $loan_amount / $payable_months;
        $txn_id = generateTransactionId();

        $check = $conn->prepare("SELECT id FROM loans WHERE transaction_id = ?");
        $check->bind_param("s", $txn_id);
        $check->execute();
        while ($check->get_result()->num_rows > 0) {
            $txn_id = generateTransactionId();
            $check->bind_param("s", $txn_id);
            $check->execute();
        }
        $check->close();

        $stmt = $conn->prepare("INSERT INTO loans (user_id, transaction_id, loan_amount, interest_amount, received_amount, payable_months, monthly_payment, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')");
        $stmt->bind_param("isdddid", $user_id, $txn_id, $loan_amount, $interest, $received_amount, $payable_months, $monthly_payment);

        if ($stmt->execute()) {
            setFlash('success', "Loan application submitted! Transaction ID: $txn_id. Please wait for admin approval.");
        } else {
            setFlash('error', 'Failed to submit loan application.');
        }
        $stmt->close();
        redirect('loans.php');
    } else {
        setFlash('error', implode(' ', $errors));
        redirect('loans.php');
    }
}

$loans_stmt = $conn->prepare("SELECT * FROM loans WHERE user_id = ? ORDER BY created_at DESC");
$loans_stmt->bind_param("i", $user_id);
$loans_stmt->execute();
$loans = $loans_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$loans_stmt->close();

$all_months = [1, 3, 6, 12, 15, 18, 21, 24, 27, 30, 32];
$user_allowed_months = array_filter($all_months, function($m) use ($current_user) {
    return $m <= $current_user['max_payable_months'];
});
?>

<div class="stats-row">
    <div class="stat-card">
        <div class="stat-value"><?= formatMoney($max_loan) ?></div>
        <div class="stat-label">Max Loan Limit</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= formatMoney($total_loaned) ?></div>
        <div class="stat-label">Total Loaned</div>
    </div>
    <div class="stat-card green">
        <div class="stat-value"><?= formatMoney($remaining_limit) ?></div>
        <div class="stat-label">Remaining Limit</div>
    </div>
</div>

<?php if ($remaining_limit >= 5000): ?>
<div class="card">
    <h3>Apply for a Loan</h3>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label>Loan Amount (₱) <span class="required">*</span></label>
                <input type="number" name="loan_amount" id="loan_amount" required
                       min="5000" max="<?= $remaining_limit ?>" step="1000"
                       placeholder="Min ₱5,000 (in thousands only)"
                       onchange="validateLoanAmount()">
                <div class="error-text" id="loan-amount-error"></div>
                <div class="hint">
                    Min: ₱5,000 | Max: <?= formatMoney($remaining_limit) ?> | Must be in thousands
                </div>
            </div>
            <div class="form-group">
                <label>Payable Months <span class="required">*</span></label>
                <select name="payable_months" required>
                    <?php foreach ($user_allowed_months as $m): ?>
                        <option value="<?= $m ?>"><?= $m ?> month<?= $m > 1 ? 's' : '' ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="hint">Max: <?= $current_user['max_payable_months'] ?> months</div>
            </div>
        </div>
        <div class="alert alert-info">
            <strong>Note:</strong> 3% interest will be deducted from your loan amount upon release.
            For example, a ₱10,000 loan will have ₱300 interest deducted, and you will receive ₱9,700.
        </div>
        <button type="submit" name="apply_loan" class="btn btn-primary"
                onclick="return confirm('Are you sure you want to apply for this loan?')">
            Submit Loan Application
        </button>
    </form>
</div>
<?php else: ?>
<div class="card">
    <div class="alert alert-warning">
        You have reached your maximum loan limit. Pay off existing loans to apply for more.
    </div>
</div>
<?php endif; ?>

<div class="card">
    <h3>Loan Transactions</h3>
    <?php if (empty($loans)): ?>
        <div class="empty-state">
            <div class="icon">📋</div>
            <p>No loan transactions yet.</p>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Transaction ID</th>
                        <th>Loan Amount</th>
                        <th>Interest (3%)</th>
                        <th>Received Amount</th>
                        <th>Months</th>
                        <th>Monthly Payment</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($loans as $loan): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= sanitize($loan['transaction_id']) ?></td>
                        <td><?= formatMoney($loan['loan_amount']) ?></td>
                        <td><?= formatMoney($loan['interest_amount']) ?></td>
                        <td><?= formatMoney($loan['received_amount']) ?></td>
                        <td><?= $loan['payable_months'] ?> mos</td>
                        <td><?= formatMoney($loan['monthly_payment']) ?></td>
                        <td>
                            <span class="status status-<?= strtolower($loan['status']) ?>"><?= $loan['status'] ?></span>
                            <?php if ($loan['status'] === 'Rejected' && $loan['reject_reason']): ?>
                                <br><small style="color:#e74c3c;">Reason: <?= sanitize($loan['reject_reason']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= date('M d, Y', strtotime($loan['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>