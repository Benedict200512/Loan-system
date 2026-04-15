CREATE DATABASE loan_system;
USE loan_system;


CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    account_type ENUM('Basic', 'Premium') NOT NULL DEFAULT 'Basic',
    name VARCHAR(150) NOT NULL,
    address TEXT NOT NULL,
    gender ENUM('Male', 'Female', 'Other') DEFAULT NULL,
    birthday DATE NOT NULL,
    age INT NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    contact_number VARCHAR(15) NOT NULL,
    bank_name VARCHAR(100) NOT NULL,
    bank_account_number VARCHAR(50) NOT NULL,
    card_holder_name VARCHAR(150) NOT NULL,
    tin_number VARCHAR(20) NOT NULL,
    company_name VARCHAR(150) NOT NULL,
    company_address TEXT NOT NULL,
    company_phone VARCHAR(15) NOT NULL,
    position VARCHAR(100) NOT NULL,
    monthly_earnings DECIMAL(12,2) NOT NULL,
    proof_of_billing VARCHAR(255) DEFAULT NULL,
    valid_id_primary VARCHAR(255) DEFAULT NULL,
    coe_file VARCHAR(255) DEFAULT NULL,
    status ENUM('Pending', 'Active', 'Disabled') NOT NULL DEFAULT 'Pending',
    is_verified TINYINT(1) DEFAULT 0,
    is_admin TINYINT(1) DEFAULT 0,
    max_loan_amount DECIMAL(12,2) DEFAULT 10000.00,
    max_payable_months INT DEFAULT 12,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE blocked_emails (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    blocked_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE loans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    transaction_id VARCHAR(20) NOT NULL UNIQUE,
    loan_amount DECIMAL(12,2) NOT NULL,
    interest_amount DECIMAL(12,2) NOT NULL,       
    received_amount DECIMAL(12,2) NOT NULL,       
    payable_months INT NOT NULL,
    monthly_payment DECIMAL(12,2) NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
    reject_reason TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    approved_at DATETIME DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE loan_increase_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id VARCHAR(20) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    old_max_amount DECIMAL(12,2) NOT NULL,
    new_max_amount DECIMAL(12,2) NOT NULL,
    old_max_months INT NOT NULL,
    new_max_months INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE  billing (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loan_id INT NOT NULL,
    user_id INT NOT NULL,
    billing_month INT NOT NULL,          
    date_generated DATE NOT NULL,
    due_date DATE NOT NULL,
    amount_due DECIMAL(12,2) NOT NULL,   
    interest DECIMAL(12,2) NOT NULL,     
    penalty DECIMAL(12,2) DEFAULT 0.00,  
    total_due DECIMAL(12,2) NOT NULL,
    status ENUM('Pending', 'Completed', 'Overdue') NOT NULL DEFAULT 'Pending',
    paid_at DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE savings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    balance DECIMAL(12,2) DEFAULT 0.00,
    last_activity_date DATE DEFAULT NULL,
    zero_balance_since DATE DEFAULT NULL,  
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE  savings_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id VARCHAR(20) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    category ENUM('Deposit', 'Withdrawal') NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    status ENUM('Pending', 'Completed', 'Failed', 'Rejected') NOT NULL DEFAULT 'Pending',
    admin_note TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    processed_at DATETIME DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE money_back (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    year_applied INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE company_earnings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    year INT NOT NULL,
    month INT NOT NULL,
    total_interest_earned DECIMAL(12,2) DEFAULT 0.00,
    total_penalty_earned DECIMAL(12,2) DEFAULT 0.00,
    total_earnings DECIMAL(12,2) DEFAULT 0.00,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO users (username, password, account_type, name, address, gender, birthday, age, email, contact_number, bank_name, bank_account_number, card_holder_name, tin_number, company_name, company_address, company_phone, position, monthly_earnings, status, is_verified, is_admin)
VALUES ('admin1', '$2y$10$8KzMwGmNqOxWCQpGg4VhOe7Hy4LmG7X1RQF7Uu7KW2TG8HwLqNO2y', 'Premium', 'System Administrator', 'Main Office', 'Male', '1990-01-01', 34, 'admin@loansystem.com', '09171234567', 'System Bank', '0000000000', 'System Admin', '000-000-000-000', 'Loan System Corp', 'Main Office Address', '0281234567', 'Administrator', 0.00, 'Active', 1, 1);