<?php
/**
 * FitTrack - Edit Workout Class
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_CLASSES . '/GymClass.php';
require_once PATH_CLASSES . '/Trainer.php';
require_once PATH_CLASSES . '/ActivityLog.php';

requireRole('Admin');

$id = (int) ($_GET['id'] ?? 0);
$class = GymClass::find($id);

if (!$class) {
    setFlash('danger', 'Workout class not found.');
    redirect('views/classes/index.php');
}

$pageTitle = 'Edit Class: ' . $class['class_name'];
$activePage = 'classes';
$errors = [];

$trainers = Trainer::getActiveTrainers();
$daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

$className = $class['class_name'];
$description = $class['description'];
$trainerId = $class['trainer_id'];
$dayOfWeek = $class['day_of_week'];
$startTime = $class['start_time'];
$endTime = $class['end_time'];
$roomLocation = $class['room_location'];
$maxCapacity = $class['max_capacity'];
$status = $class['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($token)) {
        $errors[] = 'Security token expired. Please reload.';
    } else {
        $className = trim($_POST['class_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $trainerId = (int) ($_POST['trainer_id'] ?? 0);
        $dayOfWeek = $_POST['day_of_week'] ?? 'Monday';
        $startTime = $_POST['start_time'] ?? '';
        $endTime = $_POST['end_time'] ?? '';
        $roomLocation = trim($_POST['room_location'] ?? 'Studio 1');
        $maxCapacity = (int) ($_POST['max_capacity'] ?? 20);
        $status = $_POST['status'] ?? 'Active';

        if (empty($className)) {
            $errors[] = 'Class name is required.';
        }
        if ($trainerId <= 0) {
            $errors[] = 'Please select a fitness instructor.';
        }
        if (empty($startTime) || empty($endTime)) {
            $errors[] = 'Start time and End time are required.';
        } elseif ($startTime >= $endTime) {
            $errors[] = 'Class end time must be later than start time.';
        }

        if (empty($errors)) {
            GymClass::update($id, [
                'class_name' => $className,
                'description' => $description,
                'trainer_id' => $trainerId,
                'day_of_week' => $dayOfWeek,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'room_location' => $roomLocation,
                'max_capacity' => $maxCapacity,
                'status' => $status,
            ]);

            ActivityLog::log("Updated class: {$className} (ID: {$id})", 'Classes');
            setFlash('success', "Class \"{$className}\" updated successfully!");
            redirect("views/classes/index.php?day={$dayOfWeek}");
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
                <h3 class="fw-bold mb-1">Edit Workout Class</h3>
                <p class="text-secondary mb-0">Modify schedule timing, instructor, or room for <?= e($class['class_name']) ?>.</p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/views/classes/index.php" class="btn btn-outline-custom">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Timetable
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
            <form action="<?= BASE_URL ?>/views/classes/edit.php?id=<?= $id ?>" method="POST">
                <?= csrfField() ?>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Class Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-custom" name="class_name" value="<?= e($className) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Assigned Instructor <span class="text-danger">*</span></label>
                        <select class="form-select form-select-custom" name="trainer_id" required>
                            <?php foreach ($trainers as $t): ?>
                                <option value="<?= $t['id'] ?>" <?= ($trainerId == $t['id']) ? 'selected' : '' ?>>
                                    <?= e($t['first_name'] . ' ' . $t['last_name']) ?> (<?= e($t['specialization']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Day of Week <span class="text-danger">*</span></label>
                        <select class="form-select form-select-custom" name="day_of_week" required>
                            <?php foreach ($daysOfWeek as $d): ?>
                                <option value="<?= $d ?>" <?= ($dayOfWeek === $d) ? 'selected' : '' ?>><?= $d ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Start Time <span class="text-danger">*</span></label>
                        <input type="time" class="form-control form-control-custom" name="start_time" value="<?= e($startTime) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">End Time <span class="text-danger">*</span></label>
                        <input type="time" class="form-control form-control-custom" name="end_time" value="<?= e($endTime) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Room / Studio Location</label>
                        <input type="text" class="form-control form-control-custom" name="room_location" value="<?= e($roomLocation) ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Max Member Capacity</label>
                        <input type="number" min="1" max="100" class="form-control form-control-custom" name="max_capacity" value="<?= e($maxCapacity) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Schedule Status</label>
                        <select class="form-select form-select-custom" name="status">
                            <option value="Active" <?= ($status === 'Active') ? 'selected' : '' ?>>Active</option>
                            <option value="Cancelled" <?= ($status === 'Cancelled') ? 'selected' : '' ?>>Cancelled</option>
                            <option value="Completed" <?= ($status === 'Completed') ? 'selected' : '' ?>>Completed</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small">Class Description</label>
                        <textarea class="form-control form-control-custom" name="description" rows="3"><?= e($description) ?></textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-4">
                    <a href="<?= BASE_URL ?>/views/classes/index.php" class="btn btn-outline-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary-custom px-4">
                        <i class="fa-solid fa-save me-1"></i> Update Class
                    </button>
                </div>
            </form>
        </div>
    </main>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>
