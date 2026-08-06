<?php
require_once __DIR__ . '/../config/config.php';
require_once PATH_CLASSES . '/Database.php';

$users = Database::fetchAll("SELECT u.id, u.username, u.email, u.full_name, u.status, u.role_id, r.role_name, u.password_hash 
                             FROM users u 
                             LEFT JOIN roles r ON u.role_id = r.id");
echo "=== USERS AND ROLES IN DATABASE ===\n";
foreach ($users as $u) {
    echo "ID: {$u['id']} | Username: {$u['username']} | Role: {$u['role_name']} (Role ID: {$u['role_id']}) | Status: {$u['status']} | Email: {$u['email']}\n";
    // Check if password verifies against 'Admin@123', 'Manager@123', 'Reception@123', 'Trainer@123', 'admin123', 'password'
    $common = ['Admin@123', 'Manager@123', 'Reception@123', 'Trainer@123', 'admin123', 'password', 'password123', '123456', 'manager', 'receptionist'];
    $foundPass = 'UNKNOWN';
    foreach ($common as $p) {
        if (password_verify($p, $u['password_hash'])) {
            $foundPass = $p;
            break;
        }
    }
    echo "   -> Password is: [{$foundPass}]\n";
}

$roles = Database::fetchAll("SELECT * FROM roles");
echo "\n=== ROLES IN DATABASE ===\n";
foreach ($roles as $r) {
    echo "Role ID: {$r['id']} | Name: {$r['role_name']}\n";
}
