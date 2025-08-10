<?php
// config.php

// Enable error reporting for debugging (disable in production)
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Load environment variables (recommended for production)
$env_file = __DIR__ . '/.env';
if (file_exists($env_file)) {
    $env = parse_ini_file($env_file);
    $host = $env['DB_HOST'] ?? 'localhost';
    $dbname = $env['DB_NAME'] ?? 'construction_db';
    $username = $env['DB_USER'] ?? 'root';
    $password = $env['DB_PASS'] ?? '';
} else {
    // Fallback hardcoded credentials (for development only)
    $host = 'localhost';
    $dbname = 'construction_db';
    $username = 'root';
    $password = '';
}

// Database connection
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    // Log error to a file in production instead of displaying
    error_log("Connection failed: " . $e->getMessage(), 3, __DIR__ . '/error.log');
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'Database connection failed']));
}

// Create database tables if they don't exist
function createTables($pdo) {
    $queries = [
        // Users table for authentication
        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Materials table for inventory tracking
        "CREATE TABLE IF NOT EXISTS materials (
            id INT AUTO_INCREMENT PRIMARY KEY,
            material_name VARCHAR(100) NOT NULL,
            quantity_delivered DECIMAL(10,2) NOT NULL,
            quantity_used DECIMAL(10,2) NOT NULL DEFAULT 0,
            unit VARCHAR(20) NOT NULL,
            delivery_date DATE NOT NULL,
            depletion_date DATE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Material usage tracking
        "CREATE TABLE IF NOT EXISTS material_usage (
            id INT AUTO_INCREMENT PRIMARY KEY,
            material_id INT NOT NULL,
            usage_date DATE NOT NULL,
            quantity_used DECIMAL(10,2) NOT NULL,
            FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Workers table with attendance
        "CREATE TABLE IF NOT EXISTS workers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            worker_name VARCHAR(100) NOT NULL,
            worker_type ENUM('fundi', 'casual') NOT NULL,
            mon TINYINT(1) DEFAULT 0,
            tue TINYINT(1) DEFAULT 0,
            wed TINYINT(1) DEFAULT 0,
            thu TINYINT(1) DEFAULT 0,
            fri TINYINT(1) DEFAULT 0,
            sat TINYINT(1) DEFAULT 0,
            sun TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Payments table for financial records (updated to match provided schema)
        "CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            worker_id INT DEFAULT NULL,
            worker_name VARCHAR(255) DEFAULT NULL,
            worker_type VARCHAR(50) DEFAULT NULL,
            payment_date DATE NOT NULL,
            payment_description VARCHAR(255) DEFAULT NULL,
            payment_amount DECIMAL(10,2) DEFAULT NULL,
            daily_payments JSON NOT NULL,
            total_amount DECIMAL(10,2) NOT NULL,
            payment_status ENUM('paid', 'pending') NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Progress table for project milestones
        "CREATE TABLE IF NOT EXISTS progress (
            id INT AUTO_INCREMENT PRIMARY KEY,
            progress_date DATE NOT NULL,
            milestone ENUM('foundation', 'structure', 'roofing', 'finishing') NOT NULL,
            percentage INT NOT NULL CHECK (percentage >= 0 AND percentage <= 100),
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Weather table with unique date constraint
        "CREATE TABLE IF NOT EXISTS weather (
            id INT AUTO_INCREMENT PRIMARY KEY,
            weather_date DATE NOT NULL UNIQUE,
            weather_condition ENUM('sunny', 'partly_cloudy', 'cloudy', 'rainy', 'stormy', 'windy') NOT NULL,
            weather_temperature DECIMAL(5,2) NOT NULL,
            weather_effect TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Site crew table for team management
        "CREATE TABLE IF NOT EXISTS site_crew (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            role ENUM('manager', 'engineer', 'foreman', 'other') NOT NULL,
            email VARCHAR(100),
            phone VARCHAR(20),
            image VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Settings table for site configuration
        "CREATE TABLE IF NOT EXISTS settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            site_name VARCHAR(100) NOT NULL,
            site_location VARCHAR(100) NOT NULL,
            email_notifications TINYINT(1) DEFAULT 0,
            sms_notifications TINYINT(1) DEFAULT 0,
            fundi_daily_rate DECIMAL(10,2) DEFAULT 1500.00,
            casual_daily_rate DECIMAL(10,2) DEFAULT 1000.00,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    ];

    try {
        foreach ($queries as $query) {
            $pdo->exec($query);
        }

        // Insert default settings if the table is empty
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM settings");
        if ($stmt->fetch(PDO::FETCH_ASSOC)['count'] == 0) {
            $stmt = $pdo->prepare("INSERT INTO settings (site_name, site_location, email_notifications, sms_notifications, fundi_daily_rate, casual_daily_rate) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute(['JengaPro', 'Nairobi, Kenya', 0, 0, 1500.00, 1000.00]);
        }
    } catch (PDOException $e) {
        error_log("Table creation failed: " . $e->getMessage(), 3, __DIR__ . '/error.log');
        http_response_code(500);
        die(json_encode(['success' => false, 'message' => 'Failed to create database tables']));
    }
}

// Create tables
createTables($pdo);
?>