<?php
require_once 'includes/config.php';
require_once 'includes/Database.php';

function evaluateProjectGates($project_id) {
    $db = Database::getInstance()->getConnection();
    
    // 1. COMMERCIAL READY
    $status = 'READY';
    $warnings = [];
    
    // Proposal Approved?
    $prop = $db->prepare("SELECT status FROM proposals WHERE project_id = ?");
    $prop->execute([$project_id]);
    $p = $prop->fetch();
    if (!$p || $p['status'] != 'approved') {
        $status = 'NOT READY';
        $warnings[] = "Proposal not approved.";
    }
    
    // Quotation Signed?
    $quot = $db->prepare("SELECT status FROM quotations WHERE project_id = ? ORDER BY version_number DESC LIMIT 1");
    $quot->execute([$project_id]);
    $q = $quot->fetch();
    if (!$q || $q['status'] != 'signed') {
        $status = 'NOT READY';
        $warnings[] = "Quotation not signed.";
    }
    
    // Update Gate
    $db->prepare("DELETE FROM project_gates WHERE project_id = ? AND gate_name = 'COMMERCIAL READY'")->execute([$project_id]);
    $db->prepare("INSERT INTO project_gates (project_id, gate_name, status, evaluation_json, evaluated_at) VALUES (?, 'COMMERCIAL READY', ?, ?, NOW())")
       ->execute([$project_id, $status, json_encode($warnings)]);
       
       
    // 2. EXECUTION READY
    $exStatus = 'READY';
    $exWarnings = [];
    
    // PO Received?
    $fin = $db->prepare("SELECT po_received_date FROM financials WHERE project_id = ?");
    $fin->execute([$project_id]);
    $f = $fin->fetch();
    if (!$f || empty($f['po_received_date'])) {
        $exStatus = 'NOT READY';
        $exWarnings[] = "PO missing.";
    }
    
    // Promoters Shortage?
    $jobStmt = $db->prepare("
        SELECT j.required_promoters, 
               (SELECT COUNT(*) FROM job_assignments ja WHERE ja.job_id = j.id AND ja.override_flag = 0) as assigned
        FROM jobs j
        JOIN activation_forms af ON j.activation_form_id = af.id
        JOIN campaign_weeks cw ON af.campaign_week_id = cw.id
        WHERE cw.project_id = ?
    ");
    $jobStmt->execute([$project_id]);
    $jobs = $jobStmt->fetchAll();
    
    foreach($jobs as $j) {
        if ($j['assigned'] < $j['required_promoters']) {
            if ($exStatus != 'NOT READY') $exStatus = 'WARNING';
            $exWarnings[] = "Manpower shortage (Promoters).";
            break;
        }
    }
    
    // Update Gate
    $db->prepare("DELETE FROM project_gates WHERE project_id = ? AND gate_name = 'EXECUTION READY'")->execute([$project_id]);
    $db->prepare("INSERT INTO project_gates (project_id, gate_name, status, evaluation_json, evaluated_at) VALUES (?, 'EXECUTION READY', ?, ?, NOW())")
       ->execute([$project_id, $exStatus, json_encode($exWarnings)]);
       
    return true;
}

// If called via HTTP
if (isset($_GET['project_id'])) {
    evaluateProjectGates($_GET['project_id']);
    echo json_encode(['status' => 'OK']);
}
