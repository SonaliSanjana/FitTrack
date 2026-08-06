<?php
/**
 * FitTrack - Edit Equipment Asset
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_CLASSES . '/Equipment.php';
require_once PATH_CLASSES . '/ActivityLog.php';

requireRole('Admin');

$id = (int) ($_GET['id'] ?? 0);
$item = Equipment::find($id);

if (!$item) {
    setFlash('danger', 'Equipment record not found.');
    redirect('views/equipment/index.php');
}

$pageTitle = 'Edit Equipment: ' . $item['name'];
$activePage = 'equipment';
$errors = [];

$name = $item['name'];
$category = $item['category'];
$brand = $item['brand'];
$serialNumber = $item['serial_number'];
$purchaseDate = $item['purchase_date'];
$purchasePrice = $item['purchase_price'];
$warrantyExpiry = $item['warranty_expiry'];
$conditionStatus = $item['condition_status'];
$location = $item['location'];
$notes = $item['notes'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($token)) {
        $errors[] = 'Security token expired. Please reload.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $category = $_POST['category'] ?? 'Cardio';
        $brand = trim($_POST['brand'] ?? '');
        $serialNumber = trim($_POST['serial_number'] ?? '');
        $purchaseDate = $_POST['purchase_date'] ?? $item['purchase_date'];
        $purchasePrice = (float) ($_POST['purchase_price'] ?? 0);
        $warrantyExpiry = !empty($_POST['warranty_expiry']) ? $_POST['warranty_expiry'] : null;
        $conditionStatus = $_POST['condition_status'] ?? 'Operational';
        $location = trim($_POST['location'] ?? 'Main Gym Floor');
        $notes = trim($_POST['notes'] ?? '');

        if (empty($name)) {
            $errors[] = 'Equipment item name is required.';
        }

        if (empty($errors)) {
            Equipment::update($id, [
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

            ActivityLog::log("Updated equipment asset: {$name} (Code: {$item['equipment_code']})", 'Equipment');
            setFlash('success', "Equipment asset updated successfully!");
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
                <h3 class="fw-bold mb-1">Edit Equipment Asset</h3>
                <p class="text-secondary mb-0">Modify specifications and condition status for <?= e($item['name']) ?> (<?= e($item['equipment_code']) ?>).</p>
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
            <form action="<?= BASE_URL ?>/views/equipment/edit.php?id=<?= $id ?>" method="POST">
                <?= csrfField() ?>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Equipment Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-custom" name="name" value="<?= e($name) ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Category <span class="text-danger">*</span></label>
                        <select class="form-select form-select-custom" name="category" required>
                            <option value="Cardio" <?= ($category === 'Cardio') ? 'selected' : '' ?>>Cardio</option>
                            <option value="Strength" <?= ($category === 'Strength') ? 'selected' : '' ?>>Strength</option>
                            <option value="Free Weights" <?= ($category === 'Free Weights') ? 'selected' : '' ?>>Free Weights</option>
                            <option value="Functional" <?= ($category === 'Functional') ? 'selected' : '' ?>>Functional</option>
                            <option value="Accessories" <?= ($category === 'Accessories') ? 'selected' : '' ?>>Accessories</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Brand / Manufacturer</label>
                        <input type="text" class="form-control form-control-custom" name="brand" value="<?= e($brand) ?>">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Serial Number / Model ID</label>
                        <input type="text" class="form-control form-control-custom" name="serial_number" value="<?= e($serialNumber) ?>">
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
                            <option value="Operational" <?= ($conditionStatus === 'Operational') ? 'selected' : '' ?>>Operational</option>
                            <option value="Needs Maintenance" <?= ($conditionStatus === 'Needs Maintenance') ? 'selected' : '' ?>>Needs Maintenance</option>
                            <option value="Under Repair" <?= ($conditionStatus === 'Under Repair') ? 'selected' : '' ?>>Under Repair</option>
                            <option value="Out of Service" <?= ($conditionStatus === 'Out of Service') ? 'selected' : '' ?>>Out of Service</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Gym Floor Location</label>
                        <input type="text" class="form-control form-control-custom" name="location" value="<?= e($location) ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small">Notes</label>
                        <textarea class="form-control form-control-custom" name="notes" rows="3"><?= e($notes) ?></textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-4">
                    <a href="<?= BASE_URL ?>/views/equipment/index.php" class="btn btn-outline-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary-custom px-4">
                        <i class="fa-solid fa-save me-1"></i> Update Asset
                    </button>
                </div>
            </form>
        </div>
    </main>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>
