<?php
// Self-healing schema upgrade. Runs on every request but only does real work
// when something is missing, so the site works even if sql/upgrade_existing.sql
// was never imported. Safe for both MySQL and MariaDB. Never drops data.
function lorence_schema_upgrade(mysqli $conn): void {
    try {
        $dbRow = $conn->query("SELECT DATABASE() d")->fetch_assoc();
        $db = $dbRow['d'] ?? '';
        if ($db === '') return;

        $tables = [];
        $r = $conn->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='" . $conn->real_escape_string($db) . "'");
        while ($row = $r->fetch_assoc()) $tables[strtolower($row['TABLE_NAME'])] = true;

        $cols = [];
        $r = $conn->query("SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='" . $conn->real_escape_string($db) . "' AND TABLE_NAME IN ('rooms','bookings')");
        while ($row = $r->fetch_assoc()) $cols[strtolower($row['TABLE_NAME']) . '.' . strtolower($row['COLUMN_NAME'])] = true;

        if (!isset($cols['rooms.capacity'])) {
            $conn->query("ALTER TABLE rooms ADD COLUMN capacity TINYINT UNSIGNED NOT NULL DEFAULT 4");
            $conn->query("UPDATE rooms SET capacity=CASE WHEN category='Standard' THEN 2 WHEN category='Deluxe' THEN 3 WHEN category='Suite' THEN 4 WHEN category='Presidential' THEN 6 ELSE 4 END");
        }
        if (!isset($cols['bookings.user_id']))         $conn->query("ALTER TABLE bookings ADD COLUMN user_id INT UNSIGNED NULL");
        if (!isset($cols['bookings.promo_code']))      $conn->query("ALTER TABLE bookings ADD COLUMN promo_code VARCHAR(50) NULL");
        if (!isset($cols['bookings.discount_amount'])) $conn->query("ALTER TABLE bookings ADD COLUMN discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00");

        // Payment columns (the manual GCash / bank flow and online payment need these)
        if (!isset($cols['bookings.payment_method']))     $conn->query("ALTER TABLE bookings ADD COLUMN payment_method VARCHAR(40) NULL");
        if (!isset($cols['bookings.payment_reference']))  $conn->query("ALTER TABLE bookings ADD COLUMN payment_reference VARCHAR(100) NULL");
        if (!isset($cols['bookings.payment_status']))     $conn->query("ALTER TABLE bookings ADD COLUMN payment_status ENUM('Unpaid','BOOKED','Paid') NOT NULL DEFAULT 'Unpaid'");
        if (!isset($cols['bookings.payment_session_id'])) $conn->query("ALTER TABLE bookings ADD COLUMN payment_session_id VARCHAR(100) NULL");
        if (!isset($cols['bookings.paid_at']))            $conn->query("ALTER TABLE bookings ADD COLUMN paid_at DATETIME NULL");
        if (!isset($cols['bookings.payment_note']))       $conn->query("ALTER TABLE bookings ADD COLUMN payment_note VARCHAR(255) NULL");
        if (!isset($cols['bookings.hold_until']))         $conn->query("ALTER TABLE bookings ADD COLUMN hold_until DATETIME NULL");
        // payment_method used to be an ENUM in older versions; make it free text so 'Bank Transfer', 'Maya', etc. all fit
        $t = $conn->query("SELECT COLUMN_NAME, COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='" . $conn->real_escape_string($db) . "' AND TABLE_NAME='bookings' AND COLUMN_NAME IN ('payment_method','payment_status','status')");
        while ($row = $t->fetch_assoc()) {
            $ty = strtolower($row['COLUMN_TYPE']);
            if ($row['COLUMN_NAME'] === 'payment_method' && strpos($ty, 'enum') === 0) $conn->query("ALTER TABLE bookings MODIFY payment_method VARCHAR(40) NULL");
            if ($row['COLUMN_NAME'] === 'payment_status' && (strpos($ty, 'booked') === false || strpos($ty,'pending verification') !== false)) { $conn->query("ALTER TABLE bookings MODIFY payment_status ENUM('Unpaid','Pending Verification','BOOKED','Paid') NOT NULL DEFAULT 'Unpaid'"); $conn->query("UPDATE bookings SET payment_status='BOOKED' WHERE payment_status='Pending Verification'"); $conn->query("ALTER TABLE bookings MODIFY payment_status ENUM('Unpaid','BOOKED','Paid') NOT NULL DEFAULT 'Unpaid'"); }
            if ($row['COLUMN_NAME'] === 'status' && strpos($ty, 'confirmed') === false) $conn->query("ALTER TABLE bookings MODIFY status ENUM('Pending','Confirmed','Cancelled') NOT NULL DEFAULT 'Pending'");
        }

        if (empty($tables['users'])) {
            $conn->query("CREATE TABLE users (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(150) NOT NULL,
                email VARCHAR(150) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                phone VARCHAR(30) NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if (empty($tables['promotions'])) {
            $conn->query("CREATE TABLE promotions (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                code VARCHAR(50) NOT NULL UNIQUE,
                description VARCHAR(255) NOT NULL,
                discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
                start_date DATE NOT NULL,
                end_date DATE NOT NULL,
                active TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $conn->query("INSERT IGNORE INTO promotions(code,description,discount_percent,start_date,end_date,active) VALUES
                ('WELCOME10','Welcome offer for new reservations',10,CURDATE(),DATE_ADD(CURDATE(),INTERVAL 1 YEAR),1),
                ('LUXURY15','Seasonal luxury stay discount',15,CURDATE(),DATE_ADD(CURDATE(),INTERVAL 6 MONTH),1)");
        }
        if (empty($tables['reviews'])) {
            $conn->query("CREATE TABLE reviews (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                booking_id INT UNSIGNED NOT NULL, room_id INT UNSIGNED NOT NULL,
                guest_name VARCHAR(150) NOT NULL, rating TINYINT UNSIGNED NOT NULL,
                comment TEXT NOT NULL, status ENUM('Pending','Published','Hidden') NOT NULL DEFAULT 'Pending',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_reviews_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    } catch (Throwable $e) {
        error_log('LORENCE schema upgrade failed: ' . $e->getMessage());
    }
}
