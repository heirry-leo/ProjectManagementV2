<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$db = Database::getInstance()->getConnection();

$id = $_GET['project_id'] ?? 0;
if (!$id) { header("Location: dashboard.php"); exit; }

$stmt = $db->prepare("SELECT title, project_type_id FROM projects WHERE id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();
if (!$project) { header("Location: dashboard.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'add_qa') {
        $stmt = $db->prepare("INSERT INTO quality_checks (project_id, check_category, inspection_datetime, result, remarks, corrective_action, pic_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id, $_POST['category'], $_POST['inspect_date'], $_POST['result'], $_POST['remarks'], $_POST['action'], $_SESSION['user_id']]);
    } elseif ($_POST['action'] === 'save_rehearsal') {
        $stmt = $db->prepare("SELECT id FROM rehearsals WHERE project_id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetch()) {
            $upd = $db->prepare("UPDATE rehearsals SET rehearsal_datetime=?, venue=?, issues_found=?, action_items=?, approval_status=? WHERE project_id=?");
            $upd->execute([$_POST['datetime'], $_POST['venue'], $_POST['issues'], $_POST['actions'], $_POST['status'], $id]);
        } else {
            $ins = $db->prepare("INSERT INTO rehearsals (project_id, rehearsal_datetime, venue, issues_found, action_items, approval_status) VALUES (?, ?, ?, ?, ?, ?)");
            $ins->execute([$id, $_POST['datetime'], $_POST['venue'], $_POST['issues'], $_POST['actions'], $_POST['status']]);
        }
    } elseif ($_POST['action'] === 'save_dismantle') {
        $stmt = $db->prepare("SELECT id FROM dismantling_inventory WHERE project_id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetch()) {
            $upd = $db->prepare("UPDATE dismantling_inventory SET dismantle_datetime=?, headcount=?, packing_status=?, loading_status=?, returned_to_warehouse=?, condition_notes=?, needs_refabrication=? WHERE project_id=?");
            $upd->execute([$_POST['datetime'], (int)$_POST['headcount'], $_POST['packing'], $_POST['loading'], isset($_POST['returned'])?1:0, $_POST['notes'], isset($_POST['refab'])?1:0, $id]);
        } else {
            $ins = $db->prepare("INSERT INTO dismantling_inventory (project_id, dismantle_datetime, headcount, packing_status, loading_status, returned_to_warehouse, condition_notes, needs_refabrication) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $ins->execute([$id, $_POST['datetime'], (int)$_POST['headcount'], $_POST['packing'], $_POST['loading'], isset($_POST['returned'])?1:0, $_POST['notes'], isset($_POST['refab'])?1:0]);
        }
    }
    header("Location: logistics.php?project_id=" . $id);
    exit;
}

// Fetch Data
$qStmt = $db->prepare("SELECT q.*, u.full_name as pic_name FROM quality_checks q LEFT JOIN users u ON q.pic_id = u.id WHERE q.project_id = ? ORDER BY q.inspection_datetime DESC");
$qStmt->execute([$id]);
$qa = $qStmt->fetchAll();

$rStmt = $db->prepare("SELECT * FROM rehearsals WHERE project_id = ?");
$rStmt->execute([$id]);
$reh = $rStmt->fetch() ?: [];

$dStmt = $db->prepare("SELECT * FROM dismantling_inventory WHERE project_id = ?");
$dStmt->execute([$id]);
$dis = $dStmt->fetch() ?: [];

$pageTitle = "Logistics: " . escape($project['title']);
require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="project_view.php?id=<?= $id ?>"><?= escape($project['title']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">Logistics & QA</li>
          </ol>
        </nav>
        <h2 class="mb-0">Setup, QA, Rehearsal & Dismantling</h2>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <ul class="nav nav-tabs flex-wrap">
            <li class="nav-item"><a class="nav-link" href="project_view.php?id=<?= $id ?>">Workflow & Tasks</a></li>
            <li class="nav-item"><a class="nav-link" href="meetings.php?project_id=<?= $id ?>">Meetings & Proposal</a></li>
            <li class="nav-item"><a class="nav-link" href="design.php?project_id=<?= $id ?>">Design</a></li>
            <li class="nav-item"><a class="nav-link" href="procurement.php?project_id=<?= $id ?>">Procurement</a></li>
            <li class="nav-item"><a class="nav-link" href="quotation.php?project_id=<?= $id ?>">Quotation & Approval</a></li>
            <li class="nav-item"><a class="nav-link" href="financials.php?project_id=<?= $id ?>">PO & Financials</a></li>
            <li class="nav-item"><a class="nav-link" href="execution.php?project_id=<?= $id ?>">Execution & Activation</a></li>
            <li class="nav-item"><a class="nav-link" href="hr.php?project_id=<?= $id ?>">HR & Crew</a></li>
            <li class="nav-item"><a class="nav-link active" href="logistics.php?project_id=<?= $id ?>">Logistics & QA</a></li>
            <li class="nav-item"><a class="nav-link" href="closure.php?project_id=<?= $id ?>">Reports & Invoicing</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage == 'ai_insights.php' ? 'active fw-bold' : '' ?>" href="ai_insights.php?project_id=<?= $id ?>"><i class="fa-solid fa-wand-magic-sparkles text-primary"></i> AI Insights</a></li>
</ul>
    </div>
</div>

<div class="row">
    <!-- QA & Setup -->
    <div class="col-md-4 mb-4">
        <div class="saas-card p-4 border-top-0 mb-4">
            <h5 class="fw-bold mb-3">Add Quality Check</h5>
            <form method="post">
                <input type="hidden" name="action" value="add_qa">
                <div class="mb-2">
                    <label>Category</label>
                    <select name="category" class="form-select">
                        <option value="fabrication">Fabrication & Structure</option>
                        <option value="audio">Audio / AV</option>
                        <option value="wiring">Wiring / Cables</option>
                        <option value="safety">Safety</option>
                        <option value="equipment">Equipment</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label>Inspection Time</label>
                    <input type="datetime-local" name="inspect_date" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label>Result</label>
                    <select name="result" class="form-select">
                        <option value="pass">Pass</option>
                        <option value="fail">Fail</option>
                        <option value="rework">Needs Rework</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label>Remarks</label>
                    <input type="text" name="remarks" class="form-control">
                </div>
                <div class="mb-3">
                    <label>Corrective Action (if fail/rework)</label>
                    <input type="text" name="action" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary w-100">Save QA Check</button>
            </form>
        </div>
        
        <div class="saas-card p-4 border-top-0">
            <h5 class="fw-bold mb-3">QA History</h5>
            <?php foreach($qa as $q): ?>
                <div class="card mb-2 bg-light border-0">
                    <div class="card-body py-2 px-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong><?= strtoupper(escape($q['check_category'])) ?></strong>
                            <span class="badge <?= $q['result']=='pass'?'bg-success':'bg-danger' ?>"><?= strtoupper($q['result']) ?></span>
                        </div>
                        <small class="text-muted d-block"><?= escape($q['inspection_datetime']) ?> by <?= escape($q['pic_name']) ?></small>
                        <?php if($q['remarks']) echo "<div class='small mt-1'>".escape($q['remarks'])."</div>"; ?>
                        <?php if($q['corrective_action']) echo "<div class='small text-danger mt-1'>Action: ".escape($q['corrective_action'])."</div>"; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div class="col-md-8">
        <!-- Rehearsal -->
        <?php if ($project['project_type_id'] != 6): // Roadshows skip rehearsal ?>
        <div class="saas-card p-4 border-top-0 mb-4 bg-light border">
            <h5 class="fw-bold mb-3 text-primary">Rehearsal Checklist</h5>
            <form method="post" class="row g-3">
                <input type="hidden" name="action" value="save_rehearsal">
                <div class="col-md-4">
                    <label>Datetime</label>
                    <input type="datetime-local" name="datetime" class="form-control" value="<?= escape($reh['rehearsal_datetime']??'') ?>">
                </div>
                <div class="col-md-4">
                    <label>Venue</label>
                    <input type="text" name="venue" class="form-control" value="<?= escape($reh['venue']??'') ?>">
                </div>
                <div class="col-md-4">
                    <label>Approval Status</label>
                    <select name="status" class="form-select">
                        <option value="pending" <?= ($reh['approval_status']??'')=='pending'?'selected':'' ?>>Pending</option>
                        <option value="approved" <?= ($reh['approval_status']??'')=='approved'?'selected':'' ?>>Approved</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label>Issues Found</label>
                    <textarea name="issues" class="form-control" rows="2"><?= escape($reh['issues_found']??'') ?></textarea>
                </div>
                <div class="col-md-6">
                    <label>Action Items</label>
                    <textarea name="actions" class="form-control" rows="2"><?= escape($reh['action_items']??'') ?></textarea>
                </div>
                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-primary">Save Rehearsal Details</button>
                </div>
            </form>
        </div>
        <?php else: ?>
            <div class="alert alert-info">Rehearsal is skipped for Roadshow project types according to workflow rules.</div>
        <?php endif; ?>
        
        <!-- Dismantling -->
        <div class="saas-card p-4 border-top-0 border-primary border-top border-4">
            <h5 class="fw-bold mb-3 text-primary">Post-Event: Dismantling & Inventory</h5>
            <form method="post" class="row g-3">
                <input type="hidden" name="action" value="save_dismantle">
                <div class="col-md-4">
                    <label>Dismantle Datetime</label>
                    <input type="datetime-local" name="datetime" class="form-control" value="<?= escape($dis['dismantle_datetime']??'') ?>">
                </div>
                <div class="col-md-4">
                    <label>Crew Headcount</label>
                    <input type="number" name="headcount" class="form-control" value="<?= escape($dis['headcount']??'0') ?>">
                </div>
                <div class="col-md-2">
                    <label>Packing</label>
                    <select name="packing" class="form-select">
                        <?php foreach(['pending','in_progress','completed'] as $s): ?>
                        <option value="<?= $s ?>" <?= ($dis['packing_status']??'')==$s?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label>Loading</label>
                    <select name="loading" class="form-select">
                        <?php foreach(['pending','in_progress','completed'] as $s): ?>
                        <option value="<?= $s ?>" <?= ($dis['loading_status']??'')==$s?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-6 mt-4">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="returned" id="returned" <?= !empty($dis['returned_to_warehouse'])?'checked':'' ?>>
                        <label class="form-check-label fw-bold" for="returned">Returned to Warehouse & Counted</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="refab" id="refab" <?= !empty($dis['needs_refabrication'])?'checked':'' ?>>
                        <label class="form-check-label text-danger" for="refab">Requires re-fabrication for next event</label>
                    </div>
                </div>
                <div class="col-md-6 mt-4">
                    <label>Condition Notes / Missing Stock</label>
                    <textarea name="notes" class="form-control" rows="2"><?= escape($dis['condition_notes']??'') ?></textarea>
                </div>
                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-primary">Save Dismantling</button>
                </div>
            </form>
        </div>
        
    </div>
</div>

<?php 
// Inject tabs securely 
$content = ob_get_clean(); 
require_once 'update_tabs.php'; // ensure this file updates logistics.php properly if missing
// Wait, the update_tabs was already run. The placeholder is there. Let's just output the page.
?>
