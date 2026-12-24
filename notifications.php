<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireLogin();
$db = Database::getInstance()->getConnection();
$pageTitle = "Reminder Centre";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$_SESSION['user_id']]);
    header("Location: notifications.php"); exit;
}

$notifs = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$notifs->execute([$_SESSION['user_id']]);
$notifications = $notifs->fetchAll();

require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Reminder & Notification Centre</h2>
    <form method="post">
        <input type="hidden" name="mark_read" value="1">
        <button type="submit" class="btn btn-outline-secondary">Mark All as Read</button>
    </form>
</div>

<div class="saas-card p-4">
    <div class="list-group list-group-flush">
        <?php foreach($notifications as $n): 
            $icon = 'fa-bell text-primary';
            if($n['type'] == 'alert') $icon = 'fa-triangle-exclamation text-danger';
            if($n['type'] == 'reminder') $icon = 'fa-clock text-warning';
        ?>
        <a href="<?= escape($n['action_link']) ?>" class="list-group-item list-group-item-action p-3 <?= $n['is_read'] ? 'bg-light text-muted' : 'fw-bold' ?>">
            <div class="d-flex w-100 justify-content-between">
                <div><i class="fa-solid <?= $icon ?> me-2"></i> <?= escape($n['message']) ?></div>
                <small class="text-muted"><?= escape($n['created_at']) ?></small>
            </div>
        </a>
        <?php endforeach; ?>
        <?php if(empty($notifications)): ?>
            <div class="text-center p-4 text-muted">No notifications yet.</div>
        <?php endif; ?>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
