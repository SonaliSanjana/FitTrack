<?php
/**
 * FitTrack - Edit Trainer Profile
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_CLASSES . '/Trainer.php';
require_once PATH_CLASSES . '/ActivityLog.php';

requireRole('Admin');

$id = (int) ($_GET['id'] ?? 0);
$trainer = Trainer::find($id);

if (!$trainer) {
    setFlash('danger', 'Trainer not found.');
    redirect('views/trainers/index.php');
}

$pageTitle = 'Edit Trainer: ' . $trainer['first_name'] . ' ' . $trainer['last_name'];
$activePage = 'trainers';
$errors = [];

$firstName = $trainer['first_name'];
$lastName = $trainer['last_name'];
$specialization = $trainer['specialization'];
$experienceYears = $trainer['experience_years'];
$hourlyRate = $trainer['hourly_rate'];
$phone = $trainer['phone'];
$email = $trainer['email'];
$bio = $trainer['bio'];
$status = $trainer['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($token)) {
        $errors[] = 'Security validation token expired. Please reload.';
    } else {
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $specialization = trim($_POST['specialization'] ?? '');
        $experienceYears = (int) ($_POST['experience_years'] ?? 1);
        $hourlyRate = (float) ($_POST['hourly_rate'] ?? 0);
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $status = $_POST['status'] ?? 'Active';

        if (empty($firstName) || empty($lastName)) {
            $errors[] = 'First name and Last name are required.';
        }
        if (empty($specialization)) {
            $errors[] = 'Specialization area is required.';
        }
        if (empty($phone)) {
            $errors[] = 'Phone number is required.';
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email address is required.';
        } else {
            if ($email !== $trainer['email']) {
                $existing = Trainer::findWhere('email', $email);
                if ($existing) {
                    $errors[] = 'A trainer with this email already exists.';
                }
            }
        }

        // Photo Upload Handling
        $photoFilename = $trainer['profile_photo'];
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['profile_photo']['tmp_name'];
            $fileSize = $_FILES['profile_photo']['size'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($fileTmp);

            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'])) {
                $errors[] = 'Only JPG, PNG, and WebP images are allowed.';
            } elseif ($fileSize > 2 * 1024 * 1024) {
                $errors[] = 'Photo size must not exceed 2MB.';
            } else {
                $uploadDir = PATH_UPLOADS . '/trainers';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $ext = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
                $photoFilename = 'trainer_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                move_uploaded_file($fileTmp, $uploadDir . '/' . $photoFilename);
            }
        }

        if (empty($errors)) {
            Trainer::update($id, [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'specialization' => $specialization,
                'experience_years' => $experienceYears,
                'hourly_rate' => $hourlyRate,
                'phone' => $phone,
                'email' => $email,
                'bio' => $bio,
                'profile_photo' => $photoFilename,
                'status' => $status,
            ]);

            ActivityLog::log("Updated trainer profile: {$firstName} {$lastName} ({$trainer['trainer_code']})", 'Trainers');
            setFlash('success', "Trainer details updated successfully!");
            redirect('views/trainers/index.php');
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
                <h3 class="fw-bold mb-1">Edit Trainer Profile</h3>
                <p class="text-secondary mb-0">Modify information and rates for <?= e($trainer['first_name'] . ' ' . $trainer['last_name']) ?>.</p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/views/trainers/index.php" class="btn btn-outline-custom">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Roster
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
            <form action="<?= BASE_URL ?>/views/trainers/edit.php?id=<?= $id ?>" method="POST" enctype="multipart/form-data">
                <?= csrfField() ?>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">First Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-custom" name="first_name" value="<?= e($firstName) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Last Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-custom" name="last_name" value="<?= e($lastName) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Specialization <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-custom" name="specialization" value="<?= e($specialization) ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Experience (Years)</label>
                        <input type="number" min="0" max="50" class="form-control form-control-custom" name="experience_years" value="<?= e($experienceYears) ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">PT Hourly Rate (LKR)</label>
                        <input type="number" step="100" min="0" class="form-control form-control-custom" name="hourly_rate" value="<?= e($hourlyRate) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control form-control-custom" name="email" value="<?= e($email) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Phone Number <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control form-control-custom" name="phone" value="<?= e($phone) ?>" required>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label fw-semibold small">Trainer Biography</label>
                        <textarea class="form-control form-control-custom" name="bio" rows="3"><?= e($bio) ?></textarea>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Replace Photo</label>
                        <input type="file" class="form-control form-control-custom mb-3" name="profile_photo" accept="image/jpeg,image/png,image/webp">
                        
                        <label class="form-label fw-semibold small">Trainer Status</label>
                        <select class="form-select form-select-custom" name="status">
                            <option value="Active" <?= ($status === 'Active') ? 'selected' : '' ?>>Active</option>
                            <option value="On Leave" <?= ($status === 'On Leave') ? 'selected' : '' ?>>On Leave</option>
                            <option value="Inactive" <?= ($status === 'Inactive') ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-4">
                    <a href="<?= BASE_URL ?>/views/trainers/index.php" class="btn btn-outline-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary-custom px-4">
                        <i class="fa-solid fa-save me-1"></i> Update Trainer
                    </button>
                </div>
            </form>
        </div>
    </main>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>
