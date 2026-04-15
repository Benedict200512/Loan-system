<?php

$page_title = 'Manage Users';
require_once '../includes/header.php';

if (!isAdmin()) { redirect('../user/dashboard.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $uid = intval($_POST['user_id']);
    $new_status = sanitize($_POST['status']);
    $new_type = sanitize($_POST['account_type']);

    if ($new_type === 'Premium') {
        $pcount = $conn->query("SELECT COUNT(*) as c FROM users WHERE account_type = 'Premium' AND is_admin = 0 AND id != $uid")->fetch_assoc()['c'];
        if ($pcount >= 50) {
            setFlash('error', 'Premium account limit reached (50 members).');
            redirect('users.php');
        }
    }

    $stmt = $conn->prepare("UPDATE users SET status = ?, account_type = ? WHERE id = ? AND is_admin = 0");
    $stmt->bind_param("ssi", $new_status, $new_type, $uid);
    if ($stmt->execute()) {

        $msg = "Your account has been updated. Status: $new_status, Type: $new_type.";
        $notif = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
        $notif->bind_param("is", $uid, $msg);
        $notif->execute();
        $notif->close();

        setFlash('success', 'User updated successfully.');
    }
    $stmt->close();
    redirect('users.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['block_email'])) {
    $email = sanitize($_POST['email']);
    $stmt = $conn->prepare("INSERT IGNORE INTO blocked_emails (email) VALUES (?)");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->close();
    setFlash('success', "Email $email has been blocked.");
    redirect('users.php');
}

$search = sanitize($_GET['search'] ?? '');
$where = "WHERE is_admin = 0";
if (!empty($search)) {
    $search_esc = $conn->real_escape_string($search);
    $where .= " AND (name LIKE '%$search_esc%' OR email LIKE '%$search_esc%' OR username LIKE '%$search_esc%')";
}

$users = $conn->query("SELECT * FROM users $where ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>

<div class="card">
    <form method="GET" class="filter-bar">
        <input type="text" name="search" placeholder="Search by name, email, or username" value="<?= sanitize($search) ?>">
        <button type="submit" class="btn btn-primary btn-sm">Search</button>
        <a href="users.php" class="btn btn-secondary btn-sm">Reset</a>
    </form>
</div>

<div class="card">
    <h3>All Users (<?= count($users) ?>)</h3>
    <?php if (empty($users)): ?>
        <div class="empty-state"><p>No users found.</p></div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Verified</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td><?= sanitize($u['name']) ?></td>
                        <td><?= sanitize($u['username']) ?></td>
                        <td><?= sanitize($u['email']) ?></td>
                        <td><span class="status status-active"><?= $u['account_type'] ?></span></td>
                        <td><span class="status status-<?= strtolower($u['status']) ?>"><?= $u['status'] ?></span></td>
                        <td><?= $u['is_verified'] ? '✓' : '✗' ?></td>
                        <td><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                        <td>
                            <button class="btn btn-primary btn-sm" onclick="showModal('modal-<?= $u['id'] ?>')">Edit</button>
                            <a href="user_details.php?id=<?= $u['id'] ?>" class="btn btn-secondary btn-sm">View</a>
                        </td>
                    </tr>

                    <!-- Edit Modal -->
                    <div class="modal-overlay" id="modal-<?= $u['id'] ?>">
                        <div class="modal">
                            <h3>Edit User: <?= sanitize($u['name']) ?></h3>
                            <form method="POST">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <div class="form-group">
                                    <label>Account Type</label>
                                    <select name="account_type">
                                        <option value="Basic" <?= $u['account_type'] == 'Basic' ? 'selected' : '' ?>>Basic</option>
                                        <option value="Premium" <?= $u['account_type'] == 'Premium' ? 'selected' : '' ?>>Premium</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="status">
                                        <option value="Active" <?= $u['status'] == 'Active' ? 'selected' : '' ?>>Active</option>
                                        <option value="Disabled" <?= $u['status'] == 'Disabled' ? 'selected' : '' ?>>Disabled</option>
                                        <option value="Pending" <?= $u['status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                                    </select>
                                </div>
                                <div class="modal-actions">
                                    <button type="button" class="btn btn-secondary" onclick="hideModal('modal-<?= $u['id'] ?>')">Cancel</button>
                                    <button type="submit" name="update_user" class="btn btn-primary">Save</button>
                                </div>
                            </form>
                            <hr style="margin-top:15px;">
                            <form method="POST" style="margin-top:10px;">
                                <input type="hidden" name="email" value="<?= sanitize($u['email']) ?>">
                                <button type="submit" name="block_email" class="btn btn-danger btn-sm"
                                        onclick="return confirm('Block this email address? This will prevent future registrations.')">
                                    Block Email
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Blocked Emails</h3>
    <?php
    $blocked = $conn->query("SELECT * FROM blocked_emails ORDER BY blocked_at DESC")->fetch_all(MYSQLI_ASSOC);
    if (empty($blocked)): ?>
        <p>No blocked emails.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Email</th><th>Blocked On</th></tr></thead>
                <tbody>
                    <?php foreach ($blocked as $b): ?>
                    <tr>
                        <td><?= sanitize($b['email']) ?></td>
                        <td><?= date('M d, Y', strtotime($b['blocked_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>