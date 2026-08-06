<?php
/**
 * FitTrack - Billing & Payment Ledger
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_CLASSES . '/Payment.php';

requireRole(['Admin', 'Receptionist']);

$pageTitle = 'Payments & Billing Ledger';
$activePage = 'payments';

// Filters & Pagination
$search = trim($_GET['search'] ?? '');
$startDate = trim($_GET['start_date'] ?? '');
$endDate = trim($_GET['end_date'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$payments = Payment::getLedger($search, $startDate, $endDate, $limit, $offset);
$revStats = Payment::getRevenueStats();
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
                <h3 class="fw-bold mb-1">Payments & Billing Ledger</h3>
                <p class="text-secondary mb-0">Track all member payments, issued invoice receipts, and cash flow performance.</p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/views/payments/create.php" class="btn btn-primary-custom">
                    <i class="fa-solid fa-plus me-1"></i> Record New Payment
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

        <!-- Financial Summary Metric Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card card-custom p-3">
                    <span class="text-muted small fw-medium">Today's Collections</span>
                    <h3 class="fw-bold text-success mb-0">LKR <?= number_format($revStats['today'], 0) ?></h3>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card card-custom p-3">
                    <span class="text-muted small fw-medium">This Month (<?= date('F') ?>)</span>
                    <h3 class="fw-bold text-primary mb-0">LKR <?= number_format($revStats['this_month'], 0) ?></h3>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card card-custom p-3">
                    <span class="text-muted small fw-medium">Last Month</span>
                    <h3 class="fw-bold text-secondary mb-0">LKR <?= number_format($revStats['last_month'], 0) ?></h3>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card card-custom p-3">
                    <span class="text-muted small fw-medium">Lifetime Total Revenue</span>
                    <h3 class="fw-bold text-dark mb-0">LKR <?= number_format($revStats['total'], 0) ?></h3>
                </div>
            </div>
        </div>

        <!-- Filter Bar Card -->
        <div class="card card-custom p-3 mb-4">
            <form action="<?= BASE_URL ?>/views/payments/index.php" method="GET" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" class="form-control form-control-custom border-start-0 ps-0" name="search" value="<?= e($search) ?>" placeholder="Search by Invoice No (INV-...), Member Name, or Code...">
                    </div>
                </div>

                <div class="col-md-3">
                    <input type="date" class="form-control form-control-custom" name="start_date" value="<?= e($startDate) ?>" placeholder="Start Date">
                </div>

                <div class="col-md-3">
                    <input type="date" class="form-control form-control-custom" name="end_date" value="<?= e($endDate) ?>" placeholder="End Date">
                </div>

                <div class="col-md-1 d-flex gap-2">
                    <button type="submit" class="btn btn-primary-custom w-100"><i class="fa-solid fa-filter"></i></button>
                    <?php if (!empty($search) || !empty($startDate) || !empty($endDate)): ?>
                        <a href="<?= BASE_URL ?>/views/payments/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-rotate-left"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Payments Table Card -->
        <div class="card card-custom overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Invoice No</th>
                            <th>Date</th>
                            <th>Member</th>
                            <th>Package</th>
                            <th>Payment Method</th>
                            <th>Amount (LKR)</th>
                            <th>Received By</th>
                            <th class="text-end pe-4">Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($payments)): ?>
                            <?php foreach ($payments as $p): ?>
                            <tr>
                                <td class="ps-4">
                                    <span class="fw-bold font-monospace text-primary"><?= e($p['invoice_no']) ?></span>
                                </td>
                                <td>
                                    <div class="small fw-semibold"><?= date('M d, Y', strtotime($p['payment_date'])) ?></div>
                                    <small class="text-muted"><?= date('g:i A', strtotime($p['created_at'])) ?></small>
                                </td>
                                <td>
                                    <a href="<?= BASE_URL ?>/views/members/view.php?id=<?= $p['member_id'] ?>" class="fw-semibold text-dark text-decoration-none">
                                        <?= e($p['first_name'] . ' ' . $p['last_name']) ?>
                                    </a>
                                    <div class="small text-muted font-monospace"><?= e($p['member_code']) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary"><?= e($p['plan_name']) ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= e($p['payment_method']) ?></span>
                                </td>
                                <td>
                                    <span class="fw-bold text-success">LKR <?= number_format($p['amount'], 2) ?></span>
                                </td>
                                <td>
                                    <small class="text-muted"><?= e($p['received_by_name'] ?: 'System') ?></small>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="<?= BASE_URL ?>/views/payments/invoice.php?invoice_no=<?= urlencode($p['invoice_no']) ?>" target="_blank" class="btn btn-outline-secondary btn-sm" title="Print Invoice Receipt">
                                        <i class="fa-solid fa-print me-1"></i> Print
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-receipt fs-2 mb-2 d-block opacity-50"></i>
                                    No payment transactions recorded for this period.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>
