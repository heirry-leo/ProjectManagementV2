<?php
// cron_data_quality.php
require_once 'includes/config.php';
require_once 'includes/Database.php';

try {
    $db = Database::getInstance()->getConnection();
} catch (Exception $e) {
    die("DB Connection failed: " . $e->getMessage());
}

echo "Starting Data Quality Engine...\n";

// Alert Admins about Missing Event Dates
$stmt = $db->query("SELECT id, title FROM projects WHERE event_start_date IS NULL AND status_id NOT IN (12,13)");
foreach($stmt->fetchAll() as $p) {
    // Notify Super Admins (role_id 1 usually)
    $db->prepare("INSERT INTO notifications (user_id, type, message, action_link) SELECT id, 'alert', ?, ? FROM users WHERE role_id = 1")
       ->execute(["Missing Event Date for '{$p['title']}'", "project_view.php?id={$p['id']}"]);
}

$db->prepare("INSERT INTO automation_logs (job_name, status, records_processed) VALUES ('DataQualityEngine', 'success', ?)")->execute([$stmt->rowCount()]);

echo "Data Quality Scan Complete.\n";
