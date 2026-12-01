DROP DATABASE IF EXISTS lorence_hotel;

CREATE DATABASE lorence_hotel
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE lorence_hotel;

-- ---------------------------------------------------------------
-- rooms
-- ---------------------------------------------------------------
CREATE TABLE rooms (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(120)   NOT NULL,
  category    VARCHAR(60)    NOT NULL,
  description TEXT           NOT NULL,
  price       DECIMAL(10,2)  NOT NULL,
  image       VARCHAR(500)   NOT NULL,
  capacity    TINYINT UNSIGNED NOT NULL DEFAULT 4,
  created_at  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- customer accounts
-- ---------------------------------------------------------------
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(30) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- bookings (payment columns included from the start)
-- ---------------------------------------------------------------
CREATE TABLE bookings (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_id     INT UNSIGNED   NOT NULL,
  user_id     INT UNSIGNED   NULL,
  guest_name  VARCHAR(150)   NOT NULL,
  email       VARCHAR(150)   NOT NULL,
  phone       VARCHAR(30)    NOT NULL,
  check_in    DATE           NOT NULL,
  check_out   DATE           NOT NULL,
  guests      TINYINT UNSIGNED NOT NULL DEFAULT 1,
  status      ENUM('Pending','Confirmed','Cancelled') NOT NULL DEFAULT 'Pending',
  payment_method    VARCHAR(40) NULL,
  payment_reference VARCHAR(100) NULL,
  payment_status    ENUM('Unpaid','BOOKED','Paid') NOT NULL DEFAULT 'Unpaid',
  payment_session_id VARCHAR(100) NULL,
  promo_code        VARCHAR(50) NULL,
  discount_amount   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  paid_at           DATETIME NULL,
  created_at  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_bookings_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE SET NULL
    ON UPDATE CASCADE,
  CONSTRAINT fk_bookings_room
    FOREIGN KEY (room_id) REFERENCES rooms(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  INDEX idx_bookings_room_id (room_id),
  INDEX idx_bookings_status (status)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- room capacity
-- ---------------------------------------------------------------
UPDATE rooms
SET capacity = CASE
  WHEN category = 'Standard' THEN 2
  WHEN category = 'Deluxe' THEN 3
  WHEN category = 'Suite' THEN 4
  WHEN category = 'Presidential' THEN 6
  ELSE 4
END;

-- ---------------------------------------------------------------
-- promotions
-- ---------------------------------------------------------------
CREATE TABLE promotions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  description VARCHAR(255) NOT NULL,
  discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO promotions (code, description, discount_percent, start_date, end_date, active) VALUES
('WELCOME10','Welcome offer for new reservations',10.00,CURDATE(),DATE_ADD(CURDATE(),INTERVAL 1 YEAR),1),
('LUXURY15','Seasonal luxury stay discount',15.00,CURDATE(),DATE_ADD(CURDATE(),INTERVAL 6 MONTH),1);

-- ---------------------------------------------------------------
-- reviews
-- ---------------------------------------------------------------
CREATE TABLE reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  room_id INT UNSIGNED NOT NULL,
  guest_name VARCHAR(150) NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment TEXT NOT NULL,
  status ENUM('Pending','Published','Hidden') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reviews_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
  INDEX idx_reviews_status (status)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- admins (for admin/login.php)
-- ---------------------------------------------------------------
CREATE TABLE admins (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(60)   NOT NULL UNIQUE,
  password_hash VARCHAR(255)  NOT NULL,
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Default login: username "admin", password "ChangeMe123!"
-- CHANGE THIS after your first login.
INSERT INTO admins (username, password_hash) VALUES
('admin', '$2b$12$/LLV2FdyLjMFL6RPCvYUceSbxa56mSbviHCOVbqn2nbQN1EO/bGga');

-- ---------------------------------------------------------------
-- rooms — 11 rooms, every image and description unique
-- ---------------------------------------------------------------
INSERT INTO rooms (name, category, description, price, image) VALUES
('Ocean Suite', 'Suite', 'A quiet corner suite framed by open water views — the kind of scene that turns a morning coffee on the balcony into the best part of the stay.', 15800.00, 'https://images.unsplash.com/photo-1681698634250-67784d3500ba?auto=format&fit=crop&w=1200&q=80'),
('Grand Deluxe Room', 'Deluxe', 'A well-proportioned room with a comfortable bed, a dedicated work desk, and a flat-screen TV — built for guests who want space to settle in.', 8200.00, 'https://images.unsplash.com/photo-1725962441765-6aaa75327f3b?auto=format&fit=crop&w=1200&q=80'),
('Classic Room', 'Standard', 'Clean lines, soft grey tones, and a well-made bed — a simple, comfortable room with nothing to distract from a good night''s rest.', 5200.00, 'https://images.unsplash.com/photo-1631049421450-348ccd7f8949?auto=format&fit=crop&w=1200&q=80'),
('Garden View Room', 'Standard', 'A calm, comfortably furnished room — a straightforward option for guests who want a good bed and a quiet place to unwind.', 4500.00, 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?auto=format&fit=crop&w=1200&q=80'),
('Classic Twin Room', 'Standard', 'Two neatly made beds side by side, ideal for friends, colleagues, or family members sharing a room.', 4800.00, 'https://images.unsplash.com/photo-1657639754502-3c138cb24b4c?auto=format&fit=crop&w=1200&q=80'),
('Deluxe City Room', 'Deluxe', 'A well-appointed room with a comfortable sitting area, suited to guests who want a bit more space than a standard room.', 6200.00, 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?auto=format&fit=crop&w=1200&q=80'),
('Deluxe Balcony Room', 'Deluxe', 'A comfortably furnished room with room to relax, offering a bit more space than the standard category.', 6800.00, 'https://images.unsplash.com/photo-1590073242678-70ee3fc28e8e?auto=format&fit=crop&w=1200&q=80'),
('Executive Suite', 'Suite', 'A separate living area with a sofa, armchair, and coffee table alongside the bedroom — room to work, relax, or host, without leaving the suite.', 9800.00, 'https://images.unsplash.com/photo-1632385396727-4e377de9836e?auto=format&fit=crop&w=1200&q=80'),
('Family Suite', 'Suite', 'A larger, multi-area suite suited to groups who want extra room to spread out during their stay.', 11500.00, 'https://images.unsplash.com/photo-1560185127-6ed189bf02f4?auto=format&fit=crop&w=1200&q=80'),
('Honeymoon Suite', 'Suite', 'A bright, spa-like bathroom with a soaking tub and fresh linens — the kind of quiet retreat that makes an evening in feel like an occasion.', 12500.00, 'https://images.unsplash.com/photo-1527986654082-0b5b3fef2632?auto=format&fit=crop&w=1200&q=80'),
('Presidential Suite', 'Presidential', 'LORENCE''s top-tier accommodation — the most spacious and fully furnished suite in the hotel, reserved for guests seeking the highest level of comfort.', 22000.00, 'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?auto=format&fit=crop&w=1200&q=80');
