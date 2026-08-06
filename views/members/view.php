<?php
/**
 * FitTrack - 360° Member Profile
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_CLASSES . '/Member.php';

requireRole(['Admin', 'Receptionist']);

$id = (int) ($_GET['id'] ?? 0);
$member = Member::getProfile($id);

if (!$member) {
    setFlash('danger', 'Member record not found.');
    redirect('views/members/index.php');
}

$pageTitle = 'Member Profile: ' . $member['first_name'] . ' ' . $member['last_name'];
$activePage = 'members';
$flash = getFlash();

$currentMem = $member['current_membership'];
$daysRemaining = 0;
$percentElapsed = 0;

if ($currentMem && !empty($currentMem['end_date'])) {
    $startDate = strtotime($currentMem['start_date']);
    $endDate = strtotime($currentMem['end_date']);
    $today = time();
    $totalDays = max(1, round(($endDate - $startDate) / 86400));
    $daysRemaining = max(0, round(($endDate - $today) / 86400));
    $daysElapsed = $totalDays - $daysRemaining;
    $percentElapsed = min(100, max(0, round(($daysElapsed / $totalDays) * 100)));
}

$photoUrl = BASE_URL . '/assets/img/avatar.svg';
if (!empty($member['profile_photo']) && $member['profile_photo'] !== 'default_member.png' && file_exists(PATH_UPLOADS . '/members/' . $member['profile_photo'])) {
    $photoUrl = BASE_URL . '/uploads/members/' . $member['profile_photo'];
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
                <h3 class="fw-bold mb-1">Member 360° Profile</h3>
                <p class="text-secondary mb-0">Unified dashboard for subscription status, billing invoices, and gym attendance history.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= BASE_URL ?>/views/members/index.php" class="btn btn-outline-custom">
                    <i class="fa-solid fa-arrow-left me-1"></i> Directory
                </a>
                <a href="<?= BASE_URL ?>/views/members/card.php?id=<?= $member['id'] ?>" class="btn btn-outline-dark" target="_blank">
                    <i class="fa-solid fa-id-card me-1"></i> Member ID Pass
                </a>
                <a href="<?= BASE_URL ?>/views/members/edit.php?id=<?= $member['id'] ?>" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-pen-to-square me-1"></i> Edit Info
                </a>
                <a href="<?= BASE_URL ?>/views/memberships/assign.php?member_id=<?= $member['id'] ?>" class="btn btn-primary-custom">
                    <i class="fa-solid fa-rotate me-1"></i> Renew / Change Plan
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

        <div class="row g-4">
            <!-- LEFT COLUMN: Profile Card & Quick Stats -->
            <div class="col-12 col-lg-4">
                <!-- Main Member Info Card -->
                <div class="card card-custom p-4 mb-4 text-center">
                    <div class="position-relative d-inline-block mx-auto mb-3">
                        <img src="<?= $photoUrl ?>" alt="Member Photo" class="rounded-circle border border-3 shadow-sm" style="width: 110px; height: 110px; object-fit: cover;">
                        <span class="position-absolute bottom-0 end-0 badge rounded-pill <?= ($member['status'] === 'Active') ? 'bg-success' : 'bg-warning text-dark' ?> border border-2 border-white p-2">
                            <?= e($member['status']) ?>
                        </span>
                    </div>

                    <h4 class="fw-bold mb-1"><?= e($member['first_name'] . ' ' . $member['last_name']) ?></h4>
                    <p class="text-primary font-monospace fw-semibold mb-3"><?= e($member['member_code']) ?></p>

                    <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
                        <a href="<?= BASE_URL ?>/views/attendance/index.php?member_term=<?= urlencode($member['member_code']) ?>" class="btn btn-sm btn-success px-3">
                            <i class="fa-solid fa-qrcode me-1"></i> Check In
                        </a>
                        <a href="<?= BASE_URL ?>/views/payments/create.php?member_id=<?= $member['id'] ?>" class="btn btn-sm btn-outline-primary px-3">
                            <i class="fa-solid fa-dollar-sign me-1"></i> Pay Balance
                        </a>
                        <a href="<?= BASE_URL ?>/views/members/card.php?id=<?= $member['id'] ?>" class="btn btn-sm btn-outline-secondary px-3" target="_blank">
                            <i class="fa-solid fa-id-card me-1"></i> ID Card
                        </a>
                    </div>

                    <ul class="list-group list-group-flush text-start small border-top pt-2">
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between">
                            <span class="text-muted">NIC / Passport:</span>
                            <span class="fw-semibold font-monospace"><?= e($member['nic_passport']) ?></span>
                        </li>
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between">
                            <span class="text-muted">Email:</span>
                            <span class="fw-semibold"><?= e($member['email']) ?></span>
                        </li>
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between">
                            <span class="text-muted">Phone:</span>
                            <span class="fw-semibold"><?= e($member['phone']) ?></span>
                        </li>
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between">
                            <span class="text-muted">Gender / Age:</span>
                            <span class="fw-semibold"><?= e($member['gender']) ?>, <?= (date('Y') - date('Y', strtotime($member['dob']))) ?> yrs</span>
                        </li>
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between">
                            <span class="text-muted">Member Since:</span>
                            <span class="fw-semibold"><?= date('M d, Y', strtotime($member['joined_date'])) ?></span>
                        </li>
                    </ul>
                </div>

                <!-- Emergency Contact Card -->
                <div class="card card-custom p-4 mb-4">
                    <h6 class="fw-bold mb-3 d-flex align-items-center gap-2 text-danger">
                        <i class="fa-solid fa-phone-volume"></i> Emergency Contact
                    </h6>
                    <p class="mb-1 fw-semibold"><?= e($member['emergency_contact_name']) ?></p>
                    <a href="tel:<?= e($member['emergency_contact_phone']) ?>" class="text-secondary small text-decoration-none">
                        <i class="fa-solid fa-phone me-1"></i> <?= e($member['emergency_contact_phone']) ?>
                    </a>
                </div>

                <!-- Health & BMI Scorecard -->
                <div class="card card-custom p-4">
                    <h6 class="fw-bold mb-3 d-flex align-items-center gap-2 text-primary">
                        <i class="fa-solid fa-heart-pulse"></i> Health & Body Composition
                    </h6>
                    <div class="row g-2 text-center mb-3">
                        <div class="col-4">
                            <div class="p-2 rounded bg-light">
                                <small class="text-muted d-block">Height</small>
                                <strong><?= $member['height_cm'] ? $member['height_cm'] . ' cm' : '—' ?></strong>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded bg-light">
                                <small class="text-muted d-block">Weight</small>
                                <strong><?= $member['weight_kg'] ? $member['weight_kg'] . ' kg' : '—' ?></strong>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded bg-light">
                                <small class="text-muted d-block">BMI</small>
                                <strong class="text-primary"><?= $member['bmi'] ?: '—' ?></strong>
                            </div>
                        </div>
                    </div>
                    <?php if ($member['bmi']): ?>
                        <div class="d-flex justify-content-between align-items-center p-2 rounded bg-<?= $member['bmi_badge'] ?>-subtle text-<?= $member['bmi_badge'] ?>-emphasis small">
                            <span>BMI Category:</span>
                            <span class="badge bg-<?= $member['bmi_badge'] ?>"><?= $member['bmi_status'] ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="mt-3 small">
                        <span class="text-muted d-block">Fitness Focus:</span>
                        <span class="badge bg-primary-subtle text-primary"><?= e($member['fitness_goal']) ?></span>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: Active Subscription & History Tabs -->
            <div class="col-12 col-lg-8">
                <!-- Current Active Subscription Banner -->
                <div class="card card-custom p-4 mb-4 border-start border-4 border-primary">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <span class="badge bg-primary-subtle text-primary mb-2">CURRENT SUBSCRIPTION</span>
                            <h4 class="fw-bold mb-0"><?= $currentMem ? e($currentMem['plan_name']) : 'No Active Membership' ?></h4>
                        </div>
                        <?php if ($currentMem): ?>
                            <div class="text-end">
                                <span class="badge <?= ($currentMem['status'] === 'Active') ? 'bg-success' : 'bg-warning text-dark' ?> fs-6">
                                    <?= e($currentMem['status']) ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($currentMem): ?>
                        <div class="row g-3 mb-3">
                            <div class="col-6 col-md-3">
                                <small class="text-muted d-block">Valid From:</small>
                                <strong class="small"><?= date('M d, Y', strtotime($currentMem['start_date'])) ?></strong>
                            </div>
                            <div class="col-6 col-md-3">
                                <small class="text-muted d-block">Valid Until:</small>
                                <strong class="small text-danger"><?= date('M d, Y', strtotime($currentMem['end_date'])) ?></strong>
                            </div>
                            <div class="col-6 col-md-3">
                                <small class="text-muted d-block">Total Cost:</small>
                                <strong class="small">LKR <?= number_format($currentMem['total_amount'], 0) ?></strong>
                            </div>
                            <div class="col-6 col-md-3">
                                <small class="text-muted d-block">Balance Due:</small>
                                <strong class="small <?= ($currentMem['balance_amount'] > 0) ? 'text-danger' : 'text-success' ?>">
                                    LKR <?= number_format($currentMem['balance_amount'], 0) ?>
                                </strong>
                            </div>
                        </div>

                        <!-- Days Remaining Progress Bar -->
                        <div class="mb-2">
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span>Timeline Progress (<?= $percentElapsed ?>% elapsed)</span>
                                <span class="fw-bold text-dark"><?= $daysRemaining ?> days remaining</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $percentElapsed ?>%;"></div>
                            </div>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mb-3">This member currently has no active gym membership plan assigned.</p>
                        <a href="<?= BASE_URL ?>/views/memberships/assign.php?member_id=<?= $member['id'] ?>" class="btn btn-primary-custom btn-sm">
                            <i class="fa-solid fa-plus me-1"></i> Assign Membership Plan Now
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Tabbed History Card -->
                <div class="card card-custom p-4">
                    <ul class="nav nav-pills mb-4" id="profileTab" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-payments">
                                <i class="fa-solid fa-file-invoice-dollar me-1"></i> Payments & Invoices (<?= count($member['payments']) ?>)
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-attendance">
                                <i class="fa-solid fa-clipboard-user me-1"></i> Attendance (<?= count($member['attendance']) ?>)
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-memberships">
                                <i class="fa-solid fa-clock-rotate-left me-1"></i> Plan History
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="profileTabContent">
                        <!-- TAB 1: Payments -->
                        <div class="tab-pane fade show active" id="tab-payments">
                            <?php if (!empty($member['payments'])): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle small mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Invoice No</th>
                                                <th>Date</th>
                                                <th>Method</th>
                                                <th>Amount Paid</th>
                                                <th>Received By</th>
                                                <th class="text-end">Receipt</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($member['payments'] as $p): ?>
                                                <tr>
                                                    <td class="fw-bold font-monospace text-primary"><?= e($p['invoice_no']) ?></td>
                                                    <td><?= date('M d, Y', strtotime($p['payment_date'])) ?></td>
                                                    <td><span class="badge bg-light text-dark border"><?= e($p['payment_method']) ?></span></td>
                                                    <td class="fw-bold">LKR <?= number_format($p['amount'], 2) ?></td>
                                                    <td><?= e($p['received_by'] ?: 'System') ?></td>
                                                    <td class="text-end">
                                                        <a href="<?= BASE_URL ?>/views/payments/invoice.php?invoice_no=<?= urlencode($p['invoice_no']) ?>" target="_blank" class="btn btn-outline-secondary btn-sm">
                                                            <i class="fa-solid fa-print me-1"></i> Invoice
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted">No payment records found for this member.</div>
                            <?php endif; ?>
                        </div>

                        <!-- TAB 2: Attendance -->
                        <div class="tab-pane fade" id="tab-attendance">
                            <?php if (!empty($member['attendance'])): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle small mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Date</th>
                                                <th>Check-in Time</th>
                                                <th>Check-out Time</th>
                                                <th>Session Duration</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($member['attendance'] as $a): 
                                                $dur = 'In Gym';
                                                if (!empty($a['check_out_time'])) {
                                                    $t1 = strtotime($a['check_in_time']);
                                                    $t2 = strtotime($a['check_out_time']);
                                                    $mins = round(($t2 - $t1) / 60);
                                                    $dur = floor($mins / 60) . 'h ' . ($mins % 60) . 'm';
                                                }
                                            ?>
                                                <tr>
                                                    <td class="fw-semibold"><?= date('M d, Y', strtotime($a['attendance_date'])) ?></td>
                                                    <td><i class="fa-solid fa-arrow-right-to-bracket text-success me-1"></i> <?= date('g:i A', strtotime($a['check_in_time'])) ?></td>
                                                    <td>
                                                        <?php if (!empty($a['check_out_time'])): ?>
                                                            <i class="fa-solid fa-arrow-right-from-bracket text-danger me-1"></i> <?= date('g:i A', strtotime($a['check_out_time'])) ?>
                                                        <?php else: ?>
                                                            <span class="badge bg-success-subtle text-success">Active Now</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><span class="badge bg-light text-secondary border"><?= $dur ?></span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted">No gym check-ins logged yet.</div>
                            <?php endif; ?>
                        </div>

                        <!-- TAB 3: Membership History -->
                        <div class="tab-pane fade" id="tab-memberships">
                            <?php if (!empty($member['membership_history'])): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle small mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Plan Tier</th>
                                                <th>Period</th>
                                                <th>Cost</th>
                                                <th>Paid / Balance</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($member['membership_history'] as $mh): ?>
                                                <tr>
                                                    <td class="fw-semibold"><?= e($mh['plan_name']) ?></td>
                                                    <td><?= date('M d, Y', strtotime($mh['start_date'])) ?> &rarr; <?= date('M d, Y', strtotime($mh['end_date'])) ?></td>
                                                    <td>LKR <?= number_format($mh['total_amount'], 0) ?></td>
                                                    <td>
                                                        <span class="text-success">LKR <?= number_format($mh['paid_amount'], 0) ?></span> / 
                                                        <span class="text-danger">LKR <?= number_format($mh['balance_amount'], 0) ?></span>
                                                    </td>
                                                    <td><span class="badge bg-light text-dark border"><?= e($mh['status']) ?></span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted">No past membership history available.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>
