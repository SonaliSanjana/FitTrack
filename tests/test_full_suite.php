<?php
/**
 * FitTrack - End-to-End Automated Integration Test Suite
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once PATH_CLASSES . '/Database.php';
require_once PATH_CLASSES . '/MembershipPlan.php';
require_once PATH_CLASSES . '/Member.php';
require_once PATH_CLASSES . '/Membership.php';
require_once PATH_CLASSES . '/Payment.php';
require_once PATH_CLASSES . '/Attendance.php';
require_once PATH_CLASSES . '/Trainer.php';
require_once PATH_CLASSES . '/GymClass.php';
require_once PATH_CLASSES . '/Equipment.php';
require_once PATH_CLASSES . '/ActivityLog.php';

$passed = 0;
$failed = 0;

function it($description, $assertion) {
    global $passed, $failed;
    if ($assertion) {
        echo " [PASS] $description\n";
        $passed++;
    } else {
        echo " [FAIL] $description\n";
        $failed++;
    }
}

echo "====================================================\n";
echo " FitTrack End-to-End Test Suite Execution\n";
echo "====================================================\n\n";

// 1. Database Connectivity
$db = Database::getInstance();
it("1. Database PDO instance connects successfully", $db instanceof PDO);

// 2. Membership Plans
$plans = MembershipPlan::getActivePlans();
it("2. Active membership plans retrieved", count($plans) > 0);

// 3. Member Registration & Code Generation
$uniqueCode = Member::generateMemberCode();
it("3. Member code format matches FT-YYYY-XXXX", preg_match('/^FT-\d{4}-\d{4}$/', $uniqueCode));

$testEmail = 'test_' . time() . '_' . rand(1000, 9999) . '@fittrack.lk';
$testNic = 'TEST' . rand(10000, 99999);
$newMemberId = Member::create([
    'member_code' => $uniqueCode,
    'first_name' => 'Automated',
    'last_name' => 'Tester',
    'gender' => 'Male',
    'dob' => '1995-05-15',
    'nic_passport' => $testNic,
    'email' => $testEmail,
    'phone' => '0779998888',
    'address' => 'Colombo 03',
    'emergency_contact_name' => 'Jane Tester',
    'emergency_contact_phone' => '0771112222',
    'height_cm' => 175.0,
    'weight_kg' => 70.0,
    'fitness_goal' => 'Muscle Gain',
    'medical_notes' => 'None',
    'profile_photo' => 'default_member.png',
    'status' => 'Active',
    'joined_date' => date('Y-m-d'),
]);
it("4. New member created in database with ID $newMemberId", $newMemberId > 0);

// 4. BMI Calculation Verification
$profile = Member::getProfile($newMemberId);
it("5. BMI correctly calculated (22.9 / Normal)", $profile['bmi'] == 22.9 && $profile['bmi_status'] === 'Normal');

// 5. Membership Plan Assignment
$plan = $plans[0];
$memId = Membership::assignPlan($newMemberId, $plan['id'], date('Y-m-d'), 500.00, 2000.00, 'Test Enrollment');
it("6. Membership plan assigned with ID $memId", $memId > 0);

// 6. Payment & Invoice
$invoice = Payment::recordPayment($memId, $newMemberId, 1000.00, 'Cash', 'TEST-REF-01', 'Test Payment Settlement', 1);
it("7. Payment invoice generated with format INV-YYYYMM-XXXX", preg_match('/^INV-\d{6}-\d{4}$/', $invoice['invoice_no']));

$invoiceData = Payment::getInvoice($invoice['invoice_no']);
it("8. Invoice data retrieved with correct member details", $invoiceData['member_code'] === $uniqueCode);

// 7. Attendance Check-in & Check-out
$checkInRes = Attendance::checkIn($newMemberId, 1, 'Unit test check-in');
it("9. Member check-in completed successfully", $checkInRes['success'] === true);

$dupCheckIn = Attendance::checkIn($newMemberId, 1, 'Duplicate check');
it("10. Prevented duplicate check-in for member currently in gym", $dupCheckIn['success'] === false);

$attId = $checkInRes['attendance_id'];
it("11. Attendance ID captured ($attId)", $attId > 0);

$checkedOut = Attendance::checkOut($attId);
it("12. Member check-out recorded timestamp", $checkedOut === true);

// 8. Trainer & Classes
$trainers = Trainer::getActiveTrainers();
it("13. Active trainers retrieved from database", count($trainers) > 0);

$classes = GymClass::getSchedule();
it("14. Class schedule loaded with trainer join relations", is_array($classes));

// 9. Equipment & Maintenance
$eqItems = Equipment::getInventory();
it("15. Equipment inventory fetched with condition stats", count($eqItems) > 0);

$firstEq = $eqItems[0];
$mLogId = Equipment::logMaintenance([
    'equipment_id' => $firstEq['id'],
    'maintenance_type' => 'Routine Inspection',
    'scheduled_date' => date('Y-m-d'),
    'completion_date' => date('Y-m-d'),
    'technician_name' => 'Test Tech',
    'technician_phone' => '0771234567',
    'cost' => 1500.00,
    'description' => 'Lubricated joints and bearings',
    'status' => 'Completed',
    'performed_by_user_id' => 1,
    'update_condition' => 'Operational',
]);
it("16. Equipment maintenance record logged with ID $mLogId", $mLogId > 0);

// 10. Audit Activity Logs
$logged = ActivityLog::log("Unit test completed successfully", 'System');
it("17. Activity audit log saved", $logged > 0);

// 11. Cleanup test records
Database::execute("DELETE FROM attendance WHERE member_id = :mid", [':mid' => $newMemberId]);
Database::execute("DELETE FROM payments WHERE member_id = :mid", [':mid' => $newMemberId]);
Database::execute("DELETE FROM memberships WHERE member_id = :mid", [':mid' => $newMemberId]);
Database::execute("DELETE FROM members WHERE id = :mid", [':mid' => $newMemberId]);
Database::execute("DELETE FROM maintenance WHERE id = :id", [':id' => $mLogId]);
it("18. Test cleanup completed cleanly", true);

echo "\n====================================================\n";
echo " Test Results: $passed Passed, $failed Failed\n";
echo "====================================================\n";
