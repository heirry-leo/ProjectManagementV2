<?php
require_once 'includes/config.php';
require_once 'includes/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    
    $queries = [
        "ALTER TABLE projects ADD COLUMN current_risk_level ENUM('LOW', 'MEDIUM', 'HIGH', 'CRITICAL') DEFAULT 'LOW'",
        "ALTER TABLE projects ADD COLUMN risk_reasons TEXT NULL",
        "CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            type VARCHAR(50) NOT NULL,
            message TEXT NOT NULL,
            action_link VARCHAR(255) NULL,
            is_read TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )",
        "CREATE TABLE IF NOT EXISTS notification_preferences (
            user_id INT PRIMARY KEY,
            email_enabled TINYINT(1) DEFAULT 1,
            in_app_enabled TINYINT(1) DEFAULT 1,
            daily_summary TINYINT(1) DEFAULT 1,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )",
        "CREATE TABLE IF NOT EXISTS escalations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            trigger_type VARCHAR(100) NOT NULL,
            escalated_from_role INT NULL,
            escalated_to_role INT NOT NULL,
            reason TEXT NOT NULL,
            status ENUM('active', 'resolved') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
        )",
        "CREATE TABLE IF NOT EXISTS automation_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            job_name VARCHAR(100) NOT NULL,
            status ENUM('success', 'failed') NOT NULL,
            records_processed INT DEFAULT 0,
            error_message TEXT NULL,
            executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )"
    ];

    foreach($queries as $q) {
        try {
            $db->exec($q);
            echo "<p>Executed: " . substr($q, 0, 50) . "... OK</p>";
        } catch (Exception $e) {
            echo "<p>Skipped (might already exist): " . $e->getMessage() . "</p>";
        }
    }
    echo "<h3>Phase 7 Upgrade Complete!</h3>";
    echo "<a href='dashboard.php'>Go to Dashboard</a>";
} catch (Exception $e) {
    die("Connection failed: " . $e->getMessage());
}
