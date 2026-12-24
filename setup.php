<?php
require_once 'includes/config.php';
require_once 'includes/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    $sql = file_get_contents('database.sql');
    $db->exec($sql);
    echo "Database setup successful.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
