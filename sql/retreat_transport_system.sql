CREATE DATABASE IF NOT EXISTS `retreat_transport_system` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `retreat_transport_system`;

CREATE TABLE IF NOT EXISTS users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT DEFAULT NULL,
  username VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('client','admin','staff') NOT NULL DEFAULT 'client',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS clients (
  client_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100),
  phone VARCHAR(20),
  email VARCHAR(100),
  county VARCHAR(50),
  town VARCHAR(50)
);

CREATE TABLE IF NOT EXISTS drivers (
  driver_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100),
  phone VARCHAR(20)
);

CREATE TABLE IF NOT EXISTS vehicle_categories (
  category_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100),
  min_capacity INT,
  max_capacity INT
);

CREATE TABLE IF NOT EXISTS vehicles (
  vehicle_id INT AUTO_INCREMENT PRIMARY KEY,
  plate_number VARCHAR(20),
  car_type VARCHAR(50),
  capacity INT,
  category_id INT DEFAULT NULL,
  status ENUM('available','reserved','maintenance') DEFAULT 'available',
  driver_id INT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS services (
  service_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100),
  description TEXT,
  requires_facility TINYINT(1) DEFAULT 0
);

CREATE TABLE IF NOT EXISTS facilities (
  facility_id INT AUTO_INCREMENT PRIMARY KEY,
  facility_name VARCHAR(100),
  capacity INT,
  price DECIMAL(10,2) DEFAULT 0,
  status ENUM('available','booked','reserved') DEFAULT 'available',
  description TEXT
);

CREATE TABLE IF NOT EXISTS pickup_locations (
  location_id INT AUTO_INCREMENT PRIMARY KEY,
  county_name VARCHAR(50),
  town_name VARCHAR(50)
);

CREATE TABLE IF NOT EXISTS bookings (
  booking_id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT,
  vehicle_id INT DEFAULT NULL,
  driver_id INT DEFAULT NULL,
  service_id INT DEFAULT NULL,
  facility_id INT DEFAULT NULL,
  num_people INT DEFAULT NULL,
  cost DECIMAL(10,2) DEFAULT NULL,
  start_date DATE,
  end_date DATE,
  pickup_county VARCHAR(50),
  pickup_town VARCHAR(50),
  pickup_time TIME DEFAULT NULL,
  return_required TINYINT(1) DEFAULT 0,
  return_date DATE DEFAULT NULL,
  status ENUM('pending','pending_transport_approval','transport_approved','booked','completed','cancelled') DEFAULT 'pending',
  paid TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS facility_bookings (
  fb_id INT AUTO_INCREMENT PRIMARY KEY,
  facility_id INT,
  client_id INT,
  start_date DATE,
  end_date DATE,
  status ENUM('booked','available','reserved') DEFAULT 'booked',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS allocations (
  alloc_id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT,
  vehicle_id INT,
  driver_id INT,
  admin_id INT,
  note TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS payments (
  payment_id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT,
  amount DECIMAL(10,2),
  method VARCHAR(50),
  status ENUM('pending','paid','failed') DEFAULT 'pending',
  reference VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS reviews (
  review_id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT,
  booking_id INT,
  rating INT,
  feedback TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT IGNORE INTO vehicle_categories (name,min_capacity,max_capacity) VALUES
('Small Car',1,4),('Van',5,14),('Mini Bus',15,30),('Bus',31,70);

INSERT IGNORE INTO users (username,password,role) VALUES
('admin', '$2y$10$3H.g9sH0B1V3.tZ4.L9m.O9G.mPzQ8j7aK9g8fX7bK6cK5j4L3n2O','admin'); -- password is admin123
