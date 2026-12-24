<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$db = Database::getInstance()->getConnection();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $project_type_id = $_POST['project_type_id'] ?? 0;
    
    // Core fields
    $client_id = !empty($_POST['client_id']) ? $_POST['client_id'] : null;
    $brand_id = !empty($_POST['brand_id']) ? $_POST['brand_id'] : null;
    $region = !empty($_POST['region']) ? $_POST['region'] : null;
    $location = !empty($_POST['location']) ? $_POST['location'] : null;
    
    // Date fields based on type
    $proposal_submission_date = !empty($_POST['proposal_submission_date']) ? $_POST['proposal_submission_date'] : null;
    $event_start_date = !empty($_POST['event_start_date']) ? $_POST['event_start_date'] : null;
    $event_end_date = !empty($_POST['event_end_date']) ? $_POST['event_end_date'] : null;
    $rental_start_date = !empty($_POST['rental_start_date']) ? $_POST['rental_start_date'] : null;
    $rental_end_date = !empty($_POST['rental_end_date']) ? $_POST['rental_end_date'] : null;
    $delivery_date = !empty($_POST['delivery_date']) ? $_POST['delivery_date'] : null;
    
    // Other fields
    $pallet_size = $_POST['pallet_size'] ?? null;
    $number_of_pallet = !empty($_POST['number_of_pallet']) ? (int)$_POST['number_of_pallet'] : null;

    if ($title && $project_type_id) {
        try {
            $db->beginTransaction();

            // 1. Create Project
            $stmt = $db->prepare("
                INSERT INTO projects 
                (title, project_type_id, status_id, client_id, brand_id, region, location, proposal_submission_date, event_start_date, event_end_date, rental_start_date, rental_end_date, delivery_date, pallet_size, number_of_pallet, created_by) 
                VALUES (?, ?, 2, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            "); // status_id 2 = NEW PROJECT
            $stmt->execute([
                $title, $project_type_id, $client_id, $brand_id, $region, $location,
                $proposal_submission_date, $event_start_date, $event_end_date,
                $rental_start_date, $rental_end_date, $delivery_date,
                $pallet_size, $number_of_pallet, $_SESSION['user_id']
            ]);
            $projectId = $db->lastInsertId();

            // 2. Auto-Trigger Engine: Generate Workflow Tasks based on task_templates and workflow_stages
            $tplTasksStmt = $db->prepare("
                SELECT tt.*, dr.base_date_field, dr.offset_days, dr.offset_direction
                FROM task_templates tt
                JOIN workflow_stages ws ON tt.workflow_stage_id = ws.id
                LEFT JOIN deadline_rules dr ON dr.task_template_id = tt.id
                WHERE ws.project_type_id = ?
            ");
            $tplTasksStmt->execute([$project_type_id]);
            $templateTasks = $tplTasksStmt->fetchAll();

            $insertTaskStmt = $db->prepare("
                INSERT INTO project_tasks 
                (project_id, task_template_id, title, description, department_id, due_date) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            foreach ($templateTasks as $tTask) {
                $dueDate = null;
                // Calculate smart deadline
                if ($tTask['base_date_field']) {
                    $baseDate = null;
                    switch ($tTask['base_date_field']) {
                        case 'proposal_submission_date': $baseDate = $proposal_submission_date; break;
                        case 'event_start_date': $baseDate = $event_start_date; break;
                        case 'event_end_date': $baseDate = $event_end_date; break;
                        case 'rental_start_date': $baseDate = $rental_start_date; break;
                        case 'rental_end_date': $baseDate = $rental_end_date; break;
                        case 'delivery_date': $baseDate = $delivery_date; break;
                    }
                    if ($baseDate) {
                        $offset = $tTask['offset_direction'] === 'before' ? -$tTask['offset_days'] : $tTask['offset_days'];
                        $dueDate = calculateBusinessDayOffset($baseDate, $offset);
                    }
                }
                
                $insertTaskStmt->execute([
                    $projectId,
                    $tTask['id'],
                    $tTask['title'],
                    $tTask['description'],
                    $tTask['department_id'],
                    $dueDate
                ]);
            }

            $db->commit();
            header('Location: ' . APP_URL . '/project_view.php?id=' . $projectId);
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $message = "Error creating project: " . $e->getMessage();
        }
    } else {
        $message = "Please fill all required fields.";
    }
}

$types = $db->query("SELECT * FROM project_types")->fetchAll();
$clients = $db->query("SELECT * FROM clients")->fetchAll();
// If brands exist, usually loaded via ajax, but let's just pass all for simplicity
$brands = $db->query("SELECT * FROM brands")->fetchAll();
?>
<?php require 'includes/header.php'; ?>

<div class="container mt-4">
    <h2>Create New Project</h2>
    <?php if ($message): ?>
        <div class="alert alert-danger"><?= escape($message) ?></div>
    <?php endif; ?>

    <div class="card mt-3 mb-5">
        <div class="card-body">
            <form method="post" id="createProjectForm">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label>Project Title *</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label>Project Type *</label>
                        <select name="project_type_id" id="project_type_id" class="form-select" required>
                            <option value="">Select Project Type...</option>
                            <?php foreach($types as $type): ?>
                                <option value="<?= $type['id'] ?>"><?= escape($type['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Workflow is generated automatically based on this selection.</small>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label>Client</label>
                        <select name="client_id" class="form-select">
                            <option value="">None</option>
                            <?php foreach($clients as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= escape($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>Brand</label>
                        <select name="brand_id" class="form-select">
                            <option value="">None</option>
                            <?php foreach($brands as $b): ?>
                                <option value="<?= $b['id'] ?>"><?= escape($b['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 common-fields">
                        <label>Region</label>
                        <select name="region" class="form-select">
                            <option value="">Select...</option>
                            <option value="WM">West Malaysia (WM)</option>
                            <option value="Sabah">Sabah</option>
                            <option value="Sarawak">Sarawak</option>
                        </select>
                    </div>
                </div>
                <div class="row mb-4 common-fields">
                    <div class="col-md-12">
                        <label>Location</label>
                        <input type="text" name="location" class="form-control">
                    </div>
                </div>

                <hr>
                
                <!-- Dynamic Fields Based on Project Type -->
                <h5 class="mb-3 text-primary">Project Deadlines & Details</h5>
                
                <div class="row mb-3 event-fields" style="display: none;">
                    <div class="col-md-4">
                        <label>Proposal Submission Date</label>
                        <input type="date" name="proposal_submission_date" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label>Event/Campaign Start Date</label>
                        <input type="date" name="event_start_date" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label>Event/Campaign End Date</label>
                        <input type="date" name="event_end_date" class="form-control">
                    </div>
                </div>

                <div class="row mb-3 warehouse-fields" style="display: none;">
                    <div class="col-md-6">
                        <label>Rental Start Date</label>
                        <input type="date" name="rental_start_date" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label>Rental End Date</label>
                        <input type="date" name="rental_end_date" class="form-control">
                    </div>
                    <div class="col-md-6 mt-3">
                        <label>Pallet Size</label>
                        <input type="text" name="pallet_size" class="form-control" placeholder="e.g. 100x120 cm">
                    </div>
                    <div class="col-md-6 mt-3">
                        <label>Number of Pallets</label>
                        <input type="number" name="number_of_pallet" class="form-control">
                    </div>
                </div>

                <div class="row mb-3 printing-fields" style="display: none;">
                    <div class="col-md-6">
                        <label>Date to Deliver</label>
                        <input type="date" name="delivery_date" class="form-control">
                        <small class="text-danger">Tasks strictly cannot go beyond this date.</small>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">Create Project & Generate Workflow</button>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('project_type_id').addEventListener('change', function() {
    // Hide all dynamic fields first
    document.querySelectorAll('.event-fields, .warehouse-fields, .printing-fields').forEach(el => el.style.display = 'none');
    
    const typeName = this.options[this.selectedIndex].text;
    
    if (typeName.includes('Warehouse')) {
        document.querySelectorAll('.warehouse-fields').forEach(el => el.style.display = '');
    } else if (typeName.includes('Printing')) {
        document.querySelectorAll('.printing-fields').forEach(el => el.style.display = '');
    } else if (typeName !== 'Select Project Type...') {
        // Event, Outlet Campaign, Roving, Roadshow
        document.querySelectorAll('.event-fields').forEach(el => el.style.display = '');
    }
});
</script>

<?php require 'includes/footer.php'; ?>
