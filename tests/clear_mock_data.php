<?php
/**
 * FitTrack - Safe Mock Data Cleanup (Option 1)
 */
require_once __DIR__ . '/../config/config.php';
require_once PATH_CLASSES . '/Database.php';

try {
    $db = Database::getInstance();

    echo "Starting Mock Data Cleanup (Option 1)...\n";

    // Disable foreign key checks for clean truncation
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");

    $tablesToClear = [
        'attendance',
        'class_bookings',
        'payments',
        'memberships',
        'members',
        'maintenance',
        'activity_logs',
        'notifications',
    ];

    foreach ($tablesToClear as $table) {
        $db->exec("TRUNCATE TABLE `{$table}`");
        echo " [CLEARED] Table `{$table}` truncated and reset.\n";
    }

    // Re-enable foreign key checks
    $db->exec("SET FOREIGN_KEY_CHECKS = 1");

    // Insert an initial clean activity log entry
    $db->exec("INSERT INTO `activity_logs` (`user_id`, `action`, `module`, `details`, `ip_address`, `created_at`) 
               VALUES (1, 'System Reset', 'System', 'Transactional mock data cleared. Ready for live operations.', '127.0.0.1', NOW())");

    echo "\nMock data cleanup completed successfully!\n";
    echo "========================================\n";
    echo "Summary of current database counts:\n";

    $allTables = [
        'users',
        'roles',
        'settings',
        'membership_plans',
        'trainers',
        'classes',
        'equipment',
        'members',
        'memberships',
        'payments',
        'attendance',
        'class_bookings',
        'maintenance',
        'activity_logs',
        'notifications'
    ];

    foreach ($allTables as $t) {
        $count = (int) Database::fetchColumn("SELECT COUNT(*) FROM `{$t}`");
        echo " - {$t}: {$count} records\n";
    }

} catch (Exception $e) {
    echo "Error during cleanup: " . $e->getMessage() . "\n";
    exit(1);
}
