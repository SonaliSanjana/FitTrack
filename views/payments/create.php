<?php
/**
 * FitTrack - Record Member Payment
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_CLASSES . '/Member.php';
require_once PATH_CLASSES . '/Payment.php';
require_once PATH_CLASSES . '/ActivityLog.php';

requireRole(['Admin', 'Receptionist']);

$pageTitle = 'Record Member Payment';
$activePage = 'payments';
$errors = [];

$memberId = (int) ($_GET['member_id'] ?? 0);
$selectedMember = $memberId > 0 ? Member::getProfile($memberId) : null;

// Fetch all members with active subscriptions
$membersWithDue = Database::fetchAll("SELECT m.id, m.first_name, m.last_name, m.member_code, m.phone, 
                                            ms.id AS membership_id, ms.balance_amount, p.plan_name
                                     FROM members m
                                     JOIN memberships ms ON m.id = ms.member_id AND ms.status = 'Active'
                                     JOIN membership_plans p ON ms.plan_id = p.id
                                     ORDER BY ms.balance_amount DESC, m.first_name ASC");

$amount = 0.00;
if ($selectedMember && !empty($selectedMember['current_membership']['balance_amount'])) {
    $amount = (float) $selectedMember['current_membership']['balance_amount'];
}

$paymentMethod = 'Cash';
$reference = '';
$notes = 'Membership fee settlement';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($token)) {
        $errors[] = 'Security token expired. Please refresh.';
    } else {
        $memberId = (int) ($_POST['member_id'] ?? 0);
        $amount = (float) ($_POST['amount'] ?? 0);
        $paymentMethod = $_POST['payment_method'] ?? 'Cash';
        $reference = trim($_POST['transaction_reference'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if ($memberId <= 0) {
            $errors[] = 'Please select a member.';
        }
        if ($amount <= 0) {
            $errors[] = 'Payment amount must be greater than zero.';
        }

        if (empty($errors)) {
            // Find active membership for this member
            $mem = Database::fetchOne("SELECT * FROM memberships WHERE member_id = :mid AND status = 'Active' ORDER BY id DESC LIMIT 1", [':mid' => $memberId]);

            if (!$mem) {
                // If no active, find latest membership
                $mem = Database::fetchOne("SELECT * FROM memberships WHERE member_id = :mid ORDER BY id DESC LIMIT 1", [':mid' => $memberId]);
            }

            if (!$mem) {
                $errors[] = 'No subscription found for this member. Please assign a plan first.';
            } else {
                try {
                    $result = Payment::recordPayment(
                        $mem['id'],
                        $memberId,
                        $amount,
                        $paymentMethod,
                        $reference,
                        $notes,
                        $_SESSION['user_id'] ?? null
                    );

                    $mObj = Member::find($memberId);
                    ActivityLog::log("Processed payment {$result['invoice_no']} of LKR {$amount} for {$mObj['first_name']} {$mObj['last_name']}", 'Payments');
                    setFlash('success', "Payment of LKR " . number_format($amount, 2) . " recorded successfully! Invoice: {$result['invoice_no']}");
                    redirect("views/payments/invoice.php?invoice_no=" . urlencode($result['invoice_no']));
                } catch (Exception $e) {
                    $errors[] = 'Failed to process payment: ' . $e->getMessage();
                }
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
                <h3 class="fw-bold mb-1">Record Member Payment</h3>
                <p class="text-secondary mb-0">Collect cash, card, or transfer payment against a member's active plan subscription.</p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/views/payments/index.php" class="btn btn-outline-custom">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Ledger
                </a>
            </div>
        </div>

        <!-- Error Notifications -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger mb-4 py-3 rounded-3">
                <div class="fw-bold mb-1"><i class="fa-solid fa-circle-exclamation me-2"></i>Please resolve the following:</div>
                <ul class="mb-0 ps-3 small">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Payment Form Card -->
        <div class="card card-custom p-4 p-md-5">
            <form action="<?= BASE_URL ?>/views/payments/create.php<?= $memberId > 0 ? '?member_id=' . $memberId : '' ?>" method="POST">
                <?= csrfField() ?>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Select Member <span class="text-danger">*</span></label>
                        <?php if ($selectedMember): ?>
                            <input type="hidden" name="member_id" value="<?= $selectedMember['id'] ?>">
                            <div class="p-3 bg-light rounded border">
                                <h6 class="fw-bold mb-1"><?= e($selectedMember['first_name'] . ' ' . $selectedMember['last_name']) ?></h6>
                                <small class="text-muted font-monospace"><?= e($selectedMember['member_code']) ?> &bull; <?= e($selectedMember['phone']) ?></small>
                                <?php if (!empty($selectedMember['current_membership'])): ?>
                                    <div class="mt-2 small">
                                        Plan: <strong><?= e($selectedMember['current_membership']['plan_name']) ?></strong> | 
                                        Balance Due: <span class="text-danger fw-bold">LKR <?= number_format($selectedMember['current_membership']['balance_amount'], 2) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <select class="form-select form-select-custom" name="member_id" id="paymentMemberSelect" required>
                                <option value="">-- Choose Member With Subscription --</option>
                                <?php foreach ($membersWithDue as $m): ?>
                                    <option value="<?= $m['id'] ?>" data-balance="<?= $m['balance_amount'] ?>" <?= ($memberId == $m['id']) ? 'selected' : '' ?>>
                                        <?= e($m['first_name'] . ' ' . $m['last_name']) ?> (<?= e($m['member_code']) ?>) — <?= e($m['plan_name']) ?> [Due: LKR <?= number_format($m['balance_amount'], 0) ?>]
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                    <div class="col-12" id="settleTypeContainer">
                        <label class="form-label fw-semibold small d-block">Payment Settlement Type <span class="text-danger">*</span></label>
                        <div class="d-flex flex-wrap gap-3">
                            <div class="form-check form-check-inline p-2 border rounded bg-light flex-grow-1">
                                <input class="form-check-input ms-1" type="radio" name="settle_type" id="settleFull" value="full" checked>
                                <label class="form-check-label fw-semibold text-success ms-1" for="settleFull">
                                    <i class="fa-solid fa-circle-check me-1"></i> Full Balance Settlement
                                </label>
                            </div>
                            <div class="form-check form-check-inline p-2 border rounded bg-light flex-grow-1">
                                <input class="form-check-input ms-1" type="radio" name="settle_type" id="settlePartial" value="partial">
                                <label class="form-check-label fw-semibold text-warning-emphasis ms-1" for="settlePartial">
                                    <i class="fa-solid fa-coins me-1"></i> Partial Installment Payment
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Amount to Pay Now (LKR) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-medium">LKR</span>
                            <input type="number" step="100" min="1" class="form-control form-control-custom fw-bold" id="paymentAmount" name="amount" value="<?= e($amount) ?>" placeholder="e.g. 5000" required>
                        </div>
                        <small class="text-muted" id="settleHelp">Full balance amount auto-filled.</small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Payment Method <span class="text-danger">*</span></label>
                        <select class="form-select form-select-custom" name="payment_method" required>
                            <option value="Cash" <?= ($paymentMethod === 'Cash') ? 'selected' : '' ?>>Cash</option>
                            <option value="Credit Card" <?= ($paymentMethod === 'Credit Card') ? 'selected' : '' ?>>Credit Card (POS Terminal)</option>
                            <option value="Debit Card" <?= ($paymentMethod === 'Debit Card') ? 'selected' : '' ?>>Debit Card</option>
                            <option value="Bank Transfer" <?= ($paymentMethod === 'Bank Transfer') ? 'selected' : '' ?>>Direct Bank Transfer</option>
                            <option value="Online" <?= ($paymentMethod === 'Online') ? 'selected' : '' ?>>Online Payment Link</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Transaction Reference / Slip No</label>
                        <input type="text" class="form-control form-control-custom" name="transaction_reference" value="<?= e($reference) ?>" placeholder="e.g. POS-88493 or BANK-REF-098">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Notes / Payment Remarks</label>
                        <input type="text" class="form-control form-control-custom" name="notes" value="<?= e($notes) ?>" placeholder="Monthly fee installment or package payment">
                    </div>

                    <!-- Live Balance Preview -->
                    <div class="col-12">
                        <div class="p-3 rounded border bg-light d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <div>
                                <span class="text-muted small d-block">Current Outstanding Balance: <strong id="currDueVal" class="text-danger">LKR <?= number_format($amount, 2) ?></strong></span>
                                <span class="fw-bold fs-6">Amount to Deduct: <span id="deductVal" class="text-primary">LKR <?= number_format($amount, 2) ?></span></span>
                            </div>
                            <div class="text-end">
                                <span class="text-muted small d-block">New Balance After Payment:</span>
                                <span class="fw-bold fs-5" id="newDueVal">LKR 0.00</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-4">
                    <a href="<?= BASE_URL ?>/views/payments/index.php" class="btn btn-outline-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary-custom px-4">
                        <i class="fa-solid fa-receipt me-1"></i> Confirm Payment & Generate Receipt
                    </button>
                </div>
            </form>
        </div>
    </main>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>

<script>
const memSel = document.getElementById('paymentMemberSelect');
const amtInput = document.getElementById('paymentAmount');
const settleFull = document.getElementById('settleFull');
const settlePartial = document.getElementById('settlePartial');
const settleHelp = document.getElementById('settleHelp');
const currDueVal = document.getElementById('currDueVal');
const deductVal = document.getElementById('deductVal');
const newDueVal = document.getElementById('newDueVal');

let currentBalance = <?= (float) $amount ?>;

function getActiveBalance() {
    if (memSel) {
        const opt = memSel.options[memSel.selectedIndex];
        return parseFloat(opt?.getAttribute('data-balance') || 0);
    }
    return currentBalance;
}

function updateSettleUI() {
    const totalDue = getActiveBalance();
    currDueVal.textContent = 'LKR ' + totalDue.toLocaleString('en-US', { minimumFractionDigits: 2 });

    if (settleFull.checked) {
        amtInput.value = totalDue > 0 ? totalDue : '';
        amtInput.readOnly = true;
        settleHelp.textContent = '100% full outstanding balance auto-filled.';
    } else {
        amtInput.readOnly = false;
        settleHelp.textContent = 'Enter partial amount to pay today.';
    }

    const payAmt = Math.max(0, parseFloat(amtInput.value || 0));
    const newBal = Math.max(0, totalDue - payAmt);

    deductVal.textContent = 'LKR ' + payAmt.toLocaleString('en-US', { minimumFractionDigits: 2 });

    if (newBal === 0 && (totalDue > 0 || payAmt > 0)) {
        newDueVal.innerHTML = '<span class="badge bg-success fs-6"><i class="fa-solid fa-check me-1"></i> Balance 100% Cleared (LKR 0.00)</span>';
    } else if (newBal > 0) {
        newDueVal.innerHTML = '<span class="text-danger fw-bold fs-5">LKR ' + newBal.toLocaleString('en-US', { minimumFractionDigits: 2 }) + '</span>';
    } else {
        newDueVal.innerHTML = '<span class="text-muted">LKR 0.00</span>';
    }
}

memSel?.addEventListener('change', updateSettleUI);
amtInput?.addEventListener('input', updateSettleUI);
settleFull?.addEventListener('change', updateSettleUI);
settlePartial?.addEventListener('change', updateSettleUI);

updateSettleUI();
</script>
