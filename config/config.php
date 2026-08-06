<?php
/**
 * FitTrack - Smart Gym Management & Operations Platform
 * Configuration File
 */

// Prevent direct script access
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

// Environment settings
define('APP_ENV', 'development'); // 'development' or 'production'

if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// Session security configuration (if not started)
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '12345');
define('DB_NAME', 'fittrack_db');
define('DB_CHARSET', 'utf8mb4');

// Base URL configuration
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$projectUri = '/WAD Project/FitTrack';

// App Constants
define('APP_NAME', 'FitTrack');
define('APP_TAGLINE', 'Smart Gym Management & Operations Platform');
define('APP_VERSION', '1.0.0');
define('BASE_URL', $protocol . $host . $projectUri);

// Path Constants
define('PATH_ROOT', APP_ROOT);
define('PATH_INCLUDES', APP_ROOT . '/includes');
define('PATH_CLASSES', APP_ROOT . '/classes');
define('PATH_CONTROLLERS', APP_ROOT . '/controllers');
define('PATH_VIEWS', APP_ROOT . '/views');
define('PATH_UPLOADS', APP_ROOT . '/uploads');
define('PATH_ASSETS', APP_ROOT . '/assets');

// Upload configurations
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

// Auto-load core utility helpers
require_once PATH_INCLUDES . '/functions.php';

