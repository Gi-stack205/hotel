<?php
function operations_schema($conn){
$conn->query("CREATE TABLE IF NOT EXISTS stay_operations (booking_id INT UNSIGNED PRIMARY KEY, stage ENUM('Checked in','Checked out') NOT NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE CASCADE)");
$conn->query("CREATE TABLE IF NOT EXISTS housekeeping (room_id INT UNSIGNED PRIMARY KEY, state ENUM('Clean','Dirty','Maintenance') NOT NULL DEFAULT 'Clean', FOREIGN KEY(room_id) REFERENCES rooms(id) ON DELETE CASCADE)");
$conn->query("CREATE TABLE IF NOT EXISTS service_requests (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, booking_id INT UNSIGNED NOT NULL, message VARCHAR(500) NOT NULL, state ENUM('Open','Done') DEFAULT 'Open', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE CASCADE)");
$conn->query("CREATE TABLE IF NOT EXISTS stay_events (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, booking_id INT UNSIGNED NOT NULL, message VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE CASCADE)");
}
