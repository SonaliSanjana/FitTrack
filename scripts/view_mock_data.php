<?php
require_once __DIR__ . '/../config/config.php';
require_once PATH_CLASSES . '/Database.php';

echo "=== MEMBERS ===\n";
print_r(Database::fetchAll("SELECT id, member_code, first_name, last_name, email, phone FROM members"));

echo "=== PAYMENTS ===\n";
print_r(Database::fetchAll("SELECT id, member_id, amount, payment_method, invoice_no FROM payments"));

echo "=== MEMBERSHIP PLANS ===\n";
print_r(Database::fetchAll("SELECT id, plan_name, duration_months, price FROM membership_plans"));

echo "=== TRAINERS ===\n";
print_r(Database::fetchAll("SELECT id, first_name, last_name, specialization FROM trainers"));

echo "=== EQUIPMENT ===\n";
print_r(Database::fetchAll("SELECT id, item_name, category, condition_status FROM equipment"));
