<?php
/**
 * FitTrack - Add Gym Equipment Asset
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_CLASSES . '/Equipment.php';
require_once PATH_CLASSES . '/ActivityLog.php';

requireRole('Admin');

$pageTitle = 'Add Equipment Asset';
$activePage = 'equipment';
$errors = [];

$name = '';
$category = 'Cardio';
$brand = '';
$serialNumber = '';
$purchaseDate = date('Y-m-d');
$purchasePrice = 0.00;
$warrantyExpiry = '';
$conditionStatus = 'Operational';
$location = 'Main Gym Floor';
$notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($token)) {
        $errors[] = 'Security token expired. Please reload.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $category = $_POST['category'] ?? 'Cardio';
        $brand = trim($_POST['brand'] ?? '');
        $serialNumber = trim($_POST['serial_number'] ?? '');
        $purchaseDate = $_POST['purchase_date'] ?? date('Y-m-d');
        $purchasePrice = (float) ($_POST['purchase_price'] ?? 0);
        $warrantyExpiry = !empty($_POST['warranty_expiry']) ? $_POST['warranty_expiry'] : null;
        $conditionStatus = $_POST['condition_status'] ?? 'Operational';
        $location = trim($_POST['location'] ?? 'Main Gym Floor');
        $notes = trim($_POST['notes'] ?? '');

        if (empty($name)) {
            $errors[] = 'Equipment item name is required.';
        }

        if (empty($errors)) {
            $equipmentCode = Equipment::generateEquipmentCode();

            Equipment::create([
                'equipment_code' => $equipmentCode,
                'name' => $name,
                'category' => $category,
                'brand' => $brand,
                'serial_number' => $serialNumber,
                'purchase_date' => $purchaseDate,
                'purchase_price' => $purchasePrice,
                'warranty_expiry' => $warrantyExpiry,
                'condition_status' => $conditionStatus,
                'location' => $location,
                'notes' => $notes,
            ]);

            ActivityLog::log("Added equipment asset: {$name} ({$equipmentCode})", 'Equipment');
            setFlash('success', "Equipment asset \"{$name}\" registered successfully with code {$equipmentCode}!");
            redirect('views/equipment/index.php');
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
                <h3 class="fw-bold mb-1">Add Gym Equipment</h3>
                <p class="text-secondary mb-0">Register fitness machines, weights, and accessories into inventory.</p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/views/equipment/index.php" class="btn btn-outline-custom">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Inventory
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

        <!-- Form Card -->
        <div class="card card-custom p-4 p-md-5">
            <form action="<?= BASE_URL ?>/views/equipment/create.php" method="POST">
                <?= csrfField() ?>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Equipment Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-custom" name="name" value="<?= e($name) ?>" placeholder="e.g. LifeFitness Commercial Treadmill T5" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Category <span class="text-danger">*</span></label>
                        <select class="form-select form-select-custom" name="category" required>
                            <option value="Cardio">Cardio</option>
                            <option value="Strength">Strength</option>
                            <option value="Free Weights">Free Weights</option>
                            <option value="Functional">Functional</option>
                            <option value="Accessories">Accessories</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Brand / Manufacturer</label>
                        <input type="text" class="form-control form-control-custom" name="brand" value="<?= e($brand) ?>" placeholder="e.g. LifeFitness, Hammer Strength">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Serial Number / Model ID</label>
                        <input type="text" class="form-control form-control-custom" name="serial_number" value="<?= e($serialNumber) ?>" placeholder="e.g. LF-TM-2024-984">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Purchase Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control form-control-custom" name="purchase_date" value="<?= e($purchaseDate) ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Purchase Price (LKR) <span class="text-danger">*</span></label>
                        <input type="number" step="100" min="0" class="form-control form-control-custom" name="purchase_price" value="<?= e($purchasePrice) ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Warranty Expiry Date</label>
                        <input type="date" class="form-control form-control-custom" name="warranty_expiry" value="<?= e($warrantyExpiry) ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Condition Status <span class="text-danger">*</span></label>
                        <select class="form-select form-select-custom" name="condition_status" required>
                            <option value="Operational">Operational</option>
                            <option value="Needs Maintenance">Needs Maintenance</option>
                            <option value="Under Repair">Under Repair</option>
                            <option value="Out of Service">Out of Service</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Gym Floor Location</label>
                        <input type="text" class="form-control form-control-custom" name="location" value="<?= e($location) ?>" placeholder="e.g. Cardio Section, Free Weight Zone">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small">Notes & Maintenance Guidelines</label>
                        <textarea class="form-control form-control-custom" name="notes" rows="3" placeholder="Vendor contact, service schedule notes..."><?= e($notes) ?></textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-4">
                    <a href="<?= BASE_URL ?>/views/equipment/index.php" class="btn btn-outline-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary-custom px-4">
                        <i class="fa-solid fa-check me-1"></i> Save Asset to Inventory
                    </button>
                </div>
            </form>
        </div>
    </main>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>
