<?php
require_once __DIR__ . '/../config/config.php';
require_once PATH_CLASSES . '/User.php';
require_once PATH_CLASSES . '/Database.php';
require_once PATH_INCLUDES . '/auth_guard.php';

echo "=============================================\n";
echo "       FITTRACK RBAC VERIFICATION TEST       \n";
echo "=============================================\n\n";

// Test 1: Authenticate Admin
$adminAuth = User::authenticate('admin', 'admin123');
if ($adminAuth) User::login($adminAuth);
echo "[TEST 1] Admin Authentication: " . ($adminAuth ? "SUCCESS" : "FAILED") . "\n";
echo "         Role Name: " . ($_SESSION['role_name'] ?? 'NONE') . "\n";
echo "         Has Admin Role: " . (hasRole('Admin') ? "TRUE (Correct)" : "FALSE (Error)") . "\n\n";

// Test 2: Authenticate Receptionist
$recAuth = User::authenticate('receptionist', 'admin123');
if ($recAuth) User::login($recAuth);
echo "[TEST 2] Receptionist Authentication: " . ($recAuth ? "SUCCESS" : "FAILED") . "\n";
echo "         Role Name: " . ($_SESSION['role_name'] ?? 'NONE') . "\n";
echo "         Has Admin Role: " . (hasRole('Admin') ? "TRUE (Error: Receptionist has admin!)" : "FALSE (Correct: Receptionist does NOT have admin)") . "\n";
echo "         Has Receptionist Role: " . (hasRole('Receptionist') ? "TRUE (Correct)" : "FALSE (Error)") . "\n\n";

// Test 3: Check that Manager and Trainer logins no longer exist
$mgrAuth = User::authenticate('manager', 'admin123');
echo "[TEST 3] Manager Account Login: " . ($mgrAuth ? "EXISTS (Error)" : "BLOCKED / DOES NOT EXIST (Correct)") . "\n";

$trnAuth = User::authenticate('trainer_kasun', 'admin123');
echo "         Trainer Account Login: " . ($trnAuth ? "EXISTS (Error)" : "BLOCKED / DOES NOT EXIST (Correct)") . "\n\n";

// Test 4: View-level permission audit
echo "[TEST 4] View Protection Audit:\n";

$adminExclusiveFiles = [
    'views/plans/index.php',
    'views/plans/create.php',
    'views/plans/edit.php',
    'views/plans/delete.php',
    'views/trainers/index.php',
    'views/trainers/create.php',
    'views/trainers/edit.php',
    'views/equipment/index.php',
    'views/equipment/create.php',
    'views/equipment/edit.php',
    'views/equipment/maintenance.php',
    'views/reports/index.php',
    'views/members/delete.php',
    'views/classes/create.php',
    'views/classes/edit.php',
    'views/classes/delete.php',
];

$allAdminProtected = true;
foreach ($adminExclusiveFiles as $file) {
    $content = file_get_contents(APP_ROOT . '/' . $file);
    if (strpos($content, "requireRole('Admin')") !== false || strpos($content, 'requireRole("Admin")') !== false) {
        echo "   [✓] Admin Exclusive: {$file}\n";
    } else {
        echo "   [✗] FAILS REQUIREMENT: {$file}\n";
        $allAdminProtected = false;
    }
}

echo "\n[RESULT] All Admin Exclusive endpoints strictly guarded: " . ($allAdminProtected ? "YES" : "NO") . "\n";
echo "=============================================\n";
