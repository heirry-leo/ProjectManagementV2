<?php
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/dashboard.php');
    exit;
}

header('Location: ' . APP_URL . '/login.php');
exit;

