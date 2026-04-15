<?php

$page_title = 'My Profile';
require_once '../includes/header.php';

if (isAdmin()) { redirect('../admin/dashboard.php'); }

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize($_POST['name']);
    $address = sanitize($_POST['address']);
    $gender = sanitize($_POST['gender']);
    $contact_number = sanitize($_POST['contact_number']);
    $bank_name = sanitize($_POST['bank_name']);
    $bank_account_number = sanitize($_POST['bank_account_number']);
    $card_holder_name = sanitize($_POST['card_holder_name']);
    $company_name = sanitize($_POST['company_name']);
    $company_address = sanitize($_POST['company_address']);
    $company_phone = sanitize($_POST['company_phone']);
    $position = sanitize($_POST['position']);
    $monthly_earnings = floatval($_POST['monthly_earnings']);

    $errors = [];
    if (empty($name)) $errors[] = 'Name is required.';
    if (empty($address)) $errors[] = 'Address is required.';
    if (!isValidPhoneNumber($contact_number)) $errors[] = 'Invalid Philippine phone number.';

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE users SET name=?, address=?, gender=?, contact_number=?, bank_name=?, bank_account_number=?, card_holder_name=?, company_name=?, company_address=?, company_phone=?, position=?, monthly_earnings=? WHERE id=?");
        $stmt->bind_param("sssssssssssdi", $name, $address, $gender, $contact_number, $bank_name, $bank_account_number, $card_holder_name, $company_name, $company_address, $company_phone, $position, $monthly_earnings, $user_id);
        if ($stmt->execute()) {
            setFlash('success', 'Profile updated successfully!');
        } else {
            setFlash('error', 'Failed to update profile.');
        }
        $stmt->close();
    } else {
        setFlash('error', implode(' ', $errors));
    }
    redirect('profile.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_pw = $_POST['current_password'];
    $new_pw = $_POST['new_password'];
    $confirm_pw = $_POST['confirm_password'];

    if (!password_verify($current_pw, $current_user['password'])) {
        setFlash('error', 'Current password is incorrect.');
    } elseif (strlen($new_pw) < 8 || !preg_match('/[A-Z]/', $new_pw) || !preg_match('/[a-z]/', $new_pw)
        || !preg_match('/[0-9]/', $new_pw) || !preg_match('/[!@#$%^&*(),.?":{}|<>]/', $new_pw)) {
        setFlash('error', 'New password must be at least 8 chars with uppercase, lowercase, number, and special character.');
    } elseif ($new_pw !== $confirm_pw) {
        setFlash('error', 'New passwords do not match.');
    } else {
        $hashed = password_hash($new_pw, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed, $user_id);
        if ($stmt->execute()) {
            setFlash('success', 'Password changed successfully!');
        }
        $stmt->close();
    }
    redirect('profile.php');
}

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$current_user = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<div class="card">
    <h3>Personal Information</h3>
    <div class="alert alert-info">
        You can update your personal details below. Note: Account type cannot be changed once registered.
    </div>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label>Full Name <span class="required">*</span></label>
                <input type="text" name="name" required value="<?= sanitize($current_user['name']) ?>">
            </div>
            <div class="form-group">
                <label>Gender</label>
                <select name="gender">
                    <option value="">-- Select --</option>
                    <option value="Male" <?= $current_user['gender'] == 'Male' ? 'selected' : '' ?>>Male</option>
                    <option value="Female" <?= $current_user['gender'] == 'Female' ? 'selected' : '' ?>>Female</option>
                    <option value="Other" <?= $current_user['gender'] == 'Other' ? 'selected' : '' ?>>Other</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Address <span class="required">*</span></label>
            <textarea name="address" rows="2" required><?= sanitize($current_user['address']) ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Email (cannot be changed)</label>
                <input type="email" value="<?= sanitize($current_user['email']) ?>" disabled style="background:#f5f5f5;">
            </div>
            <div class="form-group">
                <label>Contact Number <span class="required">*</span></label>
                <input type="text" name="contact_number" required value="<?= sanitize($current_user['contact_number']) ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Account Type (cannot be changed)</label>
            <input type="text" value="<?= $current_user['account_type'] ?>" disabled style="background:#f5f5f5;">
        </div>

        <h3 style="margin-top:20px;">Bank Details</h3>
        <div class="form-row">
            <div class="form-group">
                <label>Bank Name</label>
                <input type="text" name="bank_name" value="<?= sanitize($current_user['bank_name']) ?>">
            </div>
            <div class="form-group">
                <label>Bank Account Number</label>
                <input type="text" name="bank_account_number" value="<?= sanitize($current_user['bank_account_number']) ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Card Holder's Name</label>
            <input type="text" name="card_holder_name" value="<?= sanitize($current_user['card_holder_name']) ?>">
            <div class="hint" style="color:#e74c3c;">⚠ Make sure card holder's name is correct to avoid transaction issues.</div>
        </div>

        <h3 style="margin-top:20px;">Employment Details</h3>
        <div class="form-row">
            <div class="form-group">
                <label>Company Name</label>
                <input type="text" name="company_name" value="<?= sanitize($current_user['company_name']) ?>">
            </div>
            <div class="form-group">
                <label>Company Phone</label>
                <input type="text" name="company_phone" value="<?= sanitize($current_user['company_phone']) ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Company Address</label>
            <textarea name="company_address" rows="2"><?= sanitize($current_user['company_address']) ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Position</label>
                <input type="text" name="position" value="<?= sanitize($current_user['position']) ?>">
            </div>
            <div class="form-group">
                <label>Monthly Earnings (₱)</label>
                <input type="number" name="monthly_earnings" step="0.01" value="<?= $current_user['monthly_earnings'] ?>">
            </div>
        </div>

        <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
    </form>
</div>

<div class="card">
    <h3>Change Password</h3>
    <form method="POST">
        <div class="form-group">
            <label>Current Password</label>
            <input type="password" name="current_password" required>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" id="password" required oninput="showPasswordStrength()">
                <div id="password-strength"></div>
            </div>
            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" required>
            </div>
        </div>
        <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>