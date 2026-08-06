<?php
require_once __DIR__ . '/../config/config.php';
require_once PATH_CLASSES . '/Database.php';

$tables = Database::fetchAll("SHOW TABLES");
$dbKey = 'Tables_in_' . DB_NAME;

echo "=== DATABASE TABLES & ROW COUNTS ===\n";
foreach ($tables as $t) {
    $tableName = $t[$dbKey] ?? current($t);
    $count = Database::fetchOne("SELECT COUNT(*) AS c FROM `{$tableName}`")['c'] ?? 0;
    echo "- {$tableName}: {$count} rows\n";
}
