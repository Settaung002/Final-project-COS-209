<?php
// Database connection section.

    
class Database {
    private static ?PDO $instance = null;

    // Keep the connection constructor private. 
    private function __construct() {}

    // Get database connection
    public static function connect(): PDO {
        if (self::$instance === null) {
            $host = 'localhost';
            $dbname = 'green_ev_db';
            $username = 'root';
            $password = '';

            try {
                // Set safe PDO options for database queries.
                self::$instance = new PDO(
                    "mysql:host=$host;dbname=$dbname;charset=utf8mb4", 
                    $username, 
                    $password, 
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );
            } catch (PDOException $ex) {
                die("Database Connection Failed: " . $ex->getMessage());
            }
        }

        return self::$instance;
    }
}
