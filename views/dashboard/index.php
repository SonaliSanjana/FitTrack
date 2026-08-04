<?php
/**
 * FitTrack - Executive Dashboard
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/header.php';

$pageTitle = 'Executive Dashboard';
$activePage = 'dashboard';
?>

<!-- Sidebar Include -->
<?php require_once PATH_INCLUDES . '/sidebar.php'; ?>

<!-- Main Wrapper -->
<div class="main-wrapper">
    <!-- Navbar Include -->
    <?php require_once PATH_INCLUDES . '/navbar.php'; ?>

    <!-- Page Content -->
    <main class="page-content">
        <!-- Welcome Banner -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <h3 class="fw-bold mb-1">Welcome back, <?= e($currentUser['full_name'] ?? 'Administrator') ?>! 👋</h3>
                <p class="text-secondary mb-0">Here's your gym operations and performance overview for today.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>/views/members/create.php" class="btn btn-primary-custom">
                    <i class="fa-solid fa-user-plus me-1"></i> Add Member
                </a>
            </div>
        </div>

        <!-- Metric Stat Cards Row -->
        <div class="row g-4 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card p-3 p-xl-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted fw-medium">Active Members</span>
                        <div class="stat-icon bg-primary-subtle text-primary">
                            <i class="fa-solid fa-users"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1">128</h3>
                    <small class="text-success"><i class="fa-solid fa-arrow-trend-up me-1"></i>+12% this month</small>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card p-3 p-xl-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted fw-medium">Today's Check-ins</span>
                        <div class="stat-icon bg-success-subtle text-success">
                            <i class="fa-solid fa-clipboard-check"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1">42</h3>
                    <small class="text-muted">Peak hours: 5:00 PM – 8:00 PM</small>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card p-3 p-xl-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted fw-medium">Monthly Revenue</span>
                        <div class="stat-icon bg-warning-subtle text-warning">
                            <i class="fa-solid fa-sack-dollar"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1">LKR 485,000</h3>
                    <small class="text-success"><i class="fa-solid fa-arrow-trend-up me-1"></i>+8.5% vs last month</small>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card p-3 p-xl-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted fw-medium">Service Alerts</span>
                        <div class="stat-icon bg-danger-subtle text-danger">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1 text-danger">2 Overdue</h3>
                    <small class="text-muted">Equipment maintenance needed</small>
                </div>
            </div>
        </div>

        <!-- Dashboard Content Grid -->
        <div class="row g-4">
            <div class="col-12 col-lg-8">
                <div class="card card-custom p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Monthly Revenue Trend</h5>
                        <span class="badge bg-secondary-subtle text-dark">Past 6 Months</span>
                    </div>
                    <div class="p-4 text-center bg-light rounded-3 text-secondary">
                        <i class="fa-solid fa-chart-area fs-1 mb-2 text-primary opacity-50"></i>
                        <p class="mb-0">Chart.js dynamic revenue analytics will load here (Phase 5)</p>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card card-custom p-4">
                    <h5 class="fw-bold mb-3">Expiring Memberships (7 Days)</h5>
                    <div class="list-group list-group-flush">
                        <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0 fw-semibold">Kasun Perera</h6>
                                <small class="text-muted">Gold Plan &bull; Exp: In 2 days</small>
                            </div>
                            <span class="badge bg-warning text-dark">Expiring</span>
                        </div>
                        <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0 fw-semibold">Nimali Fernando</h6>
                                <small class="text-muted">Silver Plan &bull; Exp: In 5 days</small>
                            </div>
                            <span class="badge bg-warning text-dark">Expiring</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer Include -->
    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
