function calculateAge() {
    const birthdayInput = document.getElementById('birthday');
    const ageInput = document.getElementById('age');
    if (birthdayInput && ageInput && birthdayInput.value) {
        const birthday = new Date(birthdayInput.value);
        const today = new Date();
        let age = today.getFullYear() - birthday.getFullYear();
        const monthDiff = today.getMonth() - birthday.getMonth();
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthday.getDate())) {
            age--;
        }
        ageInput.value = age;
    }
}

function validatePassword(password) {
    const minLength = password.length >= 8;
    const hasUpper = /[A-Z]/.test(password);
    const hasLower = /[a-z]/.test(password);
    const hasNumber = /[0-9]/.test(password);
    const hasSpecial = /[!@#$%^&*(),.?":{}|<>]/.test(password);

    return {
        valid: minLength && hasUpper && hasLower && hasNumber && hasSpecial,
        minLength,
        hasUpper,
        hasLower,
        hasNumber,
        hasSpecial
    };
}

function showPasswordStrength() {
    const passwordInput = document.getElementById('password');
    const strengthDiv = document.getElementById('password-strength');
    if (!passwordInput || !strengthDiv) return;

    const result = validatePassword(passwordInput.value);
    let html = '<div style="font-size:11px; margin-top:5px;">';
    html += `<span style="color:${result.minLength ? 'green' : 'red'}">✓ At least 8 characters</span><br>`;
    html += `<span style="color:${result.hasUpper ? 'green' : 'red'}">✓ Uppercase letter</span><br>`;
    html += `<span style="color:${result.hasLower ? 'green' : 'red'}">✓ Lowercase letter</span><br>`;
    html += `<span style="color:${result.hasNumber ? 'green' : 'red'}">✓ Number</span><br>`;
    html += `<span style="color:${result.hasSpecial ? 'green' : 'red'}">✓ Special character</span>`;
    html += '</div>';
    strengthDiv.innerHTML = html;
}

function validateLoanAmount() {
    const amountInput = document.getElementById('loan_amount');
    const errorDiv = document.getElementById('loan-amount-error');
    if (!amountInput || !errorDiv) return true;

    const amount = parseInt(amountInput.value);
    if (isNaN(amount)) {
        errorDiv.textContent = 'Please enter a valid amount.';
        return false;
    }
    if (amount < 5000) {
        errorDiv.textContent = 'Minimum loan amount is ₱5,000.';
        return false;
    }
    if (amount % 1000 !== 0) {
        errorDiv.textContent = 'Amount must be in thousands (e.g., 5000, 6000, 7000).';
        return false;
    }
    errorDiv.textContent = '';
    return true;
}

function validateSavingsAmount(type) {
    const amountInput = document.getElementById('savings_amount');
    const errorDiv = document.getElementById('savings-amount-error');
    if (!amountInput || !errorDiv) return true;

    const amount = parseFloat(amountInput.value);
    if (isNaN(amount)) {
        errorDiv.textContent = 'Please enter a valid amount.';
        return false;
    }

    if (type === 'deposit') {
        if (amount < 100) {
            errorDiv.textContent = 'Minimum deposit is ₱100.';
            return false;
        }
        if (amount > 1000) {
            errorDiv.textContent = 'Maximum deposit is ₱1,000 per transaction.';
            return false;
        }
    } else if (type === 'withdraw') {
        if (amount < 500) {
            errorDiv.textContent = 'Minimum withdrawal is ₱500.';
            return false;
        }
        if (amount > 5000) {
            errorDiv.textContent = 'Maximum withdrawal is ₱5,000 per day.';
            return false;
        }
    }

    errorDiv.textContent = '';
    return true;
}

function toggleNotifications() {
    const dropdown = document.getElementById('notif-dropdown');
    if (dropdown) {
        dropdown.classList.toggle('show');
    }
}

document.addEventListener('click', function(e) {
    const dropdown = document.getElementById('notif-dropdown');
    const btn = document.querySelector('.notif-btn');
    if (dropdown && btn && !btn.contains(e.target) && !dropdown.contains(e.target)) {
        dropdown.classList.remove('show');
    }
});

function toggleYear(yearId) {
    const monthList = document.getElementById('months-' + yearId);
    if (monthList) {
        monthList.classList.toggle('show');
    }
}

function showModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
    }
}

function hideModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
    }
}

function confirmAction(message) {
    return confirm(message);
}

function validateRegistration() {
    const username = document.getElementById('username').value;
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const email = document.getElementById('email').value;
    const phone = document.getElementById('contact_number').value;

    if (username.length < 6) {
        alert('Username must be at least 6 characters.');
        return false;
    }

    const pwResult = validatePassword(password);
    if (!pwResult.valid) {
        alert('Password must be at least 8 characters with uppercase, lowercase, number, and special character.');
        return false;
    }

    if (password !== confirmPassword) {
        alert('Passwords do not match.');
        return false;
    }

    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailPattern.test(email)) {
        alert('Please enter a valid email address.');
        return false;
    }

    const phonePattern = /^(09|\+639)\d{9}$/;
    if (!phonePattern.test(phone)) {
        alert('Please enter a valid Philippine phone number (e.g., 09171234567).');
        return false;
    }

    return true;
}

function formatPhoneHint() {
    const phoneInput = document.getElementById('contact_number');
    const hintDiv = document.getElementById('phone-hint');
    if (!phoneInput || !hintDiv) return;

    const phone = phoneInput.value;
    const phonePattern = /^(09|\+639)\d{9}$/;

    if (phone.length > 0 && !phonePattern.test(phone)) {
        hintDiv.textContent = 'Format: 09XXXXXXXXX or +639XXXXXXXXX';
        hintDiv.style.color = '#e74c3c';
    } else if (phonePattern.test(phone)) {
        hintDiv.textContent = '✓ Valid phone number';
        hintDiv.style.color = 'green';
    } else {
        hintDiv.textContent = '';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.3s';
            setTimeout(function() {
                alert.remove();
            }, 300);
        }, 5000);
    });
});