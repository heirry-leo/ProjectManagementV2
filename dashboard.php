<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$db = Database::getInstance()->getConnection();
$pageTitle = "Management Dashboard";

// 1. High-Level Metrics
$metrics = [
    'active' => $db->query("SELECT COUNT(*) FROM projects WHERE status_id NOT IN (12,13)")->fetchColumn(),
    'completed' => $db->query("SELECT COUNT(*) FROM projects WHERE status_id = 12")->fetchColumn(),
    'failed' => $db->query("SELECT COUNT(*) FROM projects WHERE status_id = 13")->fetchColumn(),
    'critical' => $db->query("SELECT COUNT(*) FROM projects WHERE current_risk_level = 'CRITICAL' AND status_id NOT IN (12,13)")->fetchColumn(),
    'high_risk' => $db->query("SELECT COUNT(*) FROM projects WHERE current_risk_level = 'HIGH' AND status_id NOT IN (12,13)")->fetchColumn(),
    'overdue_tasks' => $db->query("SELECT COUNT(*) FROM project_tasks WHERE status != 'COMPLETED' AND due_date < CURDATE()")->fetchColumn()
];

// 2. Executive "WHAT NEEDS ATTENTION?" Panel
$attentions = [];

// Overdue Quotations / Missing Signatures (<30 days)
$stmt = $db->query("
    SELECT p.id, p.title, DATEDIFF(p.event_start_date, CURDATE()) as days
    FROM projects p
    WHERE p.status_id NOT IN (12,13) AND DATEDIFF(p.event_start_date, CURDATE()) BETWEEN 0 AND 30
    AND p.id NOT IN (SELECT project_id FROM quotations WHERE status = 'signed')
");
foreach($stmt->fetchAll() as $r) {
    $attentions[] = ['type' => 'URGENT', 'message' => 'Quotation not signed', 'project' => $r['title'], 'link' => 'quotation.php?project_id='.$r['id'], 'days' => $r['days']];
}

// Missing PO (<30 days)
$stmt = $db->query("
    SELECT p.id, p.title, DATEDIFF(p.event_start_date, CURDATE()) as days
    FROM projects p
    WHERE p.status_id NOT IN (12,13) AND DATEDIFF(p.event_start_date, CURDATE()) BETWEEN 0 AND 30
    AND p.id IN (SELECT project_id FROM quotations WHERE status = 'signed')
    AND p.id NOT IN (SELECT project_id FROM financials WHERE po_received_date IS NOT NULL)
");
foreach($stmt->fetchAll() as $r) {
    $attentions[] = ['type' => 'CRITICAL', 'message' => 'PO has not been received', 'project' => $r['title'], 'link' => 'financials.php?project_id='.$r['id'], 'days' => $r['days']];
}

// Blocked / Overdue Tasks (Limit 5)
$stmt = $db->query("
    SELECT pt.id, pt.title as task_title, pt.due_date, p.id as pid, p.title as ptitle, DATEDIFF(CURDATE(), pt.due_date) as overdue_days
    FROM project_tasks pt JOIN projects p ON pt.project_id = p.id
    WHERE pt.status != 'COMPLETED' AND pt.due_date < CURDATE()
    ORDER BY pt.due_date ASC LIMIT 5
");
foreach($stmt->fetchAll() as $r) {
    $attentions[] = ['type' => 'OVERDUE', 'message' => 'Task: '.$r['task_title'], 'project' => $r['ptitle'], 'link' => 'project_view.php?id='.$r['pid'], 'days' => '-'.$r['overdue_days']];
}

// Late Invoices
$stmt = $db->query("
    SELECT i.id, i.invoice_number, p.id as pid, p.title as ptitle, DATEDIFF(CURDATE(), i.due_date) as overdue_days
    FROM invoices i JOIN projects p ON i.project_id = p.id
    WHERE i.payment_status != 'paid' AND i.due_date < CURDATE()
");
foreach($stmt->fetchAll() as $r) {
    $attentions[] = ['type' => 'ACTION REQUIRED', 'message' => 'Invoice payment overdue (#'.$r['invoice_number'].')', 'project' => $r['ptitle'], 'link' => 'closure.php?project_id='.$r['pid'], 'days' => '-'.$r['overdue_days']];
}

// 3. Project Pipeline / Active Projects List
$pipeline = $db->query("
    SELECT p.id, p.title, pt.name as type_name, p.current_risk_level, p.event_start_date, c.name as client_name
    FROM projects p
    JOIN project_types pt ON p.project_type_id = pt.id
    LEFT JOIN clients c ON p.client_id = c.id
    WHERE p.status_id NOT IN (12,13)
    ORDER BY p.current_risk_level DESC, p.created_at DESC
")->fetchAll();

require 'includes/header.php';
?>
<div class="row mb-4">
    <!-- Top KPI Cards -->
    <div class="col-md-2"><div class="saas-card p-3 text-center"><h1 class="text-primary mb-0"><?= $metrics['active'] ?></h1><small class="text-muted fw-bold">ACTIVE PROJECTS</small></div></div>
    <div class="col-md-2"><div class="saas-card p-3 text-center"><h1 class="text-danger mb-0"><?= $metrics['critical'] ?></h1><small class="text-muted fw-bold">CRITICAL</small></div></div>
    <div class="col-md-2"><div class="saas-card p-3 text-center"><h1 class="text-warning mb-0"><?= $metrics['high_risk'] ?></h1><small class="text-muted fw-bold">HIGH RISK</small></div></div>
    <div class="col-md-2"><div class="saas-card p-3 text-center"><h1 class="text-danger mb-0"><?= $metrics['overdue_tasks'] ?></h1><small class="text-muted fw-bold">OVERDUE TASKS</small></div></div>
    <div class="col-md-2"><div class="saas-card p-3 text-center"><h1 class="text-success mb-0"><?= $metrics['completed'] ?></h1><small class="text-muted fw-bold">COMPLETED</small></div></div>
    <div class="col-md-2"><div class="saas-card p-3 text-center"><h1 class="text-secondary mb-0"><?= $metrics['failed'] ?></h1><small class="text-muted fw-bold">FAILED</small></div></div>
</div>

<div class="row">
    <!-- EXECUTIVE ATTENTION PANEL -->
    <div class="col-md-4 mb-4">
        <div class="saas-card p-0 border-danger border border-2 h-100">
            <div class="bg-danger text-white p-3 d-flex align-items-center">
                <i class="fa-solid fa-triangle-exclamation fs-4 me-2"></i>
                <h5 class="mb-0 fw-bold">WHAT NEEDS ATTENTION?</h5>
            </div>
            <div class="list-group list-group-flush">
                <?php foreach($attentions as $att): 
                    $badge = 'bg-danger';
                    if($att['type']=='OVERDUE') $badge = 'bg-warning text-dark';
                    if($att['type']=='ACTION REQUIRED') $badge = 'bg-primary';
                ?>
                <a href="<?= escape($att['link']) ?>" class="list-group-item list-group-item-action p-3">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <span class="badge <?= $badge ?> rounded-pill"><?= escape($att['type']) ?></span>
                        <small class="text-muted fw-bold"><?= $att['days'] >= 0 ? $att['days'].' days left' : abs($att['days']).' days late' ?></small>
                    </div>
                    <strong class="d-block text-dark"><?= escape($att['message']) ?></strong>
                    <small class="text-muted">Project: <?= escape($att['project']) ?></small>
                </a>
                <?php endforeach; ?>
                <?php if(empty($attentions)): ?>
                    <div class="p-4 text-center text-muted"><i class="fa-solid fa-check-circle fs-3 text-success mb-2 d-block"></i> No critical items pending!</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- PIPELINE VIEW -->
    <div class="col-md-8 mb-4">
        <div class="saas-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold mb-0">Project Pipeline (Risk Overview)</h5>
                <a href="create_project.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> New Project</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Project</th>
                            <th>Target Date</th>
                            <th>Risk Level</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pipeline as $p): 
                            $rBadge = 'bg-success';
                            if($p['current_risk_level']=='CRITICAL') $rBadge = 'bg-danger';
                            if($p['current_risk_level']=='HIGH') $rBadge = 'bg-warning text-dark';
                            if($p['current_risk_level']=='MEDIUM') $rBadge = 'bg-info text-dark';
                        ?>
                        <tr>
                            <td>
                                <strong><?= escape($p['title']) ?></strong>
                                <div class="small text-muted"><?= escape($p['type_name']) ?> | <?= escape($p['client_name']) ?></div>
                            </td>
                            <td><?= $p['event_start_date'] ? escape($p['event_start_date']) : 'N/A' ?></td>
                            <td><span class="badge <?= $rBadge ?> p-2 w-100 text-center"><?= escape($p['current_risk_level']) ?></span></td>
                            <td class="text-end">
                                <a href="project_health.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger" title="Health Breakdown"><i class="fa-solid fa-heart-pulse"></i></a>
                                <a href="project_view.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-light border">Open <i class="fa-solid fa-arrow-right"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
