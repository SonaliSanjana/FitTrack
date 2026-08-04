<?php
/**
 * FitTrack - Top Navbar Partial
 */
$currentUser = currentUser();
?>
<!-- Top Navbar -->
<header class="top-navbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-light d-lg-none" id="sidebarToggle">
            <i class="fa-solid fa-bars"></i>
        </button>
        <h6 class="mb-0 fw-semibold text-secondary d-none d-md-block">
            <i class="fa-solid fa-layer-group text-primary me-2"></i><?= e($pageTitle ?? 'Overview') ?>
        </h6>
    </div>

    <div class="d-flex align-items-center gap-3">
        <!-- Quick Action Button -->
        <a href="<?= BASE_URL ?>/views/attendance/index.php" class="btn btn-sm btn-outline-secondary d-none d-sm-inline-flex align-items-center gap-1">
            <i class="fa-solid fa-qrcode text-primary"></i>
            <span>Quick Check-in</span>
        </a>

        <!-- User Profile Dropdown -->
        <div class="dropdown">
            <button class="btn btn-sm btn-light dropdown-toggle d-flex align-items-center gap-2 rounded-pill px-3" type="button" data-bs-toggle="dropdown">
                <i class="fa-solid fa-circle-user text-primary fs-5"></i>
                <span class="fw-medium text-dark"><?= e($currentUser['full_name'] ?? 'Admin User') ?></span>
                <span class="badge bg-dark-subtle text-dark ms-1"><?= e($currentUser['role'] ?? 'Admin') ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                <li><h6 class="dropdown-header">Signed in as <strong><?= e($currentUser['username'] ?? 'admin') ?></strong></h6></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/views/profile.php"><i class="fa-solid fa-gear me-2 text-muted"></i>Profile Settings</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/views/auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Sign Out</a></li>
            </ul>
        </div>
    </div>
</header>
