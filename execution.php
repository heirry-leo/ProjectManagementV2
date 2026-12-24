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
    if ($_POST['action'] === 'add_week') {
        $stmt = $db->prepare("INSERT INTO campaign_weeks (project_id, week_number, start_date, end_date) VALUES (?, ?, ?, ?)");
        $stmt->execute([$id, $_POST['week_number'], $_POST['start_date'], $_POST['end_date']]);
    } elseif ($_POST['action'] === 'add_activation') {
        $week_id = $_POST['campaign_week_id'];
        $outlet_id = $_POST['outlet_id'];
        
        $stmt = $db->prepare("INSERT INTO activation_forms (campaign_week_id, outlet_id) VALUES (?, ?)");
        $stmt->execute([$week_id, $outlet_id]);
        $form_id = $db->lastInsertId();
        
        // Generate Jobs for this activation
        // Format: PROJECT-OUTLET-WEEK
        $jobCode = "PRJ" . $id . "-OUT" . $outlet_id . "-WK" . $_POST['week_num'];
        $db->prepare("INSERT INTO jobs (activation_form_id, job_code) VALUES (?, ?)")->execute([$form_id, $jobCode]);
    } elseif ($_POST['action'] === 'update_activation_status') {
        $db->prepare("UPDATE activation_forms SET activation_status = ? WHERE id = ?")->execute([$_POST['status'], $_POST['form_id']]);
    } elseif ($_POST['action'] === 'update_job') {
        $db->prepare("UPDATE jobs SET status=?, sales_amount=?, stock_count=?, issues_reported=? WHERE id=?")
           ->execute([$_POST['status'], (float)$_POST['sales'], (int)$_POST['stock'], $_POST['issues'], $_POST['job_id']]);
    }
    header("Location: execution.php?project_id=" . $id);
    exit;
}

// Fetch Campaign Weeks
$wStmt = $db->prepare("SELECT * FROM campaign_weeks WHERE project_id = ? ORDER BY week_number ASC");
$wStmt->execute([$id]);
$weeks = $wStmt->fetchAll();

// Fetch Outlets for dropdown
$outlets = $db->query("SELECT * FROM outlets ORDER BY name ASC")->fetchAll();

