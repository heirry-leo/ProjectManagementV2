<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireLogin();
$db = Database::getInstance()->getConnection();
$pageTitle = "Resource Planning";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_resource'])) {
    $conflict = 0;
    // Check conflict (using api indirectly)
    $stmt = $db->prepare("SELECT COUNT(*) FROM resource_assignments WHERE resource_id = ? AND ((start_time <= ? AND end_time >= ?) OR (start_time <= ? AND end_time >= ?) OR (start_time >= ? AND end_time <= ?))");
    $stmt->execute([$_POST['resource_id'], $_POST['end_time'], $_POST['start_time'], $_POST['start_time'], $_POST['end_time'], $_POST['start_time'], $_POST['end_time']]);
    if ($stmt->fetchColumn() > 0) $conflict = 1;
    
    if ($conflict && !isset($_POST['override'])) {
        $errorMsg = "CONFLICT DETECTED! This resource is already booked for that time. Use Override to force booking.";
    } else {
        $db->prepare("INSERT INTO resource_assignments (project_id, resource_id, start_time, end_time, override_flag, conflict_detected, assigned_by) VALUES (?, ?, ?, ?, ?, ?, ?)")
           ->execute([$_POST['project_id'], $_POST['resource_id'], $_POST['start_time'], $_POST['end_time'], isset($_POST['override'])?1:0, $conflict, $_SESSION['user_id']]);
        if (isset($_POST['override'])) {
            $db->prepare("INSERT INTO exceptions_log (project_id, rule_bypassed, reason, approved_by) VALUES (?, 'RESOURCE_CONFLICT_OVERRIDE', 'Forced double booking', ?)")
               ->execute([$_POST['project_id'], $_SESSION['user_id']]);
        }
        $successMsg = "Resource Assigned Successfully.";
    }
}

$resources = $db->query("SELECT * FROM resources")->fetchAll();
$projects = $db->query("SELECT id, title FROM projects WHERE status_id NOT IN (12,13)")->fetchAll();
$assignments = $db->query("
    SELECT ra.*, r.name, r.type, p.title as ptitle 
    FROM resource_assignments ra 
    JOIN resources r ON ra.resource_id = r.id 
    JOIN projects p ON ra.project_id = p.id 
    ORDER BY ra.start_time ASC
")->fetchAll();

require 'includes/header.php';
?>
<h2 class="mb-4">Resource & Equipment Planning</h2>
<?php if(isset($errorMsg)) echo "<div class='alert alert-danger'>$errorMsg</div>"; ?>
<?php if(isset($successMsg)) echo "<div class='alert alert-success'>$successMsg</div>"; ?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="saas-card p-4 h-100">
            <h5 class="fw-bold mb-3">Assign Resource</h5>
            <form method="post">
                <input type="hidden" name="assign_resource" value="1">
                <div class="mb-3">
                    <label>Project</label>
                    <select name="project_id" class="form-select" required>
                        <?php foreach($projects as $p) echo "<option value='{$p['id']}'>".escape($p['title'])."</option>"; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label>Resource / Vehicle</label>
                    <select name="resource_id" class="form-select" required>
                        <?php foreach($resources as $r) echo "<option value='{$r['id']}'>".escape($r['name'])." (".escape($r['type']).")</option>"; ?>
                    </select>
                </div>
                <div class="row mb-3">
                    <div class="col-6"><label>Start</label><input type="datetime-local" name="start_time" class="form-control" required></div>
                    <div class="col-6"><label>End</label><input type="datetime-local" name="end_time" class="form-control" required></div>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="override" id="override">
                    <label class="form-check-label text-danger fw-bold" for="override">Override Conflicts</label>
                </div>
                <button type="submit" class="btn btn-primary w-100">Assign & Check Conflicts</button>
            </form>
        </div>
    </div>
    
    <div class="col-md-8 mb-4">
        <div class="saas-card p-4 h-100">
            <h5 class="fw-bold mb-3">Active Assignments & Conflicts</h5>
            <table class="table table-sm table-hover align-middle">
                <thead class="table-light">
                    <tr><th>Resource</th><th>Project</th><th>Start</th><th>End</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach($assignments as $a): 
                        $status = '<span class="badge bg-success">OK</span>';
                        if($a['conflict_detected']) $status = '<span class="badge bg-danger">CONFLICT OVERRIDE</span>';
                    ?>
                    <tr>
                        <td><strong><?= escape($a['name']) ?></strong> <span class="badge bg-secondary"><?= escape($a['type']) ?></span></td>
                        <td><?= escape($a['ptitle']) ?></td>
                        <td><?= escape($a['start_time']) ?></td>
                        <td><?= escape($a['end_time']) ?></td>
                        <td><?= $status ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
