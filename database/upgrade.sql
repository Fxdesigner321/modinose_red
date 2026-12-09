-- Run AFTER schema.sql (phpMyAdmin > Import). Safe to run more than once.
USE modinose_red;

CREATE TABLE IF NOT EXISTS user_preferences (
  user_id INT UNSIGNED PRIMARY KEY,
  favorite_brands VARCHAR(200) NULL,
  profile_public TINYINT(1) NOT NULL DEFAULT 1,
  garage_public TINYINT(1) NOT NULL DEFAULT 1,
  notify_likes TINYINT(1) NOT NULL DEFAULT 1,
  notify_comments TINYINT(1) NOT NULL DEFAULT 1,
  notify_follows TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customization_projects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  vehicle_id INT UNSIGNED NOT NULL,
  name VARCHAR(80) NOT NULL,
  state_json MEDIUMTEXT NOT NULL,
  thumb_path VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS scan_reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  kind ENUM('identify','inspect') NOT NULL,
  image_paths TEXT NOT NULL,
  result_json MEDIUMTEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS diagnostic_codes (
  code VARCHAR(8) PRIMARY KEY,
  description VARCHAR(190) NOT NULL,
  severity ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
  advice VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS diagnostic_reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  vehicle_id INT UNSIGNED NULL,
  source ENUM('obd2','demo') NOT NULL,
  adapter VARCHAR(100) NULL,
  dtcs TEXT NOT NULL,
  live_json TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tuning_configs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  vehicle_id INT UNSIGNED NULL,
  name VARCHAR(80) NOT NULL,
  params_json TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS community_posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  category VARCHAR(40) NOT NULL,
  vehicle_info VARCHAR(120) NULL,
  body TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (category), INDEX (created_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS post_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id INT UNSIGNED NOT NULL,
  path VARCHAR(255) NOT NULL,
  FOREIGN KEY (post_id) REFERENCES community_posts(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS post_comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body VARCHAR(1000) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (post_id) REFERENCES community_posts(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS post_likes (
  post_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (post_id, user_id),
  FOREIGN KEY (post_id) REFERENCES community_posts(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS post_saves (
  post_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (post_id, user_id),
  FOREIGN KEY (post_id) REFERENCES community_posts(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS user_followers (
  follower_id INT UNSIGNED NOT NULL, followed_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (follower_id, followed_id),
  FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (followed_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO diagnostic_codes (code, description, severity, advice) VALUES
('P0016','Crankshaft/camshaft position correlation (Bank 1 Sensor A)','high','Check timing chain/belt stretch, oil level, cam/crank sensors.'),
('P0087','Fuel rail/system pressure too low','high','Check fuel filter, pump and pressure regulator. Avoid hard driving.'),
('P0101','Mass Air Flow (MAF) circuit range/performance','medium','Inspect air filter and intake leaks; clean or replace the MAF sensor.'),
('P0102','MAF circuit low input','medium','Check MAF wiring/connector and sensor.'),
('P0113','Intake air temperature sensor circuit high','low','Check IAT sensor and connector.'),
('P0117','Engine coolant temperature sensor circuit low','medium','Check ECT sensor, wiring and coolant level.'),
('P0128','Coolant thermostat below regulating temperature','medium','Usually a stuck-open thermostat. Replace thermostat and check coolant.'),
('P0130','O2 sensor circuit (Bank 1 Sensor 1)','medium','Inspect O2 sensor and wiring; check for exhaust leaks.'),
('P0171','System too lean (Bank 1)','medium','Check vacuum/intake leaks, MAF sensor, fuel pressure.'),
('P0172','System too rich (Bank 1)','medium','Check injectors, fuel pressure regulator, MAF and air filter.'),
('P0174','System too lean (Bank 2)','medium','Check vacuum/intake leaks, MAF sensor, fuel pressure.'),
('P0300','Random/multiple cylinder misfire detected','high','Check spark plugs, coils, fuel delivery. Flashing check-engine light: stop driving.'),
('P0301','Cylinder 1 misfire detected','high','Swap coil/plug with another cylinder to isolate; check injector and compression.'),
('P0302','Cylinder 2 misfire detected','high','Swap coil/plug with another cylinder to isolate; check injector and compression.'),
('P0303','Cylinder 3 misfire detected','high','Swap coil/plug with another cylinder to isolate; check injector and compression.'),
('P0304','Cylinder 4 misfire detected','high','Swap coil/plug with another cylinder to isolate; check injector and compression.'),
('P0325','Knock sensor 1 circuit (Bank 1)','medium','Check knock sensor and wiring; avoid high load until resolved.'),
('P0335','Crankshaft position sensor A circuit','high','Check CKP sensor and wiring; may cause stalling or no-start.'),
('P0340','Camshaft position sensor circuit (Bank 1)','high','Check CMP sensor, wiring and timing.'),
('P0420','Catalyst efficiency below threshold (Bank 1)','medium','Check O2 sensors and exhaust leaks before replacing the catalytic converter.'),
('P0441','EVAP incorrect purge flow','low','Check purge valve and hoses.'),
('P0442','EVAP small leak detected','low','Check fuel cap seal first, then EVAP hoses.'),
('P0455','EVAP large leak detected','low','Check that the fuel cap is tight; inspect EVAP hoses.'),
('P0500','Vehicle speed sensor malfunction','medium','Check VSS sensor and wiring.'),
('P0505','Idle control system malfunction','medium','Clean throttle body/idle valve; check vacuum leaks.'),
('P0562','System voltage low','medium','Test battery and alternator output.'),
('P0605','Internal control module ROM error','high','ECU fault - professional diagnosis needed.'),
('P0700','Transmission control system malfunction','high','Read transmission-specific codes with a capable scanner.'),
('P2096','Post-catalyst fuel trim too lean (Bank 1)','medium','Check exhaust leaks and downstream O2 sensor.'),
('C0035','Left front wheel speed sensor circuit','medium','Check ABS sensor, wiring and tone ring.'),
('B0001','Driver frontal stage 1 deployment control','high','SRS fault - have an airbag specialist inspect.'),
('U0100','Lost communication with ECM/PCM','high','Check battery, grounds and CAN bus wiring.');
