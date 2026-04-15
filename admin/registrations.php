<?php

$page_title = 'Registration Requests';
require_once '../includes/header.php';

if (!isAdmin()) { redirect('../user/dashboard.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve'])) {
    $uid = intval($_POST['user_id']);
    $stmt = $conn->prepare("UPDATE users SET status = 'Active', is_verified = 1 WHERE id = ?");
    $stmt->bind_param("i", $uid);
    if ($stmt->execute()) {
        
        $user_check = $conn->query("SELECT account_type FROM users WHERE id = $uid")->fetch_assoc();
        if ($user_check['account_type'] === 'Premium') {
            $sav = $conn->prepare("INSERT IGNORE INTO savings (user_id, balance) VALUES (?, 0)");
            $sav->bind_param("i", $uid);
            $sav->execute();
            $sav->close();
        }

        $msg = "Your registration has been approved! Your account is now active.";
        $notif = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
        $notif->bind_param("is", $uid, $msg);
        $notif->execute();
        $notif->close();

        setFlash('success', 'Registration approved successfully.');
    }
    $stmt->close();
    redirect('registrations.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject'])) {
    $uid = intval($_POST['user_id']);
    $reason = sanitize($_POST['reject_reason'] ?? 'Registration rejected.');

    $email_q = $conn->query("SELECT email FROM users WHERE id = $uid")->fetch_assoc();

    $msg = "Your registration has been rejected. Reason: $reason. Your application will be automatically deleted after 30 days.";
    $notif = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    $notif->bind_param("is", $uid, $msg);
    $notif->execute();
    $notif->close();

    $stmt = $conn->prepare("UPDATE users SET status = 'Disabled' WHERE id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $stmt->close();

    setFlash('success', 'Registration rejected. Will be auto-deleted after 30 days.');
    redirect('registrations.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['block_email'])) {
    $email = sanitize($_POST['email']);
    $stmt = $conn->prepare("INSERT IGNORE INTO blocked_emails (email) VALUES (?)");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->close();
    setFlash('success', "Email $email has been blocked from future registrations.");
    redirect('registrations.php');
}

$pending = $conn->query("SELECT * FROM users WHERE status = 'Pending' AND is_admin = 0 ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);

$rejected = $conn->query("SELECT *, DATEDIFF(NOW(), updated_at) as days_since FROM users WHERE status = 'Disabled' AND is_verified = 0 AND is_admin = 0 ORDER BY updated_at DESC")->fetch_all(MYSQLI_ASSOC);

$conn->query("DELETE FROM users WHERE status = 'Disabled' AND is_verified = 0 AND is_admin = 0 AND DATEDIFF(NOW(), updated_at) >= 30");
?>

<div class="card">
    <h3>Pending Registrations (<?= count($pending) ?>)</h3>
    <?php if (empty($pending)): ?>
        <div class="empty-state">
            <div class="icon">📋</div>
            <p>No pending registrations.</p>
        </div>
    <?php else: ?>
        <?php foreach ($pending as $p): ?>
        <div class="card" style="border-left: 3px solid #f39c12; margin-bottom:15px;">
            <div style="display:flex; justify-content:space-between; align-items:start; flex-wrap:wrap; gap:15px;">
                <div style="flex:1; min-width:300px;">
                    <h3 style="border:none; padding:0; margin-bottom:10px;">
                        <?= sanitize($p['name']) ?>
                        <span class="status status-pending">Pending</span>
                        <span class="status status-active"><?= $p['account_type'] ?></span>
                    </h3>
                    <table style="font-size:12px;">
                        <tr><td><strong>Email:</strong></td><td><?= sanitize($p['email']) ?></td></tr>
                        <tr><td><strong>Phone:</strong></td><td><?= sanitize($p['contact_number']) ?></td></tr>
                        <tr><td><strong>Address:</strong></td><td><?= sanitize($p['address']) ?></td></tr>
                        <tr><td><strong>Birthday:</strong></td><td><?= date('M d, Y', strtotime($p['birthday'])) ?> (Age: <?= $p['age'] ?>)</td></tr>
                        <tr><td><strong>TIN:</strong></td><td><?= sanitize($p['tin_number']) ?></td></tr>
                        <tr><td><strong>Company:</strong></td><td><?= sanitize($p['company_name']) ?></td></tr>
                        <tr><td><strong>Company Phone:</strong></td><td><?= sanitize($p['company_phone']) ?></td></tr>
                        <tr><td><strong>Position:</strong></td><td><?= sanitize($p['position']) ?></td></tr>
                        <tr><td><strong>Monthly Earnings:</strong></td><td><?= formatMoney($p['monthly_earnings']) ?></td></tr>
                        <tr><td><strong>Bank:</strong></td><td><?= sanitize($p['bank_name']) ?> - <?= sanitize($p['bank_account_number']) ?></td></tr>
                        <tr><td><strong>Card Holder:</strong></td><td><?= sanitize($p['card_holder_name']) ?></td></tr>
                    </table>

                    <div style="margin-top:10px;">
                        <strong>Documents:</strong>
                        <?php if ($p['proof_of_billing']): ?>
                            <a href="../<?= $p['proof_of_billing'] ?>" target="_blank" class="btn btn-secondary btn-sm">Proof of Billing</a>
                        <?php else: ?>
                            <span style="color:red;">Missing</span>
                        <?php endif; ?>
                        <?php if ($p['valid_id_primary']): ?>
                            <a href="../<?= $p['valid_id_primary'] ?>" target="_blank" class="btn btn-secondary btn-sm">Valid ID</a>
                        <?php else: ?>
                            <span style="color:red;">Missing</span>
                        <?php endif; ?>
                        <?php if ($p['coe_file']): ?>
                            <a href="../<?= $p['coe_file'] ?>" target="_blank" class="btn btn-secondary btn-sm">COE</a>
                        <?php else: ?>
                            <span style="color:red;">Missing</span>
                        <?php endif; ?>
                    </div>

                    <div class="alert alert-warning" style="margin-top:10px; font-size:12px;">
                        <strong>Verification Checklist:</strong><br>
                        ☐ Documents are legitimate<br>
                        ☐ TIN is legit (confirm with BIR)<br>
                        ☐ Company is legit (verify employee with company at <?= sanitize($p['company_phone']) ?>)<br>
                        ☐ Email is not blocked
                    </div>
                </div>

                <div style="min-width:200px;">
                    <form method="POST" style="margin-bottom:10px;">
                        <input type="hidden" name="user_id" value="<?= $p['id'] ?>">
                        <button type="submit" name="approve" class="btn btn-success" style="width:100%;"
                                onclick="return confirm('Approve this registration?')">
                            ✓ Approve Registration
                        </button>
                    </form>

                    <form method="POST">
                        <input type="hidden" name="user_id" value="<?= $p['id'] ?>">
                        <div class="form-group">
                            <textarea name="reject_reason" rows="2" placeholder="Reason for rejection..."
                                      style="width:100%; font-size:12px;"></textarea>
                        </div>
                        <button type="submit" name="reject" class="btn btn-danger" style="width:100%;"
                                onclick="return confirm('Reject this registration?')">
                            ✗ Reject Registration
                        </button>
                    </form>

                    <form method="POST" style="margin-top:10px;">
                        <input type="hidden" name="email" value="<?= sanitize($p['email']) ?>">
                        <button type="submit" name="block_email" class="btn btn-danger btn-sm" style="width:100%;"
                                onclick="return confirm('Block this email address?')">
                            🚫 Block Email
                        </button>
                    </form>

                    <div style="font-size:11px; color:#888; margin-top:5px;">
                        Applied: <?= date('M d, Y h:i A', strtotime($p['created_at'])) ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php if (!empty($rejected)): ?>
<div class="card">
    <h3>Rejected Registrations (Auto-delete after 30 days)</h3>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>Name</th><th>Email</th><th>Rejected</th><th>Days Since</th><th>Auto-Delete In</th></tr>
            </thead>
            <tbody>
                <?php foreach ($rejected as $r): ?>
                <tr>
                    <td><?= sanitize($r['name']) ?></td>
                    <td><?= sanitize($r['email']) ?></td>
                    <td><?= date('M d, Y', strtotime($r['updated_at'])) ?></td>
                    <td><?= $r['days_since'] ?> days</td>
                    <td><?= max(0, 30 - $r['days_since']) ?> days</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>