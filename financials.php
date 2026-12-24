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
    if ($_POST['action'] === 'save_financials') {
        $stmt = $db->prepare("SELECT id FROM financials WHERE project_id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetch()) {
            $upd = $db->prepare("UPDATE financials SET po_number=?, po_amount=?, po_date=?, po_received_date=?, po_attachment=?, so_onedrive_link=?, planned_budget=?, actual_spend=? WHERE project_id=?");
            $upd->execute([
                $_POST['po_number'], $_POST['po_amount'] ?: 0, $_POST['po_date'] ?: null, $_POST['po_received_date'] ?: null,
                $_POST['po_attachment'], $_POST['so_onedrive_link'], $_POST['planned_budget'] ?: 0, $_POST['actual_spend'] ?: 0, $id
            ]);
        } else {
            $ins = $db->prepare("INSERT INTO financials (project_id, po_number, po_amount, po_date, po_received_date, po_attachment, so_onedrive_link, planned_budget, actual_spend) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $ins->execute([
                $id, $_POST['po_number'], $_POST['po_amount'] ?: 0, $_POST['po_date'] ?: null, $_POST['po_received_date'] ?: null,
                $_POST['po_attachment'], $_POST['so_onedrive_link'], $_POST['planned_budget'] ?: 0, $_POST['actual_spend'] ?: 0
            ]);
        }
    }
    header("Location: financials.php?project_id=" . $id);
    exit;
}

$fStmt = $db->prepare("SELECT * FROM financials WHERE project_id = ?");
$fStmt->execute([$id]);
$fin = $fStmt->fetch() ?: [];

// Get the latest signed quotation to prepopulate if PO amount is missing
if (empty($fin['po_amount'])) {
    $qStmt = $db->prepare("SELECT amount FROM quotations WHERE project_id = ? AND status = 'signed' ORDER BY id DESC LIMIT 1");
    $qStmt->execute([$id]);
    $fin['po_amount'] = $qStmt->fetchColumn() ?: 0;
}

$pageTitle = "Financials: " . escape($project['title']);
require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="project_view.php?id=<?= $id ?>"><?= escape($project['title']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">PO & Financials</li>
          </ol>
        </nav>
        <h2 class="mb-0">PO & Financial Tracking</h2>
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
            <li class="nav-item"><a class="nav-link active" href="financials.php?project_id=<?= $id ?>">PO & Financials</a></li>
            <li class="nav-item"><a class="nav-link" href="execution.php?project_id=<?= $id ?>">Execution & Activation</a></li>
            <li class="nav-item"><a class="nav-link" href="hr.php?project_id=<?= $id ?>">HR & Crew</a></li>
            <li class="nav-item"><a class="nav-link" href="logistics.php?project_id=<?= $id ?>">Logistics & QA</a></li>
            <li class="nav-item"><a class="nav-link" href="closure.php?project_id=<?= $id ?>">Reports & Invoicing</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage == 'ai_insights.php' ? 'active fw-bold' : '' ?>" href="ai_insights.php?project_id=<?= $id ?>"><i class="fa-solid fa-wand-magic-sparkles text-primary"></i> AI Insights</a></li>
</ul>
    </div>
</div>

<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="saas-card p-4 border-top-0">
            <form method="post">
                <input type="hidden" name="action" value="save_financials">
                
                <h5 class="fw-bold mb-3 text-primary">Purchase Order (PO) Details</h5>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label>PO Number</label>
                        <input type="text" name="po_number" class="form-control" value="<?= escape($fin['po_number'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label>PO Amount (MYR)</label>
                        <input type="number" step="0.01" name="po_amount" class="form-control" value="<?= escape($fin['po_amount'] ?? '') ?>">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label>PO Date (from client)</label>
                        <input type="date" name="po_date" class="form-control" value="<?= escape($fin['po_date'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label>PO Received Date (by us)</label>
                        <input type="date" name="po_received_date" class="form-control" value="<?= escape($fin['po_received_date'] ?? '') ?>">
                    </div>
                </div>
                <div class="mb-4">
                    <label>PO Attachment Link</label>
                    <input type="url" name="po_attachment" class="form-control" value="<?= escape($fin['po_attachment'] ?? '') ?>">
                </div>
                
                <hr>

                <h5 class="fw-bold mb-3 text-primary mt-4">SO VS PLAN</h5>
                <div class="mb-3">
                    <label>SO OneDrive Link</label>
                    <input type="url" name="so_onedrive_link" class="form-control" value="<?= escape($fin['so_onedrive_link'] ?? '') ?>">
                    <small class="text-muted">SO is spending control.</small>
                </div>
                <div class="row mb-4">
                    <div class="col-md-6">
                        <label>Planned Budget (MYR)</label>
                        <input type="number" step="0.01" name="planned_budget" class="form-control text-primary fw-bold" value="<?= escape($fin['planned_budget'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label>Actual Spend (MYR)</label>
                        <input type="number" step="0.01" name="actual_spend" class="form-control text-danger fw-bold" value="<?= escape($fin['actual_spend'] ?? '') ?>">
                    </div>
                </div>
                
                <?php 
                $planned = $fin['planned_budget'] ?? 0;
                $actual = $fin['actual_spend'] ?? 0;
                $variance = $planned - $actual;
                ?>
                <div class="alert <?= $variance >= 0 ? 'alert-success' : 'alert-danger' ?>">
                    <strong>Budget Variance:</strong> RM <?= number_format($variance, 2) ?> 
                    (<?= $variance >= 0 ? 'Under Budget' : 'Over Budget' ?>)
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 mt-2">Save Financial Details</button>
            </form>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
