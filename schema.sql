-- Agricultural Platform Database Schema
-- Run this script to create the database and tables

CREATE DATABASE IF NOT EXISTS agri_db;
USE agri_db;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uid VARCHAR(64) UNIQUE NOT NULL,
    name VARCHAR(200) NOT NULL,
    email VARCHAR(200) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('farmer', 'market') NOT NULL,
    market_id INT DEFAULT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    lat DOUBLE DEFAULT NULL,
    lng DOUBLE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_uid (uid),
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Markets table
CREATE TABLE IF NOT EXISTS markets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    market_uid VARCHAR(64) UNIQUE NOT NULL,
    name VARCHAR(200) NOT NULL,
    owner_uid VARCHAR(64) NOT NULL,
    contact VARCHAR(200) DEFAULT NULL,
    lat DOUBLE DEFAULT NULL,
    lng DOUBLE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_market_uid (market_uid),
    INDEX idx_owner_uid (owner_uid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Crops table
CREATE TABLE IF NOT EXISTS crops (
    id INT AUTO_INCREMENT PRIMARY KEY,
    market_id INT NOT NULL,
    crop_name VARCHAR(100) NOT NULL,
    price INT NOT NULL,
    vehicle VARCHAR(100) DEFAULT NULL,
    quantity INT DEFAULT 0,
    updated_at BIGINT NOT NULL,
    FOREIGN KEY (market_id) REFERENCES markets(id) ON DELETE CASCADE,
    INDEX idx_market_id (market_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_uid VARCHAR(64) UNIQUE NOT NULL,
    farmer_uid VARCHAR(64) NOT NULL,
    farmer_name VARCHAR(200) NOT NULL,
    buyer_market_id INT NOT NULL,
    crop VARCHAR(100) NOT NULL,
    quantity INT NOT NULL,
    requested_price INT NOT NULL,
    status ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending',
    farmer_lat DOUBLE DEFAULT NULL,
    farmer_lng DOUBLE DEFAULT NULL,
    timestamp BIGINT NOT NULL,
    FOREIGN KEY (buyer_market_id) REFERENCES markets(id) ON DELETE CASCADE,
    INDEX idx_order_uid (order_uid),
    INDEX idx_farmer_uid (farmer_uid),
    INDEX idx_buyer_market_id (buyer_market_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Locations table (for live GPS tracking)
CREATE TABLE IF NOT EXISTS locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_uid VARCHAR(64) UNIQUE NOT NULL,
    lat DOUBLE NOT NULL,
    lng DOUBLE NOT NULL,
    updated_at BIGINT NOT NULL,
    INDEX idx_order_uid (order_uid),
    INDEX idx_updated_at (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

