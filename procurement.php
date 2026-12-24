<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$db = Database::getInstance()->getConnection();

$id = $_GET['project_id'] ?? 0;
if (!$id) { header("Location: dashboard.php"); exit; }

$stmt = $db->prepare("SELECT title FROM projects WHERE id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();
if (!$project) { header("Location: dashboard.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'add_item') {
        $stmt = $db->prepare("
            INSERT INTO procurement_items 
            (project_id, item_name, quantity, unit, option1_vendor, option1_cost, option2_vendor, option2_cost, option3_vendor, option3_cost, recommended_option, recommendation_reason, remarks) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $id, $_POST['item_name'], (int)$_POST['quantity'], $_POST['unit'],
            $_POST['opt1_vendor'], $_POST['opt1_cost'] ?: null,
            $_POST['opt2_vendor'], $_POST['opt2_cost'] ?: null,
            $_POST['opt3_vendor'], $_POST['opt3_cost'] ?: null,
            $_POST['recommended'] ?: null, $_POST['reason'], $_POST['remarks']
        ]);
    } elseif ($_POST['action'] === 'gd_approve') {
        $stmt = $db->prepare("UPDATE procurement_items SET approval_status = ?, approved_by = ? WHERE id = ? AND project_id = ?");
        $stmt->execute([$_POST['status'], $_SESSION['user_id'], $_POST['item_id'], $id]);
    }
    header("Location: procurement.php?project_id=" . $id);
    exit;
}

// Fetch Items
$pStmt = $db->prepare("SELECT pi.*, u.full_name as approver_name FROM procurement_items pi LEFT JOIN users u ON pi.approved_by = u.id WHERE pi.project_id = ?");
$pStmt->execute([$id]);
$items = $pStmt->fetchAll();

