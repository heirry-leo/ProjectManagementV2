<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireLogin();
if (!hasRole('Super Admin')) { header("Location: dashboard.php"); exit; }

$db = Database::getInstance()->getConnection();
$pageTitle = "Data Quality";

// Data Quality Scans
$dq = [];

// 1. Missing Event Dates
$stmt = $db->query("SELECT id, title FROM projects WHERE event_start_date IS NULL OR event_start_date = '0000-00-00'");
$dq['missing_dates'] = $stmt->fetchAll();

// 2. Tasks without owner
$stmt = $db->query("SELECT pt.id, pt.title, p.title as ptitle, p.id as pid FROM project_tasks pt JOIN projects p ON pt.project_id=p.id WHERE pt.assigned_to IS NULL AND pt.status != 'COMPLETED'");
$dq['orphaned_tasks'] = $stmt->fetchAll();

// 3. Projects without Quotation but have PO
$stmt = $db->query("
    SELECT p.id, p.title 
    FROM projects p 
    JOIN financials f ON p.id = f.project_id 
    WHERE f.po_received_date IS NOT NULL 
    AND p.id NOT IN (SELECT project_id FROM quotations WHERE status = 'signed')
");
$dq['orphan_po'] = $stmt->fetchAll();

require 'includes/header.php';
?>
<h2 class="mb-4">Data Quality & Integrity Dashboard</h2>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="saas-card p-4 h-100 border-danger border-2">
            <h5 class="fw-bold text-danger mb-3">Missing Event Dates <span class="badge bg-danger rounded-pill"><?= count($dq['missing_dates']) ?></span></h5>
            <div class="list-group">
                <?php foreach($dq['missing_dates'] as $d): ?>
                <a href="project_view.php?id=<?= $d['id'] ?>" class="list-group-item list-group-item-action text-danger">
                    <?= escape($d['title']) ?> (Click to fix)
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="saas-card p-4 h-100 border-warning border-2">
            <h5 class="fw-bold text-warning mb-3">Unassigned Tasks <span class="badge bg-warning text-dark rounded-pill"><?= count($dq['orphaned_tasks']) ?></span></h5>
            <div class="list-group">
                <?php foreach($dq['orphaned_tasks'] as $d): ?>
                <a href="project_view.php?id=<?= $d['pid'] ?>" class="list-group-item list-group-item-action text-dark">
                    <?= escape($d['title']) ?> <small class="text-muted d-block">in <?= escape($d['ptitle']) ?></small>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="saas-card p-4 h-100 border-primary border-2">
            <h5 class="fw-bold text-primary mb-3">PO Without Signed Quote <span class="badge bg-primary rounded-pill"><?= count($dq['orphan_po']) ?></span></h5>
            <div class="list-group">
                <?php foreach($dq['orphan_po'] as $d): ?>
                <a href="quotation.php?project_id=<?= $d['id'] ?>" class="list-group-item list-group-item-action text-primary">
                    <?= escape($d['title']) ?> (Generate Quote)
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
