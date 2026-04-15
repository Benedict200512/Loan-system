<?php

$page_title = 'Company Earnings';
require_once '../includes/header.php';

if (!isAdmin()) { redirect('../user/dashboard.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['distribute_money_back'])) {
    $year = intval($_POST['year']);

    $check = $conn->query("SELECT COUNT(*) as c FROM money_back WHERE year_applied = $year")->fetch_assoc()['c'];
    if ($check > 0) {
        setFlash('error', "Money back for year $year has already been distributed.");
    } else {
        $earnings_q = $conn->query("SELECT COALESCE(SUM(interest_amount), 0) as interest FROM loans WHERE status = 'Approved' AND YEAR(approved_at) = $year");
        $interest_earned = $earnings_q->fetch_assoc()['interest'];

        $penalty_q = $conn->query("SELECT COALESCE(SUM(penalty), 0) as penalty FROM billing WHERE penalty > 0 AND YEAR(date_generated) = $year");
        $penalty_earned = $penalty_q->fetch_assoc()['penalty'];

        $total_income = $interest_earned + $penalty_earned;

        $money_back_pool = $total_income * 0.02;

        $premium_count = $conn->query("SELECT COUNT(*) as c FROM users WHERE account_type = 'Premium' AND is_admin = 0 AND status = 'Active'")->fetch_assoc()['c'];

        if ($premium_count > 0 && $money_back_pool > 0) {
            $per_user = $money_back_pool / $premium_count;

            $premium_users = $conn->query("SELECT id FROM users WHERE account_type = 'Premium' AND is_admin = 0 AND status = 'Active'")->fetch_all(MYSQLI_ASSOC);

            foreach ($premium_users as $pu) {
                $mb = $conn->prepare("INSERT INTO money_back (user_id, amount, year_applied) VALUES (?, ?, ?)");
                $mb->bind_param("idi", $pu['id'], $per_user, $year);
                $mb->execute();
                $mb->close();

                $conn->query("UPDATE savings SET balance = balance + $per_user, last_activity_date = CURDATE(), zero_balance_since = NULL WHERE user_id = {$pu['id']}");

                $sav_check = $conn->query("SELECT id FROM savings WHERE user_id = {$pu['id']}")->fetch_assoc();
                if (!$sav_check) {
                    $conn->query("INSERT INTO savings (user_id, balance, last_activity_date) VALUES ({$pu['id']}, $per_user, CURDATE())");
                }

                $txn_id = generateTransactionId();
                $txn = $conn->prepare("INSERT INTO savings_transactions (transaction_id, user_id, category, amount, status, processed_at) VALUES (?, ?, 'Deposit', ?, 'Completed', NOW())");
                $txn->bind_param("sid", $txn_id, $pu['id'], $per_user);
                $txn->execute();
                $txn->close();

                $msg = "Money Back Earned for $year: " . formatMoney($per_user) . " has been added to your savings!";
                $notif = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $notif->bind_param("is", $pu['id'], $msg);
                $notif->execute();
                $notif->close();
            }

            setFlash('success', "Money back distributed! " . formatMoney($per_user) . " per user to $premium_count premium members. Total pool: " . formatMoney($money_back_pool));
        } else {
            setFlash('error', 'No premium users or no earnings to distribute.');
        }
    }
    redirect('earnings.php');
}

$current_year = date('Y');
$years = range($current_year, $current_year - 5);

$yearly_data = [];
foreach ($years as $y) {
    $interest = $conn->query("SELECT COALESCE(SUM(interest_amount), 0) as t FROM loans WHERE status = 'Approved' AND YEAR(approved_at) = $y")->fetch_assoc()['t'];
    $penalties = $conn->query("SELECT COALESCE(SUM(penalty), 0) as t FROM billing WHERE penalty > 0 AND YEAR(date_generated) = $y")->fetch_assoc()['t'];
    $total = $interest + $penalties;
    $distributed = $conn->query("SELECT COUNT(*) as c FROM money_back WHERE year_applied = $y")->fetch_assoc()['c'] > 0;

    $yearly_data[] = [
        'year' => $y,
        'interest' => $interest,
        'penalties' => $penalties,
        'total' => $total,
        'money_back_pool' => $total * 0.02,
        'distributed' => $distributed
    ];
}

$total_interest = $conn->query("SELECT COALESCE(SUM(interest_amount), 0) as t FROM loans WHERE status = 'Approved'")->fetch_assoc()['t'];
$total_penalties = $conn->query("SELECT COALESCE(SUM(penalty), 0) as t FROM billing WHERE penalty > 0")->fetch_assoc()['t'];
$total_earnings = $total_interest + $total_penalties;
$total_loans_released = $conn->query("SELECT COALESCE(SUM(received_amount), 0) as t FROM loans WHERE status = 'Approved'")->fetch_assoc()['t'];
?>

<div class="stats-row">
    <div class="stat-card green">
        <div class="stat-value"><?= formatMoney($total_earnings) ?></div>
        <div class="stat-label">Total Company Earnings</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= formatMoney($total_interest) ?></div>
        <div class="stat-label">Total Interest (3%)</div>
    </div>
    <div class="stat-card red">
        <div class="stat-value"><?= formatMoney($total_penalties) ?></div>
        <div class="stat-label">Total Penalties (2%)</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= formatMoney($total_loans_released) ?></div>
        <div class="stat-label">Total Loans Released</div>
    </div>
</div>

<div class="card">
    <h3>Yearly Earnings Breakdown</h3>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Year</th>
                    <th>Interest Earned</th>
                    <th>Penalties Earned</th>
                    <th>Total Earnings</th>
                    <th>Money Back Pool (2%)</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($yearly_data as $yd): ?>
                <tr>
                    <td><strong><?= $yd['year'] ?></strong></td>
                    <td><?= formatMoney($yd['interest']) ?></td>
                    <td><?= formatMoney($yd['penalties']) ?></td>
                    <td><strong><?= formatMoney($yd['total']) ?></strong></td>
                    <td><?= formatMoney($yd['money_back_pool']) ?></td>
                    <td>
                        <?php if ($yd['distributed']): ?>
                            <span class="status status-completed">Distributed</span>
                        <?php else: ?>
                            <span class="status status-pending">Not Distributed</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!$yd['distributed'] && $yd['total'] > 0): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="year" value="<?= $yd['year'] ?>">
                                <button type="submit" name="distribute_money_back" class="btn btn-success btn-sm"
                                        onclick="return confirm('Distribute money back for <?= $yd['year'] ?>?\nPool: <?= formatMoney($yd['money_back_pool']) ?>\nThis will be divided among all active Premium members.')">
                                    Distribute
                                </button>
                            </form>
                        <?php elseif ($yd['distributed']): ?>
                            ✓ Done
                        <?php else: ?>
                            No earnings
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h3>Money Back Formula</h3>
    <div class="alert alert-info">
        <strong>Formula:</strong> (Total Income in a Year × 0.02) ÷ Total Number of Active Premium Users<br><br>
        The resulting amount is automatically added to each Premium user's Savings account and recorded as a transaction.
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>