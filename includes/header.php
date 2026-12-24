<?php
require_once 'includes/auth.php';
requireLogin();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? escape($pageTitle) . ' - ' : '' ?><?= escape(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <nav id="sidebar">
            <div class="sidebar-header">
                <i class="fa-solid fa-layer-group me-2"></i><?= escape(APP_NAME) ?>
            </div>
            <ul class="list-unstyled components">
                <li class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
                    <a href="dashboard.php"><i class="fa-solid fa-chart-line me-2"></i> Dashboard</a>
                </li>
                <li class="<?= $currentPage == 'resource_calendar.php' ? 'active' : '' ?>">
                    <a href="resource_calendar.php"><i class="fa-solid fa-truck me-2"></i> Resource Planning</a>
                </li>
                <li class="<?= in_array($currentPage, ['dashboard_bd.php', 'dashboard_finance.php', 'dashboard_production.php', 'dashboard_hr.php']) ? 'active' : '' ?>">
                    <a href="#dashboardSubmenu" data-bs-toggle="collapse" aria-expanded="false" class="dropdown-toggle"><i class="fa-solid fa-gauge-high me-2"></i> Role Dashboards</a>
                    <ul class="collapse list-unstyled" id="dashboardSubmenu">
                        <li><a href="dashboard_bd.php">Business Dev</a></li>
                        <li><a href="dashboard_finance.php">Finance</a></li>
                        <li><a href="dashboard_production.php">Production <li class="<?= $currentPage == 'create_project.php' ? 'active' : '' ?>"> Logistics</a></li>
                        <li><a href="dashboard_hr.php">HR <li class="<?= $currentPage == 'create_project.php' ? 'active' : '' ?>"> Crew</a></li>
                    </ul>
                </li>
                <li class="<?= $currentPage == 'create_project.php' ? 'active' : '' ?>">
                    <a href="create_project.php"><i class="fa-solid fa-plus me-2"></i> New Project</a>
                </li>
                <?php if (hasRole('Super Admin')): ?>
                <li class="<?= $currentPage == 'users.php' ? 'active' : '' ?>">
                    <a href="users.php"><i class="fa-solid fa-users me-2"></i> Team / Users</a>
                </li>
                <?php endif; ?>
                <li class="<?= $currentPage == 'mobile_view.php' ? 'active' : '' ?>">
                    <a href="mobile_view.php"><i class="fa-solid fa-mobile-screen me-2"></i> My Tasks (Mobile)</a>
                </li>
            </ul>
        </nav>

        <!-- Page Content -->
        <div id="content">
            <div class="top-navbar">
                <div class="d-flex align-items-center">
                    <a href="search.php" class="text-secondary me-3" title="Global Search"><i class="fa-solid fa-search fs-5"></i></a>
                    <a href="notifications.php" class="text-secondary me-4 position-relative" title="Reminders"><i class="fa-solid fa-bell fs-5"></i><span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle"><span class="visually-hidden">New alerts</span></span></a>
                    <h5 class="mb-0 text-muted"><?= isset($pageTitle) ? escape($pageTitle) : 'Overview' ?></h5>
                </div>
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle shadow-sm" type="button" data-bs-toggle="dropdown">
                        <i class="fa-regular fa-circle-user me-2"></i><?= escape($_SESSION['full_name']) ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item text-muted" href="#">Role: <?= escape($_SESSION['role_name']) ?></a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>

