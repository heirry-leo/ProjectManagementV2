<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$db = Database::getInstance()->getConnection();

$id = $_GET['id'] ?? 0;
if (!$id) { header("Location: dashboard.php"); exit; }

$stmt = $db->prepare("SELECT title, current_risk_level, risk_reasons FROM projects WHERE id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();
if (!$project) { header("Location: dashboard.php"); exit; }

$pageTitle = "Health: " . escape($project['title']);
require 'includes/header.php';

$reasons = array_filter(explode(" | ", $project['risk_reasons']));

$rBadge = 'bg-success';
if($project['current_risk_level']=='CRITICAL') $rBadge = 'bg-danger';
if($project['current_risk_level']=='HIGH') $rBadge = 'bg-warning text-dark';
if($project['current_risk_level']=='MEDIUM') $rBadge = 'bg-info text-dark';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="project_view.php?id=<?= $id ?>"><?= escape($project['title']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">Health & Blockers</li>
          </ol>
        </nav>
        <h2 class="mb-0">Project Health & Blockers</h2>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mx-auto">
        <div class="saas-card p-4 border-top-0 border-4 text-center" style="border-top-color: var(--bs-<?= str_replace(['bg-', ' text-dark'], '', $rBadge) ?>) !important;">
            <h5 class="text-muted mb-2">Overall Risk Level</h5>
            <h1 class="display-4 fw-bold mb-4 <?= str_replace(['bg-', ' text-dark'], ['text-',''], $rBadge) ?>"><?= escape($project['current_risk_level']) ?></h1>
            
            <?php if(empty($reasons)): ?>
                <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> Project is healthy and on track. No blockers found.</div>
            <?php else: ?>
                <div class="text-start">
                    <h5 class="fw-bold mb-3">Identified Blockers / Reasons:</h5>
                    <ul class="list-group">
                        <?php foreach($reasons as $idx => $r): ?>
                            <li class="list-group-item list-group-item-danger mb-2 rounded border">
                                <strong class="d-block mb-1"><?= $idx+1 ?>. <?= escape($r) ?></strong>
                                <small class="text-muted d-block mt-2">Recommended Action:</small>
                                <?php
                                if (stripos($r, 'PO') !== false) echo "<a href='financials.php?project_id=$id' class='btn btn-sm btn-outline-danger mt-1'>Chase PO in Financials</a>";
                                elseif (stripos($r, 'Quotation') !== false) echo "<a href='quotation.php?project_id=$id' class='btn btn-sm btn-outline-danger mt-1'>Follow up Client Signature</a>";
                                elseif (stripos($r, 'Proposal') !== false) echo "<a href='meetings.php?project_id=$id' class='btn btn-sm btn-outline-danger mt-1'>Update BD Status</a>";
                                elseif (stripos($r, 'overdue tasks') !== false) echo "<a href='project_view.php?id=$id' class='btn btn-sm btn-outline-danger mt-1'>Clear Overdue Tasks</a>";
                                ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <a href="project_view.php?id=<?= $id ?>" class="btn btn-secondary mt-4 w-100">Return to Workflow</a>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
