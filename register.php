<?php

require_once 'database/config.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$errors = [];
$old = []; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $old['account_type'] = sanitize($_POST['account_type'] ?? '');
    $old['name'] = sanitize($_POST['name'] ?? '');
    $old['address'] = sanitize($_POST['address'] ?? '');
    $old['gender'] = sanitize($_POST['gender'] ?? '');
    $old['birthday'] = sanitize($_POST['birthday'] ?? '');
    $old['email'] = sanitize($_POST['email'] ?? '');
    $old['contact_number'] = sanitize($_POST['contact_number'] ?? '');
    $old['username'] = sanitize($_POST['username'] ?? '');
    $old['bank_name'] = sanitize($_POST['bank_name'] ?? '');
    $old['bank_account_number'] = sanitize($_POST['bank_account_number'] ?? '');
    $old['card_holder_name'] = sanitize($_POST['card_holder_name'] ?? '');
    $old['tin_number'] = sanitize($_POST['tin_number'] ?? '');
    $old['company_name'] = sanitize($_POST['company_name'] ?? '');
    $old['company_address'] = sanitize($_POST['company_address'] ?? '');
    $old['company_phone'] = sanitize($_POST['company_phone'] ?? '');
    $old['position'] = sanitize($_POST['position'] ?? '');
    $old['monthly_earnings'] = sanitize($_POST['monthly_earnings'] ?? '');

    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';


    if (!in_array($old['account_type'], ['Basic', 'Premium'])) {
        $errors[] = 'Please select a valid account type.';
    }

    if ($old['account_type'] === 'Premium') {
        $count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE account_type = 'Premium' AND is_admin = 0");
        $count_stmt->execute();
        $premium_count = $count_stmt->get_result()->fetch_assoc()['count'];
        $count_stmt->close();
        if ($premium_count >= 50) {
            $errors[] = 'Premium account slots are full (max 50 members). Please choose Basic.';
        }
    }

    if (empty($old['name'])) {
        $errors[] = 'Name is required.';
    }

    if (empty($old['address'])) {
        $errors[] = 'Address is required.';
    }

    if (empty($old['birthday'])) {
        $errors[] = 'Birthday is required.';
    }

    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } else {
        
        $blocked_stmt = $conn->prepare("SELECT id FROM blocked_emails WHERE email = ?");
        $blocked_stmt->bind_param("s", $old['email']);
        $blocked_stmt->execute();
        if ($blocked_stmt->get_result()->num_rows > 0) {
            $errors[] = 'This email address has been blocked.';
        }
        $blocked_stmt->close();

        $email_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $email_stmt->bind_param("s", $old['email']);
        $email_stmt->execute();
        if ($email_stmt->get_result()->num_rows > 0) {
            $errors[] = 'This email is already registered.';
        }
        $email_stmt->close();
    }

    if (!isValidPhoneNumber($old['contact_number'])) {
        $errors[] = 'Please enter a valid Philippine phone number (09XXXXXXXXX).';
    }

    if (strlen($old['username']) < 6) {
        $errors[] = 'Username must be at least 6 characters.';
    } else {
        $user_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $user_stmt->bind_param("s", $old['username']);
        $user_stmt->execute();
        if ($user_stmt->get_result()->num_rows > 0) {
            $errors[] = 'Username is already taken.';
        }
        $user_stmt->close();
    }

    if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)
        || !preg_match('/[0-9]/', $password) || !preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        $errors[] = 'Password must be at least 8 characters with uppercase, lowercase, number, and special character.';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($old['bank_name']) || empty($old['bank_account_number']) || empty($old['card_holder_name'])) {
        $errors[] = 'All bank details are required.';
    }

    if (empty($old['tin_number'])) {
        $errors[] = 'TIN number is required.';
    }

    if (empty($old['company_name']) || empty($old['company_address']) || empty($old['company_phone'])) {
        $errors[] = 'All company details are required.';
    }

    if (empty($old['position']) || empty($old['monthly_earnings'])) {
        $errors[] = 'Position and monthly earnings are required.';
    }

    $upload_dir = 'uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $proof_of_billing = '';
    $valid_id = '';
    $coe_file = '';

    if (empty($_FILES['proof_of_billing']['name'])) {
        $errors[] = 'Proof of Billing is required.';
    }
    if (empty($_FILES['valid_id']['name'])) {
        $errors[] = 'Valid ID is required.';
    }
    if (empty($_FILES['coe_file']['name'])) {
        $errors[] = 'Certificate of Employment is required.';
    }

    if (empty($errors)) {

        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];

        foreach (['proof_of_billing', 'valid_id', 'coe_file'] as $field) {
            if ($_FILES[$field]['size'] > 0) {
                if (!in_array($_FILES[$field]['type'], $allowed_types)) {
                    $errors[] = ucfirst(str_replace('_', ' ', $field)) . ': Only JPG, PNG, GIF, or PDF files allowed.';
                    continue;
                }
                $filename = time() . '_' . $field . '_' . basename($_FILES[$field]['name']);
                $filepath = $upload_dir . $filename;
                if (move_uploaded_file($_FILES[$field]['tmp_name'], $filepath)) {
                    $$field = $filepath;
                } else {
                    $errors[] = 'Failed to upload ' . str_replace('_', ' ', $field) . '.';
                }
            }
        }
    }

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $age = calculateAge($old['birthday']);

        $insert_stmt = $conn->prepare("INSERT INTO users (username, password, account_type, name, address, gender, birthday, age, email, contact_number, bank_name, bank_account_number, card_holder_name, tin_number, company_name, company_address, company_phone, position, monthly_earnings, proof_of_billing, valid_id_primary, coe_file, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')");

        $insert_stmt->bind_param("sssssssissssssssssdss" . "s",
            $old['username'], $hashed_password, $old['account_type'], $old['name'],
            $old['address'], $old['gender'], $old['birthday'], $age, $old['email'],
            $old['contact_number'], $old['bank_name'], $old['bank_account_number'],
            $old['card_holder_name'], $old['tin_number'], $old['company_name'],
            $old['company_address'], $old['company_phone'], $old['position'],
            $old['monthly_earnings'], $proof_of_billing, $valid_id, $coe_file
        );

        if ($insert_stmt->execute()) {
            setFlash('success', 'Registration successful! Please wait for admin approval.');
            redirect('login.php');
        } else {
            $errors[] = 'Registration failed. Please try again. Error: ' . $conn->error;
        }
        $insert_stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Loan Management System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="auth-page" style="padding: 30px 0;">
    <div class="auth-box wide">
        <h2>Create Account</h2>
        <p class="subtitle">Fill in all required fields to register</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $e): ?>
                    <div>• <?= $e ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" enctype="multipart/form-data" onsubmit="return validateRegistration()">

            <div class="card">
                <h3>Account Type</h3>
                <div class="form-group">
                    <label>Select Account Type <span class="required">*</span></label>
                    <select name="account_type" required>
                        <option value="">-- Select --</option>
                        <option value="Basic" <?= ($old['account_type'] ?? '') == 'Basic' ? 'selected' : '' ?>>Basic (Loans Only)</option>
                        <option value="Premium" <?= ($old['account_type'] ?? '') == 'Premium' ? 'selected' : '' ?>>Premium (Loans + Savings + Money Back)</option>
                    </select>
                    <div class="hint">Premium: Max 50 members | Basic: Unlimited slots</div>
                </div>
            </div>

            <div class="card">
                <h3>Personal Information</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name <span class="required">*</span></label>
                        <input type="text" name="name" required value="<?= $old['name'] ?? '' ?>">
                    </div>
                    <div class="form-group">
                        <label>Gender</label>
                        <select name="gender">
                            <option value="">-- Select --</option>
                            <option value="Male" <?= ($old['gender'] ?? '') == 'Male' ? 'selected' : '' ?>>Male</option>
                            <option value="Female" <?= ($old['gender'] ?? '') == 'Female' ? 'selected' : '' ?>>Female</option>
                            <option value="Other" <?= ($old['gender'] ?? '') == 'Other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Address <span class="required">*</span></label>
                    <textarea name="address" rows="2" required><?= $old['address'] ?? '' ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Birthday <span class="required">*</span></label>
                        <input type="date" name="birthday" id="birthday" required
                               onchange="calculateAge()" value="<?= $old['birthday'] ?? '' ?>">
                    </div>
                    <div class="form-group">
                        <label>Age (auto-calculated)</label>
                        <input type="number" name="age" id="age" readonly
                               style="background-color:#f5f5f5;">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Email <span class="required">*</span></label>
                        <input type="email" name="email" id="email" required value="<?= $old['email'] ?? '' ?>">
                    </div>
                    <div class="form-group">
                        <label>Contact Number <span class="required">*</span></label>
                        <input type="text" name="contact_number" id="contact_number" required
                               placeholder="09XXXXXXXXX" oninput="formatPhoneHint()"
                               value="<?= $old['contact_number'] ?? '' ?>">
                        <div class="hint" id="phone-hint"></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3>Login Credentials</h3>
                <div class="form-group">
                    <label>Username <span class="required">*</span></label>
                    <input type="text" name="username" id="username" required
                           placeholder="At least 6 characters" value="<?= $old['username'] ?? '' ?>">
                    <div class="hint">You can use your email address as username</div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Password <span class="required">*</span></label>
                        <input type="password" name="password" id="password" required
                               oninput="showPasswordStrength()">
                        <div id="password-strength"></div>
                    </div>
                    <div class="form-group">
                        <label>Confirm Password <span class="required">*</span></label>
                        <input type="password" name="confirm_password" id="confirm_password" required>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3>Bank Details</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Bank Name <span class="required">*</span></label>
                        <input type="text" name="bank_name" required value="<?= $old['bank_name'] ?? '' ?>">
                    </div>
                    <div class="form-group">
                        <label>Bank Account Number <span class="required">*</span></label>
                        <input type="text" name="bank_account_number" required value="<?= $old['bank_account_number'] ?? '' ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Card Holder's Name <span class="required">*</span></label>
                    <input type="text" name="card_holder_name" required value="<?= $old['card_holder_name'] ?? '' ?>">
                    <div class="hint" style="color:#e74c3c; font-weight:bold;">⚠ Please make sure that the card holder's name is correct to avoid transaction interruptions.</div>
                </div>
            </div>

            <div class="card">
                <h3>Employment Details</h3>
                <div class="form-group">
                    <label>TIN Number <span class="required">*</span></label>
                    <input type="text" name="tin_number" required placeholder="XXX-XXX-XXX-XXX"
                           value="<?= $old['tin_number'] ?? '' ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Company Name <span class="required">*</span></label>
                        <input type="text" name="company_name" required value="<?= $old['company_name'] ?? '' ?>">
                    </div>
                    <div class="form-group">
                        <label>Company Phone <span class="required">*</span></label>
                        <input type="text" name="company_phone" required value="<?= $old['company_phone'] ?? '' ?>">
                        <div class="hint" style="color:#e74c3c;">⚠ Please provide a number directed to your HR to confirm employment.</div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Company Address <span class="required">*</span></label>
                    <textarea name="company_address" rows="2" required><?= $old['company_address'] ?? '' ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Position <span class="required">*</span></label>
                        <input type="text" name="position" required value="<?= $old['position'] ?? '' ?>">
                    </div>
                    <div class="form-group">
                        <label>Monthly Earnings (₱) <span class="required">*</span></label>
                        <input type="number" name="monthly_earnings" step="0.01" required
                               value="<?= $old['monthly_earnings'] ?? '' ?>">
                    </div>
                </div>
            </div>

            <div class="card">
                <h3>Document Uploads</h3>
                <div class="hint mb-10">Accepted formats: JPG, PNG, GIF, PDF</div>
                <div class="form-group">
                    <label>Proof of Billing <span class="required">*</span></label>
                    <input type="file" name="proof_of_billing" accept=".jpg,.jpeg,.png,.gif,.pdf" required>
                </div>
                <div class="form-group">
                    <label>Valid ID (Primary) <span class="required">*</span></label>
                    <input type="file" name="valid_id" accept=".jpg,.jpeg,.png,.gif,.pdf" required>
                </div>
                <div class="form-group">
                    <label>COE (Certificate of Employment) <span class="required">*</span></label>
                    <input type="file" name="coe_file" accept=".jpg,.jpeg,.png,.gif,.pdf" required>
                </div>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary" style="width:100%; padding:12px;">
                    Submit Registration
                </button>
            </div>
        </form>

        <div class="auth-footer">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </div>
</div>
<script src="js/script.js"></script>
</body>
</html>