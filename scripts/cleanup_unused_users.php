<?php
require_once __DIR__ . '/../config/config.php';
require_once PATH_CLASSES . '/Database.php';

// Remove manager and trainer logins from users table
$deleted = Database::execute("DELETE FROM users WHERE username IN ('manager', 'trainer_kasun', 'trainer_anusha') OR role_id IN (3, 4)");
echo "Unused user login accounts deleted: " . ($deleted ? "Success" : "None found") . "\n";

$users = Database::fetchAll("SELECT u.id, u.username, u.email, u.full_name, u.status, r.role_name 
                             FROM users u 
                             LEFT JOIN roles r ON u.role_id = r.id");
echo "=== REMAINING ACTIVE SYSTEM USERS ===\n";
foreach ($users as $u) {
    echo "ID: {$u['id']} | Username: {$u['username']} | Role: {$u['role_name']} | Status: {$u['status']} | Email: {$u['email']}\n";
}
