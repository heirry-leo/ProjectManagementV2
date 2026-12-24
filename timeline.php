<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$db = Database::getInstance()->getConnection();

$id = $_GET['id'] ?? 0;
if (!$id) { header("Location: dashboard.php"); exit; }

$stmt = $db->prepare("SELECT title, project_type_id FROM projects WHERE id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();
if (!$project) { header("Location: dashboard.php"); exit; }

$pageTitle = "Timeline: " . escape($project['title']);
require 'includes/header.php';

// Fetch stages dynamically
$sStmt = $db->prepare("SELECT * FROM workflow_stages WHERE project_type_id = ? ORDER BY sequence_order ASC");
$sStmt->execute([$project['project_type_id']]);
$stages = $sStmt->fetchAll();

// Check progress of tasks within those stages
// This requires joining task_templates to see which stage the task belongs to
$tStmt = $db->prepare("
    SELECT pt.status, tt.workflow_stage_id 
    FROM project_tasks pt
    JOIN task_templates tt ON pt.task_template_id = tt.id
    WHERE pt.project_id = ?
");
$tStmt->execute([$id]);
$tasks = $tStmt->fetchAll();

$stageProgress = [];
foreach($stages as $s) {
    $stageProgress[$s['id']] = ['total'=>0, 'done'=>0];
}
foreach($tasks as $t) {
    if(isset($stageProgress[$t['workflow_stage_id']])) {
        $stageProgress[$t['workflow_stage_id']]['total']++;
        if($t['status'] == 'COMPLETED') $stageProgress[$t['workflow_stage_id']]['done']++;
    }
}
?>
<style>
.timeline-track { position: relative; padding-left: 3rem; }
.timeline-track::before {
    content: ''; position: absolute; left: 1.25rem; top: 0; bottom: 0; width: 4px; background: #e9ecef;
}
.timeline-node { position: relative; margin-bottom: 2rem; }
.timeline-dot {
    position: absolute; left: -2.35rem; width: 24px; height: 24px; border-radius: 50%;
    background: #fff; border: 4px solid #primary; z-index: 1;
}
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="project_view.php?id=<?= $id ?>"><?= escape($project['title']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">Timeline</li>
          </ol>
        </nav>
        <h2 class="mb-0">Project Timeline</h2>
    </div>
</div>

<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="saas-card p-5">
            <div class="timeline-track">
                
                <div class="timeline-node">
                    <div class="timeline-dot border-success bg-success"></div>
                    <h5 class="fw-bold text-success mb-1">PROJECT CREATED</h5>
                    <small class="text-muted">Initiation phase.</small>
                </div>
                
                <?php foreach($stages as $stage): 
                    $stat = $stageProgress[$stage['id']];
                    $pct = $stat['total'] > 0 ? round(($stat['done']/$stat['total'])*100) : 0;
                    $isDone = ($pct == 100 && $stat['total'] > 0);
                    $color = $isDone ? 'success' : ($pct > 0 ? 'primary' : 'secondary');
                ?>
                <div class="timeline-node">
                    <div class="timeline-dot border-<?= $color ?> <?= $isDone ? 'bg-success':'' ?>"></div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="fw-bold text-<?= $color ?> mb-0"><?= strtoupper(escape($stage['name'])) ?></h5>
                        <span class="badge bg-light text-dark"><?= $pct ?>%</span>
                    </div>
                    <?php if($stat['total'] == 0): ?>
                        <small class="text-muted fst-italic">No mandatory tasks in this phase.</small>
                    <?php else: ?>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-<?= $color ?>" style="width: <?= $pct ?>%"></div>
                        </div>
                        <small class="text-muted mt-1 d-block"><?= $stat['done'] ?> / <?= $stat['total'] ?> Tasks Completed</small>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                
                <div class="timeline-node mb-0">
                    <div class="timeline-dot border-secondary"></div>
                    <h5 class="fw-bold text-secondary mb-1">PROJECT ENDED</h5>
                    <small class="text-muted">Awaiting final closure.</small>
                </div>

            </div>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
