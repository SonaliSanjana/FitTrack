<?php
/**
 * FitTrack - Delete Class Handler
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_CLASSES . '/GymClass.php';
require_once PATH_CLASSES . '/ActivityLog.php';

requireRole('Admin');

$id = (int) ($_GET['id'] ?? 0);
$token = $_GET['token'] ?? '';

if (!validateCsrfToken($token)) {
    setFlash('danger', 'Security validation token expired.');
    redirect('views/classes/index.php');
}

$class = GymClass::find($id);
if (!$class) {
    setFlash('danger', 'Workout class not found.');
    redirect('views/classes/index.php');
}

GymClass::delete($id);
ActivityLog::log("Removed scheduled class: {$class['class_name']}", 'Classes');
setFlash('success', "Class \"{$class['class_name']}\" was removed from schedule.");
redirect('views/classes/index.php');
