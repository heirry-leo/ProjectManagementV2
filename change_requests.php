<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$db = Database::getInstance()->getConnection();

$id = $_GET['project_id'] ?? 0;
if (!$id) { header("Location: dashboard.php"); exit; }

$stmt = $db->prepare("SELECT title FROM projects WHERE id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();
if (!$project) { header("Location: dashboard.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_cr') {
        $db->prepare("INSERT INTO change_requests (project_id, requester_name, request_summary, budget_impact, timeline_impact_days, resource_impact) VALUES (?, ?, ?, ?, ?, ?)")
           ->execute([$id, $_POST['requester'], $_POST['summary'], $_POST['budget'], $_POST['timeline'], $_POST['resource']]);
        
        // Log decision
        $db->prepare("INSERT INTO audit_logs (project_id, user_id, action, details) VALUES (?, ?, 'CHANGE_REQUEST_CREATED', ?)")
           ->execute([$id, $_SESSION['user_id'], $_POST['summary']]);
    } elseif ($_POST['action'] === 'update_cr') {
        $db->prepare("UPDATE change_requests SET status = ?, approved_by = ? WHERE id = ?")
           ->execute([$_POST['status'], $_SESSION['user_id'], $_POST['cr_id']]);
    }
    header("Location: change_requests.php?project_id=$id");
    exit;
}

$crs = $db->prepare("SELECT * FROM change_requests WHERE project_id = ? ORDER BY created_at DESC");
$crs->execute([$id]);
$requests = $crs->fetchAll();

$pageTitle = "Change Requests: " . escape($project['title']);
require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="project_view.php?id=<?= $id ?>"><?= escape($project['title']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">Scope Control</li>
          </ol>
        </nav>
        <h2 class="mb-0">Change Requests & Scope Control</h2>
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
        <div class="saas-card p-4">
            <h5 class="fw-bold mb-3">Submit Change Request</h5>
            <form method="post">
                <input type="hidden" name="action" value="add_cr">
                <div class="mb-3">
                    <label>Requester (Client/Internal)</label>
                    <input type="text" name="requester" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>Change Summary / Scope</label>
                    <textarea name="summary" class="form-control" rows="3" required></textarea>
                </div>
                <div class="row mb-3">
                    <div class="col-6">
                        <label>Budget Impact (RM)</label>
                        <input type="number" step="0.01" name="budget" class="form-control" value="0.00">
                    </div>
                    <div class="col-6">
                        <label>Timeline (+ Days)</label>
                        <input type="number" name="timeline" class="form-control" value="0">
                    </div>
                </div>
                <div class="mb-3">
                    <label>Resource Impact</label>
                    <input type="text" name="resource" class="form-control" placeholder="e.g. +2 Promoters">
                </div>
                <button type="submit" class="btn btn-primary w-100">Submit Request</button>
            </form>
        </div>
    </div>
    
    <div class="col-md-8 mb-4">
        <div class="saas-card p-4 h-100">
            <h5 class="fw-bold mb-3">Change Log</h5>
            <?php foreach($requests as $r): 
                $badge = 'bg-secondary';
                if($r['status'] == 'Approved') $badge = 'bg-success';
                if($r['status'] == 'Rejected') $badge = 'bg-danger';
            ?>
            <div class="card mb-3 shadow-sm border-0 bg-light">
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <h6 class="fw-bold mb-0">From: <?= escape($r['requester_name']) ?></h6>
                        <span class="badge <?= $badge ?> fs-6"><?= escape($r['status']) ?></span>
                    </div>
                    <p class="mb-2"><?= escape($r['request_summary']) ?></p>
                    <div class="row small text-muted mb-3">
                        <div class="col-4"><i class="fa-solid fa-money-bill"></i> RM <?= number_format($r['budget_impact'], 2) ?></div>
                        <div class="col-4"><i class="fa-solid fa-calendar"></i> <?= $r['timeline_impact_days'] ?> Days</div>
                        <div class="col-4"><i class="fa-solid fa-users"></i> <?= escape($r['resource_impact']?:'None') ?></div>
                    </div>
                    <?php if($r['status'] == 'Pending'): ?>
                    <form method="post" class="d-flex gap-2">
                        <input type="hidden" name="action" value="update_cr">
                        <input type="hidden" name="cr_id" value="<?= $r['id'] ?>">
                        <button type="submit" name="status" value="Approved" class="btn btn-sm btn-success">Approve</button>
                        <button type="submit" name="status" value="Rejected" class="btn btn-sm btn-danger">Reject</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if(empty($requests)) echo "<p class='text-muted'>No scope changes recorded.</p>"; ?>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
