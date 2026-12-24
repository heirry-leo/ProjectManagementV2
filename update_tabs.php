<?php
$files = ['project_view.php', 'meetings.php', 'design.php', 'procurement.php', 'quotation.php', 'financials.php', 'execution.php', 'hr.php', 'logistics.php', 'closure.php'];
foreach($files as $f) {
    if (!file_exists($f)) file_put_contents($f, ''); // create if not exists
    $c = file_get_contents($f);
    // Remove the old tabs section completely
    $c = preg_replace('/<ul class="nav nav-tabs">.*?<\/ul>/is', '<!--TABS_PLACEHOLDER-->', $c);
    
    $tabs = '<ul class="nav nav-tabs flex-wrap">
            <li class="nav-item"><a class="nav-link'.($f=='project_view.php'?' active':'').'" href="project_view.php?id=<?= $id ?>">Workflow & Tasks</a></li>
            <li class="nav-item"><a class="nav-link'.($f=='meetings.php'?' active':'').'" href="meetings.php?project_id=<?= $id ?>">Meetings & Proposal</a></li>
            <li class="nav-item"><a class="nav-link'.($f=='design.php'?' active':'').'" href="design.php?project_id=<?= $id ?>">Design</a></li>
            <li class="nav-item"><a class="nav-link'.($f=='procurement.php'?' active':'').'" href="procurement.php?project_id=<?= $id ?>">Procurement</a></li>
            <li class="nav-item"><a class="nav-link'.($f=='quotation.php'?' active':'').'" href="quotation.php?project_id=<?= $id ?>">Quotation & Approval</a></li>
            <li class="nav-item"><a class="nav-link'.($f=='financials.php'?' active':'').'" href="financials.php?project_id=<?= $id ?>">PO & Financials</a></li>
            <li class="nav-item"><a class="nav-link'.($f=='execution.php'?' active':'').'" href="execution.php?project_id=<?= $id ?>">Execution & Activation</a></li>
            <li class="nav-item"><a class="nav-link'.($f=='hr.php'?' active':'').'" href="hr.php?project_id=<?= $id ?>">HR & Crew</a></li>
            <li class="nav-item"><a class="nav-link'.($f=='logistics.php'?' active':'').'" href="logistics.php?project_id=<?= $id ?>">Logistics & QA</a></li>
            <li class="nav-item"><a class="nav-link'.($f=='closure.php'?' active':'').'" href="closure.php?project_id=<?= $id ?>">Reports & Invoicing</a></li>
        </ul>';
    
    if (strpos($c, '<!--TABS_PLACEHOLDER-->') !== false) {
        $c = str_replace('<!--TABS_PLACEHOLDER-->', $tabs, $c);
    }
    file_put_contents($f, $c);
}
echo "Tabs updated.";
