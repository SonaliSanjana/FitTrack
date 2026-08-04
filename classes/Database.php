<?php
/**
 * FitTrack - Database Connection Class (Singleton Pattern with PDO)
 */

class Database {
    private static ?PDO $instance = null;

    // Private constructor to prevent direct creation of object
    private function __construct() {}
    
    // Prevent cloning
    private function __clone() {}

    /**
     * Get the single PDO database connection instance
     * 
     * @return PDO
     * @throws PDOException
     */
    public static function getInstance(): PDO {
        if (self::$instance === null) {
            // Require config if constants not defined
            if (!defined('DB_HOST')) {
                require_once dirname(__DIR__) . '/config/config.php';
            }

            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                // In development, display error; in production, show friendly message
                if (defined('APP_ENV') && APP_ENV === 'development') {
                    die("Database Connection Error: " . $e->getMessage());
                } else {
                    die("A database connection error occurred. Please try again later.");
                }
            }
        }

        return self::$instance;
    }
}
