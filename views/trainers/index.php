<?php
/**
 * FitTrack - Trainer Roster & Instructor Directory
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_CLASSES . '/Trainer.php';

requireRole('Admin');

$pageTitle = 'Trainers & Instructors';
$activePage = 'trainers';

$trainers = Trainer::getTrainersWithClassCount();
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
                <h3 class="fw-bold mb-1">Fitness Instructors & Trainers</h3>
                <p class="text-secondary mb-0">Manage certified gym trainers, specializations, hourly rates, and class schedules.</p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/views/trainers/create.php" class="btn btn-primary-custom">
                    <i class="fa-solid fa-user-plus me-1"></i> Add New Trainer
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

        <!-- Trainers Grid -->
        <div class="row g-4 mb-4">
            <?php if (!empty($trainers)): ?>
                <?php foreach ($trainers as $t): 
                    $photoUrl = BASE_URL . '/assets/img/avatar.svg';
                    if (!empty($t['profile_photo']) && $t['profile_photo'] !== 'default_trainer.png' && file_exists(PATH_UPLOADS . '/trainers/' . $t['profile_photo'])) {
                        $photoUrl = BASE_URL . '/uploads/trainers/' . $t['profile_photo'];
                    }
                ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card card-custom h-100 p-4 border text-center position-relative">
                        <div class="position-absolute top-0 end-0 p-3">
                            <span class="badge <?= ($t['status'] === 'Active') ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?>">
                                <?= e($t['status']) ?>
                            </span>
                        </div>

                        <img src="<?= $photoUrl ?>" alt="Trainer Avatar" class="rounded-circle border border-3 mx-auto mb-3 shadow-sm" style="width: 85px; height: 85px; object-fit: cover;">

                        <h5 class="fw-bold mb-1 text-dark"><?= e($t['first_name'] . ' ' . $t['last_name']) ?></h5>
                        <div class="font-monospace text-primary small fw-semibold mb-2"><?= e($t['trainer_code']) ?></div>
                        <span class="badge bg-primary-subtle text-primary px-3 py-1 mb-3"><?= e($t['specialization']) ?></span>

                        <p class="text-secondary small mb-3 flex-grow-1 text-start">
                            <?= e($t['bio'] ?: 'Certified professional fitness instructor.') ?>
                        </p>

                        <div class="row g-2 text-start small bg-light p-3 rounded-3 mb-3">
                            <div class="col-6">
                                <span class="text-muted d-block">Experience:</span>
                                <strong><?= $t['experience_years'] ?> Years</strong>
                            </div>
                            <div class="col-6">
                                <span class="text-muted d-block">PT Rate:</span>
                                <strong>LKR <?= number_format($t['hourly_rate'], 0) ?> / hr</strong>
                            </div>
                            <div class="col-12 mt-2 pt-2 border-top">
                                <div><i class="fa-solid fa-phone text-muted me-1"></i> <?= e($t['phone']) ?></div>
                                <div><i class="fa-solid fa-envelope text-muted me-1"></i> <?= e($t['email']) ?></div>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <a href="<?= BASE_URL ?>/views/classes/index.php" class="btn btn-outline-secondary btn-sm flex-fill">
                                <i class="fa-solid fa-calendar-days me-1"></i> <?= $t['active_classes'] ?> Classes
                            </a>
                            <a href="<?= BASE_URL ?>/views/trainers/edit.php?id=<?= $t['id'] ?>" class="btn btn-primary-custom btn-sm flex-fill">
                                <i class="fa-solid fa-pen-to-square me-1"></i> Edit Profile
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <div class="card card-custom p-5">
                        <i class="fa-solid fa-user-ninja fs-1 text-muted mb-3"></i>
                        <h5>No Trainers Registered</h5>
                        <p class="text-secondary mb-3">Add certified trainers to lead workout classes and provide personal training.</p>
                        <div>
                            <a href="<?= BASE_URL ?>/views/trainers/create.php" class="btn btn-primary-custom">
                                <i class="fa-solid fa-plus me-1"></i> Add First Trainer
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>
