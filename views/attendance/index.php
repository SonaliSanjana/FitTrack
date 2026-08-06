<?php
/**
 * FitTrack - Integrated Smart Attendance & Kiosk Check-in
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_CLASSES . '/Member.php';
require_once PATH_CLASSES . '/Attendance.php';
require_once PATH_CLASSES . '/ActivityLog.php';

requireRole(['Admin', 'Receptionist']);

$pageTitle = 'Gym Attendance & Smart Check-in';
$activePage = 'attendance';

$selectedDate = trim($_GET['date'] ?? date('Y-m-d'));
$searchTerm = trim($_GET['member_term'] ?? '');
$searchedMember = null;
$checkinResult = null;

// Search member for Kiosk Lookup
if (!empty($searchTerm)) {
    $searchedMember = Member::findByTerm($searchTerm);
}

// 1. Process 1-Click Check-in POST from Top Kiosk Section
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'process_checkin') {
    $token = $_POST['csrf_token'] ?? '';
    if (validateCsrfToken($token)) {
        $memberId = (int) ($_POST['member_id'] ?? 0);
        $notes = trim($_POST['notes'] ?? 'Kiosk check-in');

        if ($memberId > 0) {
            $checkinResult = Attendance::checkIn($memberId, $_SESSION['user_id'] ?? null, $notes);
            $mObj = Member::find($memberId);

            if ($checkinResult['success']) {
                ActivityLog::log("Check-in: {$mObj['first_name']} {$mObj['last_name']} ({$mObj['member_code']})", 'Attendance');
                setFlash('success', "Welcome {$mObj['first_name']} {$mObj['last_name']}! Check-in confirmed at " . date('g:i A'));
            } else {
                setFlash('warning', $checkinResult['message']);
            }
            redirect('views/attendance/index.php?date=' . urlencode(date('Y-m-d')));
        }
    }
}

// 2. Process Check-out Action
if (isset($_GET['action']) && $_GET['action'] === 'checkout' && isset($_GET['attendance_id'])) {
    $attId = (int) $_GET['attendance_id'];
    $token = $_GET['token'] ?? '';
    if (validateCsrfToken($token)) {
        Attendance::checkOut($attId);
        setFlash('success', 'Member checked out successfully.');
        redirect('views/attendance/index.php?date=' . urlencode($selectedDate));
    }
}

$logs = Attendance::getDailyLogs($selectedDate);
$totalToday = count($logs);
$activeInGym = 0;
foreach ($logs as $l) {
    if (empty($l['check_out_time'])) $activeInGym++;
}

$flash = getFlash();

require_once PATH_INCLUDES . '/header.php';
require_once PATH_INCLUDES . '/sidebar.php';
?>

<div class="main-wrapper">
    <?php require_once PATH_INCLUDES . '/navbar.php'; ?>

    <main class="page-content">
        <!-- Page Header -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fa-solid fa-qrcode text-primary me-2"></i>Gym Attendance & Smart Check-in</h3>
                <p class="text-secondary mb-0">Instant member check-in, live gym floor headcount monitoring, and daily attendance logs.</p>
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

        <!-- ========================================================================= -->
        <!-- TOP SECTION: EMBEDDED SMART CHECK-IN KIOSK                                -->
        <!-- ========================================================================= -->
        <div class="card card-custom p-4 mb-4 border-2 border-primary shadow-sm" style="background: linear-gradient(135deg, #ffffff 0%, #f8faff 100%);">
            <div class="row align-items-center g-3 mb-3">
                <div class="col-12 col-md-8">
                    <h5 class="fw-bold text-dark mb-1">
                        <i class="fa-solid fa-barcode text-primary me-2"></i>Fast Member Check-in Kiosk
                    </h5>
                    <p class="text-secondary small mb-0">Scan member barcode or enter Member Code (e.g. FT-2026-0001), NIC, Phone Number, or Name to verify and check in.</p>
                </div>
                <div class="col-12 col-md-4 text-md-end">
                    <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">
                        <i class="fa-solid fa-signal me-1"></i> Kiosk Ready
                    </span>
                </div>
            </div>

            <!-- Kiosk Search Input Form -->
            <form action="<?= BASE_URL ?>/views/attendance/index.php" method="GET" class="mb-2">
                <input type="hidden" name="date" value="<?= e($selectedDate) ?>">
                <div class="input-group input-group-lg">
                    <span class="input-group-text bg-white border-primary text-primary">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input type="text" class="form-control form-control-custom border-primary" id="kioskSearch" name="member_term" value="<?= e($searchTerm) ?>" placeholder="Enter Member Code (FT-...), NIC, Phone, or Name..." autofocus required>
                    <button type="submit" class="btn btn-primary-custom px-4 fw-semibold">
                        <i class="fa-solid fa-id-card-clip me-1"></i> Lookup Member
                    </button>
                    <?php if (!empty($searchTerm)): ?>
                        <a href="<?= BASE_URL ?>/views/attendance/index.php?date=<?= urlencode($selectedDate) ?>" class="btn btn-outline-secondary d-flex align-items-center">
                            <i class="fa-solid fa-xmark me-1"></i> Clear
                        </a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- Member Lookup Result & 1-Click Check-in Panel -->
            <?php if ($searchedMember): 
                $isPlanActive = ($searchedMember['membership_status'] === 'Active' && strtotime($searchedMember['end_date']) >= strtotime(date('Y-m-d')));
                $isExpired = !$isPlanActive;

                $photoUrl = BASE_URL . '/assets/img/avatar.svg';
                if (!empty($searchedMember['profile_photo']) && $searchedMember['profile_photo'] !== 'default_member.png' && file_exists(PATH_UPLOADS . '/members/' . $searchedMember['profile_photo'])) {
                    $photoUrl = BASE_URL . '/uploads/members/' . $searchedMember['profile_photo'];
                }
            ?>
                <div class="mt-4 p-4 rounded-3 bg-white border <?= $isPlanActive ? 'border-success' : 'border-danger' ?> shadow-sm">
                    <!-- Status Header Banner -->
                    <div class="alert <?= $isPlanActive ? 'alert-success' : 'alert-danger' ?> d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 py-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fa-solid <?= $isPlanActive ? 'fa-circle-check fs-4' : 'fa-triangle-exclamation fs-4' ?>"></i>
                            <div>
                                <strong class="fs-6"><?= $isPlanActive ? 'MEMBERSHIP ACTIVE & VERIFIED' : 'MEMBERSHIP EXPIRED / NO ACTIVE PLAN' ?></strong>
                                <div class="small">
                                    <?= $isPlanActive ? 'Valid until ' . date('F d, Y', strtotime($searchedMember['end_date'])) : 'Subscription requires renewal before accessing gym.' ?>
                                </div>
                            </div>
                        </div>
                        <?php if ($isExpired): ?>
                            <a href="<?= BASE_URL ?>/views/memberships/assign.php?member_id=<?= $searchedMember['id'] ?>" class="btn btn-sm btn-danger px-3">
                                <i class="fa-solid fa-rotate me-1"></i> Renew Subscription Now
                            </a>
                        <?php endif; ?>
                    </div>

                    <!-- Member Info & Action Row -->
                    <div class="row align-items-center g-3">
                        <div class="col-12 col-md-7">
                            <div class="d-flex align-items-center gap-3">
                                <img src="<?= $photoUrl ?>" alt="Member Photo" class="rounded-circle border border-2" style="width: 72px; height: 72px; object-fit: cover;">
                                <div>
                                    <h4 class="fw-bold text-dark mb-1"><?= e($searchedMember['first_name'] . ' ' . $searchedMember['last_name']) ?></h4>
                                    <div class="d-flex flex-wrap gap-2 align-items-center small">
                                        <span class="badge bg-light text-primary border font-monospace"><?= e($searchedMember['member_code']) ?></span>
                                        <span class="text-muted"><i class="fa-solid fa-phone me-1"></i><?= e($searchedMember['phone']) ?></span>
                                        <span class="text-muted"><i class="fa-solid fa-id-card me-1"></i><?= e($searchedMember['nic_passport']) ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 mt-2 pt-2 border-top small">
                                <div class="col-6 col-sm-4">
                                    <span class="text-muted d-block">Plan:</span>
                                    <strong class="text-dark"><?= e($searchedMember['plan_name'] ?: 'None') ?></strong>
                                </div>
                                <div class="col-6 col-sm-4">
                                    <span class="text-muted d-block">Balance Due:</span>
                                    <strong class="<?= (!empty($searchedMember['balance_amount']) && $searchedMember['balance_amount'] > 0) ? 'text-danger' : 'text-success' ?>">
                                        LKR <?= number_format($searchedMember['balance_amount'] ?? 0, 0) ?>
                                    </strong>
                                </div>
                                <div class="col-12 col-sm-4">
                                    <span class="text-muted d-block">Goal:</span>
                                    <strong class="text-dark"><?= e($searchedMember['fitness_goal']) ?></strong>
                                </div>
                            </div>
                        </div>

                        <!-- 1-Click Check In Button -->
                        <div class="col-12 col-md-5">
                            <form action="<?= BASE_URL ?>/views/attendance/index.php" method="POST" class="d-grid gap-2">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="process_checkin">
                                <input type="hidden" name="member_id" value="<?= $searchedMember['id'] ?>">

                                <button type="submit" class="btn btn-success btn-lg py-3 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2">
                                    <i class="fa-solid fa-circle-check fs-4"></i>
                                    <span>Confirm Check-in for <?= e($searchedMember['first_name']) ?></span>
                                </button>
                                <div class="d-flex justify-content-between gap-2">
                                    <a href="<?= BASE_URL ?>/views/members/view.php?id=<?= $searchedMember['id'] ?>" class="btn btn-sm btn-outline-secondary w-100">
                                        <i class="fa-solid fa-user me-1"></i> View Profile
                                    </a>
                                    <a href="<?= BASE_URL ?>/views/attendance/index.php?date=<?= urlencode($selectedDate) ?>" class="btn btn-sm btn-outline-danger px-3">
                                        Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php elseif (!empty($searchTerm)): ?>
                <div class="mt-3 p-3 rounded-3 bg-white border border-danger-subtle text-center text-muted">
                    <i class="fa-solid fa-user-xmark fs-2 text-danger mb-2"></i>
                    <h6 class="fw-bold text-dark mb-1">No Member Found</h6>
                    <p class="small mb-2">No registered member matched search term "<strong><?= e($searchTerm) ?></strong>".</p>
                    <a href="<?= BASE_URL ?>/views/members/create.php" class="btn btn-sm btn-primary-custom">
                        <i class="fa-solid fa-user-plus me-1"></i> Register as New Member
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- ========================================================================= -->
        <!-- HIGHLIGHTS & LIVE STATS ROW                                               -->
        <!-- ========================================================================= -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-6">
                <div class="card card-custom p-3 border-start border-4 border-success h-100">
                    <span class="text-muted small fw-medium">Currently Working Out</span>
                    <h2 class="fw-bold text-success mb-0"><?= $activeInGym ?></h2>
                    <small class="text-muted">Active members on gym floor right now</small>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <div class="card card-custom p-3 border-start border-4 border-primary h-100">
                    <span class="text-muted small fw-medium"><?= ($selectedDate === date('Y-m-d')) ? "Today's Total Check-ins" : "Total Check-ins on " . date('M d', strtotime($selectedDate)) ?></span>
                    <h2 class="fw-bold text-primary mb-0"><?= $totalToday ?></h2>
                    <small class="text-muted">Gym visits recorded for <?= ($selectedDate === date('Y-m-d')) ? 'today' : date('M d, Y', strtotime($selectedDate)) ?></small>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- ATTENDANCE LOGS TABLE CARD                                                -->
        <!-- ========================================================================= -->
        <div class="card card-custom overflow-hidden">
            <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="fw-bold mb-0">
                        <?= ($selectedDate === date('Y-m-d')) ? "Check-in Records for Today (" . date('l, F d, Y') . ")" : "Check-in Records for " . date('l, F d, Y', strtotime($selectedDate)) ?>
                    </h5>
                    <?php if ($selectedDate !== date('Y-m-d')): ?>
                        <span class="badge bg-info-subtle text-info border">Historical View</span>
                    <?php endif; ?>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <?php if ($selectedDate !== date('Y-m-d')): ?>
                        <a href="<?= BASE_URL ?>/views/attendance/index.php" class="btn btn-sm btn-outline-secondary">
                            <i class="fa-solid fa-arrow-left me-1"></i> Back to Today
                        </a>
                    <?php endif; ?>

                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#historyModal">
                        <i class="fa-solid fa-clock-rotate-left me-1"></i> Check-in History
                    </button>

                    <span class="badge bg-secondary-subtle text-dark"><?= count($logs) ?> Entries</span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Member</th>
                            <th>Plan Status</th>
                            <th>Check-in Time</th>
                            <th>Check-out Time</th>
                            <th>Session Duration</th>
                            <th>Marked By</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($logs)): ?>
                            <?php foreach ($logs as $log): 
                                $photoUrl = BASE_URL . '/assets/img/avatar.svg';
                                if (!empty($log['profile_photo']) && $log['profile_photo'] !== 'default_member.png' && file_exists(PATH_UPLOADS . '/members/' . $log['profile_photo'])) {
                                    $photoUrl = BASE_URL . '/uploads/members/' . $log['profile_photo'];
                                }

                                $isInside = empty($log['check_out_time']);
                                $duration = 'In Gym';
                                if (!$isInside) {
                                    $t1 = strtotime($log['check_in_time']);
                                    $t2 = strtotime($log['check_out_time']);
                                    $mins = round(($t2 - $t1) / 60);
                                    $duration = floor($mins / 60) . 'h ' . ($mins % 60) . 'm';
                                }
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?= $photoUrl ?>" alt="Avatar" class="rounded-circle border" style="width: 40px; height: 40px; object-fit: cover;">
                                        <div>
                                            <a href="<?= BASE_URL ?>/views/members/view.php?id=<?= $log['member_id'] ?>" class="fw-bold text-dark text-decoration-none">
                                                <?= e($log['first_name'] . ' ' . $log['last_name']) ?>
                                            </a>
                                            <div class="small text-muted font-monospace"><?= e($log['member_code']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($log['plan_name'])): ?>
                                        <span class="badge bg-primary-subtle text-primary"><?= e($log['plan_name']) ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger">No Active Plan</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="fw-bold text-success">
                                        <i class="fa-solid fa-arrow-right-to-bracket me-1"></i> <?= date('g:i A', strtotime($log['check_in_time'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!$isInside): ?>
                                        <span class="fw-bold text-secondary">
                                            <i class="fa-solid fa-arrow-right-from-bracket me-1"></i> <?= date('g:i A', strtotime($log['check_out_time'])) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success p-1 px-2">
                                            <i class="fa-solid fa-circle-dot fa-fade me-1"></i> Working Out
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= $duration ?></span>
                                </td>
                                <td>
                                    <small class="text-muted"><?= e($log['marked_by_name'] ?: 'Kiosk Terminal') ?></small>
                                </td>
                                <td class="text-end pe-4">
                                    <?php if ($isInside): ?>
                                        <a href="<?= BASE_URL ?>/views/attendance/index.php?action=checkout&attendance_id=<?= $log['id'] ?>&date=<?= urlencode($selectedDate) ?>&token=<?= generateCsrfToken() ?>" class="btn btn-outline-danger btn-sm">
                                            <i class="fa-solid fa-person-walking-arrow-right me-1"></i> Check Out
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small"><i class="fa-solid fa-check text-success"></i> Completed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-calendar-xmark fs-2 mb-2 d-block opacity-50"></i>
                                    No attendance entries recorded for <?= date('M d, Y', strtotime($selectedDate)) ?>.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Check-in History Modal -->
    <div class="modal fade" id="historyModal" tabindex="-1" aria-labelledby="historyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold" id="historyModalLabel">
                        <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Check-in History Lookup
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="<?= BASE_URL ?>/views/attendance/index.php" method="GET">
                    <div class="modal-body p-4">
                        <p class="text-secondary small mb-3">Select a date to view past member attendance logs, entry times, and workout session durations.</p>
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Select Date <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control form-control-custom" value="<?= e($selectedDate) ?>" max="<?= date('Y-m-d') ?>" required>
                        </div>

                        <label class="form-label fw-semibold small text-muted mb-2">Quick Date Shortcuts:</label>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="<?= BASE_URL ?>/views/attendance/index.php?date=<?= date('Y-m-d', strtotime('-1 day')) ?>" class="btn btn-sm btn-outline-secondary">Yesterday</a>
                            <a href="<?= BASE_URL ?>/views/attendance/index.php?date=<?= date('Y-m-d', strtotime('-2 days')) ?>" class="btn btn-sm btn-outline-secondary">2 Days Ago</a>
                            <a href="<?= BASE_URL ?>/views/attendance/index.php?date=<?= date('Y-m-d', strtotime('-7 days')) ?>" class="btn btn-sm btn-outline-secondary">7 Days Ago</a>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary-custom px-4">
                            <i class="fa-solid fa-magnifying-glass me-1"></i> View History
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>
