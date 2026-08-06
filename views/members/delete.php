<?php
/**
 * FitTrack - Member Status / Deactivation Handler
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_CLASSES . '/Member.php';
require_once PATH_CLASSES . '/ActivityLog.php';

requireRole('Admin');

$id = (int) ($_GET['id'] ?? 0);
$action = $_GET['action'] ?? 'deactivate';
$token = $_GET['token'] ?? '';

if (!validateCsrfToken($token)) {
    setFlash('danger', 'Security validation token expired.');
    redirect('views/members/index.php');
}

$member = Member::find($id);
if (!$member) {
    setFlash('danger', 'Member not found.');
    redirect('views/members/index.php');
}

if ($action === 'deactivate') {
    Member::update($id, ['status' => 'Inactive']);
    ActivityLog::log("Deactivated member: {$member['first_name']} {$member['last_name']} ({$member['member_code']})", 'Members');
    setFlash('success', "Member {$member['first_name']} {$member['last_name']} deactivated.");
} elseif ($action === 'ban') {
    Member::update($id, ['status' => 'Banned']);
    ActivityLog::log("Banned member: {$member['first_name']} {$member['last_name']} ({$member['member_code']})", 'Members');
    setFlash('warning', "Member {$member['first_name']} {$member['last_name']} has been banned.");
} elseif ($action === 'activate') {
    Member::update($id, ['status' => 'Active']);
    ActivityLog::log("Reactivated member: {$member['first_name']} {$member['last_name']} ({$member['member_code']})", 'Members');
    setFlash('success', "Member {$member['first_name']} {$member['last_name']} reactivated.");
}

redirect("views/members/view.php?id={$id}");
