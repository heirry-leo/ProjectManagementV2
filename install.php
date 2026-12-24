<?php
require_once 'includes/config.php';
require_once 'includes/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    
    // Create DB if it doesn't exist (if the connection was made without dbname)
    $db->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "`");
    $db->exec("USE `" . DB_NAME . "`");

    $sql = file_get_contents('database.sql');
    
    // Execute SQL script
    $db->exec($sql);
    
    echo "<h1>Database installation successful!</h1>";
    echo "<p><a href='login.php'>Go to Login</a></p>";
} catch (Exception $e) {
    echo "<h1>Installation Failed</h1>";
    echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
