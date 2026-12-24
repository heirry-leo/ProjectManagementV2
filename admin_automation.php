<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireLogin();
if (!hasRole('Super Admin')) { header("Location: dashboard.php"); exit; }

$db = Database::getInstance()->getConnection();
$pageTitle = "Automation Health";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_cron'])) {
    shell_exec("php cron_notifications.php");
    header("Location: admin_automation.php"); exit;
}

$logs = $db->query("SELECT * FROM automation_logs ORDER BY executed_at DESC LIMIT 100")->fetchAll();

require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Automation Health Dashboard</h2>
    <form method="post">
        <input type="hidden" name="run_cron" value="1">
        <button type="submit" class="btn btn-warning"><i class="fa-solid fa-play"></i> Force Run Engine</button>
    </form>
</div>

<div class="saas-card p-4">
    <h5 class="fw-bold mb-3">Recent Automation Jobs</h5>
    <table class="table table-sm table-hover">
        <thead><tr><th>Job Name</th><th>Status</th><th>Records Processed</th><th>Error</th><th>Time</th></tr></thead>
        <tbody>
            <?php foreach($logs as $l): ?>
            <tr>
                <td><?= escape($l['job_name']) ?></td>
                <td><span class="badge <?= $l['status']=='success'?'bg-success':'bg-danger' ?>"><?= strtoupper($l['status']) ?></span></td>
                <td><?= $l['records_processed'] ?></td>
                <td class="text-danger"><?= escape($l['error_message']) ?></td>
                <td><?= escape($l['executed_at']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require 'includes/footer.php'; ?>
