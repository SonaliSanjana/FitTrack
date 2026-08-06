<?php
require_once __DIR__ . '/../config/config.php';
require_once PATH_CLASSES . '/Database.php';

echo "=== ROLES TABLE SCHEMA ===\n";
$roleCols = Database::fetchAll("DESCRIBE roles");
print_r($roleCols);

echo "=== USERS TABLE SCHEMA ===\n";
$userCols = Database::fetchAll("DESCRIBE users");
print_r($userCols);
