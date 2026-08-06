<?php
/**
 * FitTrack - Redirect to Integrated Attendance & Kiosk Page
 */
require_once dirname(__DIR__, 2) . '/config/config.php';

$term = trim($_GET['member_term'] ?? '');
if (!empty($term)) {
    redirect('views/attendance/index.php?member_term=' . urlencode($term));
} else {
    redirect('views/attendance/index.php');
}
