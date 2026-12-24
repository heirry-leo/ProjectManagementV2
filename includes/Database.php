<?php
// includes/Database.php

class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        require_once 'config.php';
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (\PDOException $e) {
            // Try without dbname in case the database doesn't exist yet
            $dsn_nodb = "mysql:host=" . DB_HOST . ";charset=utf8mb4";
            try {
                $this->pdo = new PDO($dsn_nodb, DB_USER, DB_PASS, $options);
            } catch (\PDOException $e2) {
                throw new \PDOException($e2->getMessage(), (int)$e2->getCode());
            }
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->pdo;
    }
}
