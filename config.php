<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "workflow_system";

// Connect to MySQL
$conn = new mysqli($host, $user, $pass);
if($conn->connect_error){
    die("DB Connection failed: " . $conn->connect_error);
}

// Create DB if not exists
$conn->query("CREATE DATABASE IF NOT EXISTS $db");
$conn->select_db($db);

// Create tables automatically if not exists
$conn->query("
CREATE TABLE IF NOT EXISTS workflows (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    input_schema JSON NOT NULL,
    version INT DEFAULT 1,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

$conn->query("
CREATE TABLE IF NOT EXISTS steps (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    workflow_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    step_type ENUM('Task','Approval','Notification') DEFAULT 'Task',
    step_order INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (workflow_id) REFERENCES workflows(id) ON DELETE CASCADE
)");

$conn->query("
CREATE TABLE IF NOT EXISTS rules (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    step_id INT NOT NULL,
    `condition` TEXT,
    next_step_id INT DEFAULT NULL,
    priority INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (step_id) REFERENCES steps(id) ON DELETE CASCADE,
    FOREIGN KEY (next_step_id) REFERENCES steps(id) ON DELETE SET NULL
)");

$conn->query("
CREATE TABLE IF NOT EXISTS executions (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    workflow_id INT NOT NULL,
    workflow_version INT,
    status ENUM('pending','in_progress','completed','failed','canceled') DEFAULT 'pending',
    data JSON,
    logs JSON,
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ended_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (workflow_id) REFERENCES workflows(id) ON DELETE CASCADE
)");