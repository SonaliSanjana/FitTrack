<?php
/**
 * FitTrack - Secure Logout Script
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_CLASSES . '/User.php';

User::logout();
setFlash('info', 'You have been successfully logged out.');
redirect('views/auth/login.php');
