CREATE DATABASE IF NOT EXISTS modinose_red CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE modinose_red;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE user_profiles (
  user_id INT UNSIGNED PRIMARY KEY,
  display_name VARCHAR(60) NULL,
  bio VARCHAR(500) NULL,
  location VARCHAR(100) NULL,
  avatar_path VARCHAR(255) NULL,
  cover_path VARCHAR(255) NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE vehicles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  nickname VARCHAR(60) NULL,
  make VARCHAR(60) NOT NULL,
  model VARCHAR(60) NOT NULL,
  generation VARCHAR(60) NULL,
  year SMALLINT UNSIGNED NULL,
  body_type VARCHAR(40) NULL,
  color VARCHAR(40) NULL,
  engine VARCHAR(80) NULL COMMENT 'user-entered, never inferred from photos',
  identified_by ENUM('manual','ai') NOT NULL DEFAULT 'manual',
  ai_confidence DECIMAL(5,2) NULL,
  notes TEXT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (user_id, is_primary)
) ENGINE=InnoDB;

CREATE TABLE vehicle_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vehicle_id INT UNSIGNED NOT NULL,
  path VARCHAR(255) NOT NULL,
  view_angle ENUM('front','rear','side','interior','other') NOT NULL DEFAULT 'side',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE vehicle_specifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vehicle_id INT UNSIGNED NOT NULL,
  spec_key VARCHAR(60) NOT NULL,
  spec_value VARCHAR(190) NOT NULL,
  source ENUM('user','ai_suggested','verified') NOT NULL DEFAULT 'user',
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE maintenance_records (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vehicle_id INT UNSIGNED NOT NULL,
  item VARCHAR(80) NOT NULL,
  performed_on DATE NOT NULL,
  odometer_km INT UNSIGNED NULL,
  cost DECIMAL(10,2) NULL,
  notes VARCHAR(255) NULL,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  message VARCHAR(255) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
-- Later phases add: customization_projects/layers/history, diagnostic_reports/codes,
-- community_posts/post_images/comments/likes, user_followers, saved_projects, marketplace_products.
