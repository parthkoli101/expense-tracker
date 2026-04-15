-- ============================================================
-- Expense Tracker Database Schema
-- Database: expense_tracker
-- Tables: users, expenses
-- ============================================================

CREATE DATABASE IF NOT EXISTS expense_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE expense_tracker;

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    full_name   VARCHAR(100)     NOT NULL,
    email       VARCHAR(150)     NOT NULL,
    password    VARCHAR(255)     NOT NULL,
    created_at  TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: expenses
-- ============================================================
CREATE TABLE IF NOT EXISTS expenses (
    id              INT UNSIGNED        NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED        NOT NULL,
    title           VARCHAR(200)        NOT NULL,
    amount          DECIMAL(12, 2)      NOT NULL,
    category        VARCHAR(80)         NOT NULL,
    payment_method  VARCHAR(80)         NOT NULL,
    expense_date    DATE                NOT NULL,
    note            TEXT                DEFAULT NULL,
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_user_id        (user_id),
    KEY idx_expense_date   (expense_date),
    KEY idx_category       (category),
    CONSTRAINT fk_expenses_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Sample Test Data  (password = "Test@1234" for both users)
-- ============================================================
INSERT INTO users (full_name, email, password) VALUES
('Alice Johnson',  'alice@example.com', '$2y$12$KIXOjqT5C3V2GrJbF1bFQOaSqFHXa.YRw1PVxvDH.y7AV4ABGCB4S'),
('Bob Smith',      'bob@example.com',   '$2y$12$KIXOjqT5C3V2GrJbF1bFQOaSqFHXa.YRw1PVxvDH.y7AV4ABGCB4S');

INSERT INTO expenses (user_id, title, amount, category, payment_method, expense_date, note) VALUES
(1, 'Monthly Rent',        15000.00, 'Housing',       'Bank Transfer', '2026-04-01', 'April rent'),
(1, 'Grocery Shopping',      2340.50, 'Food',          'UPI',           '2026-04-03', 'Weekly groceries'),
(1, 'Netflix Subscription',   649.00, 'Entertainment', 'Credit Card',   '2026-04-05', NULL),
(1, 'Electricity Bill',      1200.00, 'Utilities',     'UPI',           '2026-04-06', 'Quarterly bill'),
(1, 'Gym Membership',         999.00, 'Health',        'Debit Card',    '2026-04-07', NULL),
(1, 'Restaurant Dinner',      890.00, 'Food',          'Cash',          '2026-04-08', 'Team outing'),
(1, 'Fuel',                   780.00, 'Transport',     'Cash',          '2026-04-09', 'Monthly fuel top-up'),
(1, 'Online Course',         1999.00, 'Education',     'Credit Card',   '2026-04-09', 'Udemy Python course'),
(2, 'House Rent',           12000.00, 'Housing',       'Bank Transfer', '2026-04-01', NULL),
(2, 'Supermarket',           3100.00, 'Food',          'Debit Card',    '2026-04-04', NULL);
