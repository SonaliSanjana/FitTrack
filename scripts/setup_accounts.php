<?php
require_once __DIR__ . '/../config/config.php';
require_once PATH_CLASSES . '/Database.php';

// 1. Roles setup
$roles = [
    'Admin' => 'System Administrator with unrestricted access',
    'Manager' => 'Gym Floor & Operations Manager',
    'Receptionist' => 'Front Desk Receptionist for member check-ins and registrations',
    'Trainer' => 'Fitness Trainer and Class Instructor'
];

foreach ($roles as $rName => $rDesc) {
    $existing = Database::fetchOne("SELECT id FROM roles WHERE role_name = :name", [':name' => $rName]);
    if (!$existing) {
        Database::query("INSERT INTO roles (role_name, description) VALUES (:name, :desc)", [
            ':name' => $rName,
            ':desc' => $rDesc
        ]);
        echo "Created role: {$rName}\n";
    } else {
        echo "Role exists: {$rName} (ID: {$existing['id']})\n";
    }
}

// Fetch role IDs
$adminRoleId = Database::fetchOne("SELECT id FROM roles WHERE role_name = 'Admin'")['id'];
$managerRoleId = Database::fetchOne("SELECT id FROM roles WHERE role_name = 'Manager'")['id'];
$recRoleId = Database::fetchOne("SELECT id FROM roles WHERE role_name = 'Receptionist'")['id'];
$trainerRoleId = Database::fetchOne("SELECT id FROM roles WHERE role_name = 'Trainer'")['id'];

$passHash = password_hash('admin123', PASSWORD_DEFAULT);

// 2. Setup/Reset Users with 'admin123'
$usersToEnsure = [
    [
        'username' => 'admin',
        'role_id' => $adminRoleId,
        'full_name' => 'System Administrator',
        'email' => 'admin@fittrack.lk',
        'phone' => '0771234567'
    ],
    [
        'username' => 'manager',
        'role_id' => $managerRoleId,
        'full_name' => 'Chamara Silva (Gym Manager)',
        'email' => 'manager@fittrack.lk',
        'phone' => '0772345678'
    ],
    [
        'username' => 'receptionist',
        'role_id' => $recRoleId,
        'full_name' => 'Kavindi Perera (Front Desk)',
        'email' => 'reception@fittrack.lk',
        'phone' => '0773456789'
    ],
    [
        'username' => 'trainer_kasun',
        'role_id' => $trainerRoleId,
        'full_name' => 'Kasun Jayasinghe (Senior Trainer)',
        'email' => 'kasun.trainer@fittrack.lk',
        'phone' => '0774567890'
    ]
];

foreach ($usersToEnsure as $u) {
    $existing = Database::fetchOne("SELECT id FROM users WHERE username = :uname", [':uname' => $u['username']]);
    if (!$existing) {
        Database::query("INSERT INTO users (role_id, username, password_hash, full_name, email, phone, status) 
                         VALUES (:role_id, :username, :pass, :full_name, :email, :phone, 'Active')", [
            ':role_id' => $u['role_id'],
            ':username' => $u['username'],
            ':pass' => $passHash,
            ':full_name' => $u['full_name'],
            ':email' => $u['email'],
            ':phone' => $u['phone']
        ]);
        echo "Created user '{$u['username']}' with role ID {$u['role_id']}\n";
    } else {
        Database::query("UPDATE users SET role_id = :role_id, password_hash = :pass, status = 'Active', full_name = :full_name, email = :email WHERE id = :id", [
            ':role_id' => $u['role_id'],
            ':pass' => $passHash,
            ':full_name' => $u['full_name'],
            ':email' => $u['email'],
            ':id' => $existing['id']
        ]);
        echo "Updated and reset password for user '{$u['username']}'\n";
    }
}

echo "\n=== VERIFYING AUTHENTICATION FOR ALL USERS ===\n";
require_once PATH_CLASSES . '/User.php';

$testAccounts = ['admin', 'manager', 'receptionist', 'trainer_kasun'];
foreach ($testAccounts as $account) {
    $authUser = User::authenticate($account, 'admin123');
    if ($authUser) {
        echo " [PASS] User '{$account}' authenticated successfully as Role: '{$authUser['role_name']}'!\n";
    } else {
        echo " [FAIL] User '{$account}' authentication failed!\n";
    }
}
