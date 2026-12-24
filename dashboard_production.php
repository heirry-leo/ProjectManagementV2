<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireLogin();
$db = Database::getInstance()->getConnection();
$pageTitle = "Production Dashboard";

// 30-Day Critical Window
$critical = $db->query("
    SELECT p.id, p.title, p.event_start_date, DATEDIFF(p.event_start_date, CURDATE()) as days_left, p.current_risk_level
    FROM projects p WHERE p.status_id NOT IN (12,13) AND DATEDIFF(p.event_start_date, CURDATE()) BETWEEN 0 AND 30
    ORDER BY p.event_start_date ASC
")->fetchAll();

// 45-Day Preparation Window
$prep = $db->query("
    SELECT p.id, p.title, p.event_start_date, DATEDIFF(p.event_start_date, CURDATE()) as days_left
    FROM projects p WHERE p.status_id NOT IN (12,13) AND DATEDIFF(p.event_start_date, CURDATE()) BETWEEN 31 AND 45
    ORDER BY p.event_start_date ASC
")->fetchAll();

require 'includes/header.php';
?>
<h2 class="mb-4">Production & Logistics Dashboard</h2>

<div class="row">
    <!-- 30 DAY WINDOW -->
    <div class="col-md-6 mb-4">
        <div class="saas-card p-4 h-100 border-top-0 border-danger border border-2">
            <h5 class="fw-bold text-danger mb-3"><i class="fa-solid fa-fire"></i> 30-DAY CRITICAL WINDOW</h5>
            <table class="table table-sm">
                <thead><tr><th>Project</th><th>Days</th><th>Risk</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach($critical as $p): ?>
                    <tr>
                        <td><strong><?= escape($p['title']) ?></strong></td>
                        <td><span class="badge bg-danger"><?= $p['days_left'] ?></span></td>
                        <td><span class="badge bg-dark"><?= escape($p['current_risk_level']) ?></span></td>
                        <td><a href="project_health.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger">Blockers</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- 45 DAY WINDOW -->
    <div class="col-md-6 mb-4">
        <div class="saas-card p-4 h-100 border-top-0 border-primary border border-2">
            <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-hammer"></i> 45-DAY PREPARATION</h5>
            <table class="table table-sm">
                <thead><tr><th>Project</th><th>Days</th><th>Checklist</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach($prep as $p): ?>
                    <tr>
                        <td><strong><?= escape($p['title']) ?></strong></td>
                        <td><span class="badge bg-primary"><?= $p['days_left'] ?></span></td>
                        <td>
                            <a href="logistics.php?project_id=<?= $p['id'] ?>" class="badge bg-info text-decoration-none text-dark">Logistics</a>
                            <a href="hr.php?project_id=<?= $p['id'] ?>" class="badge bg-info text-decoration-none text-dark">Crew</a>
                        </td>
                        <td><a href="project_view.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary">Open</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
