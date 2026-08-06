<?php
/**
 * FitTrack - Create Membership Plan
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_CLASSES . '/MembershipPlan.php';
require_once PATH_CLASSES . '/ActivityLog.php';
require_once PATH_INCLUDES . '/plan_perks_helper.php';

requireRole('Admin');

$pageTitle = 'Create Membership Plan';
$activePage = 'plans';
$errors = [];

$planName = '';
$durationMonths = 1;
$price = '';
$registrationFee = '0';
$description = '';
$features = 'Gym Floor Access, Locker Room Access, Free Fitness Assessment';
$isActive = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($token)) {
        $errors[] = 'Invalid or expired session security token. Please refresh.';
    } else {
        $planName = trim($_POST['plan_name'] ?? '');
        $durationMonths = (int) ($_POST['duration_months'] ?? 1);
        $price = (float) ($_POST['price'] ?? 0);
        $registrationFee = (float) ($_POST['registration_fee'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $features = trim($_POST['features'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if (empty($planName)) {
            $errors[] = 'Please enter a plan name.';
        } else {
            // Check uniqueness
            $existing = MembershipPlan::findWhere('plan_name', $planName);
            if ($existing) {
                $errors[] = 'A membership plan with this name already exists.';
            }
        }

        if ($durationMonths < 1) {
            $errors[] = 'Duration must be at least 1 month.';
        }

        if ($price <= 0) {
            $errors[] = 'Plan price must be greater than zero.';
        }

        if (empty($errors)) {
            $newId = MembershipPlan::create([
                'plan_name' => $planName,
                'duration_months' => $durationMonths,
                'price' => $price,
                'registration_fee' => $registrationFee,
                'description' => $description,
                'features' => $features,
                'is_active' => $isActive,
            ]);

            ActivityLog::log("Created new membership plan: {$planName} (LKR {$price})", 'Plans');
            setFlash('success', "Membership plan \"{$planName}\" created successfully!");
            redirect('views/plans/index.php');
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
                <h3 class="fw-bold mb-1">Create New Membership Plan</h3>
                <p class="text-secondary mb-0">Define a new package tier with customized pricing and benefits.</p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/views/plans/index.php" class="btn btn-outline-custom">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Plans
                </a>
            </div>
        </div>

        <!-- Error Notifications -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger mb-4 py-3 rounded-3">
                <div class="fw-bold mb-1"><i class="fa-solid fa-circle-exclamation me-2"></i>Please correct the following errors:</div>
                <ul class="mb-0 ps-3 small">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Create Form Card -->
        <div class="card card-custom p-4 p-md-5">
            <form action="<?= BASE_URL ?>/views/plans/create.php" method="POST">
                <?= csrfField() ?>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label for="plan_name" class="form-label fw-semibold small">Plan Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-custom" id="plan_name" name="plan_name" value="<?= e($planName) ?>" placeholder="e.g. Monthly Standard or Annual VIP" required>
                    </div>

                    <div class="col-md-6">
                        <label for="duration_months" class="form-label fw-semibold small">Duration (Months) <span class="text-danger">*</span></label>
                        <select class="form-select form-select-custom" id="duration_months" name="duration_months" required>
                            <option value="1" <?= ($durationMonths == 1) ? 'selected' : '' ?>>1 Month (Standard)</option>
                            <option value="3" <?= ($durationMonths == 3) ? 'selected' : '' ?>>3 Months (Quarterly)</option>
                            <option value="6" <?= ($durationMonths == 6) ? 'selected' : '' ?>>6 Months (Half-Yearly)</option>
                            <option value="12" <?= ($durationMonths == 12) ? 'selected' : '' ?>>12 Months (Annual)</option>
                            <option value="24" <?= ($durationMonths == 24) ? 'selected' : '' ?>>24 Months (2-Year)</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="price" class="form-label fw-semibold small">Plan Price (LKR) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-medium">LKR</span>
                            <input type="number" step="100" min="1" class="form-control form-control-custom" id="price" name="price" value="<?= e($price) ?>" placeholder="e.g. 12000" required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="registration_fee" class="form-label fw-semibold small">One-time Registration Fee (LKR)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-medium">LKR</span>
                            <input type="number" step="50" min="0" class="form-control form-control-custom" id="registration_fee" name="registration_fee" value="<?= e($registrationFee) ?>" placeholder="0 if free">
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label fw-semibold small">Package Short Description</label>
                        <textarea class="form-control form-control-custom" id="description" name="description" rows="2" placeholder="Brief summary of who this package is best suited for..."><?= e($description) ?></textarea>
                    </div>

                    <!-- Interactive Predefined & Custom Benefits Selector Component -->
                    <?php renderPlanBenefitsPicker($features); ?>

                    <div class="col-12 mt-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" <?= $isActive ? 'checked' : '' ?>>
                            <label class="form-check-label fw-medium" for="is_active">Make this plan immediately active and available for enrollment</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-4">
                    <a href="<?= BASE_URL ?>/views/plans/index.php" class="btn btn-outline-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary-custom px-4">
                        <i class="fa-solid fa-check me-1"></i> Save Membership Plan
                    </button>
                </div>
            </form>
        </div>
    </main>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>

