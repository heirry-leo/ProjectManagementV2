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
    if ($_POST['action'] === 'save_quotation') {
        $stmt = $db->prepare("INSERT INTO quotations (project_id, quotation_number, amount, version_number, status, pic_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id, $_POST['quotation_number'], $_POST['amount'], $_POST['version'], $_POST['status'], $_SESSION['user_id']]);
    } elseif ($_POST['action'] === 'gd_approve') {
        $stmt = $db->prepare("UPDATE quotations SET status = ?, gd_approval_by = ?, revision_reason = ? WHERE id = ? AND project_id = ?");
        $stmt->execute([$_POST['status'], $_SESSION['user_id'], $_POST['revision_reason'], $_POST['quotation_id'], $id]);
    } elseif ($_POST['action'] === 'mark_signed') {
        $stmt = $db->prepare("UPDATE quotations SET status = 'signed', signed_date = CURDATE() WHERE id = ? AND project_id = ?");
        $stmt->execute([$_POST['quotation_id'], $id]);
    }
    header("Location: quotation.php?project_id=" . $id);
    exit;
}

// Fetch Quotations
$qStmt = $db->prepare("SELECT q.*, u.full_name as approver_name FROM quotations q LEFT JOIN users u ON q.gd_approval_by = u.id WHERE q.project_id = ? ORDER BY q.version_number DESC");
$qStmt->execute([$id]);
$quotations = $qStmt->fetchAll();

$pageTitle = "Quotation: " . escape($project['title']);
require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="project_view.php?id=<?= $id ?>"><?= escape($project['title']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">Quotation & Approval</li>
          </ol>
        </nav>
        <h2 class="mb-0">Quotation Management</h2>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <ul class="nav nav-tabs flex-wrap">
            <li class="nav-item"><a class="nav-link" href="project_view.php?id=<?= $id ?>">Workflow & Tasks</a></li>
            <li class="nav-item"><a class="nav-link" href="meetings.php?project_id=<?= $id ?>">Meetings & Proposal</a></li>
            <li class="nav-item"><a class="nav-link" href="design.php?project_id=<?= $id ?>">Design</a></li>
            <li class="nav-item"><a class="nav-link" href="procurement.php?project_id=<?= $id ?>">Procurement</a></li>
            <li class="nav-item"><a class="nav-link active" href="quotation.php?project_id=<?= $id ?>">Quotation & Approval</a></li>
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
            <h5 class="fw-bold mb-4">Create New Quotation Version</h5>
            <form method="post">
                <input type="hidden" name="action" value="save_quotation">
                <div class="mb-3">
                    <label>Version Number</label>
                    <input type="number" name="version" class="form-control" value="<?= count($quotations) + 1 ?>" required>
                </div>
                <div class="mb-3">
                    <label>Quotation Number</label>
                    <input type="text" name="quotation_number" class="form-control">
                </div>
                <div class="mb-3">
                    <label>Amount (MYR)</label>
                    <input type="number" step="0.01" name="amount" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>Status</label>
                    <select name="status" class="form-select">
                        <option value="draft">Draft</option>
                        <option value="pending_gd_approval">Pending GD Approval</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary w-100">Save Quotation</button>
            </form>
        </div>
    </div>
    
    <div class="col-md-8 mb-4">
        <div class="saas-card p-4 h-100 border-top-0">
            <h5 class="fw-bold mb-4">Quotation History</h5>
            <?php foreach($quotations as $q): ?>
                <div class="card mb-3 shadow-sm border-0 bg-light">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0 fw-bold">Version <?= $q['version_number'] ?> - <?= escape($q['quotation_number']) ?></h6>
                            <?php
                            $badge = 'bg-secondary';
                            if($q['status']=='approved') $badge = 'bg-primary';
                            if($q['status']=='sent_to_client') $badge = 'bg-info text-dark';
                            if($q['status']=='signed') $badge = 'bg-success';
                            if($q['status']=='rejected') $badge = 'bg-danger';
                            if($q['status']=='pending_gd_approval') $badge = 'bg-warning text-dark';
                            ?>
                            <span class="badge <?= $badge ?>"><?= strtoupper($q['status']) ?></span>
                        </div>
                        <h4 class="text-primary mb-3">RM <?= number_format($q['amount'], 2) ?></h4>
                        
                        <?php if($q['status'] == 'pending_gd_approval'): ?>
                            <!-- GD Approval Section -->
                            <form method="post" class="mt-3 border-top pt-3">
                                <input type="hidden" name="action" value="gd_approve">
                                <input type="hidden" name="quotation_id" value="<?= $q['id'] ?>">
                                <div class="row">
                                    <div class="col-md-7">
                                        <input type="text" name="revision_reason" class="form-control form-control-sm" placeholder="Reason (if rejected/revised)...">
                                    </div>
                                    <div class="col-md-5 d-flex">
                                        <select name="status" class="form-select form-select-sm me-2">
                                            <option value="approved">Approve</option>
                                            <option value="rejected">Reject / Revise</option>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-primary">Submit</button>
                                    </div>
                                </div>
                            </form>
                        <?php else: ?>
                            <?php if($q['revision_reason']): ?>
                                <p class="text-danger small"><i class="fa-solid fa-circle-exclamation"></i> <?= escape($q['revision_reason']) ?></p>
                            <?php endif; ?>
                            
                            <?php if($q['status'] == 'approved' || $q['status'] == 'sent_to_client'): ?>
                                <div class="mt-3 border-top pt-3 d-flex gap-2">
                                    <form method="post">
                                        <input type="hidden" name="action" value="gd_approve">
                                        <input type="hidden" name="quotation_id" value="<?= $q['id'] ?>">
                                        <input type="hidden" name="status" value="sent_to_client">
                                        <button type="submit" class="btn btn-sm btn-outline-info">Mark as Sent to Client</button>
                                    </form>
                                    <form method="post">
                                        <input type="hidden" name="action" value="mark_signed">
                                        <input type="hidden" name="quotation_id" value="<?= $q['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-success">Mark as Signed!</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                            
                            <?php if($q['status'] == 'signed'): ?>
                                <p class="text-success fw-bold mt-2"><i class="fa-solid fa-check"></i> Signed on <?= escape($q['signed_date']) ?></p>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if(empty($quotations)): ?>
                <p class="text-muted">No quotations generated yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
