<?php
/**
 * FitTrack - Database Connection & Query Wrapper Class (Singleton Pattern with PDO)
 */

class Database {
    private static ?PDO $instance = null;

    // Private constructor to prevent direct instantiation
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
                if (defined('APP_ENV') && APP_ENV === 'development') {
                    die("Database Connection Error: " . $e->getMessage());
                } else {
                    die("A database connection error occurred. Please try again later.");
                }
            }
        }

        return self::$instance;
    }

    /**
     * Execute a parameterized SQL query and return PDOStatement
     */
    public static function query(string $sql, array $params = []): PDOStatement {
        $pdo = self::getInstance();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Execute a statement and return affected row count
     */
    public static function execute(string $sql, array $params = []): int {
        return self::query($sql, $params)->rowCount();
    }

    /**
     * Fetch all records matching the query
     */
    public static function fetchAll(string $sql, array $params = []): array {
        return self::query($sql, $params)->fetchAll();
    }

    /**
     * Fetch single record matching the query
     */
    public static function fetchOne(string $sql, array $params = []): ?array {
        $result = self::query($sql, $params)->fetch();
        return $result ?: null;
    }

    /**
     * Fetch single scalar value (e.g. COUNT(*))
     */
    public static function fetchColumn(string $sql, array $params = []) {
        return self::query($sql, $params)->fetchColumn();
    }

    /**
     * Get last inserted record ID
     */
    public static function lastInsertId(): string {
        return self::getInstance()->lastInsertId();
    }

    /**
     * Begin Database Transaction
     */
    public static function beginTransaction(): bool {
        return self::getInstance()->beginTransaction();
    }

    /**
     * Commit Database Transaction
     */
    public static function commit(): bool {
        return self::getInstance()->commit();
    }

    /**
     * Rollback Database Transaction
     */
    public static function rollBack(): bool {
        return self::getInstance()->rollBack();
    }
}
