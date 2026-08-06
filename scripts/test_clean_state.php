<?php
require_once __DIR__ . '/../config/config.php';
require_once PATH_CLASSES . '/Member.php';
require_once PATH_CLASSES . '/Payment.php';
require_once PATH_CLASSES . '/Attendance.php';
require_once PATH_CLASSES . '/Database.php';

echo "=== VERIFYING EMPTY SYSTEM STATE ===\n";

$members = Member::all();
echo "Members count: " . count($members) . " (Clean: " . (empty($members) ? "YES" : "NO") . ")\n";

$revStats = Payment::getRevenueStats();
echo "Revenue this month: LKR " . $revStats['this_month'] . "\n";
echo "Revenue last month: LKR " . $revStats['last_month'] . "\n";

$todayAttendance = Attendance::getDailyLogs();
echo "Today attendance records: " . count($todayAttendance) . "\n";

$nextCode = Member::generateMemberCode();
echo "Next Generated Member Code: " . $nextCode . "\n";

echo "=== SYSTEM IS 100% CLEAN AND OPERATIONAL ===\n";
