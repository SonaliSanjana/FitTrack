<?php
/**
 * FitTrack - Membership Plans Management
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_CLASSES . '/MembershipPlan.php';

requireRole('Admin');

$pageTitle = 'Membership Plans';
$activePage = 'plans';

$plans = MembershipPlan::getPlansWithSubscriberCount();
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
                <h3 class="fw-bold mb-1">Membership Plans & Packages</h3>
                <p class="text-secondary mb-0">Configure pricing, durations, and included gym features for all member tiers.</p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/views/plans/create.php" class="btn btn-primary-custom">
                    <i class="fa-solid fa-plus me-1"></i> Add New Plan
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

        <!-- Plans Cards Grid -->
        <div class="row g-4 mb-4">
            <?php if (!empty($plans)): ?>
                <?php foreach ($plans as $plan): 
                    $features = !empty($plan['features']) ? explode(',', $plan['features']) : [];
                ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card card-custom h-100 p-4 position-relative border <?= $plan['is_active'] ? '' : 'border-danger-subtle bg-light text-muted' ?>">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <span class="badge <?= $plan['is_active'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> mb-2">
                                    <i class="fa-solid fa-circle-dot me-1"></i> <?= $plan['is_active'] ? 'Active Plan' : 'Inactive / Disabled' ?>
                                </span>
                                <h4 class="fw-bold mb-0 text-dark"><?= e($plan['plan_name']) ?></h4>
                            </div>
                            <div class="dropdown">
                                <button class="btn btn-light btn-sm rounded-circle" type="button" data-bs-toggle="dropdown">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                    <li>
                                        <a class="dropdown-item py-2" href="<?= BASE_URL ?>/views/plans/edit.php?id=<?= $plan['id'] ?>">
                                            <i class="fa-solid fa-pen-to-square text-primary me-2"></i> Edit Plan
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item py-2" href="<?= BASE_URL ?>/views/plans/delete.php?action=toggle&id=<?= $plan['id'] ?>&token=<?= generateCsrfToken() ?>">
                                            <i class="fa-solid fa-power-off text-warning me-2"></i> <?= $plan['is_active'] ? 'Deactivate' : 'Activate' ?>
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item py-2 text-danger" href="javascript:void(0)" onclick="confirmDelete(<?= $plan['id'] ?>, '<?= e($plan['plan_name']) ?>')">
                                            <i class="fa-solid fa-trash-can me-2"></i> Delete Plan
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <p class="text-secondary small mb-3"><?= e($plan['description'] ?: 'Standard gym membership package.') ?></p>

                        <div class="d-flex align-items-baseline gap-2 mb-3 pb-3 border-bottom">
                            <h2 class="fw-bold text-primary mb-0">LKR <?= number_format($plan['price'], 0) ?></h2>
                            <span class="text-muted small">/ <?= $plan['duration_months'] ?> <?= ($plan['duration_months'] == 1) ? 'Month' : 'Months' ?></span>
                        </div>

                        <div class="row g-2 mb-3 small">
                            <div class="col-6">
                                <span class="text-muted d-block">Reg. Fee:</span>
                                <strong>LKR <?= number_format($plan['registration_fee'], 0) ?></strong>
                            </div>
                            <div class="col-6">
                                <span class="text-muted d-block">Active Members:</span>
                                <span class="badge bg-primary-subtle text-primary"><?= (int)$plan['active_subscribers'] ?> Enrolled</span>
                            </div>
                        </div>

                        <h6 class="fw-bold small text-uppercase text-secondary mb-2" style="letter-spacing: 0.5px;">Included Benefits:</h6>
                        <ul class="list-unstyled mb-4 small flex-grow-1">
                            <?php if (!empty($features)): ?>
                                <?php foreach ($features as $feat): ?>
                                    <li class="mb-1 text-dark d-flex align-items-center gap-2">
                                        <i class="fa-solid fa-check text-success"></i> <?= e(trim($feat)) ?>
                                    </li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li class="text-muted">General Gym Floor Access</li>
                            <?php endif; ?>
                        </ul>

                        <div class="d-flex gap-2 pt-2 border-top">
                            <a href="<?= BASE_URL ?>/views/plans/edit.php?id=<?= $plan['id'] ?>" class="btn btn-outline-custom btn-sm flex-fill">
                                <i class="fa-solid fa-pen-to-square me-1"></i> Edit
                            </a>
                            <a href="<?= BASE_URL ?>/views/members/create.php?plan_id=<?= $plan['id'] ?>" class="btn btn-primary-custom btn-sm flex-fill">
                                <i class="fa-solid fa-user-plus me-1"></i> Assign
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <div class="card card-custom p-5">
                        <i class="fa-solid fa-id-card-clip fs-1 text-muted mb-3"></i>
                        <h5>No Membership Plans Created Yet</h5>
                        <p class="text-secondary mb-3">Get started by creating your gym's first membership package.</p>
                        <div>
                            <a href="<?= BASE_URL ?>/views/plans/create.php" class="btn btn-primary-custom">
                                <i class="fa-solid fa-plus me-1"></i> Create First Plan
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>

<script>
function confirmDelete(id, name) {
    Swal.fire({
        title: 'Delete Membership Plan?',
        text: 'Are you sure you want to delete "' + name + '"? Note: Plans with existing member history cannot be permanently deleted.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, Delete Plan'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '<?= BASE_URL ?>/views/plans/delete.php?action=delete&id=' + id + '&token=<?= generateCsrfToken() ?>';
        }
    });
}
</script>
