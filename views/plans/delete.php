<?php
/**
 * FitTrack - Delete / Toggle Plan Action Handler
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_CLASSES . '/MembershipPlan.php';
require_once PATH_CLASSES . '/ActivityLog.php';

requireRole('Admin');

$action = $_GET['action'] ?? '';
$id = (int) ($_GET['id'] ?? 0);
$token = $_GET['token'] ?? '';

if (!validateCsrfToken($token)) {
    setFlash('danger', 'Security validation token expired. Please try again.');
    redirect('views/plans/index.php');
}

$plan = MembershipPlan::find($id);
if (!$plan) {
    setFlash('danger', 'Membership plan not found.');
    redirect('views/plans/index.php');
}

if ($action === 'toggle') {
    MembershipPlan::toggleStatus($id);
    $statusText = $plan['is_active'] ? 'deactivated' : 'activated';
    ActivityLog::log("Plan status {$statusText}: {$plan['plan_name']}", 'Plans');
    setFlash('success', "Plan \"{$plan['plan_name']}\" has been {$statusText}.");
} elseif ($action === 'delete') {
    // Check if any member has subscribed to this plan
    $subscriberCount = (int) Database::fetchColumn("SELECT COUNT(*) FROM memberships WHERE plan_id = :pid", [':pid' => $id]);

    if ($subscriberCount > 0) {
        // Soft deactivate instead of crashing foreign key constraint
        MembershipPlan::update($id, ['is_active' => 0]);
        ActivityLog::log("Deactivated plan with {$subscriberCount} subscribers instead of deleting: {$plan['plan_name']}", 'Plans');
        setFlash('warning', "Plan \"{$plan['plan_name']}\" has {$subscriberCount} historical member subscriptions, so it was deactivated rather than deleted to preserve financial audit records.");
    } else {
        MembershipPlan::delete($id);
        ActivityLog::log("Deleted membership plan: {$plan['plan_name']}", 'Plans');
        setFlash('success', "Plan \"{$plan['plan_name']}\" was deleted successfully.");
    }
}

redirect('views/plans/index.php');
