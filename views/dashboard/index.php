<?php
/**
 * FitTrack - Executive Dashboard
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_CLASSES . '/Member.php';
require_once PATH_CLASSES . '/Payment.php';
require_once PATH_CLASSES . '/Attendance.php';
require_once PATH_CLASSES . '/Equipment.php';
require_once PATH_CLASSES . '/ActivityLog.php';

$pageTitle = 'Executive Dashboard';
$activePage = 'dashboard';

// 1. Live Metrics
$totalActiveMembers = Database::fetchOne("SELECT COUNT(*) AS total FROM members WHERE status = 'Active'")['total'] ?? 0;
$todayCheckins = Database::fetchOne("SELECT COUNT(*) AS total FROM attendance WHERE attendance_date = CURDATE()")['total'] ?? 0;
$activeOnFloor = Database::fetchOne("SELECT COUNT(*) AS total FROM attendance WHERE attendance_date = CURDATE() AND check_out_time IS NULL")['total'] ?? 0;

$revStats = Payment::getRevenueStats();
$thisMonthRev = $revStats['this_month'];
$lastMonthRev = $revStats['last_month'];
$revGrowth = 0;
if ($lastMonthRev > 0) {
    $revGrowth = round((($thisMonthRev - $lastMonthRev) / $lastMonthRev) * 100, 1);
}

$overdueMaintenance = (int) Database::fetchColumn("SELECT COUNT(*) FROM equipment WHERE condition_status IN ('Needs Maintenance', 'Under Repair', 'Out of Service')");

// 2. Chart.js Revenue Trend (Past 6 Months)
$chartMonths = [];
$chartRevenue = [];
for ($i = 5; $i >= 0; $i--) {
    $mDate = date('Y-m', strtotime("-$i months"));
    $mLabel = date('M Y', strtotime("-$i months"));
    $chartMonths[] = $mLabel;

    $mSum = Database::fetchOne("SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE DATE_FORMAT(payment_date, '%Y-%m') = :m", [':m' => $mDate])['total'] ?? 0;
    $chartRevenue[] = (float) $mSum;
}

// 3. Plan Distribution Doughnut
$planDistribution = Database::fetchAll("SELECT p.plan_name, COUNT(ms.id) AS member_count 
                                      FROM memberships ms 
                                      JOIN membership_plans p ON ms.plan_id = p.id 
                                      WHERE ms.status = 'Active' 
                                      GROUP BY p.id, p.plan_name");
$planLabels = [];
$planCounts = [];
foreach ($planDistribution as $pd) {
    $planLabels[] = $pd['plan_name'];
    $planCounts[] = (int) $pd['member_count'];
}

// 4. Members Expiring Soon (Next 7 Days)
$expiringMembers = Database::fetchAll("SELECT m.id, m.first_name, m.last_name, m.member_code, m.phone, m.profile_photo, ms.end_date, p.plan_name, DATEDIFF(ms.end_date, CURDATE()) AS days_left
                                       FROM memberships ms
                                       JOIN members m ON ms.member_id = m.id
                                       JOIN membership_plans p ON ms.plan_id = p.id
                                       WHERE ms.status = 'Active' AND ms.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                                       ORDER BY ms.end_date ASC LIMIT 5");

// 5. Recent Activity Logs
$recentActivities = ActivityLog::getRecent(6);

$flash = getFlash();

require_once PATH_INCLUDES . '/header.php';
require_once PATH_INCLUDES . '/sidebar.php';
?>

<div class="main-wrapper">
    <?php require_once PATH_INCLUDES . '/navbar.php'; ?>

    <main class="page-content">
        <!-- Welcome Banner -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <h3 class="fw-bold mb-1">Welcome back, <?= e($currentUser['full_name'] ?? 'Administrator') ?>! 👋</h3>
                <p class="text-secondary mb-0">Live operations summary, floor occupancy, and financial metrics for <?= date('l, F d, Y') ?>.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>/views/members/create.php" class="btn btn-primary-custom">
                    <i class="fa-solid fa-user-plus me-1"></i> Register Member
                </a>
            </div>
        </div>

        <!-- Flash Message -->
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
                <i class="fa-solid fa-circle-check me-2 fs-5"></i>
                <div><?= e($flash['message']) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Metric Stat Cards Row -->
        <div class="row g-4 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card p-3 p-xl-4 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted fw-medium">Active Members</span>
                        <div class="stat-icon bg-primary-subtle text-primary">
                            <i class="fa-solid fa-users"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1"><?= $totalActiveMembers ?></h3>
                    <small class="text-success"><i class="fa-solid fa-circle-check me-1"></i>Enrolled subscriptions</small>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card p-3 p-xl-4 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted fw-medium">Today's Check-ins</span>
                        <div class="stat-icon bg-success-subtle text-success">
                            <i class="fa-solid fa-clipboard-check"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1"><?= $todayCheckins ?></h3>
                    <small class="text-primary fw-semibold"><i class="fa-solid fa-dumbbell me-1"></i><?= $activeOnFloor ?> currently on gym floor</small>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card p-3 p-xl-4 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted fw-medium">Monthly Collections</span>
                        <div class="stat-icon bg-warning-subtle text-warning">
                            <i class="fa-solid fa-sack-dollar"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1">LKR <?= number_format($thisMonthRev, 0) ?></h3>
                    <small class="<?= ($revGrowth >= 0) ? 'text-success' : 'text-danger' ?>">
                        <i class="fa-solid <?= ($revGrowth >= 0) ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down' ?> me-1"></i>
                        <?= $revGrowth >= 0 ? '+' . $revGrowth : $revGrowth ?>% vs last month
                    </small>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card p-3 p-xl-4 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted fw-medium">Equipment Alerts</span>
                        <div class="stat-icon bg-danger-subtle text-danger">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1 <?= ($overdueMaintenance > 0) ? 'text-danger' : 'text-dark' ?>"><?= $overdueMaintenance ?></h3>
                    <small class="text-muted">Requires service or repairs</small>
                </div>
            </div>
        </div>

        <!-- Charts Grid -->
        <div class="row g-4 mb-4">
            <!-- Revenue Line Chart -->
            <div class="col-12 col-lg-8">
                <div class="card card-custom p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-bold mb-0">Monthly Revenue Trend</h5>
                            <small class="text-muted">6-Month billing performance (LKR)</small>
                        </div>
                        <span class="badge bg-primary-subtle text-primary">Live Financials</span>
                    </div>
                    <div style="position: relative; height: 280px; width: 100%;">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Membership Tier Doughnut Chart -->
            <div class="col-12 col-lg-4">
                <div class="card card-custom p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-bold mb-0">Plan Distribution</h5>
                            <small class="text-muted">Active members by tier</small>
                        </div>
                    </div>
                    <div style="position: relative; height: 280px; width: 100%;">
                        <canvas id="planChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Row: Expiring Memberships -->
        <div class="row g-4">
            <div class="col-12">
                <div class="card card-custom p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0"><i class="fa-solid fa-clock-rotate-left text-warning me-2"></i>Expiring Memberships</h5>
                        <span class="badge bg-warning-subtle text-warning-emphasis">Next 7 Days</span>
                    </div>

                    <div class="list-group list-group-flush">
                        <?php if (!empty($expiringMembers)): ?>
                            <div class="row g-3">
                            <?php foreach ($expiringMembers as $em): 
                                $emPhoto = BASE_URL . '/assets/img/avatar.svg';
                                if (!empty($em['profile_photo']) && $em['profile_photo'] !== 'default_member.png' && file_exists(PATH_UPLOADS . '/members/' . $em['profile_photo'])) {
                                    $emPhoto = BASE_URL . '/uploads/members/' . $em['profile_photo'];
                                }
                            ?>
                            <div class="col-12 col-md-6">
                                <div class="p-3 border rounded-3 d-flex justify-content-between align-items-center bg-light-subtle">
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?= $emPhoto ?>" alt="Avatar" class="rounded-circle" style="width: 42px; height: 42px; object-fit: cover;">
                                        <div>
                                            <a href="<?= BASE_URL ?>/views/members/view.php?id=<?= $em['id'] ?>" class="fw-bold text-dark text-decoration-none">
                                                <?= e($em['first_name'] . ' ' . $em['last_name']) ?>
                                            </a>
                                            <div class="small text-muted font-monospace"><?= e($em['plan_name']) ?></div>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge <?= ($em['days_left'] == 0) ? 'bg-danger' : 'bg-warning text-dark' ?>">
                                            <?= ($em['days_left'] == 0) ? 'Expires Today' : $em['days_left'] . ' days left' ?>
                                        </span>
                                        <div class="mt-1">
                                            <a href="<?= BASE_URL ?>/views/memberships/assign.php?member_id=<?= $em['id'] ?>" class="btn btn-sm btn-outline-primary py-0 px-2 small">
                                                Renew
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted small">
                                <i class="fa-solid fa-circle-check text-success fs-3 mb-2 d-block"></i>
                                No memberships expiring in the next 7 days.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>

<!-- Chart.js Initialization -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof Chart === 'undefined') {
        console.error('Chart.js is not loaded.');
        return;
    }

    // 1. Monthly Revenue Line Chart
    const ctxRev = document.getElementById('revenueChart');
    if (ctxRev) {
        new Chart(ctxRev, {
            type: 'line',
            data: {
                labels: <?= json_encode($chartMonths) ?>,
                datasets: [{
                    label: 'Revenue (LKR)',
                    data: <?= json_encode($chartRevenue) ?>,
                    borderColor: '#ff5722',
                    backgroundColor: 'rgba(255, 87, 34, 0.08)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#ff5722',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return ' LKR ' + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        suggestedMax: 10000,
                        grid: { color: 'rgba(0, 0, 0, 0.05)' },
                        ticks: {
                            callback: function(value) {
                                return 'LKR ' + (value >= 1000 ? (value/1000) + 'k' : value);
                            }
                        }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }

    // 2. Plan Distribution Doughnut Chart
    const ctxPlan = document.getElementById('planChart');
    if (ctxPlan) {
        new Chart(ctxPlan, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(!empty($planLabels) ? $planLabels : ['No Active Memberships']) ?>,
                datasets: [{
                    data: <?= json_encode(!empty($planCounts) ? $planCounts : [1]) ?>,
                    backgroundColor: <?= !empty($planCounts) ? json_encode(['#ff5722', '#10b981', '#2563eb', '#8b5cf6', '#f59e0b', '#ec4899']) : json_encode(['#e2e8f0']) ?>,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, padding: 12, font: { size: 11 } }
                    }
                },
                cutout: '68%'
            }
        });
    }
});
</script>
