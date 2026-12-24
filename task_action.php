<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $taskId = $_POST['task_id'] ?? 0;
    $projectId = $_POST['project_id'] ?? 0;
    $action = $_POST['action'] ?? '';

    if ($taskId && $projectId && $action === 'complete') {
        $db = Database::getInstance()->getConnection();
        try {
            $stmt = $db->prepare("UPDATE project_tasks SET status = 'COMPLETED', actual_completion_date = CURDATE() WHERE id = ?");
            $stmt->execute([$taskId]);

            // Check if all tasks are completed to update project status
            // Simplified logic: if all mandatory tasks are done, project could be considered COMPLETED
            
            header("Location: project_view.php?id=" . $projectId);
            exit;
        } catch(Exception $e) {
            die("Error updating task: " . $e->getMessage());
        }
    }
}
header("Location: dashboard.php");
exit;
