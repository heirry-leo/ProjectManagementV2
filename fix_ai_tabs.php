<?php
$files = ['project_view.php', 'meetings.php', 'design.php', 'procurement.php', 'quotation.php', 'financials.php', 'execution.php', 'hr.php', 'logistics.php', 'closure.php', 'project_snapshot.php', 'change_requests.php', 'issue_risk_log.php', 'ai_insights.php'];

foreach ($files as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        
        // Add AI Insights to the end of the ul.nav-tabs
        if (strpos($content, 'ai_insights.php') === false && strpos($content, '</ul>') !== false) {
            $aiTab = '<li class="nav-item"><a class="nav-link <?= $currentPage == \'ai_insights.php\' ? \'active fw-bold\' : \'\' ?>" href="ai_insights.php?project_id=<?= $id ?>"><i class="fa-solid fa-wand-magic-sparkles text-primary"></i> AI Insights</a></li>' . "\n</ul>";
            $content = str_replace('</ul>', $aiTab, $content);
            file_put_contents($file, $content);
            echo "Injected AI Tab into $file\n";
        }
    }
}
