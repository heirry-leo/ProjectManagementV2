<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireLogin();
$db = Database::getInstance()->getConnection();
$pageTitle = "HR Dashboard";

$missing = $db->query("
    SELECT ja.assigned_date, w.name, w.type, p.title as ptitle, p.id as pid
    FROM job_assignments ja
    JOIN workers w ON ja.worker_id = w.id
    JOIN jobs j ON ja.job_id = j.id
    JOIN activation_forms af ON j.activation_form_id = af.id
    JOIN campaign_weeks cw ON af.campaign_week_id = cw.id
    JOIN projects p ON cw.project_id = p.id
    WHERE ja.attendance_status IS NULL AND ja.assigned_date < CURDATE()
")->fetchAll();

$upcoming = $db->query("
    SELECT ja.assigned_date, w.name, w.type, p.title as ptitle, o.name as outlet_name
    FROM job_assignments ja
    JOIN workers w ON ja.worker_id = w.id
    JOIN jobs j ON ja.job_id = j.id
    JOIN activation_forms af ON j.activation_form_id = af.id
    JOIN campaign_weeks cw ON af.campaign_week_id = cw.id
    JOIN outlets o ON af.outlet_id = o.id
    JOIN projects p ON cw.project_id = p.id
    WHERE ja.assigned_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    ORDER BY ja.assigned_date ASC
")->fetchAll();

require 'includes/header.php';
?>
<h2 class="mb-4">HR & Crew Dashboard</h2>
<div class="row">
    <div class="col-md-6 mb-4">
        <div class="saas-card p-4 h-100 border-danger border-2">
            <h5 class="fw-bold text-danger mb-3">Missing Attendance Records</h5>
            <table class="table table-sm">
                <thead><tr><th>Date</th><th>Worker</th><th>Project</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach($missing as $m): ?>
                    <tr>
                        <td><?= escape($m['assigned_date']) ?></td>
                        <td><?= escape($m['name']) ?> <span class="badge bg-secondary"><?= strtoupper(substr($m['type'],0,1)) ?></span></td>
                        <td><?= escape($m['ptitle']) ?></td>
                        <td><a href="hr.php?project_id=<?= $m['pid'] ?>" class="btn btn-sm btn-outline-danger">Update</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="saas-card p-4 h-100">
            <h5 class="fw-bold text-primary mb-3">Upcoming Assignments (7 Days)</h5>
            <table class="table table-sm">
                <thead><tr><th>Date</th><th>Worker</th><th>Outlet</th><th>Project</th></tr></thead>
                <tbody>
                    <?php foreach($upcoming as $u): ?>
                    <tr>
                        <td><?= escape($u['assigned_date']) ?></td>
                        <td><?= escape($u['name']) ?></td>
                        <td><?= escape($u['outlet_name']) ?></td>
                        <td><?= escape($u['ptitle']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
