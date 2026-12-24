<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireLogin();

header('Content-Type: application/json');
$db = Database::getInstance()->getConnection();

$resource_id = $_GET['resource_id'] ?? 0;
$start_time = $_GET['start_time'] ?? '';
$end_time = $_GET['end_time'] ?? '';

if (!$resource_id || !$start_time || !$end_time) {
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}

$stmt = $db->prepare("
    SELECT ra.*, p.title as project_title 
    FROM resource_assignments ra
    JOIN projects p ON ra.project_id = p.id
    WHERE ra.resource_id = ? 
    AND (
        (ra.start_time <= ? AND ra.end_time >= ?) OR
        (ra.start_time <= ? AND ra.end_time >= ?) OR
        (ra.start_time >= ? AND ra.end_time <= ?)
    )
");
$stmt->execute([$resource_id, $end_time, $start_time, $start_time, $end_time, $start_time, $end_time]);
$conflicts = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($conflicts) > 0) {
    echo json_encode([
        'status' => 'CONFLICT',
        'conflicts' => $conflicts
    ]);
} else {
    echo json_encode([
        'status' => 'AVAILABLE'
    ]);
}