$pageTitle = "Procurement: " . escape($project['title']);
require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="project_view.php?id=<?= $id ?>"><?= escape($project['title']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">Procurement</li>
          </ol>
        </nav>
        <h2 class="mb-0">Procurement (3 Options)</h2>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal"><i class="fa-solid fa-plus"></i> Add Item</button>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <ul class="nav nav-tabs flex-wrap">
            <li class="nav-item"><a class="nav-link" href="project_view.php?id=<?= $id ?>">Workflow & Tasks</a></li>
            <li class="nav-item"><a class="nav-link" href="meetings.php?project_id=<?= $id ?>">Meetings & Proposal</a></li>
            <li class="nav-item"><a class="nav-link" href="design.php?project_id=<?= $id ?>">Design</a></li>
            <li class="nav-item"><a class="nav-link active" href="procurement.php?project_id=<?= $id ?>">Procurement</a></li>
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
    <div class="col-md-12">
        <div class="saas-card p-4 border-top-0">
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="table-light text-center">
                        <tr>
                            <th rowspan="2" class="align-middle text-start">Item Details</th>
                            <th colspan="2">Option 1</th>
                            <th colspan="2">Option 2</th>
                            <th colspan="2">Option 3</th>
                            <th rowspan="2" class="align-middle">Recommended</th>
                            <th rowspan="2" class="align-middle">Status (GD)</th>
                        </tr>
                        <tr>
                            <th>Vendor</th><th>Cost</th>
                            <th>Vendor</th><th>Cost</th>
                            <th>Vendor</th><th>Cost</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($items as $item): ?>
                        <tr class="text-center">
                            <td class="text-start">
                                <strong><?= escape($item['item_name']) ?></strong><br>
                                <small class="text-muted">Qty: <?= $item['quantity'] ?> <?= escape($item['unit']) ?></small>
                            </td>
                            <td class="<?= $item['recommended_option']==1 ? 'bg-success bg-opacity-10 fw-bold':'' ?>"><?= escape($item['option1_vendor']) ?></td>
                            <td class="<?= $item['recommended_option']==1 ? 'bg-success bg-opacity-10 fw-bold':'' ?>"><?= $item['option1_cost'] ?></td>
                            <td class="<?= $item['recommended_option']==2 ? 'bg-success bg-opacity-10 fw-bold':'' ?>"><?= escape($item['option2_vendor']) ?></td>
                            <td class="<?= $item['recommended_option']==2 ? 'bg-success bg-opacity-10 fw-bold':'' ?>"><?= $item['option2_cost'] ?></td>
                            <td class="<?= $item['recommended_option']==3 ? 'bg-success bg-opacity-10 fw-bold':'' ?>"><?= escape($item['option3_vendor']) ?></td>
                            <td class="<?= $item['recommended_option']==3 ? 'bg-success bg-opacity-10 fw-bold':'' ?>"><?= $item['option3_cost'] ?></td>
                            <td>Option <?= $item['recommended_option'] ?></td>
                            <td>
                                <?php if($item['approval_status'] == 'pending'): ?>
                                    <!-- Assume GD or Admin can approve -->
                                    <form method="post">
                                        <input type="hidden" name="action" value="gd_approve">
                                        <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                        <select name="status" class="form-select form-select-sm mb-1" onchange="this.form.submit()">
                                            <option value="pending" selected>Pending</option>
                                            <option value="approved">Approve</option>
                                            <option value="rejected">Reject</option>
                                        </select>
                                    </form>
                                <?php else: ?>
                                    <span class="badge <?= $item['approval_status']=='approved'?'bg-success':'bg-danger' ?>"><?= strtoupper($item['approval_status']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if($item['recommendation_reason'] || $item['remarks']): ?>
                        <tr>
                            <td colspan="9" class="bg-light small">
                                <strong>Reason:</strong> <?= escape($item['recommendation_reason']) ?> &nbsp;&nbsp;|&nbsp;&nbsp;
                                <strong>Remarks:</strong> <?= escape($item['remarks']) ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                        <?php endforeach; ?>
                        <?php if(empty($items)): ?>
                            <tr><td colspan="9" class="text-center text-muted p-4">No procurement items added.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="addItemModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form class="modal-content" method="post">
      <div class="modal-header">
        <h5 class="modal-title">Add Procurement Item</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="add_item">
        <div class="row mb-3">
            <div class="col-md-6">
                <label>Item Name *</label>
                <input type="text" name="item_name" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label>Quantity</label>
                <input type="number" name="quantity" class="form-control" value="1">
            </div>
            <div class="col-md-3">
                <label>Unit</label>
                <input type="text" name="unit" class="form-control" placeholder="e.g. pcs, set">
            </div>
        </div>
        
        <div class="row mb-2"><div class="col-12"><hr><h6>Option 1</h6></div></div>
        <div class="row mb-3">
            <div class="col-md-6"><input type="text" name="opt1_vendor" class="form-control" placeholder="Vendor 1"></div>
            <div class="col-md-6"><input type="number" step="0.01" name="opt1_cost" class="form-control" placeholder="Cost"></div>
        </div>

        <div class="row mb-2"><div class="col-12"><h6>Option 2</h6></div></div>
        <div class="row mb-3">
            <div class="col-md-6"><input type="text" name="opt2_vendor" class="form-control" placeholder="Vendor 2"></div>
            <div class="col-md-6"><input type="number" step="0.01" name="opt2_cost" class="form-control" placeholder="Cost"></div>
        </div>

        <div class="row mb-2"><div class="col-12"><h6>Option 3</h6></div></div>
        <div class="row mb-3">
            <div class="col-md-6"><input type="text" name="opt3_vendor" class="form-control" placeholder="Vendor 3"></div>
            <div class="col-md-6"><input type="number" step="0.01" name="opt3_cost" class="form-control" placeholder="Cost"></div>
        </div>
        
        <div class="row mb-3 mt-4">
            <div class="col-md-4">
                <label>Recommended Option</label>
                <select name="recommended" class="form-select">
                    <option value="1">Option 1</option>
                    <option value="2">Option 2</option>
                    <option value="3">Option 3</option>
                </select>
            </div>
            <div class="col-md-8">
                <label>Reason for recommendation</label>
                <input type="text" name="reason" class="form-control">
            </div>
        </div>
        
        <div class="mb-3">
            <label>Remarks</label>
            <textarea name="remarks" class="form-control" rows="2"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Save Item</button>
      </div>
    </form>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
