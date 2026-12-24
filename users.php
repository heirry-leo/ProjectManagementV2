<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
requireRole('Super Admin'); // Only admins can manage users

$db = Database::getInstance()->getConnection();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = $_POST['full_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $roleId = $_POST['role_id'] ?? 0;
    $password = $_POST['password'] ?? '';
    $capacity = $_POST['capacity'] ?? 40;

    if ($fullName && $email && $roleId && $password) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $db->prepare("INSERT INTO users (role_id, full_name, email, password_hash, weekly_capacity_hours) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$roleId, $fullName, $email, $hash, $capacity]);
            $message = "User created successfully.";
            logAction($_SESSION['user_id'], 'create_user', 'users', $db->lastInsertId());
        } catch (PDOException $e) {
            $message = "Error creating user: " . $e->getMessage();
        }
    }
}

$users = $db->query("SELECT u.*, r.name as role_name FROM users u JOIN roles r ON u.role_id = r.id")->fetchAll();
$roles = $db->query("SELECT * FROM roles")->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - <?= escape(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php"><?= escape(APP_NAME) ?></a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link active" href="users.php">Users</a></li>
                </ul>
                <div class="d-flex">
                    <span class="navbar-text me-3">Logged in as <?= escape($_SESSION['full_name']) ?></span>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>User Management</h2>
        <?php if ($message): ?>
            <div class="alert alert-info"><?= escape($message) ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">Register New Staff</div>
                    <div class="card-body">
                        <form method="post">
                            <div class="mb-3">
                                <label>Full Name</label>
                                <input type="text" name="full_name" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label>Role</label>
                                <select name="role_id" class="form-select" required>
                                    <option value="">Select Role...</option>
                                    <?php foreach($roles as $r): ?>
                                        <option value="<?= $r['id'] ?>"><?= escape($r['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label>Weekly Capacity (Hours)</label>
                                <input type="number" name="capacity" class="form-control" value="40" required>
                            </div>
                            <div class="mb-3">
                                <label>Password</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Create User</button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">Active Staff</div>
                    <div class="card-body">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Capacity</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($users as $u): ?>
                                <tr>
                                    <td><?= escape($u['full_name']) ?></td>
                                    <td><?= escape($u['email']) ?></td>
                                    <td><span class="badge bg-secondary"><?= escape($u['role_name']) ?></span></td>
                                    <td><?= escape($u['weekly_capacity_hours']) ?> hrs</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

