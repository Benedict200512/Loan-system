<?php

$page_title = 'Money Back Earned';
require_once '../includes/header.php';

if (isAdmin()) { redirect('../admin/dashboard.php'); }

if ($current_user['account_type'] !== 'Premium') {
    setFlash('error', 'Money Back is only available for Premium accounts.');
    redirect('user/dashboard.php');
}

$user_id = $_SESSION['user_id'];

$mb_stmt = $conn->prepare("SELECT * FROM money_back WHERE user_id = ? ORDER BY year_applied DESC");
$mb_stmt->bind_param("i", $user_id);
$mb_stmt->execute();
$money_backs = $mb_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$mb_stmt->close();

$total_mb = 0;
foreach ($money_backs as $mb) {
    $total_mb += $mb['amount'];
}
?>

<div class="stats-row">
    <div class="stat-card green">
        <div class="stat-value"><?= formatMoney($total_mb) ?></div>
        <div class="stat-label">Total Money Back Earned</div>
    </div>
</div>

<div class="card">
    <h3>How Money Back Works</h3>
    <div class="alert alert-info">
        <strong>Money Back Earned:</strong> 2% of the company's total income per year is divided equally
        among all Premium members. The formula is: <strong>(Total Income × 0.02) ÷ Total Premium Users</strong>.
        This amount is automatically added to your Savings account.
    </div>
</div>

<div class="card">
    <h3>Money Back History</h3>
    <?php if (empty($money_backs)): ?>
        <div class="empty-state">
            <div class="icon">💵</div>
            <p>No money back earnings yet. This is calculated at the end of each year.</p>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Year</th>
                        <th>Amount Earned</th>
                        <th>Date Added</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($money_backs as $mb): ?>
                    <tr>
                        <td><?= $mb['year_applied'] ?></td>
                        <td><?= formatMoney($mb['amount']) ?></td>
                        <td><?= date('M d, Y', strtotime($mb['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>