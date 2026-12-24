<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireLogin();
$db = Database::getInstance()->getConnection();
$pageTitle = "BD Dashboard";

// Analytics
$metrics = [
    'new' => $db->query("SELECT COUNT(*) FROM projects WHERE status_id = 2")->fetchColumn(), // 2=New
    'pending_quotation' => $db->query("SELECT COUNT(*) FROM projects WHERE id NOT IN (SELECT project_id FROM quotations) AND status_id NOT IN (12,13)")->fetchColumn(),
    'pending_signature' => $db->query("SELECT COUNT(DISTINCT project_id) FROM quotations WHERE status = 'sent_to_client'")->fetchColumn(),
    'won' => $db->query("SELECT COUNT(DISTINCT project_id) FROM quotations WHERE status = 'signed'")->fetchColumn()
];

// Active Pipeline
$pipeline = $db->query("
    SELECT p.id, p.title, DATEDIFF(p.event_start_date, CURDATE()) as days_left,
           (SELECT status FROM proposals WHERE project_id = p.id LIMIT 1) as prop_status,
           (SELECT status FROM quotations WHERE project_id = p.id ORDER BY version_number DESC LIMIT 1) as quot_status
    FROM projects p WHERE p.status_id NOT IN (12,13)
    ORDER BY p.event_start_date ASC
")->fetchAll();

require 'includes/header.php';
?>
<h2 class="mb-4">Business Development Dashboard</h2>
<div class="row mb-4">
    <div class="col-md-3"><div class="saas-card p-3 text-center"><h2 class="text-primary"><?= $metrics['new'] ?></h2><small class="text-muted fw-bold">NEW PROJECTS</small></div></div>
    <div class="col-md-3"><div class="saas-card p-3 text-center"><h2 class="text-warning"><?= $metrics['pending_quotation'] ?></h2><small class="text-muted fw-bold">PENDING QUOTATION</small></div></div>
    <div class="col-md-3"><div class="saas-card p-3 text-center"><h2 class="text-info"><?= $metrics['pending_signature'] ?></h2><small class="text-muted fw-bold">PENDING SIGNATURE</small></div></div>
    <div class="col-md-3"><div class="saas-card p-3 text-center"><h2 class="text-success"><?= $metrics['won'] ?></h2><small class="text-muted fw-bold">WON (SIGNED)</small></div></div>
</div>

<div class="saas-card p-4">
    <h5 class="fw-bold mb-3">Pre-Sales Pipeline</h5>
    <table class="table table-hover align-middle">
        <thead class="table-light">
            <tr><th>Project</th><th>Days to Event</th><th>Proposal Status</th><th>Quotation Status</th><th>Action</th></tr>
        </thead>
        <tbody>
            <?php foreach($pipeline as $p): ?>
            <tr>
                <td><strong><?= escape($p['title']) ?></strong></td>
                <td><?= $p['days_left'] !== null ? $p['days_left'].' days' : 'N/A' ?></td>
                <td><span class="badge bg-secondary"><?= strtoupper(escape($p['prop_status']??'PENDING')) ?></span></td>
                <td><span class="badge bg-secondary"><?= strtoupper(escape($p['quot_status']??'PENDING')) ?></span></td>
                <td><a href="project_view.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary">Manage</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require 'includes/footer.php'; ?>
