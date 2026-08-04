<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once PATH_CLASSES . '/Database.php';

$hash = password_hash('admin123', PASSWORD_BCRYPT);
Database::query("UPDATE `users` SET `password_hash` = :hash", [':hash' => $hash]);

echo "SUCCESS: All demo users updated with password: admin123 (Hash: {$hash})\n";
