<?php
$files = ['project_snapshot.php', 'change_requests.php', 'issue_risk_log.php'];
$tabs = '
<div class="row mb-4"><div class="col-md-12">
<ul class="nav nav-tabs mb-4">
    <li class="nav-item"><a class="nav-link <?= $currentPage == \'project_snapshot.php\' ? \'active fw-bold\' : \'\' ?>" href="project_snapshot.php?id=<?= $id ?>">Snapshot</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == \'project_view.php\' ? \'active fw-bold\' : \'\' ?>" href="project_view.php?id=<?= $id ?>">Workflow</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == \'change_requests.php\' ? \'active fw-bold\' : \'\' ?>" href="change_requests.php?project_id=<?= $id ?>">Scope (CR)</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == \'issue_risk_log.php\' ? \'active fw-bold\' : \'\' ?>" href="issue_risk_log.php?project_id=<?= $id ?>">Logs</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == \'meetings.php\' ? \'active fw-bold\' : \'\' ?>" href="meetings.php?project_id=<?= $id ?>">BD / Meetings</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == \'design.php\' ? \'active fw-bold\' : \'\' ?>" href="design.php?project_id=<?= $id ?>">Design</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == \'procurement.php\' ? \'active fw-bold\' : \'\' ?>" href="procurement.php?project_id=<?= $id ?>">Procurement</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == \'quotation.php\' ? \'active fw-bold\' : \'\' ?>" href="quotation.php?project_id=<?= $id ?>">Quotation</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == \'financials.php\' ? \'active fw-bold\' : \'\' ?>" href="financials.php?project_id=<?= $id ?>">Financials</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == \'execution.php\' ? \'active fw-bold\' : \'\' ?>" href="execution.php?project_id=<?= $id ?>">Execution</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == \'hr.php\' ? \'active fw-bold\' : \'\' ?>" href="hr.php?project_id=<?= $id ?>">HR/Crew</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == \'logistics.php\' ? \'active fw-bold\' : \'\' ?>" href="logistics.php?project_id=<?= $id ?>">Logistics</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage == \'closure.php\' ? \'active fw-bold\' : \'\' ?>" href="closure.php?project_id=<?= $id ?>">Closure</a></li>
</ul></div></div>';

foreach ($files as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        // We will inject the tabs right before the <div class="row">
        if (strpos($content, '<div class="row">') !== false && strpos($content, 'nav-tabs') === false) {
            $content = str_replace('<div class="row">', $tabs . "\n<div class=\"row\">", $content);
            file_put_contents($file, $content);
            echo "Injected into $file\n";
        }
    }
}
