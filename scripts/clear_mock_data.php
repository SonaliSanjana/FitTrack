<?php
require_once __DIR__ . '/../config/config.php';
require_once PATH_CLASSES . '/Database.php';

try {
    $pdo = Database::getInstance();
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    $tablesToTruncate = [
        'payments',
        'attendance',
        'class_bookings',
        'memberships',
        'notifications',
        'activity_logs',
        'maintenance',
        'members'
    ];

    echo "=== CLEARING TRANSACTIONAL MOCK DATA ===\n";
    foreach ($tablesToTruncate as $tbl) {
        $pdo->exec("TRUNCATE TABLE `{$tbl}`");
        echo "[✓] Cleared table: {$tbl}\n";
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    echo "\n=== REMAINING ROW COUNTS ===\n";
    $tables = Database::fetchAll("SHOW TABLES");
    $dbKey = 'Tables_in_' . DB_NAME;
    foreach ($tables as $t) {
        $tableName = $t[$dbKey] ?? current($t);
        $count = Database::fetchOne("SELECT COUNT(*) AS c FROM `{$tableName}`")['c'] ?? 0;
        echo "- {$tableName}: {$count} rows\n";
    }

    echo "\nMock data cleared successfully. Database is now clean and ready for real use.\n";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
