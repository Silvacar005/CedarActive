CREATE DATABASE IF NOT EXISTS cedaractive
CHARACTER SET utf8mb4;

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

    FOREIGN KEY (location_id)
        REFERENCES locations(location_id),

    CHECK (max_players > 0),
    CHECK (participant_count BETWEEN 0 AND max_players)
);

CREATE TABLE IF NOT EXISTS event_participants (
    participation_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    player_key VARCHAR(64) NOT NULL,
    player_name VARCHAR(100) NOT NULL DEFAULT 'Guest',
    joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY unique_event_player (event_id, player_key),

    INDEX idx_event_participant (event_id),

    CONSTRAINT fk_event_participant
        FOREIGN KEY (event_id)
        REFERENCES sports_events(event_id)
        ON DELETE CASCADE
);
