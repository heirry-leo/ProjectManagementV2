<?php
// includes/auth.php
require_once 'config.php';
require_once 'Database.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
}

function hasRole($roleName) {
    return isset($_SESSION['role_name']) && $_SESSION['role_name'] === $roleName;
}

function requireRole($roleName) {
    if (!hasRole($roleName)) {
        http_response_code(403);
        die('Forbidden: You do not have the required role to access this page.');
    }
}

function loginUser($email, $password) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("
        SELECT u.*, r.name as role_name 
        FROM users u 
        JOIN roles r ON u.role_id = r.id 
        WHERE u.email = :email AND u.status = 'active'
    ");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user && ($user['password_hash'] === $password || password_verify($password, $user['password_hash']))) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role_id'] = $user['role_id'];
        $_SESSION['role_name'] = $user['role_name'];
        $_SESSION['full_name'] = $user['full_name'];
        
        // Audit log
        logAction($user['id'], 'login', 'users', $user['id']);
        return true;
    }
    return false;
}

function logoutUser() {
    if (isset($_SESSION['user_id'])) {
        logAction($_SESSION['user_id'], 'logout', 'users', $_SESSION['user_id']);
    }
    session_destroy();
    header('Location: ' . APP_URL . '/login.php');
    exit;
}

function logAction($userId, $action, $entityType, $entityId) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("INSERT INTO audit_logs (user_id, action, entity_type, entity_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $action, $entityType, $entityId]);
}

