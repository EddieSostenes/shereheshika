-- Create database (optional if you prefer creating manually)
-- CREATE DATABASE event_invites;
-- USE event_invites;

-- Users (hosts + admins)
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('host','admin') DEFAULT 'host',
  active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Events
CREATE TABLE IF NOT EXISTS events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  event_date DATE NOT NULL,
  location VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Invitations
CREATE TABLE IF NOT EXISTS invitations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  guest_name VARCHAR(100) NOT NULL,
  guest_phone VARCHAR(32) NOT NULL,
  invite_code VARCHAR(64) NOT NULL UNIQUE,
  status ENUM('pending','accepted','declined','checked-in') DEFAULT 'pending',
  qr_code VARCHAR(255),
  checked_in BOOLEAN DEFAULT FALSE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
);

-- Thank-you message log
CREATE TABLE IF NOT EXISTS thankyou_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  sent_to VARCHAR(100) NOT NULL,
  message TEXT,
  sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
);

-- (Optional) Seed an example host user after you run seed_admin.php
