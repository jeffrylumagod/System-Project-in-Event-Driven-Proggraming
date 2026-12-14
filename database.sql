
CREATE DATABASE IF NOT EXISTS ecocollect CHARACTER SET utf8mb4;
USE ecocollect;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','resident','barangay_official','barangay_staff','driver') NOT NULL DEFAULT 'resident',
  verification_status ENUM('not_required','pending','verified','rejected') NOT NULL DEFAULT 'not_required',
  full_name VARCHAR(100) NULL,
  phone VARCHAR(30) NULL,
  address VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE users
  MODIFY role ENUM('admin','resident','barangay_official','barangay_staff','driver') NOT NULL DEFAULT 'resident';

CREATE TABLE IF NOT EXISTS areas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  lat DECIMAL(10,7) NULL,
  lng DECIMAL(10,7) NULL
);

CREATE TABLE IF NOT EXISTS user_settings (
  user_id INT NOT NULL PRIMARY KEY,
  area_id INT NULL,
  notify TINYINT(1) NOT NULL DEFAULT 1,
  point_id INT NULL,
  FOREIGN KEY (area_id) REFERENCES areas(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS trucks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  plate VARCHAR(20) NOT NULL UNIQUE,
  driver_id INT NULL,
  status ENUM('idle','on_route') NOT NULL DEFAULT 'idle'
);

CREATE TABLE IF NOT EXISTS schedules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  area_id INT NOT NULL,
  truck_id INT NULL,
  day_of_week TINYINT NOT NULL COMMENT '1=Mon ... 7=Sun',
  pickup_time TIME NOT NULL,
  waste_type ENUM('Biodegradable','Non-biodegradable','Recyclable','Hazardous') NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (area_id) REFERENCES areas(id) ON DELETE CASCADE,
  FOREIGN KEY (truck_id) REFERENCES trucks(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS pickups (
  id INT AUTO_INCREMENT PRIMARY KEY,
  schedule_id INT NOT NULL,
  pickup_date DATE NOT NULL,
  status ENUM('ongoing','completed') NOT NULL DEFAULT 'ongoing',
  started_at DATETIME NULL,
  completed_at DATETIME NULL,
  UNIQUE KEY uq_sched_date (schedule_id, pickup_date),
  FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS gps_logs (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  truck_id INT NOT NULL,
  lat DECIMAL(10,7) NOT NULL,
  lng DECIMAL(10,7) NOT NULL,
  speed DECIMAL(6,2) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (truck_id, id),
  FOREIGN KEY (truck_id) REFERENCES trucks(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS email_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  email VARCHAR(150) NOT NULL,
  subject VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  type VARCHAR(20) NOT NULL DEFAULT 'general',
  ref VARCHAR(60) NULL,
  status ENUM('sent','failed') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (type, ref)
);

CREATE TABLE IF NOT EXISTS collection_points (
  id INT AUTO_INCREMENT PRIMARY KEY,
  area_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  note VARCHAR(255) NULL,
  lat DECIMAL(10,7) NOT NULL,
  lng DECIMAL(10,7) NOT NULL,
  stop_order SMALLINT NOT NULL DEFAULT 0,
  updated_by INT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (area_id),
  FOREIGN KEY (area_id) REFERENCES areas(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS user_notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  title VARCHAR(160) NOT NULL,
  body TEXT NOT NULL,
  ref VARCHAR(80) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  read_at DATETIME NULL,
  INDEX (user_id, read_at),
  INDEX (user_id, ref)
);

CREATE TABLE IF NOT EXISTS stop_visits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pickup_id INT NOT NULL,
  point_id INT NOT NULL,
  visited_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pickup_point (pickup_id, point_id),
  FOREIGN KEY (pickup_id) REFERENCES pickups(id) ON DELETE CASCADE,
  FOREIGN KEY (point_id) REFERENCES collection_points(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS activity_logs (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  username VARCHAR(50) NULL,
  role VARCHAR(20) NULL,
  action VARCHAR(40) NOT NULL,
  details TEXT NULL,
  ip VARCHAR(45) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (created_at), INDEX (user_id), INDEX (action), INDEX (role)
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS driver_locations (
  user_id INT NOT NULL PRIMARY KEY,
  lat DECIMAL(10,7) NOT NULL,
  lng DECIMAL(10,7) NOT NULL,
  speed DECIMAL(6,2) NULL,
  accuracy DECIMAL(8,2) NULL,
  updated_at DATETIME NOT NULL,
  INDEX (updated_at)
);

CREATE TABLE IF NOT EXISTS driver_attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  work_date DATE NOT NULL,
  time_in DATETIME NOT NULL,
  time_out DATETIME NULL,
  auto_closed TINYINT(1) NOT NULL DEFAULT 0,
  INDEX (user_id, work_date), INDEX (work_date)
);


CREATE TABLE IF NOT EXISTS driver_track (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  lat DECIMAL(10,7) NOT NULL,
  lng DECIMAL(10,7) NOT NULL,
  speed DECIMAL(6,2) NULL,
  created_at DATETIME NOT NULL,
  INDEX (user_id, created_at), INDEX (created_at)
);
