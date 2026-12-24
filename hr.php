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
    if ($_POST['action'] === 'schedule_training') {
        $stmt = $db->prepare("INSERT INTO trainings (project_id, training_date, training_time, location, pic_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$id, $_POST['training_date'], $_POST['training_time'], $_POST['location'], $_SESSION['user_id']]);
    } elseif ($_POST['action'] === 'assign_job') {
        $stmt = $db->prepare("INSERT INTO job_assignments (job_id, worker_id, assigned_date) VALUES (?, ?, ?)");
        $stmt->execute([$_POST['job_id'], $_POST['worker_id'], $_POST['assigned_date']]);
    } elseif ($_POST['action'] === 'update_attendance') {
        $stmt = $db->prepare("UPDATE job_assignments SET attendance_status = ?, working_hours = ?, ot_hours = ? WHERE id = ?");
        $stmt->execute([$_POST['attendance'], (float)$_POST['work_hrs'], (float)$_POST['ot_hrs'], $_POST['assignment_id']]);
    }
    header("Location: hr.php?project_id=" . $id);
    exit;
}

// Fetch Trainings
$trStmt = $db->prepare("SELECT * FROM trainings WHERE project_id = ? ORDER BY training_date ASC");
$trStmt->execute([$id]);
$trainings = $trStmt->fetchAll();

// Fetch Workers pool
$workers = $db->query("SELECT * FROM workers WHERE status = 'active' ORDER BY type, name")->fetchAll();

