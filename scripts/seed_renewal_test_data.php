<?php
/**
 * FitTrack - Seed Test Data for Membership Renewal Testing
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once PATH_CLASSES . '/Database.php';
require_once PATH_CLASSES . '/Member.php';
require_once PATH_CLASSES . '/MembershipPlan.php';
require_once PATH_CLASSES . '/Membership.php';
require_once PATH_CLASSES . '/Payment.php';

echo "=== Seeding Membership Renewal Test Data ===\n";

$plans = Database::fetchAll("SELECT * FROM membership_plans WHERE is_active = 1 ORDER BY price ASC");
if (empty($plans)) {
    die("No active membership plans found.\n");
}

$planMonthly = $plans[0]; // e.g. Standard Monthly

// Clean up previous test seed if exists
Database::query("DELETE FROM payments WHERE member_id IN (SELECT id FROM members WHERE nic_passport IN ('199813500214', '199532500891', '200067800345'))");
Database::query("DELETE FROM memberships WHERE member_id IN (SELECT id FROM members WHERE nic_passport IN ('199813500214', '199532500891', '200067800345'))");
Database::query("DELETE FROM members WHERE nic_passport IN ('199813500214', '199532500891', '200067800345')");

// 1. Member expiring in 2 days (Kavindu Perera)
$m1Code = Member::generateMemberCode();
$m1Id = Member::create([
    'member_code' => $m1Code,
    'first_name' => 'Kavindu',
    'last_name' => 'Perera',
    'gender' => 'Male',
    'dob' => '1998-05-14',
    'nic_passport' => '199813500214',
    'email' => 'kavindu.p@example.com',
    'phone' => '0771234567',
    'address' => '45/2 Galle Road, Colombo 03',
    'emergency_contact_name' => 'Sunil Perera',
    'emergency_contact_phone' => '0779876543',
    'height_cm' => 175.0,
    'weight_kg' => 72.0,
    'fitness_goal' => 'Muscle Gain',
    'medical_notes' => 'None',
    'profile_photo' => 'default_member.png',
    'status' => 'Active',
    'joined_date' => date('Y-m-d', strtotime('-28 days')),
]);

$m1Start = date('Y-m-d', strtotime('-28 days'));
$m1End = date('Y-m-d', strtotime('+2 days'));
$price1 = (float) $planMonthly['price'] + (float) $planMonthly['registration_fee'];
$m1SubId = Membership::create([
    'member_id' => $m1Id,
    'plan_id' => $planMonthly['id'],
    'start_date' => $m1Start,
    'end_date' => $m1End,
    'plan_price' => $price1,
    'discount_amount' => 0.00,
    'total_amount' => $price1,
    'paid_amount' => $price1,
    'balance_amount' => 0.00,
    'status' => 'Active',
    'notes' => 'Initial Subscription',
]);
Payment::recordPayment($m1SubId, $m1Id, $price1, 'Cash', 'REG-INIT', 'Initial subscription enrollment', 1);

echo "[SUCCESS] Created Member 1 (Expiring in 2 days): Kavindu Perera ($m1Code)\n";


// 2. Member expiring TODAY (Nisal Fernando)
$m2Code = Member::generateMemberCode();
$m2Id = Member::create([
    'member_code' => $m2Code,
    'first_name' => 'Nisal',
    'last_name' => 'Fernando',
    'gender' => 'Male',
    'dob' => '1995-11-20',
    'nic_passport' => '199532500891',
    'email' => 'nisal.f@example.com',
    'phone' => '0714567890',
    'address' => '12 Temple Road, Nugegoda',
    'emergency_contact_name' => 'Malini Fernando',
    'emergency_contact_phone' => '0719876543',
    'height_cm' => 180.0,
    'weight_kg' => 78.5,
    'fitness_goal' => 'Weight Loss',
    'medical_notes' => 'None',
    'profile_photo' => 'default_member.png',
    'status' => 'Active',
    'joined_date' => date('Y-m-d', strtotime('-30 days')),
]);

$m2Start = date('Y-m-d', strtotime('-30 days'));
$m2End = date('Y-m-d'); // Today!
$price2 = (float) $planMonthly['price'] + (float) $planMonthly['registration_fee'];
$m2SubId = Membership::create([
    'member_id' => $m2Id,
    'plan_id' => $planMonthly['id'],
    'start_date' => $m2Start,
    'end_date' => $m2End,
    'plan_price' => $price2,
    'discount_amount' => 0.00,
    'total_amount' => $price2,
    'paid_amount' => $price2,
    'balance_amount' => 0.00,
    'status' => 'Active',
    'notes' => 'Initial Subscription',
]);
Payment::recordPayment($m2SubId, $m2Id, $price2, 'Credit Card', 'REG-INIT', 'Initial subscription enrollment', 1);

echo "[SUCCESS] Created Member 2 (Expiring TODAY): Nisal Fernando ($m2Code)\n";


// 3. Member already EXPIRED (Sanduni Jayawardena)
$m3Code = Member::generateMemberCode();
$m3Id = Member::create([
    'member_code' => $m3Code,
    'first_name' => 'Sanduni',
    'last_name' => 'Jayawardena',
    'gender' => 'Female',
    'dob' => '2000-03-18',
    'nic_passport' => '200067800345',
    'email' => 'sanduni.j@example.com',
    'phone' => '0768901234',
    'address' => '88 Kandy Road, Kiribathgoda',
    'emergency_contact_name' => 'Kamal Jayawardena',
    'emergency_contact_phone' => '0761234567',
    'height_cm' => 162.0,
    'weight_kg' => 55.0,
    'fitness_goal' => 'General Fitness',
    'medical_notes' => 'None',
    'profile_photo' => 'default_member.png',
    'status' => 'Expired',
    'joined_date' => date('Y-m-d', strtotime('-33 days')),
]);

$m3Start = date('Y-m-d', strtotime('-33 days'));
$m3End = date('Y-m-d', strtotime('-3 days'));
$price3 = (float) $planMonthly['price'] + (float) $planMonthly['registration_fee'];
$m3SubId = Membership::create([
    'member_id' => $m3Id,
    'plan_id' => $planMonthly['id'],
    'start_date' => $m3Start,
    'end_date' => $m3End,
    'plan_price' => $price3,
    'discount_amount' => 0.00,
    'total_amount' => $price3,
    'paid_amount' => $price3,
    'balance_amount' => 0.00,
    'status' => 'Expired',
    'notes' => 'Old Expired Subscription',
]);
Payment::recordPayment($m3SubId, $m3Id, $price3, 'Bank Transfer', 'REG-INIT', 'Initial subscription enrollment', 1);

echo "[SUCCESS] Created Member 3 (Expired 3 days ago): Sanduni Jayawardena ($m3Code)\n";
echo "=== Seeding Complete Successfully ===\n";
