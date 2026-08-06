<?php
/**
 * FitTrack - Executive Reports & Analytics Hub
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_CLASSES . '/Payment.php';
require_once PATH_CLASSES . '/Attendance.php';
require_once PATH_CLASSES . '/Member.php';

requireRole('Admin');

$pageTitle = 'Reports & Analytics';
$activePage = 'reports';

$reportType = $_GET['type'] ?? 'financial';
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// 1. Financial Analytics Data
$finTotal = 0;
$finByMethod = [];
$finByPlan = [];
$finTransactions = [];

if ($reportType === 'financial') {
    $finTotal = Database::fetchOne("SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE payment_date BETWEEN :s AND :e", [':s' => $startDate, ':e' => $endDate])['total'] ?? 0;

    $finByMethod = Database::fetchAll("SELECT payment_method, COUNT(*) AS count, SUM(amount) AS total 
                                      FROM payments 
                                      WHERE payment_date BETWEEN :s AND :e 
                                      GROUP BY payment_method ORDER BY total DESC", [':s' => $startDate, ':e' => $endDate]);

    $finByPlan = Database::fetchAll("SELECT p.plan_name, COUNT(pay.id) AS count, SUM(pay.amount) AS total 
                                    FROM payments pay
                                    JOIN memberships ms ON pay.membership_id = ms.id
                                    JOIN membership_plans p ON ms.plan_id = p.id
                                    WHERE pay.payment_date BETWEEN :s AND :e
                                    GROUP BY p.id, p.plan_name ORDER BY total DESC", [':s' => $startDate, ':e' => $endDate]);

    $finTransactions = Database::fetchAll("SELECT pay.*, m.first_name, m.last_name, m.member_code, p.plan_name 
                                          FROM payments pay
                                          JOIN members m ON pay.member_id = m.id
                                          JOIN memberships ms ON pay.membership_id = ms.id
                                          JOIN membership_plans p ON ms.plan_id = p.id
                                          WHERE pay.payment_date BETWEEN :s AND :e
                                          ORDER BY pay.payment_date DESC, pay.id DESC LIMIT 50", [':s' => $startDate, ':e' => $endDate]);
}

// 2. Attendance & Peak Hours Data
$attTotalVisits = 0;
$attByHour = [];
$attByDay = [];

if ($reportType === 'attendance') {
    $attTotalVisits = Database::fetchOne("SELECT COUNT(*) AS total FROM attendance WHERE attendance_date BETWEEN :s AND :e", [':s' => $startDate, ':e' => $endDate])['total'] ?? 0;

    $attByHour = Database::fetchAll("SELECT HOUR(check_in_time) AS hour_num, COUNT(*) AS count 
                                     FROM attendance 
                                     WHERE attendance_date BETWEEN :s AND :e 
                                     GROUP BY HOUR(check_in_time) ORDER BY hour_num ASC", [':s' => $startDate, ':e' => $endDate]);

    $attByDay = Database::fetchAll("SELECT DAYNAME(attendance_date) AS day_name, COUNT(*) AS count 
                                    FROM attendance 
                                    WHERE attendance_date BETWEEN :s AND :e 
                                    GROUP BY DAYNAME(attendance_date) ORDER BY count DESC", [':s' => $startDate, ':e' => $endDate]);
}

// 3. Member Retention Data
$newMembersCount = 0;
$activeCount = 0;
$expiredCount = 0;

if ($reportType === 'members') {
    $newMembersCount = Database::fetchOne("SELECT COUNT(*) AS total FROM members WHERE joined_date BETWEEN :s AND :e", [':s' => $startDate, ':e' => $endDate])['total'] ?? 0;
    $activeCount = Database::fetchOne("SELECT COUNT(*) AS total FROM members WHERE status = 'Active'")['total'] ?? 0;
    $expiredCount = Database::fetchOne("SELECT COUNT(*) AS total FROM members WHERE status = 'Expired'")['total'] ?? 0;
}

require_once PATH_INCLUDES . '/header.php';
require_once PATH_INCLUDES . '/sidebar.php';
?>

<div class="main-wrapper">
    <?php require_once PATH_INCLUDES . '/navbar.php'; ?>

    <main class="page-content">
        <!-- Page Header -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <h3 class="fw-bold mb-1">Business Intelligence & Reports</h3>
                <p class="text-secondary mb-0">Generate financial summaries, attendance footfall, and membership growth statements.</p>
            </div>
            <div>
                <button onclick="window.print()" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-print me-1"></i> Print / Export Report
                </button>
            </div>
        </div>

        <!-- Filter Bar Card -->
        <div class="card card-custom p-3 mb-4">
            <form action="<?= BASE_URL ?>/views/reports/index.php" method="GET" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Report Module</label>
                    <select class="form-select form-select-custom" name="type" onchange="this.form.submit()">
                        <option value="financial" <?= ($reportType === 'financial') ? 'selected' : '' ?>>Financial & Revenue Statement</option>
                        <option value="attendance" <?= ($reportType === 'attendance') ? 'selected' : '' ?>>Attendance & Floor Footfall</option>
                        <option value="members" <?= ($reportType === 'members') ? 'selected' : '' ?>>Membership Retention & Growth</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">From Date</label>
                    <input type="date" class="form-control form-control-custom" name="start_date" value="<?= e($startDate) ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">To Date</label>
                    <input type="date" class="form-control form-control-custom" name="end_date" value="<?= e($endDate) ?>">
                </div>

                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary-custom flex-grow-1">
                        <i class="fa-solid fa-chart-pie me-1"></i> Generate Report
                    </button>
                </div>
            </form>
        </div>

        <!-- REPORT VIEW 1: Financial -->
        <?php if ($reportType === 'financial'): ?>
            <div class="row g-4 mb-4">
                <div class="col-12 col-md-4">
                    <div class="card card-custom p-4 text-center border-start border-4 border-success">
                        <span class="text-muted small fw-medium">Total Period Revenue</span>
                        <h2 class="fw-bold text-success mb-0 mt-1">LKR <?= number_format($finTotal, 2) ?></h2>
                        <small class="text-muted"><?= date('M d, Y', strtotime($startDate)) ?> &ndash; <?= date('M d, Y', strtotime($endDate)) ?></small>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="card card-custom p-4">
                        <h6 class="fw-bold mb-3">Revenue by Payment Method</h6>
                        <ul class="list-group list-group-flush small">
                            <?php foreach ($finByMethod as $bm): ?>
                                <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                                    <span><?= e($bm['payment_method']) ?> (<?= $bm['count'] ?>)</span>
                                    <strong class="text-dark">LKR <?= number_format($bm['total'], 2) ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="card card-custom p-4">
                        <h6 class="fw-bold mb-3">Revenue by Package Tier</h6>
                        <ul class="list-group list-group-flush small">
                            <?php foreach ($finByPlan as $bp): ?>
                                <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                                    <span><?= e($bp['plan_name']) ?> (<?= $bp['count'] ?>)</span>
                                    <strong class="text-primary">LKR <?= number_format($bp['total'], 2) ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Financial Transactions Table -->
            <div class="card card-custom overflow-hidden">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Transaction Records (<?= count($finTransactions) ?>)</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle small mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Invoice No</th>
                                <th>Date</th>
                                <th>Member</th>
                                <th>Plan</th>
                                <th>Method</th>
                                <th class="text-end pe-4">Amount (LKR)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($finTransactions as $ft): ?>
                            <tr>
                                <td class="ps-4 font-monospace text-primary fw-bold"><?= e($ft['invoice_no']) ?></td>
                                <td><?= date('M d, Y', strtotime($ft['payment_date'])) ?></td>
                                <td class="fw-semibold"><?= e($ft['first_name'] . ' ' . $ft['last_name']) ?> (<?= e($ft['member_code']) ?>)</td>
                                <td><?= e($ft['plan_name']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= e($ft['payment_method']) ?></span></td>
                                <td class="text-end pe-4 fw-bold text-success">LKR <?= number_format($ft['amount'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <!-- REPORT VIEW 2: Attendance -->
        <?php elseif ($reportType === 'attendance'): ?>
            <div class="row g-4 mb-4">
                <div class="col-12 col-md-4">
                    <div class="card card-custom p-4 text-center border-start border-4 border-primary">
                        <span class="text-muted small fw-medium">Total Check-in Visits</span>
                        <h2 class="fw-bold text-primary mb-0 mt-1"><?= $attTotalVisits ?></h2>
                        <small class="text-muted">Between <?= date('M d', strtotime($startDate)) ?> &ndash; <?= date('M d', strtotime($endDate)) ?></small>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="card card-custom p-4">
                        <h6 class="fw-bold mb-3">Visits by Day of Week</h6>
                        <ul class="list-group list-group-flush small">
                            <?php foreach ($attByDay as $bd): ?>
                                <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                                    <span><?= e($bd['day_name']) ?></span>
                                    <strong class="badge bg-primary-subtle text-primary fs-6"><?= $bd['count'] ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="card card-custom p-4">
                        <h6 class="fw-bold mb-3">Peak Hours Distribution</h6>
                        <ul class="list-group list-group-flush small">
                            <?php foreach ($attByHour as $bh): 
                                $hTime = date('g:00 A', strtotime($bh['hour_num'] . ':00:00'));
                            ?>
                                <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                                    <span><?= $hTime ?></span>
                                    <span class="fw-bold"><?= $bh['count'] ?> Check-ins</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>

        <!-- REPORT VIEW 3: Members -->
        <?php elseif ($reportType === 'members'): ?>
            <div class="row g-4 mb-4">
                <div class="col-12 col-md-4">
                    <div class="card card-custom p-4 text-center">
                        <span class="text-muted small fw-medium">New Registrations in Period</span>
                        <h2 class="fw-bold text-primary mb-0 mt-1"><?= $newMembersCount ?></h2>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card card-custom p-4 text-center">
                        <span class="text-muted small fw-medium">Active Member Base</span>
                        <h2 class="fw-bold text-success mb-0 mt-1"><?= $activeCount ?></h2>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card card-custom p-4 text-center">
                        <span class="text-muted small fw-medium">Expired / Overdue Members</span>
                        <h2 class="fw-bold text-danger mb-0 mt-1"><?= $expiredCount ?></h2>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>
