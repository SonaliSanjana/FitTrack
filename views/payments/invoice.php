<?php
/**
 * FitTrack - Printable Payment Invoice & Official Receipt
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_CLASSES . '/Payment.php';

requireRole(['Admin', 'Receptionist']);

$invoiceNo = trim($_GET['invoice_no'] ?? '');
$invoice = Payment::getInvoice($invoiceNo);

if (!$invoice) {
    setFlash('danger', 'Invoice receipt not found.');
    redirect('views/payments/index.php');
}

$pageTitle = 'Invoice #' . $invoice['invoice_no'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            padding: 30px 15px;
        }
        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            padding: 40px;
        }
        .invoice-header {
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 25px;
            margin-bottom: 30px;
        }
        .brand-logo-circle {
            width: 48px;
            height: 48px;
            background: #2563eb;
            color: #fff;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .table th {
            background-color: #f8fafc;
            color: #475569;
            font-size: 0.82rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .invoice-container {
                box-shadow: none;
                border-radius: 0;
                padding: 20px;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="no-print text-center mb-4">
    <div class="d-inline-flex gap-2">
        <a href="<?= BASE_URL ?>/views/payments/index.php" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Ledger
        </a>
        <a href="<?= BASE_URL ?>/views/members/view.php?id=<?= $invoice['member_id'] ?>" class="btn btn-outline-primary">
            <i class="fa-solid fa-user me-1"></i> View Member Profile
        </a>
        <button onclick="window.print()" class="btn btn-primary px-4">
            <i class="fa-solid fa-print me-1"></i> Print / Download PDF
        </button>
    </div>
</div>

<div class="invoice-container">
    <!-- Header -->
    <div class="invoice-header d-flex justify-content-between align-items-start">
        <div class="d-flex align-items-center gap-3">
            <div class="brand-logo-circle">
                <i class="fa-solid fa-dumbbell"></i>
            </div>
            <div>
                <h3 class="fw-bold mb-0 text-dark"><?= APP_NAME ?></h3>
                <small class="text-secondary">Smart Gym Operations & Fitness Center</small>
                <div class="small text-muted mt-1">
                    123 Galle Road, Colombo 03, Sri Lanka<br>
                    Phone: +94 11 234 5678 | Email: billing@fittrack.lk
                </div>
            </div>
        </div>
        <div class="text-end">
            <h4 class="fw-bold text-primary mb-1">RECEIPT / INVOICE</h4>
            <div class="font-monospace fw-bold fs-6 text-dark"><?= e($invoice['invoice_no']) ?></div>
            <div class="small text-muted">Date: <?= date('F d, Y', strtotime($invoice['payment_date'])) ?></div>
        </div>
    </div>

    <!-- Bill To / Details -->
    <div class="row g-4 mb-4">
        <div class="col-6">
            <h6 class="text-uppercase text-secondary small fw-bold mb-2">Billed To:</h6>
            <h5 class="fw-bold mb-1 text-dark"><?= e($invoice['first_name'] . ' ' . $invoice['last_name']) ?></h5>
            <div class="small text-muted">
                <div><strong>Member Code:</strong> <?= e($invoice['member_code']) ?></div>
                <div><strong>NIC / Passport:</strong> <?= e($invoice['nic_passport']) ?></div>
                <div><strong>Phone:</strong> <?= e($invoice['phone']) ?></div>
                <div><strong>Email:</strong> <?= e($invoice['email']) ?></div>
                <?php if (!empty($invoice['address'])): ?>
                    <div><strong>Address:</strong> <?= e($invoice['address']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-6 text-end">
            <h6 class="text-uppercase text-secondary small fw-bold mb-2">Subscription Details:</h6>
            <div class="small text-muted">
                <div><strong>Plan:</strong> <?= e($invoice['plan_name']) ?> (<?= $invoice['duration_months'] ?> Months)</div>
                <div><strong>Valid Period:</strong> <?= date('M d, Y', strtotime($invoice['start_date'])) ?> &ndash; <?= date('M d, Y', strtotime($invoice['end_date'])) ?></div>
                <div><strong>Payment Method:</strong> <?= e($invoice['payment_method']) ?></div>
                <?php if (!empty($invoice['transaction_reference'])): ?>
                    <div><strong>Reference:</strong> <?= e($invoice['transaction_reference']) ?></div>
                <?php endif; ?>
                <div><strong>Cashier:</strong> <?= e($invoice['received_by_name'] ?: 'Admin Desk') ?></div>
            </div>
        </div>
    </div>

    <!-- Items Table -->
    <div class="table-responsive mb-4">
        <table class="table table-bordered align-middle">
            <thead>
                <tr>
                    <th class="ps-3">Description</th>
                    <th class="text-center">Period</th>
                    <th class="text-end pe-3">Amount (LKR)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="ps-3">
                        <div class="fw-bold"><?= e($invoice['plan_name']) ?> Membership</div>
                        <small class="text-muted"><?= e($invoice['notes'] ?: 'Gym membership package subscription payment') ?></small>
                    </td>
                    <td class="text-center small">
                        <?= date('M d, Y', strtotime($invoice['start_date'])) ?> to <?= date('M d, Y', strtotime($invoice['end_date'])) ?>
                    </td>
                    <td class="text-end pe-3 fw-semibold">
                        <?= number_format($invoice['plan_price'], 2) ?>
                    </td>
                </tr>
                <?php if ($invoice['discount_amount'] > 0): ?>
                <tr>
                    <td colspan="2" class="text-end text-muted ps-3">Promotional Discount Applied:</td>
                    <td class="text-end pe-3 text-danger">- <?= number_format($invoice['discount_amount'], 2) ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="table-light">
                    <td colspan="2" class="text-end fw-bold ps-3">Total Package Amount:</td>
                    <td class="text-end pe-3 fw-bold">LKR <?= number_format($invoice['total_amount'], 2) ?></td>
                </tr>
                <tr class="table-primary border-primary">
                    <td colspan="2" class="text-end fw-bold ps-3 text-primary fs-6">Amount Paid in this Receipt:</td>
                    <td class="text-end pe-3 fw-bold text-primary fs-6">LKR <?= number_format($invoice['amount'], 2) ?></td>
                </tr>
                <tr>
                    <td colspan="2" class="text-end text-muted ps-3">Cumulative Total Paid to Date:</td>
                    <td class="text-end pe-3 fw-semibold text-success">LKR <?= number_format($invoice['total_paid'], 2) ?></td>
                </tr>
                <tr>
                    <td colspan="2" class="text-end text-muted ps-3">Remaining Balance Outstanding:</td>
                    <td class="text-end pe-3 fw-bold <?= ($invoice['balance_amount'] > 0) ? 'text-danger' : 'text-success' ?>">
                        LKR <?= number_format($invoice['balance_amount'], 2) ?>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Signatures & Notes -->
    <div class="row pt-4 mt-4 border-top">
        <div class="col-8">
            <small class="text-muted d-block fw-semibold mb-1">Terms & Conditions:</small>
            <small class="text-muted" style="font-size: 0.72rem; line-height: 1.4; display: block;">
                1. Membership subscriptions are strictly non-refundable and non-transferable.<br>
                2. Gym rules and safety guidelines must be respected at all times on premises.<br>
                3. This is a computer generated official billing receipt.
            </small>
        </div>
        <div class="col-4 text-center mt-2">
            <div class="border-bottom border-dark pb-3 mb-1" style="height: 40px;"></div>
            <small class="text-muted fw-semibold">Authorized Signature</small>
        </div>
    </div>
</div>

</body>
</html>
