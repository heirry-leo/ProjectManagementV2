<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireLogin();
$db = Database::getInstance()->getConnection();
$pageTitle = "Finance Dashboard";

$metrics = [
    'pending_po' => $db->query("SELECT COUNT(*) FROM quotations q JOIN projects p ON q.project_id=p.id WHERE q.status='signed' AND p.id NOT IN (SELECT project_id FROM financials WHERE po_received_date IS NOT NULL)")->fetchColumn(),
    'overdue_invoices' => $db->query("SELECT COUNT(*) FROM invoices WHERE payment_status != 'paid' AND due_date < CURDATE()")->fetchColumn(),
    'outstanding_amount' => $db->query("SELECT SUM(outstanding_amount) FROM invoices WHERE payment_status != 'paid'")->fetchColumn()
];

$invoices = $db->query("
    SELECT i.*, p.title as ptitle, DATEDIFF(CURDATE(), i.due_date) as overdue_days
    FROM invoices i JOIN projects p ON i.project_id = p.id
    WHERE i.payment_status != 'paid' ORDER BY i.due_date ASC
")->fetchAll();

require 'includes/header.php';
?>
<h2 class="mb-4">Finance & Invoicing Dashboard</h2>
<div class="row mb-4">
    <div class="col-md-4"><div class="saas-card p-3 text-center"><h2 class="text-warning"><?= $metrics['pending_po'] ?></h2><small class="text-muted fw-bold">SIGNED BUT MISSING PO</small></div></div>
    <div class="col-md-4"><div class="saas-card p-3 text-center"><h2 class="text-danger"><?= $metrics['overdue_invoices'] ?></h2><small class="text-muted fw-bold">OVERDUE INVOICES</small></div></div>
    <div class="col-md-4"><div class="saas-card p-3 text-center"><h2 class="text-primary">RM <?= number_format($metrics['outstanding_amount'],2) ?></h2><small class="text-muted fw-bold">TOTAL OUTSTANDING</small></div></div>
</div>

<div class="saas-card p-4">
    <h5 class="fw-bold mb-3 text-danger">Aging & Outstanding Payments</h5>
    <table class="table table-hover align-middle">
        <thead class="table-light">
            <tr><th>Project</th><th>Invoice #</th><th>Amount</th><th>Due Date</th><th>Overdue Days</th><th>Action</th></tr>
        </thead>
        <tbody>
            <?php foreach($invoices as $i): ?>
            <tr>
                <td><strong><?= escape($i['ptitle']) ?></strong></td>
                <td><?= escape($i['invoice_number']) ?></td>
                <td>RM <?= number_format($i['outstanding_amount'],2) ?></td>
                <td><?= escape($i['due_date']) ?></td>
                <td>
                    <?php if($i['overdue_days'] > 0): ?>
                        <span class="badge bg-danger"><?= $i['overdue_days'] ?> Days Late</span>
                    <?php else: ?>
                        <span class="badge bg-success">Due in <?= abs($i['overdue_days']) ?> Days</span>
                    <?php endif; ?>
                </td>
                <td><a href="closure.php?project_id=<?= $i['project_id'] ?>" class="btn btn-sm btn-outline-primary">Manage</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require 'includes/footer.php'; ?>
