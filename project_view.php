<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$db = Database::getInstance()->getConnection();

$id = $_GET['id'] ?? 0;
if (!$id) { header("Location: dashboard.php"); exit; }

$stmt = $db->prepare("
    SELECT p.*, pt.name as project_type_name, ps.name as status_name, c.name as client_name 
    FROM projects p
    JOIN project_types pt ON p.project_type_id = pt.id
    JOIN project_statuses ps ON p.status_id = ps.id
    LEFT JOIN clients c ON p.client_id = c.id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$project = $stmt->fetch();

if (!$project) { header("Location: dashboard.php"); exit; }

// Fetch Tasks
$tStmt = $db->prepare("
    SELECT pt.*, d.name as dept_name, u.full_name as assignee_name
    FROM project_tasks pt
    LEFT JOIN departments d ON pt.department_id = d.id
    LEFT JOIN users u ON pt.assigned_to = u.id
    WHERE pt.project_id = ?
    ORDER BY pt.due_date ASC
");
$tStmt->execute([$id]);
$tasks = $tStmt->fetchAll();

$pageTitle = "Project: " . escape($project['title']);
require 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= escape($project['title']) ?></li>
          </ol>
        </nav>
        <div class="float-end"><a href="project_health.php?id=<?= $id ?>" class="btn btn-outline-danger btn-sm me-2"><i class="fa-solid fa-heart-pulse"></i> Health</a><a href="timeline.php?id=<?= $id ?>" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-timeline"></i> Timeline</a></div>
        <h2 class="mb-0"><?= escape($project['title']) ?> 
            <span class="badge bg-secondary fs-6 align-middle"><?= escape($project['project_type_name']) ?></span>
            <span class="badge bg-info text-dark fs-6 align-middle"><?= escape($project['status_name']) ?></span>
        </h2>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <ul class="nav nav-tabs flex-wrap">
            <li class="nav-item"><a class="nav-link active" href="project_view.php?id=<?= $id ?>">Workflow & Tasks</a></li>
            <li class="nav-item"><a class="nav-link" href="meetings.php?project_id=<?= $id ?>">Meetings & Proposal</a></li>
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
    <!-- Tasks Column -->
    <div class="col-md-12">
        <div class="saas-card p-4 border-top-0 rounded-top-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Task / Department</th>
                            <th>Status</th>
                            <th>Due Date</th>
                            <th>Assignee</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($tasks as $t): ?>
                        <tr>
                            <td>
                                <strong><?= escape($t['title']) ?></strong>
                                <div class="small text-muted"><?= escape($t['dept_name'] ?? 'General') ?> - <?= escape($t['description']) ?></div>
                            </td>
                            <td>
                                <?php
                                $badgeClass = 'bg-secondary';
                                if($t['status'] == 'COMPLETED') $badgeClass = 'bg-success';
                                else if($t['status'] == 'IN_PROGRESS') $badgeClass = 'bg-primary';
                                else if($t['status'] == 'OVERDUE') $badgeClass = 'bg-danger';
                                else if($t['status'] == 'PENDING_APPROVAL') $badgeClass = 'bg-warning text-dark';
                                ?>
                                <span class="badge <?= $badgeClass ?>"><?= escape(str_replace('_', ' ', $t['status'])) ?></span>
                            </td>
                            <td><?= $t['due_date'] ? escape($t['due_date']) : '<span class="text-muted">N/A</span>' ?></td>
                            <td>
                                <?php if($t['assignee_name']): ?>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary text-white rounded-circle d-flex justify-content-center align-items-center me-2" style="width:24px; height:24px; font-size:10px;">
                                            <?= substr(escape($t['assignee_name']), 0, 1) ?>
                                        </div>
                                        <small><?= escape($t['assignee_name']) ?></small>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted small">Unassigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($t['status'] !== 'COMPLETED'): ?>
                                    <form method="post" action="task_action.php" class="d-inline">
                                        <input type="hidden" name="task_id" value="<?= $t['id'] ?>">
                                        <input type="hidden" name="project_id" value="<?= $id ?>">
                                        <input type="hidden" name="action" value="complete">
                                        <button type="submit" class="btn btn-sm btn-success border" onclick="return confirm('Mark as completed?')"><i class="fa-solid fa-check"></i> Complete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($tasks)): ?>
                            <tr><td colspan="5" class="text-center text-muted p-4">No tasks found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
