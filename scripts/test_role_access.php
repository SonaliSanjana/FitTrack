<?php
require_once __DIR__ . '/../config/config.php';
require_once PATH_CLASSES . '/User.php';

$rolesToTest = [
    ['user' => 'admin', 'pass' => 'admin123', 'expectedRole' => 'Admin'],
    ['user' => 'manager', 'pass' => 'admin123', 'expectedRole' => 'Manager'],
    ['user' => 'receptionist', 'pass' => 'admin123', 'expectedRole' => 'Receptionist'],
    ['user' => 'trainer_kasun', 'pass' => 'admin123', 'expectedRole' => 'Trainer'],
];

echo "=== ROLE ACCESS & LOGIN VERIFICATION ===\n";
foreach ($rolesToTest as $t) {
    $u = User::authenticate($t['user'], $t['pass']);
    if ($u && $u['role_name'] === $t['expectedRole']) {
        echo " [PASS] Successfully authenticated {$t['user']} -> Role: {$u['role_name']}\n";
    } else {
        echo " [FAIL] Failed for {$t['user']}\n";
    }
}
