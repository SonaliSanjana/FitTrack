<?php
/**
 * FitTrack - Equipment Asset Inventory
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_CLASSES . '/Equipment.php';

requireRole('Admin');

$pageTitle = 'Gym Equipment Inventory';
$activePage = 'equipment';

$categoryFilter = trim($_GET['category'] ?? '');
$conditionFilter = trim($_GET['condition'] ?? '');

$equipment = Equipment::getInventory($categoryFilter, $conditionFilter);
$stats = Equipment::getStatusStats();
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
                <h3 class="fw-bold mb-1">Gym Equipment & Asset Inventory</h3>
                <p class="text-secondary mb-0">Track workout machines, free weights, operational status, warranty, and maintenance logs.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>/views/equipment/maintenance.php" class="btn btn-outline-custom">
                    <i class="fa-solid fa-wrench me-1"></i> Maintenance Records
                </a>
                <a href="<?= BASE_URL ?>/views/equipment/create.php" class="btn btn-primary-custom">
                    <i class="fa-solid fa-plus me-1"></i> Add Equipment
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

        <!-- Inventory Stats -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card card-custom p-3">
                    <span class="text-muted small fw-medium">Total Assets</span>
                    <h3 class="fw-bold text-dark mb-0"><?= $stats['total'] ?></h3>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card card-custom p-3">
                    <span class="text-muted small fw-medium">Operational</span>
                    <h3 class="fw-bold text-success mb-0"><?= $stats['operational'] ?></h3>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card card-custom p-3">
                    <span class="text-muted small fw-medium">Needs Maintenance</span>
                    <h3 class="fw-bold text-warning mb-0"><?= $stats['needs_maintenance'] ?></h3>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card card-custom p-3">
                    <span class="text-muted small fw-medium">Under Repair / Out</span>
                    <h3 class="fw-bold text-danger mb-0"><?= $stats['under_repair'] ?></h3>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="card card-custom p-3 mb-4">
            <form action="<?= BASE_URL ?>/views/equipment/index.php" method="GET" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <select class="form-select form-select-custom" name="category" onchange="this.form.submit()">
                        <option value="">-- All Categories --</option>
                        <option value="Cardio" <?= ($categoryFilter === 'Cardio') ? 'selected' : '' ?>>Cardio</option>
                        <option value="Strength" <?= ($categoryFilter === 'Strength') ? 'selected' : '' ?>>Strength</option>
                        <option value="Free Weights" <?= ($categoryFilter === 'Free Weights') ? 'selected' : '' ?>>Free Weights</option>
                        <option value="Functional" <?= ($categoryFilter === 'Functional') ? 'selected' : '' ?>>Functional</option>
                        <option value="Accessories" <?= ($categoryFilter === 'Accessories') ? 'selected' : '' ?>>Accessories</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <select class="form-select form-select-custom" name="condition" onchange="this.form.submit()">
                        <option value="">-- All Condition Statuses --</option>
                        <option value="Operational" <?= ($conditionFilter === 'Operational') ? 'selected' : '' ?>>Operational</option>
                        <option value="Needs Maintenance" <?= ($conditionFilter === 'Needs Maintenance') ? 'selected' : '' ?>>Needs Maintenance</option>
                        <option value="Under Repair" <?= ($conditionFilter === 'Under Repair') ? 'selected' : '' ?>>Under Repair</option>
                        <option value="Out of Service" <?= ($conditionFilter === 'Out of Service') ? 'selected' : '' ?>>Out of Service</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary-custom flex-grow-1">Filter</button>
                    <?php if (!empty($categoryFilter) || !empty($conditionFilter)): ?>
                        <a href="<?= BASE_URL ?>/views/equipment/index.php" class="btn btn-outline-secondary">Clear</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Equipment Table Card -->
        <div class="card card-custom overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Item Code & Name</th>
                            <th>Category</th>
                            <th>Brand / Serial</th>
                            <th>Condition Status</th>
                            <th>Purchase Price</th>
                            <th>Location</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($equipment)): ?>
                            <?php foreach ($equipment as $eq): 
                                $statusBadge = 'bg-success';
                                if ($eq['condition_status'] === 'Needs Maintenance') $statusBadge = 'bg-warning text-dark';
                                elseif ($eq['condition_status'] === 'Under Repair') $statusBadge = 'bg-info-subtle text-info-emphasis';
                                elseif ($eq['condition_status'] === 'Out of Service') $statusBadge = 'bg-danger';
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <span class="badge bg-light text-primary border font-monospace me-1"><?= e($eq['equipment_code']) ?></span>
                                    <span class="fw-bold text-dark"><?= e($eq['name']) ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-dark"><?= e($eq['category']) ?></span>
                                </td>
                                <td>
                                    <div class="small fw-semibold text-dark"><?= e($eq['brand'] ?: '—') ?></div>
                                    <small class="text-muted font-monospace"><?= e($eq['serial_number'] ?: '—') ?></small>
                                </td>
                                <td>
                                    <span class="badge <?= $statusBadge ?>"><?= e($eq['condition_status']) ?></span>
                                </td>
                                <td>
                                    <span class="fw-semibold">LKR <?= number_format($eq['purchase_price'], 2) ?></span>
                                </td>
                                <td>
                                    <small class="text-muted"><i class="fa-solid fa-location-dot me-1"></i><?= e($eq['location'] ?: 'Gym Floor') ?></small>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= BASE_URL ?>/views/equipment/maintenance.php?equipment_id=<?= $eq['id'] ?>" class="btn btn-outline-secondary" title="Service History & Log">
                                            <i class="fa-solid fa-wrench"></i>
                                        </a>
                                        <a href="<?= BASE_URL ?>/views/equipment/edit.php?id=<?= $eq['id'] ?>" class="btn btn-outline-primary" title="Edit Equipment">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-dumbbell fs-2 mb-2 d-block opacity-50"></i>
                                    No equipment items found matching this filter.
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
