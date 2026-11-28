-- ============================================================================
-- Student Fee Management System with UTR Image Extraction
-- MySQL Database Schema & Sample Seed Data
-- ============================================================================

CREATE DATABASE IF NOT EXISTS image_upload_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE image_upload_db;

CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(60) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    role       VARCHAR(30) NOT NULL DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS utr_slips (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    reg_number          VARCHAR(40) NOT NULL UNIQUE,
    name                VARCHAR(120) NOT NULL,
    branch              VARCHAR(60) NOT NULL,
    semester            VARCHAR(20) NOT NULL,
    student_type        VARCHAR(40) NOT NULL DEFAULT 'Day Scholar',
    fee_type            VARCHAR(60) NOT NULL DEFAULT 'Tuition Fee',
    amount              DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    PaidAmount          DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    due_amount          DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    utr_number          VARCHAR(80) DEFAULT NULL,
    phone               VARCHAR(20) DEFAULT NULL,
    image               LONGBLOB DEFAULT NULL,
    image_type          VARCHAR(60) DEFAULT NULL,
    verification_status VARCHAR(30) NOT NULL DEFAULT 'Pending',
    uploaded_at         DATETIME DEFAULT NULL
);

-- Default admin user (password: admin123)
INSERT IGNORE INTO users (username, password, role) VALUES
('admin', MD5('admin123'), 'admin');

-- Sample student records for immediate testing
INSERT IGNORE INTO utr_slips
(reg_number, name, branch, semester, student_type, fee_type, amount, PaidAmount, due_amount, utr_number, phone, verification_status)
VALUES
('22FE1A0501', 'Aarav Sharma',    'CSE',     '4-1', 'Day Scholar', 'Tuition Fee', 65000.00, 0.00,     65000.00, NULL,           '9876543210', 'Pending'),
('22FE1A0502', 'Priya Nair',      'CSE',     '4-1', 'Hosteler',    'Hostel Fee',  48000.00, 48000.00, 0.00,     'UTR928374651', '9876543211', 'Verified'),
('22FE1A0503', 'Rohan Verma',     'ECE',     '3-2', 'Day Scholar', 'Tuition Fee', 65000.00, 35000.00, 30000.00, 'UTR837465192', '9876543212', 'Submitted'),
('22FE1A4201', 'Ananya Reddy',    'CSM (AI)','4-1', 'Day Scholar', 'Tuition Fee', 70000.00, 0.00,     70000.00, NULL,           '9876543213', 'Pending'),
('22FE1A4202', 'Karthik Rao',     'CSM (AI)','4-1', 'Hosteler',    'Exam Fee',    4500.00,  4500.00,  0.00,     'UTR554433221', '9876543214', 'Verified');