$pageTitle = "Execution: " . escape($project['title']);
require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="project_view.php?id=<?= $id ?>"><?= escape($project['title']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">Execution & Activation</li>
          </ol>
        </nav>
        <h2 class="mb-0">Execution Monitoring</h2>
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
            <li class="nav-item"><a class="nav-link active" href="execution.php?project_id=<?= $id ?>">Execution & Activation</a></li>
            <li class="nav-item"><a class="nav-link" href="hr.php?project_id=<?= $id ?>">HR & Crew</a></li>
            <li class="nav-item"><a class="nav-link" href="logistics.php?project_id=<?= $id ?>">Logistics & QA</a></li>
            <li class="nav-item"><a class="nav-link" href="closure.php?project_id=<?= $id ?>">Reports & Invoicing</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage == 'ai_insights.php' ? 'active fw-bold' : '' ?>" href="ai_insights.php?project_id=<?= $id ?>"><i class="fa-solid fa-wand-magic-sparkles text-primary"></i> AI Insights</a></li>
</ul>
    </div>
</div>

<?php if ($project['project_type_id'] == 2): // Outlet Campaign ?>
<div class="row">
    <div class="col-md-4 mb-4">
        <div class="saas-card p-4 border-top-0 mb-4">
            <h5 class="fw-bold mb-3">Add Campaign Week</h5>
            <form method="post">
                <input type="hidden" name="action" value="add_week">
                <div class="mb-3">
                    <label>Week Number</label>
                    <input type="number" name="week_number" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>Start Date</label>
                    <input type="date" name="start_date" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>End Date</label>
                    <input type="date" name="end_date" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Add Week</button>
            </form>
        </div>
        
        <?php if(!empty($weeks)): ?>
        <div class="saas-card p-4 border-top-0">
            <h5 class="fw-bold mb-3">Add Outlet Activation</h5>
            <form method="post">
                <input type="hidden" name="action" value="add_activation">
                <div class="mb-3">
                    <label>Campaign Week</label>
                    <select name="campaign_week_id" id="campaign_week_select" class="form-select" required>
                        <?php foreach($weeks as $w): ?>
                            <option value="<?= $w['id'] ?>" data-num="<?= $w['week_number'] ?>">Week <?= $w['week_number'] ?> (<?= escape($w['start_date']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="week_num" id="week_num_hidden" value="<?= $weeks[0]['week_number'] ?? '' ?>">
                </div>
                <div class="mb-3">
                    <label>Outlet</label>
                    <select name="outlet_id" class="form-select" required>
                        <?php foreach($outlets as $o): ?>
                            <option value="<?= $o['id'] ?>"><?= escape($o['name']) ?> - <?= escape($o['location']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary w-100">Add Activation Form & Generate Job</button>
            </form>
        </div>
        <script>
            document.getElementById('campaign_week_select').addEventListener('change', function(){
                document.getElementById('week_num_hidden').value = this.options[this.selectedIndex].getAttribute('data-num');
            });
        </script>
        <?php endif; ?>
    </div>
    
    <div class="col-md-8 mb-4">
        <?php foreach($weeks as $w): ?>
            <div class="saas-card p-4 border-top-0 mb-4 bg-light">
                <h5 class="fw-bold mb-3 border-bottom pb-2 text-primary">Campaign Week <?= $w['week_number'] ?> 
                    <small class="text-muted fs-6 ms-2">(<?= escape($w['start_date']) ?> to <?= escape($w['end_date']) ?>)</small>
                </h5>
                
                <?php
                // Fetch activations and jobs for this week
                $actStmt = $db->prepare("SELECT af.*, o.name as outlet_name, j.id as job_id, j.job_code, j.status as job_status, j.sales_amount, j.stock_count, j.issues_reported FROM activation_forms af JOIN outlets o ON af.outlet_id = o.id LEFT JOIN jobs j ON j.activation_form_id = af.id WHERE af.campaign_week_id = ?");
                $actStmt->execute([$w['id']]);
                $activations = $actStmt->fetchAll();
                ?>
                
                <div class="table-responsive">
                    <table class="table table-sm table-bordered bg-white align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Outlet</th>
                                <th>Activation Status</th>
                                <th>Job Execution</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($activations as $act): ?>
                            <tr>
                                <td><strong><?= escape($act['outlet_name']) ?></strong></td>
                                <td style="width: 30%;">
                                    <form method="post" class="d-flex align-items-center">
                                        <input type="hidden" name="action" value="update_activation_status">
                                        <input type="hidden" name="form_id" value="<?= $act['id'] ?>">
                                        <select name="status" class="form-select form-select-sm me-2" onchange="this.form.submit()">
                                            <?php $st = ['upcoming', 'pending_approval', 'approved', 'ready', 'activated', 'completed', 'overdue'];
                                            foreach($st as $s): ?>
                                                <option value="<?= $s ?>" <?= $act['activation_status']==$s?'selected':'' ?>><?= escape(ucfirst(str_replace('_',' ',$s))) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>
                                <td>
                                    <?php if($act['job_id']): ?>
                                        <form method="post" class="p-2 border rounded bg-light">
                                            <input type="hidden" name="action" value="update_job">
                                            <input type="hidden" name="job_id" value="<?= $act['job_id'] ?>">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="badge bg-dark"><?= escape($act['job_code']) ?></span>
                                                <select name="status" class="form-select form-select-sm w-auto d-inline-block">
                                                    <option value="pending" <?= $act['job_status']=='pending'?'selected':'' ?>>Pending</option>
                                                    <option value="in_progress" <?= $act['job_status']=='in_progress'?'selected':'' ?>>In Progress</option>
                                                    <option value="completed" <?= $act['job_status']=='completed'?'selected':'' ?>>Completed</option>
                                                    <option value="issues" <?= $act['job_status']=='issues'?'selected':'' ?>>Issues!</option>
                                                </select>
                                            </div>
                                            <div class="row g-2 mb-2">
                                                <div class="col-6"><input type="number" step="0.01" name="sales" class="form-control form-control-sm" placeholder="Sales RM" value="<?= $act['sales_amount'] ?>"></div>
                                                <div class="col-6"><input type="number" name="stock" class="form-control form-control-sm" placeholder="Stock left" value="<?= $act['stock_count'] ?>"></div>
                                            </div>
                                            <input type="text" name="issues" class="form-control form-control-sm mb-2" placeholder="Report issues..." value="<?= escape($act['issues_reported']) ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-primary w-100">Update Job Data</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">No Job Generated</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($activations)): ?>
                                <tr><td colspan="3" class="text-muted text-center p-3">No outlets activated for this week.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php else: ?>
    <div class="alert alert-info">Execution Monitoring via Campaign Weeks/Outlets is specifically used for "Outlet Campaign" project types. For this project type, refer to your Tasks and HR/Crew scheduling.</div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
