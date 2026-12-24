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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'add_design') {
        $stmt = $db->prepare("INSERT INTO designs (project_id, design_requirement, sketchup_link, working_file_link, version_number) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$id, $_POST['requirement'], $_POST['sketchup_link'], $_POST['working_file_link'], $_POST['version']]);
    } elseif ($_POST['action'] === 'update_status') {
        $stmt = $db->prepare("UPDATE designs SET status = ?, client_feedback = ? WHERE id = ? AND project_id = ?");
        $stmt->execute([$_POST['status'], $_POST['client_feedback'], $_POST['design_id'], $id]);
    }
    header("Location: design.php?project_id=" . $id);
    exit;
}

// Fetch Designs
$dStmt = $db->prepare("SELECT * FROM designs WHERE project_id = ? ORDER BY version_number DESC");
$dStmt->execute([$id]);
$designs = $dStmt->fetchAll();

$pageTitle = "Design: " . escape($project['title']);
require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="project_view.php?id=<?= $id ?>"><?= escape($project['title']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">Design</li>
          </ol>
        </nav>
        <h2 class="mb-0">Design & Sketchup</h2>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <ul class="nav nav-tabs flex-wrap">
            <li class="nav-item"><a class="nav-link" href="project_view.php?id=<?= $id ?>">Workflow & Tasks</a></li>
            <li class="nav-item"><a class="nav-link" href="meetings.php?project_id=<?= $id ?>">Meetings & Proposal</a></li>
            <li class="nav-item"><a class="nav-link active" href="design.php?project_id=<?= $id ?>">Design</a></li>
            <li class="nav-item"><a class="nav-link" href="procurement.php?project_id=<?= $id ?>">Procurement</a></li>
            <li class="nav-item"><a class="nav-link" href="quotation.php?project_id=<?= $id ?>">Quotation & Approval</a></li>
            <li class="nav-item"><a class="nav-link" href="financials.php?project_id=<?= $id ?>">PO & Financials</a></li>
            <li class="nav-item"><a class="nav-link" href="execution.php?project_id=<?= $id ?>">Execution & Activation</a></li>
            <li class="nav-item"><a class="nav-link" href="hr.php?project_id=<?= $id ?>">HR & Crew</a></li>
            <li class="nav-item"><a class="nav-link" href="logistics.php?project_id=<?= $id ?>">Logistics & QA</a></li>
            <li class="nav-item"><a class="nav-link" href="closure.php?project_id=<?= $id ?>">Reports & Invoicing</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage == 'ai_insights.php' ? 'active fw-bold' : '' ?>" href="ai_insights.php?project_id=<?= $id ?>"><i class="fa-solid fa-wand-magic-sparkles text-primary"></i> AI Insights</a></li>
</ul>
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="saas-card p-4 h-100 border-top-0">
            <h5 class="fw-bold mb-4">Submit New Version</h5>
            <form method="post">
                <input type="hidden" name="action" value="add_design">
                <div class="mb-3">
                    <label>Version Number</label>
                    <input type="number" name="version" class="form-control" value="<?= count($designs) + 1 ?>" required>
                </div>
                <div class="mb-3">
                    <label>Design Requirement / Notes</label>
                    <textarea name="requirement" class="form-control" rows="3"></textarea>
                </div>
                <div class="mb-3">
                    <label>Sketchup / Picture Idea Link</label>
                    <input type="url" name="sketchup_link" class="form-control">
                </div>
                <div class="mb-3">
                    <label>Working File Link</label>
                    <input type="url" name="working_file_link" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary w-100">Submit Design Version</button>
            </form>
        </div>
    </div>
    
    <div class="col-md-8 mb-4">
        <div class="saas-card p-4 h-100 border-top-0">
            <h5 class="fw-bold mb-4">Version History</h5>
            <?php foreach($designs as $d): ?>
                <div class="card mb-3 shadow-sm border-0 bg-light">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0 fw-bold">Version <?= $d['version_number'] ?></h6>
                            <span class="badge <?= $d['status']=='approved'?'bg-success':($d['status']=='rejected'?'bg-danger':'bg-warning text-dark') ?>"><?= strtoupper($d['status']) ?></span>
                        </div>
                        <p class="small text-muted mb-2"><?= escape($d['design_requirement']) ?></p>
                        
                        <div class="mb-3">
                            <?php if($d['sketchup_link']): ?>
                                <a href="<?= escape($d['sketchup_link']) ?>" target="_blank" class="badge bg-primary text-decoration-none me-2"><i class="fa-solid fa-link"></i> Sketchup</a>
                            <?php endif; ?>
                            <?php if($d['working_file_link']): ?>
                                <a href="<?= escape($d['working_file_link']) ?>" target="_blank" class="badge bg-secondary text-decoration-none"><i class="fa-solid fa-file"></i> Working File</a>
                            <?php endif; ?>
                        </div>
                        
                        <form method="post" class="mt-3 border-top pt-3">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="design_id" value="<?= $d['id'] ?>">
                            <div class="row">
                                <div class="col-md-8">
                                    <input type="text" name="client_feedback" class="form-control form-control-sm" placeholder="Client feedback..." value="<?= escape($d['client_feedback']) ?>">
                                </div>
                                <div class="col-md-4 d-flex">
                                    <select name="status" class="form-select form-select-sm me-2">
                                        <option value="draft" <?= $d['status']=='draft'?'selected':'' ?>>Draft</option>
                                        <option value="review" <?= $d['status']=='review'?'selected':'' ?>>Review</option>
                                        <option value="approved" <?= $d['status']=='approved'?'selected':'' ?>>Approved</option>
                                        <option value="rejected" <?= $d['status']=='rejected'?'selected':'' ?>>Rejected</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Update</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if(empty($designs)): ?>
                <p class="text-muted">No design versions created yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
