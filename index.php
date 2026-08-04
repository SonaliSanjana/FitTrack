<?php
/**
 * FitTrack - Main Entry Point & Router
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth_guard.php';

// If logged in, redirect to Dashboard; otherwise redirect to Login
if (isLoggedIn()) {
    redirect('views/dashboard/index.php');
} else {
    redirect('views/auth/login.php');
}
