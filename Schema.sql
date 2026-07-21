CREATE DATABASE emergency_reporting;
USE emergency_reporting;

CREATE TABLE emergencies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id VARCHAR(20) UNIQUE NOT NULL,
    type ENUM('theft', 'accident', 'fire', 'medical', 'violence', 'other') NOT NULL,
    description TEXT NOT NULL,
    street VARCHAR(255) NOT NULL,
    landmark VARCHAR(255),
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    reporter_name VARCHAR(100),
    contact_info VARCHAR(100),
    status ENUM('pending', 'processing', 'resolved') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE emergency_responders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    department ENUM('police', 'fire', 'medical', 'security') NOT NULL,
    contact_number VARCHAR(20) NOT NULL,
    is_available BOOLEAN DEFAULT TRUE
);

INSERT INTO admins (username, password_hash, full_name) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator');

INSERT INTO emergency_responders (name, department, contact_number) VALUES
('Police Unit A', 'police', '08011111111'),
('Fire Station 1', 'fire', '08022222222'),
('Medical Team Alpha', 'medical', '08033333333'),
('Local Security Patrol', 'security', '08044444444');