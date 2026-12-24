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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['type'])) {
    if ($_POST['type'] === 'issue') {
        $db->prepare("INSERT INTO issues (project_id, description, severity, owner_id) VALUES (?, ?, ?, ?)")
           ->execute([$id, $_POST['description'], $_POST['severity'], $_SESSION['user_id']]);
    } elseif ($_POST['type'] === 'risk') {
        $db->prepare("INSERT INTO risks (project_id, description, probability, impact, mitigation) VALUES (?, ?, ?, ?, ?)")
           ->execute([$id, $_POST['description'], $_POST['probability'], $_POST['impact'], $_POST['mitigation']]);
    } elseif ($_POST['type'] === 'decision') {
        $db->prepare("INSERT INTO decision_log (project_id, decision, impact, pic_id) VALUES (?, ?, ?, ?)")
           ->execute([$id, $_POST['description'], $_POST['impact'], $_SESSION['user_id']]);
    }
    header("Location: issue_risk_log.php?project_id=$id");
    exit;
}

$issues = $db->prepare("SELECT * FROM issues WHERE project_id = ? ORDER BY created_at DESC")->execute([$id]) ? $db->prepare("SELECT * FROM issues WHERE project_id = ? ORDER BY created_at DESC") : null;
if($issues) { $issues->execute([$id]); $issues = $issues->fetchAll(); } else { $issues = []; }

$risks = $db->prepare("SELECT * FROM risks WHERE project_id = ? ORDER BY created_at DESC")->execute([$id]) ? $db->prepare("SELECT * FROM risks WHERE project_id = ? ORDER BY created_at DESC") : null;
if($risks) { $risks->execute([$id]); $risks = $risks->fetchAll(); } else { $risks = []; }

$decisions = $db->prepare("SELECT * FROM decision_log WHERE project_id = ? ORDER BY created_at DESC")->execute([$id]) ? $db->prepare("SELECT * FROM decision_log WHERE project_id = ? ORDER BY created_at DESC") : null;
if($decisions) { $decisions->execute([$id]); $decisions = $decisions->fetchAll(); } else { $decisions = []; }


$pageTitle = "Logs: " . escape($project['title']);
require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="project_view.php?id=<?= $id ?>"><?= escape($project['title']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">Issues & Risks</li>
          </ol>
        </nav>
        <h2 class="mb-0">Issues, Risks & Decisions</h2>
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
    <!-- ISSUES -->
    <div class="col-md-4 mb-4">
        <div class="saas-card p-4 h-100 border-danger border-2 border-top-0">
            <h5 class="fw-bold text-danger mb-3">Live Issues</h5>
            <form method="post" class="mb-4 bg-light p-3 rounded">
                <input type="hidden" name="type" value="issue">
                <textarea name="description" class="form-control mb-2" placeholder="Describe issue..." required></textarea>
                <select name="severity" class="form-select mb-2">
                    <option value="Medium">Medium</option>
                    <option value="High">High</option>
                    <option value="Critical">Critical</option>
                </select>
                <button type="submit" class="btn btn-sm btn-danger w-100">Log Issue</button>
            </form>
            <div class="list-group">
                <?php foreach($issues as $i): ?>
                <div class="list-group-item">
                    <span class="badge bg-danger mb-1"><?= escape($i['severity']) ?></span>
                    <p class="mb-1 small"><?= escape($i['description']) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- RISKS -->
    <div class="col-md-4 mb-4">
        <div class="saas-card p-4 h-100 border-warning border-2 border-top-0">
            <h5 class="fw-bold text-warning mb-3">Risk Register</h5>
            <form method="post" class="mb-4 bg-light p-3 rounded">
                <input type="hidden" name="type" value="risk">
                <textarea name="description" class="form-control mb-2" placeholder="Identify risk..." required></textarea>
                <div class="d-flex gap-2 mb-2">
                    <select name="probability" class="form-select form-select-sm"><option>High Prob.</option><option>Med Prob.</option></select>
                    <select name="impact" class="form-select form-select-sm"><option>High Impact</option><option>Med Impact</option></select>
                </div>
                <input type="text" name="mitigation" class="form-control form-control-sm mb-2" placeholder="Mitigation plan">
                <button type="submit" class="btn btn-sm btn-warning w-100">Add Risk</button>
            </form>
            <div class="list-group">
                <?php foreach($risks as $r): ?>
                <div class="list-group-item">
                    <p class="mb-1 fw-bold small"><?= escape($r['description']) ?></p>
                    <small class="text-muted fst-italic">Mitigation: <?= escape($r['mitigation']) ?></small>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- DECISIONS -->
    <div class="col-md-4 mb-4">
        <div class="saas-card p-4 h-100 border-primary border-2 border-top-0">
            <h5 class="fw-bold text-primary mb-3">Decision Log</h5>
            <form method="post" class="mb-4 bg-light p-3 rounded">
                <input type="hidden" name="type" value="decision">
                <textarea name="description" class="form-control mb-2" placeholder="What was decided?" required></textarea>
                <input type="text" name="impact" class="form-control form-control-sm mb-2" placeholder="Impact (e.g. +RM500)">
                <button type="submit" class="btn btn-sm btn-primary w-100">Log Decision</button>
            </form>
            <div class="list-group">
                <?php foreach($decisions as $d): ?>
                <div class="list-group-item">
                    <p class="mb-1 small"><?= escape($d['decision']) ?></p>
                    <small class="text-muted border p-1 d-inline-block mt-1">Impact: <?= escape($d['impact']) ?></small>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
