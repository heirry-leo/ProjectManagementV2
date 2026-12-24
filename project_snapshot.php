<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$db = Database::getInstance()->getConnection();

$id = $_GET['id'] ?? 0;
if (!$id) { header("Location: dashboard.php"); exit; }

// Trigger dynamic evaluation
require_once 'api_evaluate_gates.php';
evaluateProjectGates($id);

$stmt = $db->prepare("SELECT p.*, pt.name as type_name, c.name as client_name, DATEDIFF(p.event_start_date, CURDATE()) as days_left FROM projects p LEFT JOIN project_types pt ON p.project_type_id = pt.id LEFT JOIN clients c ON p.client_id = c.id WHERE p.id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();
if (!$project) { header("Location: dashboard.php"); exit; }

$gatesStmt = $db->prepare("SELECT * FROM project_gates WHERE project_id = ?");
$gatesStmt->execute([$id]);
$gates = $gatesStmt->fetchAll();

$pageTitle = "Snapshot: " . escape($project['title']);
require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0">Project Snapshot: <?= escape($project['title']) ?></h2>
        <small class="text-muted"><?= escape($project['client_name']) ?> | <?= escape($project['type_name']) ?></small>
    </div>
    <div class="text-end">
        <h4 class="mb-0 text-primary"><?= $project['days_left'] !== null ? $project['days_left'].' Days Left' : 'No Date' ?></h4>
        <a href="project_view.php?id=<?= $id ?>" class="btn btn-outline-secondary btn-sm mt-2">Open Full Workspace</a>
    </div>
</div>


<div class="row mb-4"><div class="col-md-12">
<ul class="nav nav-tabs mb-4">
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'project_snapshot.php' ? 'active fw-bold' : '' ?>" href="project_snapshot.php?id=<?= $id ?>">Snapshot</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'project_view.php' ? 'active fw-bold' : '' ?>" href="project_view.php?id=<?= $id ?>">Workflow</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'change_requests.php' ? 'active fw-bold' : '' ?>" href="change_requests.php?project_id=<?= $id ?>">Scope (CR)</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'issue_risk_log.php' ? 'active fw-bold' : '' ?>" href="issue_risk_log.php?project_id=<?= $id ?>">Logs</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'meetings.php' ? 'active fw-bold' : '' ?>" href="meetings.php?project_id=<?= $id ?>">BD / Meetings</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'design.php' ? 'active fw-bold' : '' ?>" href="design.php?project_id=<?= $id ?>">Design</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'procurement.php' ? 'active fw-bold' : '' ?>" href="procurement.php?project_id=<?= $id ?>">Procurement</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'quotation.php' ? 'active fw-bold' : '' ?>" href="quotation.php?project_id=<?= $id ?>">Quotation</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'financials.php' ? 'active fw-bold' : '' ?>" href="financials.php?project_id=<?= $id ?>">Financials</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'execution.php' ? 'active fw-bold' : '' ?>" href="execution.php?project_id=<?= $id ?>">Execution</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'hr.php' ? 'active fw-bold' : '' ?>" href="hr.php?project_id=<?= $id ?>">HR/Crew</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'logistics.php' ? 'active fw-bold' : '' ?>" href="logistics.php?project_id=<?= $id ?>">Logistics</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'closure.php' ? 'active fw-bold' : '' ?>" href="closure.php?project_id=<?= $id ?>">Closure</a></li>
<li class="nav-item"><a class="nav-link <?= $currentPage == 'ai_insights.php' ? 'active fw-bold' : '' ?>" href="ai_insights.php?project_id=<?= $id ?>"><i class="fa-solid fa-wand-magic-sparkles text-primary"></i> AI Insights</a></li>
</ul></div></div>
<div class="row">
    <div class="col-md-4 mb-4">
        <div class="saas-card p-4 h-100">
            <h5 class="fw-bold mb-3">Project Health</h5>
            <?php 
                $rBadge = 'bg-success';
                if($project['current_risk_level']=='CRITICAL') $rBadge = 'bg-danger';
                if($project['current_risk_level']=='HIGH') $rBadge = 'bg-warning text-dark';
                if($project['current_risk_level']=='MEDIUM') $rBadge = 'bg-info text-dark';
            ?>
            <h2 class="mb-3"><span class="badge <?= $rBadge ?> p-3 w-100"><?= escape($project['current_risk_level']) ?></span></h2>
            <div class="text-muted small">
                <?= $project['risk_reasons'] ? str_replace(' | ', '<br>• ', '• '.escape($project['risk_reasons'])) : 'Project is healthy.' ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-8 mb-4">
        <div class="saas-card p-4 h-100">
            <h5 class="fw-bold mb-3">Operational Gates (Readiness)</h5>
            
<div class="row mb-4"><div class="col-md-12">
<ul class="nav nav-tabs mb-4">
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'project_snapshot.php' ? 'active fw-bold' : '' ?>" href="project_snapshot.php?id=<?= $id ?>">Snapshot</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'project_view.php' ? 'active fw-bold' : '' ?>" href="project_view.php?id=<?= $id ?>">Workflow</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'change_requests.php' ? 'active fw-bold' : '' ?>" href="change_requests.php?project_id=<?= $id ?>">Scope (CR)</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'issue_risk_log.php' ? 'active fw-bold' : '' ?>" href="issue_risk_log.php?project_id=<?= $id ?>">Logs</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'meetings.php' ? 'active fw-bold' : '' ?>" href="meetings.php?project_id=<?= $id ?>">BD / Meetings</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'design.php' ? 'active fw-bold' : '' ?>" href="design.php?project_id=<?= $id ?>">Design</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'procurement.php' ? 'active fw-bold' : '' ?>" href="procurement.php?project_id=<?= $id ?>">Procurement</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'quotation.php' ? 'active fw-bold' : '' ?>" href="quotation.php?project_id=<?= $id ?>">Quotation</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'financials.php' ? 'active fw-bold' : '' ?>" href="financials.php?project_id=<?= $id ?>">Financials</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'execution.php' ? 'active fw-bold' : '' ?>" href="execution.php?project_id=<?= $id ?>">Execution</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'hr.php' ? 'active fw-bold' : '' ?>" href="hr.php?project_id=<?= $id ?>">HR/Crew</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'logistics.php' ? 'active fw-bold' : '' ?>" href="logistics.php?project_id=<?= $id ?>">Logistics</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == 'closure.php' ? 'active fw-bold' : '' ?>" href="closure.php?project_id=<?= $id ?>">Closure</a></li>
<li class="nav-item"><a class="nav-link <?= $currentPage == 'ai_insights.php' ? 'active fw-bold' : '' ?>" href="ai_insights.php?project_id=<?= $id ?>"><i class="fa-solid fa-wand-magic-sparkles text-primary"></i> AI Insights</a></li>
</ul></div></div>
<div class="row">
                <?php foreach($gates as $g): 
                    $color = 'success'; $icon = 'fa-check-circle';
                    if($g['status'] == 'WARNING') { $color = 'warning text-dark'; $icon = 'fa-triangle-exclamation'; }
                    if($g['status'] == 'NOT READY') { $color = 'danger'; $icon = 'fa-times-circle'; }
                    $eval = json_decode($g['evaluation_json'], true) ?? [];
                ?>
                <div class="col-md-6 mb-3">
                    <div class="card border-<?= str_replace(' text-dark','',$color) ?> h-100">
                        <div class="card-header bg-<?= $color ?> text-white fw-bold">
                            <i class="fa-solid <?= $icon ?>"></i> <?= escape($g['gate_name']) ?>
                        </div>
                        <div class="card-body p-2 small">
                            <?php if(empty($eval)): ?>
                                <span class="text-success">Requirements met.</span>
                            <?php else: ?>
                                <ul class="mb-0 text-danger ps-3">
                                    <?php foreach($eval as $e) echo "<li>".escape($e)."</li>"; ?>
                                <li class="nav-item"><a class="nav-link <?= $currentPage == 'ai_insights.php' ? 'active fw-bold' : '' ?>" href="ai_insights.php?project_id=<?= $id ?>"><i class="fa-solid fa-wand-magic-sparkles text-primary"></i> AI Insights</a></li>
</ul>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
