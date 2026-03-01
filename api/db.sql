-- Buy Buzz Data Spot Database Schema

CREATE DATABASE IF NOT EXISTS buy_buzz_db;
USE buy_buzz_db;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(15) UNIQUE,
    password VARCHAR(255) NOT NULL,
    rank ENUM('Seeker', 'Analyst', 'Oracle', 'Master', 'Legend') DEFAULT 'Seeker',
    xp INT DEFAULT 0,
    balance DECIMAL(10, 2) DEFAULT 0.00,
    is_admin BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Bundles Table
CREATE TABLE IF NOT EXISTS bundles (
    id VARCHAR(50) PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    category ENUM('MTN', 'Telecel', 'AirtelTigo', 'All-Network') NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    licenses_remaining INT NOT NULL,
    total_licenses INT NOT NULL,
    description TEXT,
    rarity ENUM('Standard', 'Premium', 'Unlimited', 'Exclusive') DEFAULT 'Standard',
    is_flash_sale BOOLEAN DEFAULT FALSE,
    viewing_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Wallet Transactions Table
CREATE TABLE IF NOT EXISTS transactions (
    id VARCHAR(50) PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('Top-up', 'Transfer', 'Purchase') NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    status ENUM('Completed', 'Pending', 'Failed') DEFAULT 'Pending',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Orders Table (Purchases)
CREATE TABLE IF NOT EXISTS orders (
    id VARCHAR(50) PRIMARY KEY,
    user_id INT NOT NULL,
    item_id VARCHAR(50), -- Can be bundle_id or service_id
    item_type ENUM('Bundle', 'Checker', 'Flyer', 'AFA') NOT NULL,
    beneficiary_phone VARCHAR(15),
    sender_phone VARCHAR(15),
    amount DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('paystack', 'wallet') NOT NULL,
    status ENUM('Completed', 'Pending', 'Failed', 'Processing') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Result Checkers Table (Vault)
CREATE TABLE IF NOT EXISTS checkers (
    id VARCHAR(50) PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('WAEC', 'BECE', 'Placement') NOT NULL,
    serial_number VARCHAR(50) NOT NULL,
    pin_code VARCHAR(50) NOT NULL,
    status ENUM('Used', 'Valid') DEFAULT 'Valid',
    candidate_name VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Flyer Orders Table
CREATE TABLE IF NOT EXISTS flyer_orders (
    id VARCHAR(50) PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    purpose VARCHAR(100),
    description TEXT,
    notes TEXT,
    whatsapp_number VARCHAR(15),
    email VARCHAR(100),
    plan_type ENUM('simple', 'complex') NOT NULL,
    status ENUM('pending', 'in-progress', 'completed', 'revision') DEFAULT 'pending',
    progress INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Initial Data
INSERT INTO users (name, email, phone, password, rank, balance, is_admin) 
VALUES ('Admin User', 'admin@buybuzz.com.gh', '0553877937', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Legend', 1000.00, TRUE);

INSERT INTO bundles (id, title, category, price, licenses_remaining, total_licenses, description, rarity, is_flash_sale) VALUES
('mtn-1', 'MTN 6GB Unlimited', 'MTN', 27.00, 1000, 1000, 'High speed MTN data with no expiry.', 'Unlimited', FALSE),
('mtn-2', 'MTN 10GB Monthly', 'MTN', 45.00, 500, 500, 'Monthly data for heavy users.', 'Premium', FALSE),
('tc-1', 'Telecel 10GB (60 Days)', 'Telecel', 38.00, 500, 500, 'Long duration data for Telecel users.', 'Premium', FALSE),
('at-1', 'AirtelTigo 3GB Non-Expiry', 'AirtelTigo', 12.00, 2000, 2000, 'Affordable non-expiry data.', 'Standard', FALSE),
('flash-001', 'Midnight Blaze Flash (10GB)', 'MTN', 18.00, 50, 50, 'Limited time flash sale offer.', 'Exclusive', TRUE);
