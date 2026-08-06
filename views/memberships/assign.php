<?php
/**
 * FitTrack - Assign & Renew Membership Plans
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_CLASSES . '/Member.php';
require_once PATH_CLASSES . '/MembershipPlan.php';
require_once PATH_CLASSES . '/Membership.php';
require_once PATH_CLASSES . '/Payment.php';
require_once PATH_CLASSES . '/ActivityLog.php';

requireRole(['Admin', 'Receptionist']);

$pageTitle = 'Assign / Renew Membership Plan';
$activePage = 'members';
$errors = [];

$memberId = (int) ($_GET['member_id'] ?? 0);
$selectedMember = $memberId > 0 ? Member::getProfile($memberId) : null;
$activePlans = MembershipPlan::getActivePlans();
$allMembers = Member::all('first_name ASC');

$selectedPlanId = 0;
$startDate = date('Y-m-d');

// If member has active plan expiring in future, suggest starting renewal the day after
if ($selectedMember && !empty($selectedMember['current_membership']['end_date'])) {
    $curEnd = $selectedMember['current_membership']['end_date'];
    if ($curEnd >= date('Y-m-d')) {
        $startDate = date('Y-m-d', strtotime('+1 day', strtotime($curEnd)));
    }
}

$discountAmount = 0.00;
$paidAmount = 0.00;
$paymentMethod = 'Cash';
$notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($token)) {
        $errors[] = 'Security token expired. Please reload.';
    } else {
        $memberId = (int) ($_POST['member_id'] ?? 0);
        $selectedPlanId = (int) ($_POST['plan_id'] ?? 0);
        $startDate = $_POST['start_date'] ?? date('Y-m-d');
        $discountAmount = (float) ($_POST['discount_amount'] ?? 0);
        $paidAmount = (float) ($_POST['paid_amount'] ?? 0);
        $paymentMethod = $_POST['payment_method'] ?? 'Cash';
        $notes = trim($_POST['notes'] ?? 'Subscription Renewal');

        if ($memberId <= 0) {
            $errors[] = 'Please select a member.';
        }
        if ($selectedPlanId <= 0) {
            $errors[] = 'Please select a membership plan.';
        }

        if (empty($errors)) {
            try {
                $membershipId = Membership::assignPlan(
                    $memberId,
                    $selectedPlanId,
                    $startDate,
                    $discountAmount,
                    $paidAmount,
                    $notes
                );

                if ($paidAmount > 0) {
                    Payment::recordPayment(
                        $membershipId,
                        $memberId,
                        $paidAmount,
                        $paymentMethod,
                        'RENEWAL',
                        'Membership renewal / plan assignment payment',
                        $_SESSION['user_id'] ?? null
                    );
                }

                $memObj = Member::find($memberId);
                ActivityLog::log("Assigned/Renewed membership for {$memObj['first_name']} {$memObj['last_name']} ({$memObj['member_code']})", 'Memberships');
                setFlash('success', "Membership plan assigned successfully!");
                redirect("views/members/view.php?id={$memberId}");
            } catch (Exception $e) {
                $errors[] = 'Failed to assign plan: ' . $e->getMessage();
            }
        }
    }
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
                <h3 class="fw-bold mb-1">Assign / Renew Membership</h3>
                <p class="text-secondary mb-0">Enroll a member in a new package tier or extend an expiring subscription.</p>
            </div>
            <div>
                <?php if ($memberId > 0): ?>
                    <a href="<?= BASE_URL ?>/views/members/view.php?id=<?= $memberId ?>" class="btn btn-outline-custom">
                        <i class="fa-solid fa-arrow-left me-1"></i> Back to Profile
                    </a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/views/members/index.php" class="btn btn-outline-custom">
                        <i class="fa-solid fa-arrow-left me-1"></i> Member Directory
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Error Notifications -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger mb-4 py-3 rounded-3">
                <div class="fw-bold mb-1"><i class="fa-solid fa-circle-exclamation me-2"></i>Please resolve the following issues:</div>
                <ul class="mb-0 ps-3 small">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Renewal Form Card -->
        <div class="card card-custom p-4 p-md-5">
            <form action="<?= BASE_URL ?>/views/memberships/assign.php<?= $memberId > 0 ? '?member_id=' . $memberId : '' ?>" method="POST">
                <?= csrfField() ?>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Select Member <span class="text-danger">*</span></label>
                        <?php if ($selectedMember): ?>
                            <input type="hidden" name="member_id" value="<?= $selectedMember['id'] ?>">
                            <div class="p-3 bg-light rounded border">
                                <h6 class="fw-bold mb-1"><?= e($selectedMember['first_name'] . ' ' . $selectedMember['last_name']) ?></h6>
                                <small class="text-muted font-monospace"><?= e($selectedMember['member_code']) ?> &bull; Phone: <?= e($selectedMember['phone']) ?></small>
                                <?php if (!empty($selectedMember['current_membership']['end_date'])): ?>
                                    <div class="mt-2 small text-primary">
                                        <i class="fa-solid fa-clock me-1"></i> Current Plan: <strong><?= e($selectedMember['current_membership']['plan_name']) ?></strong> (Ends <?= date('M d, Y', strtotime($selectedMember['current_membership']['end_date'])) ?>)
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <select class="form-select form-select-custom" name="member_id" required>
                                <option value="">-- Choose Member --</option>
                                <?php foreach ($allMembers as $m): ?>
                                    <option value="<?= $m['id'] ?>">
                                        <?= e($m['first_name'] . ' ' . $m['last_name']) ?> (<?= e($m['member_code']) ?> - <?= e($m['phone']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Select Membership Plan <span class="text-danger">*</span></label>
                        <select class="form-select form-select-custom" name="plan_id" id="planSelectRenew" required>
                            <option value="" data-price="0">-- Choose Package Tier --</option>
                            <?php foreach ($activePlans as $p): ?>
                                <option value="<?= $p['id'] ?>" data-price="<?= $p['price'] ?>" <?= ($selectedPlanId == $p['id']) ? 'selected' : '' ?>>
                                    <?= e($p['plan_name']) ?> — LKR <?= number_format($p['price'], 0) ?> (<?= $p['duration_months'] ?> Months)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Subscription Start Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control form-control-custom" name="start_date" value="<?= e($startDate) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Discount Amount (LKR)</label>
                        <input type="number" step="50" min="0" class="form-control form-control-custom" id="discountRenew" name="discount_amount" value="<?= e($discountAmount) ?>" placeholder="0">
                    </div>

                    <!-- Payment Type Selection (Full vs Partial vs Later) -->
                    <div class="col-12">
                        <label class="form-label fw-semibold small d-block">Payment Settlement Option <span class="text-danger">*</span></label>
                        <div class="d-flex flex-wrap gap-3">
                            <div class="form-check form-check-inline p-2 border rounded bg-light flex-grow-1">
                                <input class="form-check-input ms-1" type="radio" name="payment_type" id="renewPayFull" value="full" checked>
                                <label class="form-check-label fw-semibold text-success ms-1" for="renewPayFull">
                                    <i class="fa-solid fa-circle-check me-1"></i> Full Payment (100% Settle)
                                </label>
                            </div>
                            <div class="form-check form-check-inline p-2 border rounded bg-light flex-grow-1">
                                <input class="form-check-input ms-1" type="radio" name="payment_type" id="renewPayPartial" value="partial">
                                <label class="form-check-label fw-semibold text-warning-emphasis ms-1" for="renewPayPartial">
                                    <i class="fa-solid fa-coins me-1"></i> Partial / Advance Payment
                                </label>
                            </div>
                            <div class="form-check form-check-inline p-2 border rounded bg-light flex-grow-1">
                                <input class="form-check-input ms-1" type="radio" name="payment_type" id="renewPayLater" value="later">
                                <label class="form-check-label fw-semibold text-secondary ms-1" for="renewPayLater">
                                    <i class="fa-solid fa-clock me-1"></i> Pay Later (0 Advance)
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Paid Amount Today (LKR)</label>
                        <input type="number" step="50" min="0" class="form-control form-control-custom fw-bold" id="paidRenew" name="paid_amount" value="<?= e($paidAmount) ?>">
                        <small class="text-muted" id="paidRenewHelp">Full amount auto-calculated.</small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Payment Method</label>
                        <select class="form-select form-select-custom" name="payment_method">
                            <option value="Cash">Cash</option>
                            <option value="Credit Card">Credit Card</option>
                            <option value="Debit Card">Debit Card</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="Online">Online Gateway</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small">Notes / Remarks</label>
                        <input type="text" class="form-control form-control-custom" name="notes" value="<?= e($notes) ?>" placeholder="e.g. Annual renewal or special discount promo">
                    </div>

                    <!-- Live Billing & Balance Summary Banner -->
                    <div class="col-12">
                        <div class="p-3 rounded border bg-light d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <div>
                                <span class="text-muted small d-block">Plan Price: <strong id="renewPlanPrice">LKR 0.00</strong> | Discount: <strong id="renewDiscount" class="text-danger">LKR 0.00</strong></span>
                                <span class="fw-bold fs-6">Net Payable: <span id="renewNetPayable" class="text-primary">LKR 0.00</span></span>
                            </div>
                            <div class="text-end">
                                <span class="text-muted small d-block">Remaining Balance Due:</span>
                                <span class="fw-bold fs-5" id="renewBalanceDue">LKR 0.00</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-4">
                    <a href="<?= BASE_URL ?>/views/members/index.php" class="btn btn-outline-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary-custom px-4">
                        <i class="fa-solid fa-check me-1"></i> Confirm & Activate Plan
                    </button>
                </div>
            </form>
        </div>
    </main>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>

<script>
const pSel = document.getElementById('planSelectRenew');
const pPaid = document.getElementById('paidRenew');
const pDisc = document.getElementById('discountRenew');
const pHelp = document.getElementById('paidRenewHelp');
const rFull = document.getElementById('renewPayFull');
const rPartial = document.getElementById('renewPayPartial');
const rLater = document.getElementById('renewPayLater');
const rPrice = document.getElementById('renewPlanPrice');
const rDiscount = document.getElementById('renewDiscount');
const rNet = document.getElementById('renewNetPayable');
const rBalance = document.getElementById('renewBalanceDue');

function calculateRenewPayment() {
    const opt = pSel.options[pSel.selectedIndex];
    const planPrice = parseFloat(opt?.getAttribute('data-price') || 0);
    const discount = Math.max(0, parseFloat(pDisc.value || 0));
    const netPayable = Math.max(0, planPrice - discount);

    if (rFull.checked) {
        pPaid.value = netPayable;
        pPaid.readOnly = true;
        pHelp.textContent = '100% full renewal payment automatically calculated.';
    } else if (rLater.checked) {
        pPaid.value = 0;
        pPaid.readOnly = true;
        pHelp.textContent = 'No payment collected today (Full balance will be due).';
    } else if (rPartial.checked) {
        pPaid.readOnly = false;
        pHelp.textContent = 'Enter the advance / partial renewal amount received today.';
        if (parseFloat(pPaid.value || 0) > netPayable) {
            pPaid.value = netPayable;
        }
    }

    const paid = Math.min(netPayable, Math.max(0, parseFloat(pPaid.value || 0)));
    const balance = Math.max(0, netPayable - paid);

    rPrice.textContent = 'LKR ' + planPrice.toLocaleString('en-US', { minimumFractionDigits: 2 });
    rDiscount.textContent = 'LKR ' + discount.toLocaleString('en-US', { minimumFractionDigits: 2 });
    rNet.textContent = 'LKR ' + netPayable.toLocaleString('en-US', { minimumFractionDigits: 2 });

    if (balance === 0 && netPayable > 0) {
        rBalance.innerHTML = '<span class="badge bg-success fs-6"><i class="fa-solid fa-check me-1"></i> Fully Settled (LKR 0.00)</span>';
    } else if (balance > 0) {
        rBalance.innerHTML = '<span class="text-danger fw-bold fs-5">LKR ' + balance.toLocaleString('en-US', { minimumFractionDigits: 2 }) + '</span>';
    } else {
        rBalance.innerHTML = '<span class="text-muted">LKR 0.00</span>';
    }
}

pSel?.addEventListener('change', calculateRenewPayment);
pDisc?.addEventListener('input', calculateRenewPayment);
pPaid?.addEventListener('input', calculateRenewPayment);
[rFull, rPartial, rLater].forEach(radio => {
    radio?.addEventListener('change', calculateRenewPayment);
});

calculateRenewPayment();
</script>
