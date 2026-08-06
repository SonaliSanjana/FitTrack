<?php
/**
 * FitTrack - Equipment Maintenance Logs & Repair History
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_CLASSES . '/Equipment.php';
require_once PATH_CLASSES . '/ActivityLog.php';

requireRole('Admin');

$pageTitle = 'Equipment Maintenance Logs';
$activePage = 'equipment';
$errors = [];

$preSelectedId = (int) ($_GET['equipment_id'] ?? 0);
$equipmentList = Equipment::all('name ASC');

// Handle New Maintenance Log Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($token)) {
        $errors[] = 'Security validation token expired. Please reload.';
    } else {
        $equipmentId = (int) ($_POST['equipment_id'] ?? 0);
        $maintenanceType = $_POST['maintenance_type'] ?? 'Routine Inspection';
        $scheduledDate = $_POST['scheduled_date'] ?? date('Y-m-d');
        $completionDate = !empty($_POST['completion_date']) ? $_POST['completion_date'] : null;
        $technicianName = trim($_POST['technician_name'] ?? '');
        $technicianPhone = trim($_POST['technician_phone'] ?? '');
        $cost = (float) ($_POST['cost'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'Completed';
        $updateCondition = $_POST['update_condition'] ?? 'Operational';

        if ($equipmentId <= 0) {
            $errors[] = 'Please select an equipment asset.';
        }
        if (empty($scheduledDate)) {
            $errors[] = 'Scheduled service date is required.';
        }
        if (empty($technicianName)) {
            $errors[] = 'Technician / Vendor name is required.';
        }
        if (empty($description)) {
            $errors[] = 'Description of service / repair work is required.';
        }

        if (empty($errors)) {
            $mId = Equipment::logMaintenance([
                'equipment_id' => $equipmentId,
                'maintenance_type' => $maintenanceType,
                'scheduled_date' => $scheduledDate,
                'completion_date' => $completionDate ?: ($status === 'Completed' ? date('Y-m-d') : null),
                'technician_name' => $technicianName,
                'technician_phone' => $technicianPhone,
                'cost' => $cost,
                'description' => $description,
                'status' => $status,
                'performed_by_user_id' => $_SESSION['user_id'] ?? null,
                'update_condition' => $updateCondition,
            ]);

            $eqObj = Equipment::find($equipmentId);
            ActivityLog::log("Logged maintenance for {$eqObj['name']} (Cost: LKR {$cost})", 'Equipment');
            setFlash('success', "Maintenance record saved successfully for {$eqObj['name']}!");
            redirect('views/equipment/maintenance.php');
        }
    }
}

$history = Equipment::getMaintenanceLogs($preSelectedId > 0 ? $preSelectedId : 0);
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
                <h3 class="fw-bold mb-1">Equipment Maintenance & Service Logs</h3>
                <p class="text-secondary mb-0">Record preventative maintenance, technical inspections, and equipment repair expenditures.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>/views/equipment/index.php" class="btn btn-outline-custom">
                    <i class="fa-solid fa-arrow-left me-1"></i> Inventory Directory
                </a>
                <button type="button" class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#maintenanceModal">
                    <i class="fa-solid fa-plus me-1"></i> Log Service Record
                </button>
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

        <!-- Maintenance History Table Card -->
        <div class="card card-custom overflow-hidden">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0">Service History Records</h5>
                <span class="badge bg-secondary-subtle text-dark"><?= count($history) ?> Total Records</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Date</th>
                            <th>Equipment</th>
                            <th>Service Type</th>
                            <th>Technician</th>
                            <th>Status</th>
                            <th>Description</th>
                            <th class="text-end pe-4">Cost (LKR)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($history)): ?>
                            <?php foreach ($history as $h): ?>
                            <tr>
                                <td class="ps-4 fw-semibold text-dark">
                                    <?= date('M d, Y', strtotime($h['scheduled_date'])) ?>
                                </td>
                                <td>
                                    <span class="badge bg-light text-primary border font-monospace me-1"><?= e($h['equipment_code']) ?></span>
                                    <div class="fw-bold text-dark d-inline"><?= e($h['equipment_name']) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-info-subtle text-info-emphasis"><?= e($h['maintenance_type']) ?></span>
                                </td>
                                <td>
                                    <small class="text-dark fw-medium"><?= e($h['technician_name']) ?></small>
                                </td>
                                <td>
                                    <span class="badge <?= ($h['status'] === 'Completed') ? 'bg-success' : 'bg-warning text-dark' ?>">
                                        <?= e($h['status']) ?>
                                    </span>
                                </td>
                                <td class="small text-muted" style="max-width: 300px;">
                                    <?= e($h['description']) ?>
                                </td>
                                <td class="text-end pe-4">
                                    <span class="fw-bold text-dark">LKR <?= number_format($h['cost'], 2) ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-screwdriver-wrench fs-2 mb-2 d-block opacity-50"></i>
                                    No maintenance logs recorded yet.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal for Logging Maintenance -->
    <div class="modal fade" id="maintenanceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-wrench text-primary me-2"></i>Log Equipment Maintenance</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="<?= BASE_URL ?>/views/equipment/maintenance.php" method="POST">
                    <div class="modal-body p-4">
                        <?= csrfField() ?>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Equipment Asset <span class="text-danger">*</span></label>
                                <select class="form-select form-select-custom" name="equipment_id" required>
                                    <option value="">-- Select Machine / Asset --</option>
                                    <?php foreach ($equipmentList as $eq): ?>
                                        <option value="<?= $eq['id'] ?>" <?= ($preSelectedId == $eq['id']) ? 'selected' : '' ?>>
                                            [<?= e($eq['equipment_code']) ?>] <?= e($eq['name']) ?> (<?= e($eq['category']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Maintenance Type <span class="text-danger">*</span></label>
                                <select class="form-select form-select-custom" name="maintenance_type" required>
                                    <option value="Routine Inspection">Routine Inspection & Lubrication</option>
                                    <option value="Repair">General Repair</option>
                                    <option value="Part Replacement">Part Replacement</option>
                                    <option value="Emergency Service">Emergency Service</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Scheduled / Service Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control form-control-custom" name="scheduled_date" value="<?= date('Y-m-d') ?>" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Technician / Vendor Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-custom" name="technician_name" placeholder="e.g. FitTech Solutions" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Technician Phone</label>
                                <input type="tel" class="form-control form-control-custom" name="technician_phone" placeholder="077-xxxxxxx">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Service Cost (LKR)</label>
                                <input type="number" step="100" min="0" class="form-control form-control-custom" name="cost" value="0.00" placeholder="0.00">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Maintenance Status</label>
                                <select class="form-select form-select-custom" name="status">
                                    <option value="Completed">Completed</option>
                                    <option value="Scheduled">Scheduled</option>
                                    <option value="In Progress">In Progress</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Update Equipment Condition</label>
                                <select class="form-select form-select-custom" name="update_condition">
                                    <option value="Operational">Operational</option>
                                    <option value="Needs Maintenance">Needs Maintenance</option>
                                    <option value="Under Repair">Under Repair</option>
                                    <option value="Out of Service">Out of Service</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold small">Service Details & Notes <span class="text-danger">*</span></label>
                                <textarea class="form-control form-control-custom" name="description" rows="3" placeholder="Describe the problem, work performed, and parts replaced..." required></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top px-4 py-3">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary-custom">
                            <i class="fa-solid fa-save me-1"></i> Save Service Log
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>

<?php if ($preSelectedId > 0): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var myModal = new bootstrap.Modal(document.getElementById('maintenanceModal'));
    myModal.show();
});
</script>
<?php endif; ?>
