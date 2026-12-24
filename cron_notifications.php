<?php
// cron_notifications.php - Run Daily (or Hourly) via Cron
require_once 'includes/config.php';
require_once 'includes/Database.php';

function logJob($jobName, $status, $records, $error = null) {
    global $db;
    $stmt = $db->prepare("INSERT INTO automation_logs (job_name, status, records_processed, error_message) VALUES (?, ?, ?, ?)");
    $stmt->execute([$jobName, $status, $records, $error]);
}

function notifyUser($userId, $type, $message, $link) {
    global $db;
    $stmt = $db->prepare("INSERT INTO notifications (user_id, type, message, action_link) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $type, $message, $link]);
}

try {
    $db = Database::getInstance()->getConnection();
} catch (Exception $e) {
    die("DB Connection failed: " . $e->getMessage());
}

echo "Starting Phase 7 Automation Engine...\n";
$processedCount = 0;
$escalationCount = 0;

try {
    // ---------------------------------------------------------
    // 1. RISK ENGINE & REMINDER ENGINE
    // ---------------------------------------------------------
    // Analyzes all non-completed projects to calculate risk and trigger reminders
    $query = "
        SELECT p.id as project_id, p.title, p.event_start_date, p.created_by,
               DATEDIFF(p.event_start_date, CURDATE()) as days_to_event
        FROM projects p
        WHERE p.status_id NOT IN (12, 13) -- 12=Completed, 13=Failed
    ";
    
    $projects = $db->query($query)->fetchAll();
    
    foreach ($projects as $p) {
        $pid = $p['project_id'];
        $days = $p['days_to_event'];
        $risk = 'LOW';
        $reasons = [];
        $pm_id = $p['created_by']; // Project Manager / PIC
        
        // A. Check Overdue Tasks
        $taskStmt = $db->prepare("SELECT COUNT(*) FROM project_tasks WHERE project_id = ? AND status != 'COMPLETED' AND due_date < CURDATE()");
        $taskStmt->execute([$pid]);
        $overdueTasks = $taskStmt->fetchColumn();
        
        if ($overdueTasks > 0) {
            if ($overdueTasks > 3) {
                $risk = 'HIGH';
            } elseif ($risk != 'HIGH' && $risk != 'CRITICAL') {
                $risk = 'MEDIUM';
            }
            $reasons[] = "$overdueTasks overdue tasks.";
            
            // ESCALATION LOGIC: If a project has overdue tasks, notify the PM daily.
            notifyUser($pm_id, 'alert', "Project '{$p['title']}' has $overdueTasks overdue tasks.", "project_view.php?id=$pid");
        }
        
        // B. 30-Day Critical Rules (Proposal, Quotation, PO)
        if ($days !== null && $days <= 30 && $days >= 0) {
            
            // Check Proposal
            $prop = $db->prepare("SELECT status FROM proposals WHERE project_id = ?");
            $prop->execute([$pid]);
            $proposal = $prop->fetch();
            
            if (!$proposal || ($proposal['status'] != 'approved' && $proposal['status'] != 'rejected')) {
                $reasons[] = "Proposal pending approval within 30 days of event.";
                if ($days <= 14) $risk = 'CRITICAL';
                elseif ($risk != 'CRITICAL') $risk = 'HIGH';
                
                // Remind every 2 days
                if ($days % 2 == 0) notifyUser($pm_id, 'reminder', "URGENT: Proposal for '{$p['title']}' requires follow-up.", "meetings.php?project_id=$pid");
            }
            
            // Check Quotation Signature
            $quot = $db->prepare("SELECT status FROM quotations WHERE project_id = ? ORDER BY version_number DESC LIMIT 1");
            $quot->execute([$pid]);
            $quotation = $quot->fetch();
            
            if (!$quotation || $quotation['status'] != 'signed') {
                $reasons[] = "Quotation unsigned within 30 days of event.";
                if ($days <= 14) $risk = 'CRITICAL';
                elseif ($risk != 'CRITICAL') $risk = 'HIGH';
                
                // Remind every 2 days
                if ($days % 2 == 0) notifyUser($pm_id, 'reminder', "URGENT: Get Quotation signed for '{$p['title']}'.", "quotation.php?project_id=$pid");
            } else {
                // Check PO (only if Quote is signed)
                $fin = $db->prepare("SELECT po_received_date FROM financials WHERE project_id = ?");
                $fin->execute([$pid]);
                $financial = $fin->fetch();
                
                if (!$financial || empty($financial['po_received_date'])) {
                    $reasons[] = "PO not received despite signed quotation.";
                    if ($days <= 10) $risk = 'CRITICAL';
                    elseif ($risk != 'CRITICAL') $risk = 'HIGH';
                    
                    // Remind every 2 days
                    if ($days % 2 == 0) {
                        notifyUser($pm_id, 'reminder', "URGENT: PO pending for '{$p['title']}'.", "financials.php?project_id=$pid");
                        // Trigger Escalation Record if < 10 days
                        if ($days <= 10) {
                            $db->prepare("INSERT INTO escalations (project_id, trigger_type, escalated_to_role, reason) VALUES (?, 'PO_OVERDUE', 1, 'PO missing < 10 days to event')")->execute([$pid]);
                            $escalationCount++;
                        }
                    }
                }
            }
        }
        
        // Update Project Risk Score
        $reasonStr = implode(" | ", $reasons);
        $db->prepare("UPDATE projects SET current_risk_level = ?, risk_reasons = ? WHERE id = ?")->execute([$risk, $reasonStr, $pid]);
        $processedCount++;
    }
    
    logJob('RiskAndReminderEngine', 'success', $processedCount);
    echo "Engine executed successfully. Projects processed: $processedCount. Escalations triggered: $escalationCount.\n";
    
} catch (Exception $e) {
    logJob('RiskAndReminderEngine', 'failed', $processedCount, $e->getMessage());
    echo "Engine FAILED: " . $e->getMessage() . "\n";
}
