<?php

require_once __DIR__ . '../database/config.php';

$today = date('Y-m-d');
$log = [];

// 1. MARK OVERDUE BILLS AND APPLY PENALTY
$overdue = $conn->query("SELECT * FROM billing WHERE status = 'Pending' AND due_date < '$today'");
$overdue_count = 0;
while ($bill = $overdue->fetch_assoc()) {
    $penalty = $bill['amount_due'] * 0.02;
    $new_total = $bill['amount_due'] + $bill['interest'] + $penalty;
    $conn->query("UPDATE billing SET status = 'Overdue', penalty = $penalty, total_due = $new_total WHERE id = {$bill['id']}");
    $overdue_count++;

    // Notify user
    $msg = "OVERDUE: Your bill for Month {$bill['billing_month']} is overdue. A 2% penalty has been applied.";
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    $stmt->bind_param("is", $bill['user_id'], $msg);
    $stmt->execute();
    $stmt->close();
}
$log[] = "Marked $overdue_count bills as overdue with 2% penalty.";

// 2. DISABLE ACCOUNTS WITH 30+ DAYS OVERDUE
$failed = $conn->query("SELECT DISTINCT b.user_id FROM billing b JOIN users u ON b.user_id = u.id WHERE b.status = 'Overdue' AND DATEDIFF('$today', b.due_date) > 30 AND u.status = 'Active'");
$disabled_count = 0;
while ($row = $failed->fetch_assoc()) {
    $conn->query("UPDATE users SET status = 'Disabled' WHERE id = {$row['user_id']}");
    $disabled_count++;

    $msg = "Your account has been disabled due to failure to settle loan payments.";
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    $stmt->bind_param("is", $row['user_id'], $msg);
    $stmt->execute();
    $stmt->close();
}
$log[] = "Disabled $disabled_count accounts for overdue payments.";

// 3. DOWNGRADE PREMIUM TO BASIC IF SAVINGS == 0 FOR 3 MONTHS
$three_months_ago = date('Y-m-d', strtotime('-3 months'));
$downgrade = $conn->query("SELECT s.user_id FROM savings s JOIN users u ON s.user_id = u.id WHERE s.balance = 0 AND s.zero_balance_since IS NOT NULL AND s.zero_balance_since <= '$three_months_ago' AND u.account_type = 'Premium' AND u.is_admin = 0");
$downgrade_count = 0;
while ($row = $downgrade->fetch_assoc()) {
    $conn->query("UPDATE users SET account_type = 'Basic' WHERE id = {$row['user_id']}");
    $downgrade_count++;

    $msg = "Your account has been downgraded to Basic because your savings was ₱0 for 3 months.";
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    $stmt->bind_param("is", $row['user_id'], $msg);
    $stmt->execute();
    $stmt->close();
}
$log[] = "Downgraded $downgrade_count Premium accounts to Basic.";

// 4. AUTO-DELETE REJECTED REGISTRATIONS AFTER 30 DAYS
$deleted = $conn->query("DELETE FROM users WHERE status = 'Disabled' AND is_verified = 0 AND is_admin = 0 AND DATEDIFF(NOW(), updated_at) >= 30");
$deleted_count = $conn->affected_rows;
$log[] = "Deleted $deleted_count rejected registrations (30+ days old).";

// Output log
echo "<h3>CRON Tasks Completed - " . date('Y-m-d H:i:s') . "</h3>";
echo "<ul>";
foreach ($log as $entry) {
    echo "<li>$entry</li>";
}
echo "</ul>";
echo "<p>Note: These tasks also run automatically when admin visits the Billing page.</p>";
?>