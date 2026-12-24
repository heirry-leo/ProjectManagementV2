<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/ai_engine.php';

requireLogin();
$db = Database::getInstance()->getConnection();

$id = $_GET['project_id'] ?? 0;
if (!$id) { header("Location: dashboard.php"); exit; }

$stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();
if (!$project) { header("Location: dashboard.php"); exit; }

// Gather structured data for AI
$dataDump = "PROJECT TITLE: {$project['title']}\n";
$dataDump .= "EVENT DATE: {$project['event_start_date']}\n";
$dataDump .= "CURRENT RISK LEVEL: {$project['current_risk_level']}\n";
$dataDump .= "RISK REASONS: {$project['risk_reasons']}\n\n";

// Get Tasks
$taskStmt = $db->prepare("SELECT title, status, due_date FROM project_tasks WHERE project_id = ?");
$taskStmt->execute([$id]);
$tasks = $taskStmt->fetchAll();
$dataDump .= "TASKS:\n";
foreach($tasks as $t) { $dataDump .= "- [{$t['status']}] {$t['title']} (Due: {$t['due_date']})\n"; }

// Get Issues
$issStmt = $db->prepare("SELECT description, severity, status FROM issues WHERE project_id = ?");
$issStmt->execute([$id]);
$issues = $issStmt->fetchAll();
$dataDump .= "\nISSUES:\n";
foreach($issues as $i) { $dataDump .= "- [{$i['severity']}] {$i['description']} (Status: {$i['status']})\n"; }

// Get Blockers (Gates)
$gateStmt = $db->prepare("SELECT gate_name, status, evaluation_json FROM project_gates WHERE project_id = ? AND status != 'READY'");
$gateStmt->execute([$id]);
$gates = $gateStmt->fetchAll();
$dataDump .= "\nFAILED READINESS GATES:\n";
foreach($gates as $g) { $dataDump .= "- {$g['gate_name']}: " . $g['evaluation_json'] . "\n"; }

$aiResponse = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['analyze'])) {
    $prompt = "You are a senior Project Management AI. Analyze the following project data and provide a concise, professional executive summary of the project's health. Identify the biggest bottleneck, recommend the immediate next steps, and flag any critical risks.\n\n" . $dataDump;
    
    // Call Gemini
    $aiResponse = askGemini($prompt);
    
    // Save AI report to database as a decision/audit log for persistence (optional)
    $db->prepare("INSERT INTO audit_logs (project_id, user_id, action, details) VALUES (?, ?, 'AI_ANALYSIS_GENERATED', 'Generated AI Health Report')")->execute([$id, $_SESSION['user_id']]);
}

$pageTitle = "AI Insights: " . escape($project['title']);
require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="project_view.php?id=<?= $id ?>"><?= escape($project['title']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">AI Insights</li>
          </ol>
        </nav>
        <h2 class="mb-0"><i class="fa-solid fa-wand-magic-sparkles text-primary me-2"></i> AI Project Insights</h2>
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="saas-card p-4 h-100 bg-light">
            <h5 class="fw-bold mb-3">Structured Data Payload</h5>
            <p class="small text-muted mb-3">The following raw data will be sent to Google Gemini for analysis:</p>
            <pre class="bg-white p-3 border rounded" style="max-height: 400px; overflow-y: auto; font-size: 0.8rem;"><?= htmlspecialchars($dataDump) ?></pre>
            <form method="post" class="mt-3">
                <input type="hidden" name="analyze" value="1">
                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-brain"></i> Generate AI Analysis</button>
            </form>
        </div>
    </div>
    
    <div class="col-md-8 mb-4">
        <div class="saas-card p-4 h-100">
            <h5 class="fw-bold mb-3">AI Executive Summary</h5>
            <?php if(empty(getGeminiApiKey())): ?>
                <div class="alert alert-warning">
                    <strong><i class="fa-solid fa-triangle-exclamation"></i> API Key Missing</strong><br>
                    Please configure your Google Gemini API Key in the <a href="ai_settings.php">AI Settings</a> page first.
                </div>
            <?php elseif($aiResponse): ?>
                <?php
                // Very basic Markdown parsing for the response (bolding, lists)
                $formattedResponse = htmlspecialchars($aiResponse);
                $formattedResponse = preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', $formattedResponse);
                $formattedResponse = preg_replace('/\* (.*?)\n/', '<li>$1</li>', $formattedResponse);
                $formattedResponse = nl2br($formattedResponse);
                ?>
                <div class="bg-white p-4 border rounded shadow-sm" style="font-size: 1.05rem; line-height: 1.6;">
                    <?= $formattedResponse ?>
                </div>
            <?php else: ?>
                <div class="text-center p-5 text-muted">
                    <i class="fa-solid fa-robot fa-3x mb-3 text-light"></i>
                    <p>Click "Generate AI Analysis" to have Gemini review the project data and recommend next actions.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