// Fetch Jobs for Assignment
$jStmt = $db->prepare("SELECT j.id, j.job_code, af.booth_installation_date, cw.start_date as week_start, cw.end_date as week_end, o.name as outlet_name 
    FROM jobs j 
    JOIN activation_forms af ON j.activation_form_id = af.id 
    JOIN campaign_weeks cw ON af.campaign_week_id = cw.id 
    JOIN outlets o ON af.outlet_id = o.id 
    WHERE cw.project_id = ?");
$jStmt->execute([$id]);
$jobs = $jStmt->fetchAll();

// Fetch existing assignments for this project
$aStmt = $db->prepare("SELECT ja.*, w.name, w.type, j.job_code, o.name as outlet_name 
    FROM job_assignments ja 
    JOIN workers w ON ja.worker_id = w.id 
    JOIN jobs j ON ja.job_id = j.id 
    JOIN activation_forms af ON j.activation_form_id = af.id
    JOIN campaign_weeks cw ON af.campaign_week_id = cw.id
    JOIN outlets o ON af.outlet_id = o.id
    WHERE cw.project_id = ? ORDER BY ja.assigned_date DESC");
$aStmt->execute([$id]);
$assignments = $aStmt->fetchAll();

$pageTitle = "HR & Crew: " . escape($project['title']);
require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="project_view.php?id=<?= $id ?>"><?= escape($project['title']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">HR & Crew</li>
          </ol>
        </nav>
        <h2 class="mb-0">Promoter, Crew & Training</h2>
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
            <li class="nav-item"><a class="nav-link active" href="hr.php?project_id=<?= $id ?>">HR & Crew</a></li>
            <li class="nav-item"><a class="nav-link" href="logistics.php?project_id=<?= $id ?>">Logistics & QA</a></li>
            <li class="nav-item"><a class="nav-link" href="closure.php?project_id=<?= $id ?>">Reports & Invoicing</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage == 'ai_insights.php' ? 'active fw-bold' : '' ?>" href="ai_insights.php?project_id=<?= $id ?>"><i class="fa-solid fa-wand-magic-sparkles text-primary"></i> AI Insights</a></li>
</ul>
    </div>
</div>

<div class="row">
    <!-- Trainings -->
    <div class="col-md-4 mb-4">
        <div class="saas-card p-4 border-top-0 mb-4">
            <h5 class="fw-bold mb-3">Schedule Training</h5>
            <form method="post">
                <input type="hidden" name="action" value="schedule_training">
                <div class="row mb-3">
                    <div class="col-6"><label>Date</label><input type="date" name="training_date" class="form-control" required></div>
                    <div class="col-6"><label>Time</label><input type="time" name="training_time" class="form-control" required></div>
                </div>
                <div class="mb-3">
                    <label>Location / Link</label>
                    <input type="text" name="location" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Schedule Training</button>
            </form>
        </div>
        
        <div class="saas-card p-4 border-top-0">
            <h5 class="fw-bold mb-3">Training Sessions</h5>
            <?php foreach($trainings as $tr): ?>
                <div class="card mb-2 border-0 bg-light">
                    <div class="card-body py-2 px-3">
                        <div class="d-flex justify-content-between">
                            <strong><?= escape($tr['training_date']) ?> @ <?= escape($tr['training_time']) ?></strong>
                            <span class="badge bg-secondary"><?= escape($tr['status']) ?></span>
                        </div>
                        <small class="text-muted"><i class="fa-solid fa-location-dot"></i> <?= escape($tr['location']) ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if(empty($trainings)) echo "<span class='text-muted small'>No trainings scheduled.</span>"; ?>
        </div>
    </div>
    
    <!-- Worker Assignments -->
    <div class="col-md-8 mb-4">
        <div class="saas-card p-4 border-top-0 mb-4 bg-light border">
            <h5 class="fw-bold mb-3">Assign Worker to Job</h5>
            <form method="post" class="row">
                <input type="hidden" name="action" value="assign_job">
                <div class="col-md-4">
                    <label>Job Code</label>
                    <select name="job_id" class="form-select" required>
                        <option value="">Select Job...</option>
                        <?php foreach($jobs as $j): ?>
                            <option value="<?= $j['id'] ?>"><?= escape($j['job_code']) ?> (<?= escape($j['outlet_name']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label>Worker (Promoter/Crew)</label>
                    <select name="worker_id" class="form-select" required>
                        <option value="">Select Worker...</option>
                        <?php foreach($workers as $w): ?>
                            <option value="<?= $w['id'] ?>">[<?= strtoupper($w['type']) ?>] <?= escape($w['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label>Duty Date</label>
                    <input type="date" name="assigned_date" class="form-control" required>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-secondary w-100">Assign</button>
                </div>
            </form>
        </div>

        <div class="saas-card p-4 border-top-0">
            <h5 class="fw-bold mb-3">Attendance & Timesheet</h5>
            <div class="table-responsive">
                <table class="table table-bordered align-middle table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Duty Date</th>
                            <th>Job Code / Outlet</th>
                            <th>Worker</th>
                            <th>Attendance</th>
                            <th>Hrs</th>
                            <th>OT</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($assignments as $a): ?>
                        <tr>
                            <td><?= escape($a['assigned_date']) ?></td>
                            <td><?= escape($a['job_code']) ?> <br><small class="text-muted"><?= escape($a['outlet_name']) ?></small></td>
                            <td><?= escape($a['name']) ?> <span class="badge bg-secondary float-end"><?= substr(strtoupper($a['type']),0,1) ?></span></td>
                            <form method="post">
                                <input type="hidden" name="action" value="update_attendance">
                                <input type="hidden" name="assignment_id" value="<?= $a['id'] ?>">
                                <td>
                                    <select name="attendance" class="form-select form-select-sm">
                                        <option value="">Pending</option>
                                        <option value="present" <?= $a['attendance_status']=='present'?'selected':'' ?>>Present</option>
                                        <option value="late" <?= $a['attendance_status']=='late'?'selected':'' ?>>Late</option>
                                        <option value="absent" <?= $a['attendance_status']=='absent'?'selected':'' ?>>Absent</option>
                                    </select>
                                </td>
                                <td><input type="number" step="0.5" name="work_hrs" class="form-control form-control-sm" style="width: 60px;" value="<?= $a['working_hours'] ?>"></td>
                                <td><input type="number" step="0.5" name="ot_hrs" class="form-control form-control-sm" style="width: 60px;" value="<?= $a['ot_hours'] ?>"></td>
                                <td><button type="submit" class="btn btn-sm btn-outline-primary">Save</button></td>
                            </form>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($assignments)): ?>
                        <tr><td colspan="7" class="text-center text-muted p-3">No workers assigned to jobs yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
