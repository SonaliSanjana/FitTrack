<?php
/**
 * FitTrack - Workout Classes & Weekly Timetable
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_CLASSES . '/GymClass.php';
require_once PATH_CLASSES . '/Trainer.php';

requireRole(['Admin', 'Receptionist']);

$pageTitle = 'Workout Classes Timetable';
$activePage = 'classes';

$selectedDay = trim($_GET['day'] ?? '');
$classes = GymClass::getSchedule($selectedDay);
$daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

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
                <h3 class="fw-bold mb-1">Workout Classes & Timetable</h3>
                <p class="text-secondary mb-0">Weekly class timetable, fitness instructors, room allocations, and schedules.</p>
            </div>
            <?php if (hasRole('Admin')): ?>
            <div>
                <a href="<?= BASE_URL ?>/views/classes/create.php" class="btn btn-primary-custom">
                    <i class="fa-solid fa-plus me-1"></i> Schedule New Class
                </a>
            </div>
            <?php endif; ?>
        </div>

        <!-- Flash Message -->
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
                <i class="fa-solid fa-circle-check me-2 fs-5"></i>
                <div><?= e($flash['message']) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Day Filter Tabs -->
        <div class="card card-custom p-2 mb-4">
            <div class="nav nav-pills nav-fill gap-1">
                <a href="<?= BASE_URL ?>/views/classes/index.php" class="nav-link py-2 <?= empty($selectedDay) ? 'active' : '' ?>">
                    All Days
                </a>
                <?php foreach ($daysOfWeek as $d): ?>
                    <a href="<?= BASE_URL ?>/views/classes/index.php?day=<?= $d ?>" class="nav-link py-2 <?= ($selectedDay === $d) ? 'active' : '' ?>">
                        <?= $d ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Classes Cards Grid -->
        <div class="row g-4">
            <?php if (!empty($classes)): ?>
                <?php foreach ($classes as $c): 
                    $capacityPercent = round(($c['enrolled_count'] / max(1, $c['max_capacity'])) * 100);
                ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card card-custom h-100 p-4 border position-relative">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge bg-primary-subtle text-primary fw-medium px-3 py-1">
                                <i class="fa-regular fa-calendar me-1"></i> <?= e($c['day_of_week']) ?>
                            </span>
                            <?php if (hasRole('Admin')): ?>
                            <div class="dropdown">
                                <button class="btn btn-light btn-sm rounded-circle" type="button" data-bs-toggle="dropdown">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                    <li>
                                        <a class="dropdown-item py-2" href="<?= BASE_URL ?>/views/classes/edit.php?id=<?= $c['id'] ?>">
                                            <i class="fa-solid fa-pen-to-square text-primary me-2"></i> Edit Class
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item py-2 text-danger" href="javascript:void(0)" onclick="confirmDeleteClass(<?= $c['id'] ?>, '<?= e($c['class_name']) ?>')">
                                            <i class="fa-solid fa-trash-can me-2"></i> Remove Class
                                        </a>
                                    </li>
                                </ul>
                            </div>
                            <?php endif; ?>
                        </div>

                        <h4 class="fw-bold mb-1 text-dark"><?= e($c['class_name']) ?></h4>
                        <p class="text-secondary small mb-3"><?= e($c['description'] ?: 'High energy group workout session.') ?></p>

                        <div class="p-3 bg-light rounded-3 mb-3">
                            <div class="d-flex align-items-center gap-2 mb-2 small text-dark">
                                <i class="fa-solid fa-clock text-primary"></i>
                                <strong><?= date('g:i A', strtotime($c['start_time'])) ?> &ndash; <?= date('g:i A', strtotime($c['end_time'])) ?></strong>
                            </div>
                            <div class="d-flex align-items-center gap-2 small text-secondary">
                                <i class="fa-solid fa-location-dot text-danger"></i>
                                <span><?= e($c['room_location']) ?></span>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                                <i class="fa-solid fa-user-ninja"></i>
                            </div>
                            <div>
                                <div class="small fw-bold text-dark"><?= e($c['trainer_name'] ?: 'Unassigned Instructor') ?></div>
                                <small class="text-muted"><?= e($c['trainer_specialization'] ?: 'Lead Trainer') ?></small>
                            </div>
                        </div>

                        <!-- Capacity Bar -->
                        <div class="mt-auto pt-3 border-top">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Enrollment</span>
                                <span class="fw-bold text-dark"><?= $c['enrolled_count'] ?> / <?= $c['max_capacity'] ?> Slots</span>
                            </div>
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar <?= ($capacityPercent >= 90) ? 'bg-danger' : 'bg-primary' ?>" role="progressbar" style="width: <?= $capacityPercent ?>%;"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <div class="card card-custom p-5">
                        <i class="fa-solid fa-calendar-xmark fs-1 text-muted mb-3"></i>
                        <h5>No Scheduled Classes for This Day</h5>
                        <p class="text-secondary mb-3">There are no workout classes configured for the selected schedule.</p>
                        <div>
                            <a href="<?= BASE_URL ?>/views/classes/create.php" class="btn btn-primary-custom">
                                <i class="fa-solid fa-plus me-1"></i> Add Workout Class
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
function confirmDeleteClass(id, name) {
    Swal.fire({
        title: 'Delete Class?',
        text: 'Are you sure you want to remove "' + name + '" from the schedule?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, Remove Class'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '<?= BASE_URL ?>/views/classes/delete.php?id=' + id + '&token=<?= generateCsrfToken() ?>';
        }
    });
}
</script>
