<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$db = Database::getInstance()->getConnection();

// Fetch tasks assigned to the current user (ideal for Field Staff)
$stmt = $db->prepare("
    SELECT t.*, p.title as project_title, p.location 
    FROM tasks t 
    JOIN projects p ON t.project_id = p.id 
    WHERE t.assigned_to = ? AND t.status != 'completed'
    ORDER BY t.due_date ASC
");
$stmt->execute([$_SESSION['user_id']]);
$tasks = $stmt->fetchAll();

// Allow quick marking as completed from mobile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_task_id'])) {
    $taskId = $_POST['complete_task_id'];
    $upd = $db->prepare("UPDATE tasks SET status = 'completed' WHERE id = ? AND assigned_to = ?");
    $upd->execute([$taskId, $_SESSION['user_id']]);
    header('Location: mobile_view.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>My Tasks - <?= escape(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="manifest" href="manifest.json">
    <style>
        body { background-color: #f0f2f5; }
        .mobile-card { border-radius: 12px; border: none; }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark bg-dark">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">My Tasks</span>
            <a href="dashboard.php" class="text-white text-decoration-none">Dashboard</a>
        </div>
    </nav>

    <div class="container mt-3">
        <?php if (empty($tasks)): ?>
            <div class="text-center mt-5">
                <h5 class="text-muted">No pending tasks!</h5>
                <p>You're all caught up.</p>
            </div>
        <?php endif; ?>

        <?php foreach ($tasks as $t): ?>
            <div class="card mobile-card shadow-sm mb-3">
                <div class="card-body">
                    <h5 class="card-title"><?= escape($t['title']) ?></h5>
                    <h6 class="card-subtitle mb-2 text-primary"><?= escape($t['project_title']) ?></h6>
                    
                    <p class="card-text mb-1">
                        <small><strong>Location:</strong> <?= escape($t['location'] ?: 'N/A') ?></small><br>
                        <small><strong>Due:</strong> <?= escape($t['due_date']) ?></small>
                    </p>
                    
                    <form method="post" class="mt-3">
                        <input type="hidden" name="complete_task_id" value="<?= $t['id'] ?>">
                        <button type="submit" class="btn btn-success w-100 py-2">Mark as Completed</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>

