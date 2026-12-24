<?php
require_once 'includes/config.php';
require_once 'includes/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    
    $queries = [
        "CREATE TABLE IF NOT EXISTS resources (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            type ENUM('Staff', 'Crew', 'Promoter', 'Vehicle', 'Equipment', 'Other') NOT NULL,
            capacity INT DEFAULT 1,
            region VARCHAR(50) NULL,
            status ENUM('Available', 'Maintenance', 'Inactive') DEFAULT 'Available'
        )",
        "CREATE TABLE IF NOT EXISTS resource_assignments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            resource_id INT NOT NULL,
            start_time DATETIME NOT NULL,
            end_time DATETIME NOT NULL,
            override_flag TINYINT(1) DEFAULT 0,
            conflict_detected TINYINT(1) DEFAULT 0,
            assigned_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
            FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE
        )",
        "CREATE TABLE IF NOT EXISTS regional_calendars (
            id INT AUTO_INCREMENT PRIMARY KEY,
            region_name VARCHAR(50) NOT NULL UNIQUE,
            working_days_mask VARCHAR(7) DEFAULT '1111100', -- Mon-Fri
            holidays_json TEXT NULL
        )",
        "CREATE TABLE IF NOT EXISTS project_gates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            gate_name VARCHAR(50) NOT NULL,
            status ENUM('READY', 'WARNING', 'NOT READY') DEFAULT 'NOT READY',
            evaluation_json TEXT NULL,
            evaluated_at DATETIME NULL,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
        )",
        "CREATE TABLE IF NOT EXISTS change_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            requester_name VARCHAR(100) NOT NULL,
            request_summary TEXT NOT NULL,
            budget_impact DECIMAL(10,2) DEFAULT 0.00,
            timeline_impact_days INT DEFAULT 0,
            resource_impact TEXT NULL,
            status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
            approved_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
        )",
        "CREATE TABLE IF NOT EXISTS exceptions_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            rule_bypassed VARCHAR(100) NOT NULL,
            reason TEXT NOT NULL,
            approved_by INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
            FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE CASCADE
        )",
        "CREATE TABLE IF NOT EXISTS decision_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            decision TEXT NOT NULL,
            impact TEXT NULL,
            status VARCHAR(50) DEFAULT 'Approved',
            pic_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
            FOREIGN KEY (pic_id) REFERENCES users(id) ON DELETE SET NULL
        )",
        "CREATE TABLE IF NOT EXISTS issues (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            description TEXT NOT NULL,
            severity ENUM('Low', 'Medium', 'High', 'Critical') DEFAULT 'Medium',
            status ENUM('Open', 'In Progress', 'Resolved') DEFAULT 'Open',
            resolution TEXT NULL,
            owner_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            resolved_at DATETIME NULL,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
            FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL
        )",
        "CREATE TABLE IF NOT EXISTS risks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            description TEXT NOT NULL,
            probability ENUM('Low', 'Medium', 'High') DEFAULT 'Medium',
            impact ENUM('Low', 'Medium', 'High') DEFAULT 'Medium',
            mitigation TEXT NULL,
            status ENUM('Open', 'Mitigated', 'Closed') DEFAULT 'Open',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
        )",
        "CREATE TABLE IF NOT EXISTS client_communications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            type ENUM('Email', 'Meeting', 'Phone', 'WhatsApp', 'Approval', 'Complaint', 'Other') DEFAULT 'Email',
            summary TEXT NOT NULL,
            action_required TEXT NULL,
            pic_id INT NULL,
            communication_date DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
            FOREIGN KEY (pic_id) REFERENCES users(id) ON DELETE SET NULL
        )",
        "CREATE TABLE IF NOT EXISTS outstation_logistics (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            resource_id INT NULL,
            location VARCHAR(255) NOT NULL,
            departure_time DATETIME NOT NULL,
            arrival_time DATETIME NOT NULL,
            conflict_status ENUM('OK', 'WARNING', 'CONFLICT') DEFAULT 'OK',
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
            FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE
        )",
        "CREATE TABLE IF NOT EXISTS data_ownership (
            id INT AUTO_INCREMENT PRIMARY KEY,
            data_domain VARCHAR(50) NOT NULL UNIQUE,
            responsible_role_id INT NOT NULL,
            FOREIGN KEY (responsible_role_id) REFERENCES roles(id) ON DELETE CASCADE
        )"
    ];

    foreach($queries as $q) {
        try {
            $db->exec($q);
            echo "<p>Executed: " . substr($q, 0, 50) . "... OK</p>";
        } catch (Exception $e) {
            echo "<p>Error on query: " . $e->getMessage() . "</p>";
        }
    }
    
    // Insert some default roles/ownership if none exists
    echo "<h3>Phase 8 Upgrade Complete!</h3>";
    echo "<a href='dashboard.php'>Go to Dashboard</a>";
} catch (Exception $e) {
    die("Connection failed: " . $e->getMessage());
}
