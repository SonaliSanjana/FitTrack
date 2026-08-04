<?php
/**
 * FitTrack - Sidebar Navigation Partial
 */
$currentRole = $_SESSION['role_name'] ?? 'Admin';
$activePage = $activePage ?? 'dashboard';
?>
<!-- Mobile Sidebar Backdrop -->
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<!-- Sidebar -->
<aside class="app-sidebar">
    <div class="sidebar-brand">
        <div class="brand-logo">
            <i class="fa-solid fa-dumbbell"></i>
        </div>
        <div>
            <h5 class="mb-0 fw-bold text-white"><?= APP_NAME ?></h5>
            <small class="text-secondary" style="font-size: 0.72rem; letter-spacing: 0.5px;">SMART OPERATIONS</small>
        </div>
    </div>

    <div class="sidebar-menu-wrapper">
        <ul class="sidebar-nav">
            <li class="nav-header">Main Menu</li>
            
            <li>
                <a href="<?= BASE_URL ?>/views/dashboard/index.php" class="nav-link <?= ($activePage === 'dashboard') ? 'active' : '' ?>">
                    <i class="fa-solid fa-chart-pie"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <li class="nav-header">Members & Plans</li>

            <li>
                <a href="<?= BASE_URL ?>/views/members/index.php" class="nav-link <?= ($activePage === 'members') ? 'active' : '' ?>">
                    <i class="fa-solid fa-users"></i>
                    <span>Members</span>
                </a>
            </li>

            <li>
                <a href="<?= BASE_URL ?>/views/plans/index.php" class="nav-link <?= ($activePage === 'plans') ? 'active' : '' ?>">
                    <i class="fa-solid fa-id-card-clip"></i>
                    <span>Membership Plans</span>
                </a>
            </li>

            <li>
                <a href="<?= BASE_URL ?>/views/attendance/index.php" class="nav-link <?= ($activePage === 'attendance') ? 'active' : '' ?>">
                    <i class="fa-solid fa-clipboard-user"></i>
                    <span>Attendance</span>
                </a>
            </li>

            <li class="nav-header">Operations & Finance</li>

            <li>
                <a href="<?= BASE_URL ?>/views/payments/index.php" class="nav-link <?= ($activePage === 'payments') ? 'active' : '' ?>">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                    <span>Payments & Billing</span>
                </a>
            </li>

            <li>
                <a href="<?= BASE_URL ?>/views/classes/index.php" class="nav-link <?= ($activePage === 'classes') ? 'active' : '' ?>">
                    <i class="fa-solid fa-calendar-days"></i>
                    <span>Workout Classes</span>
                </a>
            </li>

            <li>
                <a href="<?= BASE_URL ?>/views/trainers/index.php" class="nav-link <?= ($activePage === 'trainers') ? 'active' : '' ?>">
                    <i class="fa-solid fa-person-running"></i>
                    <span>Trainers</span>
                </a>
            </li>

            <li>
                <a href="<?= BASE_URL ?>/views/equipment/index.php" class="nav-link <?= ($activePage === 'equipment') ? 'active' : '' ?>">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                    <span>Equipment & Service</span>
                </a>
            </li>

            <?php if ($currentRole === 'Admin'): ?>
            <li class="nav-header">Administration</li>
            <li>
                <a href="<?= BASE_URL ?>/views/reports/index.php" class="nav-link <?= ($activePage === 'reports') ? 'active' : '' ?>">
                    <i class="fa-solid fa-chart-line"></i>
                    <span>Reports & Analytics</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </div>
</aside>
