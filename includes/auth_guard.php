<?php
/**
 * FitTrack - Authentication and Role Guard Middleware
 */

if (!defined('APP_ROOT')) {
    require_once dirname(__DIR__) . '/config/config.php';
}
require_once __DIR__ . '/functions.php';

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current logged-in user data
 */
function currentUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'role' => $_SESSION['role_name'] ?? '',
        'role_id' => $_SESSION['role_id'] ?? null,
    ];
}

/**
 * Require authentication for page access
 */
function requireAuth(): void {
    if (!isLoggedIn()) {
        setFlash('warning', 'Please log in to access this page.');
        redirect('views/auth/login.php');
    }
}

/**
 * Require specific role(s) for page access
 * 
 * @param array|string $allowedRoles (e.g. 'Admin' or ['Admin', 'Receptionist'])
 */
function requireRole($allowedRoles): void {
    requireAuth();
    
    $allowed = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    $currentRole = $_SESSION['role_name'] ?? '';

    if (!in_array($currentRole, $allowed)) {
        setFlash('danger', 'Access denied. You do not have permission to view this resource.');
        redirect('views/dashboard/index.php');
    }
}

/**
 * Check if the currently logged in user has a specific role
 * 
 * @param array|string $roles (e.g. 'Admin' or ['Admin', 'Receptionist'])
 */
function hasRole($roles): bool {
    if (!isLoggedIn()) {
        return false;
    }
    $allowed = is_array($roles) ? $roles : [$roles];
    $currentRole = $_SESSION['role_name'] ?? '';
    return in_array($currentRole, $allowed);
}

