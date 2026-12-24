<?php
// includes/config.php

define('DB_HOST', 'localhost');
define('DB_NAME', 'project_management_v2');
define('DB_USER', 'root');
define('DB_PASS', ''); // XAMPP default is usually empty

define('APP_URL', 'http://localhost/ProjectManagementV2');
define('APP_NAME', 'PMS Dashboard');

// Start session securely
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

// Turn on error reporting for development
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

