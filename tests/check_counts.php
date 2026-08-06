<?php
require_once __DIR__ . '/../config/config.php';
require_once PATH_CLASSES . '/Database.php';

$tables = ['members', 'memberships', 'payments', 'attendance', 'classes', 'class_bookings', 'trainers', 'equipment', 'maintenance', 'activity_logs', 'notifications', 'membership_plans', 'users', 'roles', 'settings'];

foreach ($tables as $t) {
    try {
        $count = Database::fetchColumn("SELECT COUNT(*) FROM `{$t}`");
        echo "{$t}: {$count}\n";
    } catch (Exception $e) {
        echo "{$t}: ERROR ({$e->getMessage()})\n";
    }
}
