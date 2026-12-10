-- ============================================================
--  E-Challan Management System — Database Setup SQL (FIXED v2)
--  Run this entire file in phpMyAdmin → SQL tab
--  Database: echallan_db
--
--  FIXES vs the old file:
--  1. NEW users table — 1 admin + many users, passwords hashed.
--     Admin: username 'admin' / password 'admin123'
--     (hash below is password_hash('admin123'); change the password
--      after first login by re-registering / updating the hash.)
--  2. vehicles.vehicle_number is now UNIQUE — the old table allowed
--     the same number twice with different categories.
--  3. Sample data FIXED: 'Waived' removed (form only has
--     Paid / Pending / Warning) and 'Speed Radar' / 'CCTV Camera'
--     replaced with the enforcement methods the form actually offers
--     (Traffic Warden / Mobile Patrol / Checkpoint).
-- ============================================================

-- 1. CREATE & SELECT DATABASE
CREATE DATABASE IF NOT EXISTS echallan_db;
USE echallan_db;

-- ============================================================
-- TABLE 1: cities
-- ============================================================
CREATE TABLE IF NOT EXISTS cities (
    city_id    INT AUTO_INCREMENT PRIMARY KEY,
    city_name  VARCHAR(50)  NOT NULL,
    province   VARCHAR(50)  NOT NULL
);

INSERT INTO cities (city_name, province) VALUES
('Lahore',     'Punjab'),
('Karachi',    'Sindh'),
('Islamabad',  'Federal Capital'),
('Peshawar',   'KPK'),
('Quetta',     'Balochistan'),
('Faisalabad', 'Punjab'),
('Multan',     'Punjab'),
('Rawalpindi', 'Punjab');

-- ============================================================
-- TABLE 2: violations
-- ============================================================
CREATE TABLE IF NOT EXISTS violations (
    violation_id   INT AUTO_INCREMENT PRIMARY KEY,
    violation_name VARCHAR(100)   NOT NULL,
    fine_amount    DECIMAL(10,2)  NOT NULL
);

INSERT INTO violations (violation_name, fine_amount) VALUES
('Over Speeding',            2000.00),
('Signal Jumping',           1500.00),
('Wrong Way Driving',        3000.00),
('No Helmet',                1000.00),
('No Seat Belt',             1000.00),
('Mobile Phone While Driving', 1500.00),
('Overloading',              5000.00),
('Illegal Parking',           500.00),
('Expired Documents',        2500.00),
('Reckless Driving',         4000.00);

-- ============================================================
-- TABLE 3: vehicles  (vehicle_number now UNIQUE)
-- ============================================================
CREATE TABLE IF NOT EXISTS vehicles (
    vehicle_id       INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_category VARCHAR(50)  NOT NULL,
    vehicle_number   VARCHAR(20)  NOT NULL UNIQUE
);

INSERT INTO vehicles (vehicle_category, vehicle_number) VALUES
('2 Wheeler',    'LEB-123'),
('4 Wheeler',    'KHI-456'),
('Heavy Vehicle','ISB-789'),
('2 Wheeler',    'LHR-321'),
('4 Wheeler',    'RWP-654'),
('Heavy Vehicle','FSD-111'),
('2 Wheeler',    'PSH-222'),
('4 Wheeler',    'MLT-333');

-- ============================================================
-- TABLE 4: challans (with Foreign Keys)
-- ============================================================
CREATE TABLE IF NOT EXISTS challans (
    challan_id         INT AUTO_INCREMENT PRIMARY KEY,
    challan_date       DATE          NOT NULL,
    city_id            INT           NOT NULL,
    violation_id       INT           NOT NULL,
    vehicle_id         INT           NOT NULL,
    enforcement_method VARCHAR(50),
    payment_status     VARCHAR(20)   DEFAULT 'Pending',
    amount_collected   DECIMAL(10,2) DEFAULT 0.00,

    FOREIGN KEY (city_id)      REFERENCES cities(city_id),
    FOREIGN KEY (violation_id) REFERENCES violations(violation_id),
    FOREIGN KEY (vehicle_id)   REFERENCES vehicles(vehicle_id)
);

-- Sample challan records — FIXED: no 'Waived', no 'Speed Radar'/'CCTV Camera'
INSERT INTO challans
    (challan_date, city_id, violation_id, vehicle_id, enforcement_method, payment_status, amount_collected)
