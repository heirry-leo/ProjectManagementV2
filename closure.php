<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$db = Database::getInstance()->getConnection();

$id = $_GET['project_id'] ?? 0;
if (!$id) { header("Location: dashboard.php"); exit; }

$stmt = $db->prepare("SELECT title, project_type_id, status_id FROM projects WHERE id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();
if (!$project) { header("Location: dashboard.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'add_report') {
        $stmt = $db->prepare("INSERT INTO reports (project_id, report_type, report_link, submitted_date, submitted_by) VALUES (?, ?, ?, CURDATE(), ?)");
        $stmt->execute([$id, $_POST['report_type'], $_POST['report_link'], $_SESSION['user_id']]);
    } elseif ($_POST['action'] === 'add_invoice') {
        $stmt = $db->prepare("INSERT INTO invoices (project_id, invoice_number, amount, invoice_date, payment_term, due_date, outstanding_amount) VALUES (?, ?, ?, ?, ?, DATE_ADD(?, INTERVAL ? DAY), ?)");
        $stmt->execute([$id, $_POST['invoice_number'], $_POST['amount'], $_POST['invoice_date'], $_POST['payment_term'], $_POST['invoice_date'], $_POST['payment_term'], $_POST['amount']]);
    } elseif ($_POST['action'] === 'update_payment') {
        $stmt = $db->prepare("UPDATE invoices SET payment_status=?, payment_date=?, outstanding_amount=?, late_charge=? WHERE id=?");
        $stmt->execute([$_POST['payment_status'], $_POST['payment_date']?:null, $_POST['outstanding'], $_POST['late_charge'], $_POST['invoice_id']]);
    } elseif ($_POST['action'] === 'close_project') {
        $db->prepare("UPDATE projects SET status_id = (SELECT id FROM project_statuses WHERE name='COMPLETED') WHERE id=?")->execute([$id]);
    }
    header("Location: closure.php?project_id=" . $id);
    exit;
}

// Fetch Reports
$rpStmt = $db->prepare("SELECT r.*, u.full_name as submitter FROM reports r JOIN users u ON r.submitted_by=u.id WHERE r.project_id = ? ORDER BY r.submitted_date DESC");
$rpStmt->execute([$id]);
$reports = $rpStmt->fetchAll();

// Fetch Invoices
$invStmt = $db->prepare("SELECT * FROM invoices WHERE project_id = ? ORDER BY invoice_date DESC");
$invStmt->execute([$id]);
$invoices = $invStmt->fetchAll();

$pageTitle = "Closure & Invoicing: " . escape($project['title']);
require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="project_view.php?id=<?= $id ?>"><?= escape($project['title']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">Reports & Invoicing</li>
          </ol>
        </nav>
        <h2 class="mb-0">Project Closure</h2>
    </div>
    <?php if ($project['status_id'] != 12): ?>
        <form method="post" onsubmit="return confirm('Are you sure you want to mark this project as ENDED/COMPLETED? Ensure all payments and reports are done.');">
            <input type="hidden" name="action" value="close_project">
            <button class="btn btn-success"><i class="fa-solid fa-flag-checkered"></i> Mark Project Ended</button>
        </form>
    <?php else: ?>
        <span class="badge bg-success fs-5 p-2"><i class="fa-solid fa-check-circle"></i> PROJECT COMPLETED</span>
    <?php endif; ?>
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
            <li class="nav-item"><a class="nav-link" href="logistics.php?project_id=<?= $id ?>">Logistics & QA</a></li>
            <li class="nav-item"><a class="nav-link active" href="closure.php?project_id=<?= $id ?>">Reports & Invoicing</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage == 'ai_insights.php' ? 'active fw-bold' : '' ?>" href="ai_insights.php?project_id=<?= $id ?>"><i class="fa-solid fa-wand-magic-sparkles text-primary"></i> AI Insights</a></li>
</ul>
    </div>
</div>

<div class="row">
    <!-- Reports -->
    <div class="col-md-4 mb-4">
        <div class="saas-card p-4 border-top-0 mb-4">
            <h5 class="fw-bold mb-3">Submit Report</h5>
            <form method="post">
                <input type="hidden" name="action" value="add_report">
                <div class="mb-3">
                    <label>Report Type</label>
                    <select name="report_type" class="form-select">
                        <option value="weekly_wip">Weekly WIP</option>
                        <option value="activation">Activation Report</option>
                        <option value="postmortem">Postmortem</option>
                        <option value="closure">Closure Report</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label>OneDrive Link</label>
                    <input type="url" name="report_link" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Submit Report</button>
            </form>
        </div>
        
        <div class="saas-card p-4 border-top-0 bg-light">
            <h5 class="fw-bold mb-3">Submitted Reports</h5>
            <?php foreach($reports as $r): ?>
                <div class="card mb-2 border-0 shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between">
                            <strong><?= strtoupper(str_replace('_',' ',escape($r['report_type']))) ?></strong>
                            <a href="<?= escape($r['report_link']) ?>" target="_blank" class="badge bg-primary text-decoration-none">Open Link</a>
                        </div>
                        <small class="text-muted"><?= escape($r['submitted_date']) ?> by <?= escape($r['submitter']) ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if(empty($reports)) echo "<p class='text-muted small'>No reports submitted.</p>"; ?>
        </div>
    </div>
    
    <!-- Invoicing & Payments -->
    <div class="col-md-8 mb-4">
        <div class="saas-card p-4 border-top-0 mb-4">
            <h5 class="fw-bold mb-3 text-primary">Issue Invoice</h5>
            <form method="post" class="row g-3">
                <input type="hidden" name="action" value="add_invoice">
                <div class="col-md-3">
                    <label>Invoice No.</label>
                    <input type="text" name="invoice_number" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label>Amount (MYR)</label>
                    <input type="number" step="0.01" name="amount" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label>Invoice Date</label>
                    <input type="date" name="invoice_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-3">
                    <label>Term (Days)</label>
                    <select name="payment_term" class="form-select">
                        <option value="30">30 Days</option>
                        <option value="60">60 Days</option>
                        <option value="90">90 Days</option>
                    </select>
                </div>
                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-primary">Create Invoice</button>
                </div>
            </form>
        </div>
        
        <?php foreach($invoices as $inv): ?>
        <div class="saas-card p-4 border-top-0 mb-3 bg-light border">
            <div class="d-flex justify-content-between mb-3">
                <h5 class="fw-bold mb-0">Invoice #<?= escape($inv['invoice_number']) ?></h5>
                <?php
                $bdg = 'bg-secondary';
                if($inv['payment_status']=='paid') $bdg='bg-success';
                if($inv['payment_status']=='overdue') $bdg='bg-danger';
                ?>
                <span class="badge <?= $bdg ?> fs-6"><?= strtoupper($inv['payment_status']) ?></span>
            </div>
            <div class="row mb-3">
                <div class="col-md-3"><strong>Total Amount:</strong><br>RM <?= number_format($inv['amount'],2) ?></div>
                <div class="col-md-3"><strong>Due Date:</strong><br><?= escape($inv['due_date']) ?></div>
                <div class="col-md-3 text-danger"><strong>Outstanding:</strong><br>RM <?= number_format($inv['outstanding_amount'],2) ?></div>
                <div class="col-md-3 text-warning"><strong>Late Charge:</strong><br>RM <?= number_format($inv['late_charge'],2) ?></div>
            </div>
            <hr>
            <form method="post" class="row align-items-end g-2">
                <input type="hidden" name="action" value="update_payment">
                <input type="hidden" name="invoice_id" value="<?= $inv['id'] ?>">
                <div class="col-md-3">
                    <label>Payment Status</label>
                    <select name="payment_status" class="form-select form-select-sm">
                        <option value="pending" <?= $inv['payment_status']=='pending'?'selected':'' ?>>Pending</option>
                        <option value="paid" <?= $inv['payment_status']=='paid'?'selected':'' ?>>Paid</option>
                        <option value="overdue" <?= $inv['payment_status']=='overdue'?'selected':'' ?>>Overdue</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label>Payment Date</label>
                    <input type="date" name="payment_date" class="form-control form-control-sm" value="<?= escape($inv['payment_date']) ?>">
                </div>
                <div class="col-md-2">
                    <label>Outstanding</label>
                    <input type="number" step="0.01" name="outstanding" class="form-control form-control-sm" value="<?= $inv['outstanding_amount'] ?>">
                </div>
                <div class="col-md-2">
                    <label>Late Charge</label>
                    <input type="number" step="0.01" name="late_charge" class="form-control form-control-sm" value="<?= $inv['late_charge'] ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm btn-outline-primary w-100">Update</button>
                </div>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
