CREATE DATABASE IF NOT EXISTS cedaractive CHARACTER SET utf8mb4;
USE cedaractive;
CREATE TABLE IF NOT EXISTS locations (
 location_id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 address VARCHAR(255),
 latitude DECIMAL(10,7) NOT NULL,
 longitude DECIMAL(10,7) NOT NULL
);
CREATE TABLE IF NOT EXISTS sports_events (
 event_id INT AUTO_INCREMENT PRIMARY KEY,
 sport VARCHAR(50) NOT NULL,
 location_id INT NOT NULL,
 event_date DATE NOT NULL,
 event_time TIME NOT NULL,
 max_players INT NOT NULL,
 participant_count INT NOT NULL DEFAULT 0,
 FOREIGN KEY (location_id) REFERENCES locations(location_id),
 CHECK (max_players > 0),
 CHECK (participant_count BETWEEN 0 AND max_players)
);