VALUES
('2025-04-01', 1, 1, 1, 'Traffic Warden', 'Paid',    2000.00),
('2025-04-03', 2, 2, 2, 'Mobile Patrol',  'Pending', 0.00),
('2025-04-05', 3, 3, 3, 'Traffic Warden', 'Paid',    3000.00),
('2025-04-07', 1, 4, 4, 'Mobile Patrol',  'Pending', 0.00),
('2025-04-10', 4, 5, 5, 'Checkpoint',     'Paid',    1000.00),
('2025-04-12', 2, 6, 1, 'Traffic Warden', 'Paid',    1500.00),
('2025-04-14', 3, 7, 6, 'Checkpoint',     'Pending', 0.00),
('2025-04-16', 5, 8, 2, 'Mobile Patrol',  'Paid',    500.00),
('2025-04-18', 6, 9, 3, 'Mobile Patrol',  'Warning', 0.00),
('2025-04-20', 7, 10,4, 'Traffic Warden', 'Paid',    4000.00),
('2025-04-22', 8, 1, 5, 'Traffic Warden', 'Pending', 0.00),
('2025-04-24', 1, 2, 6, 'Mobile Patrol',  'Paid',    1500.00);

-- ============================================================
-- TABLE 5: users  (1 default admin + many admins + many users)
--   admin: username = login ID, vehicle_number = NULL,
--          batch_no + email are the admin's own credentials
--          (separate from a user's vehicle number).
--   user:  username = NULL, vehicle_number = their vehicle no. (UNIQUE)
--   Login: admin enters their username, user enters their vehicle number.
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    user_id          INT AUTO_INCREMENT PRIMARY KEY,
    full_name        VARCHAR(100) NOT NULL,
    username         VARCHAR(50)  NULL UNIQUE,
    vehicle_number   VARCHAR(20)  NULL UNIQUE,
    vehicle_category VARCHAR(50)  NULL,
    batch_no         VARCHAR(20)  NULL,
    email            VARCHAR(100) NULL,
    password_hash    VARCHAR(255) NOT NULL,
    role             ENUM('admin','user') NOT NULL DEFAULT 'user',
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- The DEFAULT admin account. Password is 'admin123' (bcrypt hash).
-- More admins can be created from the main page (Admin Sign Up) —
-- each with their own name, username, batch no. and email.
-- Change the default password after first login if you want.
INSERT INTO users (full_name, username, vehicle_number, vehicle_category, batch_no, email, password_hash, role) VALUES
('Administrator', 'admin', NULL, NULL, NULL, NULL,
 '$2b$10$Q7TBy2YdhwEr9xDhPLNo1OzyTgCeI1QfmwugrerN5PFyhyjsN5Jfq', 'admin');

-- Example user (for testing): vehicle LEB-123, password 'user123'
-- Hash = password_hash('user123'). Delete this row if you don't want a demo user.
INSERT INTO users (full_name, username, vehicle_number, vehicle_category, password_hash, role) VALUES
('Demo User', NULL, 'LEB-123', '2 Wheeler',
 '$2b$10$vpHEOMGn1pR15H79kGyVy.t9Ds.eP2eTlyZsY81DT1BFd38/5fu5u', 'user');

-- ============================================================
-- VERIFICATION QUERIES (run individually to check)
-- ============================================================

-- Full JOIN query
/*
SELECT
    challans.challan_id,
    challans.challan_date,
    cities.city_name,
    cities.province,
    violations.violation_name,
    violations.fine_amount,
    vehicles.vehicle_category,
    vehicles.vehicle_number,
    challans.enforcement_method,
    challans.payment_status,
    challans.amount_collected
FROM challans
JOIN cities     ON challans.city_id      = cities.city_id
JOIN violations ON challans.violation_id = violations.violation_id
JOIN vehicles   ON challans.vehicle_id   = vehicles.vehicle_id;
*/

-- Vehicle category report (GROUP BY)
/*
SELECT
    vehicles.vehicle_category,
    COUNT(challans.challan_id) AS total_challans
FROM challans
JOIN vehicles ON challans.vehicle_id = vehicles.vehicle_id
GROUP BY vehicles.vehicle_category;
*/

-- A user's challans by vehicle number
/*
SELECT * FROM challans
JOIN vehicles ON challans.vehicle_id = vehicles.vehicle_id
WHERE vehicles.vehicle_number = 'LEB-123';
*/
