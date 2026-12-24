<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireLogin();
$db = Database::getInstance()->getConnection();
$pageTitle = "Global Search";

$q = $_GET['q'] ?? '';
$results = [];

if ($q) {
    // Search Projects
    $stmt = $db->prepare("SELECT id, title, 'Project' as type FROM projects WHERE title LIKE ?");
    $stmt->execute(["%$q%"]);
    $results = array_merge($results, $stmt->fetchAll());
    
    // Search Invoices
    $stmt = $db->prepare("SELECT project_id as id, invoice_number as title, 'Invoice' as type FROM invoices WHERE invoice_number LIKE ?");
    $stmt->execute(["%$q%"]);
    $results = array_merge($results, $stmt->fetchAll());
    
    // Search Outlets
    $stmt = $db->prepare("SELECT id, name as title, 'Outlet' as type FROM outlets WHERE name LIKE ?");
    $stmt->execute(["%$q%"]);
    $results = array_merge($results, $stmt->fetchAll());
}

require 'includes/header.php';
?>
<h2 class="mb-4">Global Search</h2>

<form method="get" class="mb-4 d-flex">
    <input type="text" name="q" class="form-control form-control-lg me-2" placeholder="Search projects, invoices, outlets..." value="<?= escape($q) ?>">
    <button type="submit" class="btn btn-primary btn-lg">Search</button>
</form>

<?php if($q): ?>
    <div class="saas-card p-4">
        <h5 class="fw-bold mb-3">Results for "<?= escape($q) ?>"</h5>
        <div class="list-group">
            <?php foreach($results as $r): 
                $link = '#';
                if($r['type']=='Project') $link = "project_view.php?id=".$r['id'];
                if($r['type']=='Invoice') $link = "closure.php?project_id=".$r['id'];
                if($r['type']=='Outlet') $link = "execution.php"; // requires filtering ideally
            ?>
            <a href="<?= $link ?>" class="list-group-item list-group-item-action">
                <span class="badge bg-secondary me-2"><?= $r['type'] ?></span> <?= escape($r['title']) ?>
            </a>
            <?php endforeach; ?>
            <?php if(empty($results)): ?>
                <div class="text-muted">No results found.</div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
