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

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_meeting') {
            $stmt = $db->prepare("INSERT INTO meetings (project_id, meeting_type, meeting_date, meeting_time, agenda) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$id, $_POST['meeting_type'], $_POST['meeting_date'], $_POST['meeting_time'], $_POST['agenda']]);
        } elseif ($_POST['action'] === 'update_proposal') {
            $stmt = $db->prepare("SELECT id FROM proposals WHERE project_id = ?");
            $stmt->execute([$id]);
            if ($stmt->fetch()) {
                $upd = $db->prepare("UPDATE proposals SET proposal_link = ?, status = ? WHERE project_id = ?");
                $upd->execute([$_POST['proposal_link'], $_POST['status'], $id]);
            } else {
                $ins = $db->prepare("INSERT INTO proposals (project_id, proposal_link, status, pic_id) VALUES (?, ?, ?, ?)");
                $ins->execute([$id, $_POST['proposal_link'], $_POST['status'], $_SESSION['user_id']]);
            }
        }
        header("Location: meetings.php?project_id=" . $id);
        exit;
    }
}

// Fetch Meetings
$mStmt = $db->prepare("SELECT * FROM meetings WHERE project_id = ? ORDER BY meeting_date ASC, meeting_time ASC");
$mStmt->execute([$id]);
$meetings = $mStmt->fetchAll();

// Fetch Proposal
$pStmt = $db->prepare("SELECT * FROM proposals WHERE project_id = ?");
$pStmt->execute([$id]);
$proposal = $pStmt->fetch();

$pageTitle = "Meetings & Proposal: " . escape($project['title']);
require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="project_view.php?id=<?= $id ?>"><?= escape($project['title']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">Meetings & Proposal</li>
          </ol>
        </nav>
        <h2 class="mb-0">Meetings & Proposal</h2>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <ul class="nav nav-tabs flex-wrap">
            <li class="nav-item"><a class="nav-link" href="project_view.php?id=<?= $id ?>">Workflow & Tasks</a></li>
            <li class="nav-item"><a class="nav-link active" href="meetings.php?project_id=<?= $id ?>">Meetings & Proposal</a></li>
            <li class="nav-item"><a class="nav-link" href="design.php?project_id=<?= $id ?>">Design</a></li>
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
    <!-- Proposal Section -->
    <div class="col-md-5 mb-4">
        <div class="saas-card p-4 h-100 border-top-0">
            <h5 class="fw-bold mb-4">Proposal Submission</h5>
            <form method="post">
                <input type="hidden" name="action" value="update_proposal">
                <div class="mb-3">
                    <label>Proposal OneDrive Link</label>
                    <input type="url" name="proposal_link" class="form-control" value="<?= escape($proposal['proposal_link'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label>Status</label>
                    <select name="status" class="form-select">
                        <option value="draft" <?= ($proposal['status']??'')=='draft'?'selected':'' ?>>Draft</option>
                        <option value="submitted" <?= ($proposal['status']??'')=='submitted'?'selected':'' ?>>Submitted to Client</option>
                        <option value="approved" <?= ($proposal['status']??'')=='approved'?'selected':'' ?>>Approved</option>
                        <option value="rejected" <?= ($proposal['status']??'')=='rejected'?'selected':'' ?>>Rejected</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary w-100">Save Proposal Details</button>
            </form>
            
            <?php if(!empty($proposal['proposal_link'])): ?>
            <div class="mt-4 p-3 bg-light rounded">
                <a href="<?= escape($proposal['proposal_link']) ?>" target="_blank" class="btn btn-outline-primary btn-sm w-100"><i class="fa-solid fa-arrow-up-right-from-square"></i> Open Proposal</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Meetings Section -->
    <div class="col-md-7 mb-4">
        <div class="saas-card p-4 h-100 border-top-0">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold mb-0">Project Meetings</h5>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addMeetingModal"><i class="fa-solid fa-plus"></i> Schedule Meeting</button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Date & Time</th>
                            <th>Agenda</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($meetings as $m): ?>
                        <tr>
                            <td><span class="badge <?= $m['meeting_type']=='client'?'bg-info text-dark':'bg-secondary' ?>"><?= strtoupper(escape($m['meeting_type'])) ?></span></td>
                            <td><?= escape($m['meeting_date']) ?> <br><small class="text-muted"><?= escape($m['meeting_time']) ?></small></td>
                            <td><?= escape($m['agenda']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= escape($m['status']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($meetings)): ?>
                        <tr><td colspan="4" class="text-center text-muted">No meetings scheduled.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="addMeetingModal" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="post">
      <div class="modal-header">
        <h5 class="modal-title">Schedule Meeting</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="add_meeting">
        <div class="mb-3">
            <label>Type</label>
            <select name="meeting_type" class="form-select">
                <option value="internal">Internal Meeting</option>
                <option value="client">Client Meeting</option>
            </select>
        </div>
        <div class="row mb-3">
            <div class="col-md-6">
                <label>Date</label>
                <input type="date" name="meeting_date" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label>Time</label>
                <input type="time" name="meeting_time" class="form-control">
            </div>
        </div>
        <div class="mb-3">
            <label>Agenda</label>
            <textarea name="agenda" class="form-control" rows="3"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Schedule</button>
      </div>
    </form>
  </div>
</div>

<?php require 'includes/footer.php'; ?>
