<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$db = Database::getInstance()->getConnection();
$taskId = $_GET['id'] ?? 0;

if (!$taskId) die("Task ID missing");

$stmt = $db->prepare("SELECT * FROM tasks WHERE id = ?");
$stmt->execute([$taskId]);
$task = $stmt->fetch();

if (!$task) die("Task not found");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newStatus = $_POST['status'] ?? $task['status'];
    
    // Strict State Machine using PHP 8 match equivalent logic
    $validTransitions = [
        'todo' => ['in_progress'],
        'in_progress' => ['under_review'],
        'under_review' => ['in_progress', 'completed'], // in_progress means revision
        'completed' => []
    ];

    if ($newStatus != $task['status'] && in_array($newStatus, $validTransitions[$task['status']])) {
        // If moved to review and requires client approval, generate token
        $approvalToken = $task['approval_token'];
        if ($newStatus == 'under_review' && strpos(strtolower($task['title']), 'quotation') !== false) {
            $approvalToken = generateApprovalToken();
        }

        $upd = $db->prepare("UPDATE tasks SET status = ?, approval_token = ? WHERE id = ?");
        $upd->execute([$newStatus, $approvalToken, $taskId]);
        logAction($_SESSION['user_id'], "task_status_changed_to_{$newStatus}", 'tasks', $taskId);
        
        header('Location: project_view.php?id=' . $task['project_id']);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Task - <?= escape(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h2>Update Task Status: <?= escape($task['title']) ?></h2>
        
        <div class="card mt-3">
            <div class="card-body">
                <form method="post">
                    <div class="mb-3">
                        <label>Current Status:</label>
                        <span class="badge bg-secondary"><?= escape($task['status']) ?></span>
                    </div>
                    
                    <div class="mb-3">
                        <label>Change Status To:</label>
                        <select name="status" class="form-select">
                            <?php if ($task['status'] == 'todo'): ?>
                                <option value="in_progress">In Progress</option>
                            <?php elseif ($task['status'] == 'in_progress'): ?>
                                <option value="under_review">Submit for Review</option>
                            <?php elseif ($task['status'] == 'under_review'): ?>
                                <option value="completed">Approve (Completed)</option>
                                <option value="in_progress">Reject (Needs Revision)</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <?php if ($task['approval_token']): ?>
                        <div class="alert alert-info">
                            <strong>Client Approval Link:</strong><br>
                            <a href="approve.php?token=<?= $task['approval_token'] ?>" target="_blank">
                                <?= APP_URL ?>/approve.php?token=<?= $task['approval_token'] ?>
                            </a>
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary">Update</button>
                    <a href="project_view.php?id=<?= $task['project_id'] ?>" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</body>
</html>

