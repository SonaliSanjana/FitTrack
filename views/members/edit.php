<?php
/**
 * FitTrack - Edit Member Details
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_CLASSES . '/Member.php';
require_once PATH_CLASSES . '/ActivityLog.php';

requireRole(['Admin', 'Receptionist']);

$id = (int) ($_GET['id'] ?? 0);
$member = Member::find($id);

if (!$member) {
    setFlash('danger', 'Member record not found.');
    redirect('views/members/index.php');
}

$pageTitle = 'Edit Member: ' . $member['first_name'] . ' ' . $member['last_name'];
$activePage = 'members';
$errors = [];

$firstName = $member['first_name'];
$lastName = $member['last_name'];
$gender = $member['gender'];
$dob = $member['dob'];
$nic = $member['nic_passport'];
$email = $member['email'];
$phone = $member['phone'];
$address = $member['address'];
$emergencyName = $member['emergency_contact_name'];
$emergencyPhone = $member['emergency_contact_phone'];
$heightCm = $member['height_cm'];
$weightKg = $member['weight_kg'];
$fitnessGoal = $member['fitness_goal'];
$medicalNotes = $member['medical_notes'];
$status = $member['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($token)) {
        $errors[] = 'Security validation token expired. Please refresh the page.';
    } else {
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $gender = $_POST['gender'] ?? 'Male';
        $dob = $_POST['dob'] ?? '';
        $nic = trim($_POST['nic_passport'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $emergencyName = trim($_POST['emergency_contact_name'] ?? '');
        $emergencyPhone = trim($_POST['emergency_contact_phone'] ?? '');
        $heightCm = !empty($_POST['height_cm']) ? (float)$_POST['height_cm'] : null;
        $weightKg = !empty($_POST['weight_kg']) ? (float)$_POST['weight_kg'] : null;
        $fitnessGoal = $_POST['fitness_goal'] ?? 'General Fitness';
        $medicalNotes = trim($_POST['medical_notes'] ?? '');
        $status = $_POST['status'] ?? 'Active';

        if (empty($firstName) || empty($lastName)) {
            $errors[] = 'First name and Last name are required.';
        }
        if (empty($nic)) {
            $errors[] = 'NIC / Passport number is required.';
        } else {
            if ($nic !== $member['nic_passport']) {
                $existingNic = Member::findWhere('nic_passport', $nic);
                if ($existingNic) {
                    $errors[] = 'A member with this NIC / Passport is already registered.';
                }
            }
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid email address is required.';
        } else {
            if ($email !== $member['email']) {
                $existingEmail = Member::findWhere('email', $email);
                if ($existingEmail) {
                    $errors[] = 'This email is already registered to another member.';
                }
            }
        }
        if (empty($phone)) {
            $errors[] = 'Primary contact phone number is required.';
        }
        if ($heightCm !== null && ($heightCm <= 0 || $heightCm > 300)) {
            $errors[] = 'Height must be a positive number between 1 cm and 300 cm.';
        }
        if ($weightKg !== null && ($weightKg <= 0 || $weightKg > 500)) {
            $errors[] = 'Weight must be a positive number between 1 kg and 500 kg.';
        }

        // Photo Upload Handling
        $photoFilename = $member['profile_photo'];
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['profile_photo']['tmp_name'];
            $fileSize = $_FILES['profile_photo']['size'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($fileTmp);

            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'])) {
                $errors[] = 'Only JPG, PNG, and WebP images are allowed.';
            } elseif ($fileSize > 2 * 1024 * 1024) {
                $errors[] = 'Profile photo file size must not exceed 2MB.';
            } else {
                $uploadDir = PATH_UPLOADS . '/members';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $ext = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
                $photoFilename = 'member_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                move_uploaded_file($fileTmp, $uploadDir . '/' . $photoFilename);
            }
        }

        if (empty($errors)) {
            Member::update($id, [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'gender' => $gender,
                'dob' => $dob,
                'nic_passport' => $nic,
                'email' => $email,
                'phone' => $phone,
                'address' => $address,
                'emergency_contact_name' => $emergencyName,
                'emergency_contact_phone' => $emergencyPhone,
                'height_cm' => $heightCm,
                'weight_kg' => $weightKg,
                'fitness_goal' => $fitnessGoal,
                'medical_notes' => $medicalNotes,
                'profile_photo' => $photoFilename,
                'status' => $status,
            ]);

            ActivityLog::log("Updated member profile: {$firstName} {$lastName} ({$member['member_code']})", 'Members');
            setFlash('success', "Member details updated successfully!");
            redirect("views/members/view.php?id={$id}");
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
                <h3 class="fw-bold mb-1">Edit Member Profile</h3>
                <p class="text-secondary mb-0">Update contact info, emergency contacts, status, or health metrics for <?= e($member['first_name'] . ' ' . $member['last_name']) ?>.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>/views/members/view.php?id=<?= $id ?>" class="btn btn-outline-custom">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Profile
                </a>
            </div>
        </div>

        <!-- Error Notifications -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger mb-4 py-3 rounded-3">
                <div class="fw-bold mb-1"><i class="fa-solid fa-circle-exclamation me-2"></i>Please resolve the following issues:</div>
                <ul class="mb-0 ps-3 small">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Edit Form Card -->
        <div class="card card-custom p-4 p-md-5">
            <form action="<?= BASE_URL ?>/views/members/edit.php?id=<?= $id ?>" method="POST" enctype="multipart/form-data">
                <?= csrfField() ?>

                <!-- SECTION 1: Personal & Demographics -->
                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                        <i class="fa-solid fa-user text-primary fs-5"></i>
                        <h5 class="fw-bold mb-0">1. Personal & Contact Information</h5>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">First Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-custom" name="first_name" value="<?= e($firstName) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Last Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-custom" name="last_name" value="<?= e($lastName) ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Gender <span class="text-danger">*</span></label>
                            <select class="form-select form-select-custom" name="gender" required>
                                <option value="Male" <?= ($gender === 'Male') ? 'selected' : '' ?>>Male</option>
                                <option value="Female" <?= ($gender === 'Female') ? 'selected' : '' ?>>Female</option>
                                <option value="Other" <?= ($gender === 'Other') ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Date of Birth <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-custom" name="dob" value="<?= e($dob) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">NIC / Passport Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-custom" name="nic_passport" value="<?= e($nic) ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control form-control-custom" name="email" value="<?= e($email) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Mobile Phone <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control form-control-custom" name="phone" value="<?= e($phone) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Account Status <span class="text-danger">*</span></label>
                            <select class="form-select form-select-custom" name="status" required>
                                <option value="Active" <?= ($status === 'Active') ? 'selected' : '' ?>>Active</option>
                                <option value="Expired" <?= ($status === 'Expired') ? 'selected' : '' ?>>Expired</option>
                                <option value="Inactive" <?= ($status === 'Inactive') ? 'selected' : '' ?>>Inactive</option>
                                <option value="Banned" <?= ($status === 'Banned') ? 'selected' : '' ?>>Banned</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold small">Residential Address</label>
                            <input type="text" class="form-control form-control-custom" name="address" value="<?= e($address) ?>">
                        </div>
                    </div>
                </div>

                <!-- SECTION 2: Emergency Contact -->
                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                        <i class="fa-solid fa-phone-volume text-primary fs-5"></i>
                        <h5 class="fw-bold mb-0">2. Emergency Contact</h5>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Contact Person Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-custom" name="emergency_contact_name" value="<?= e($emergencyName) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Emergency Contact Phone <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control form-control-custom" name="emergency_contact_phone" value="<?= e($emergencyPhone) ?>" required>
                        </div>
                    </div>
                </div>

                <!-- SECTION 3: Health & Fitness -->
                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                        <i class="fa-solid fa-heart-pulse text-primary fs-5"></i>
                        <h5 class="fw-bold mb-0">3. Health Assessment & Photo</h5>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Height (cm)</label>
                            <input type="number" step="0.1" min="1" max="300" class="form-control form-control-custom" id="editHeight" name="height_cm" value="<?= e($heightCm) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Weight (kg)</label>
                            <input type="number" step="0.1" min="1" max="500" class="form-control form-control-custom" id="editWeight" name="weight_kg" value="<?= e($weightKg) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Primary Fitness Goal</label>
                            <select class="form-select form-select-custom" name="fitness_goal">
                                <option value="General Fitness" <?= ($fitnessGoal === 'General Fitness') ? 'selected' : '' ?>>General Fitness & Wellbeing</option>
                                <option value="Weight Loss" <?= ($fitnessGoal === 'Weight Loss') ? 'selected' : '' ?>>Weight Loss & Fat Reduction</option>
                                <option value="Muscle Gain" <?= ($fitnessGoal === 'Muscle Gain') ? 'selected' : '' ?>>Muscle Hypertrophy & Strength</option>
                                <option value="Cardiovascular Health" <?= ($fitnessGoal === 'Cardiovascular Health') ? 'selected' : '' ?>>Cardio Endurance & Stamina</option>
                                <option value="Flexibility & Rehab" <?= ($fitnessGoal === 'Flexibility & Rehab') ? 'selected' : '' ?>>Flexibility & Injury Rehabilitation</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Medical Notes</label>
                            <input type="text" class="form-control form-control-custom" name="medical_notes" value="<?= e($medicalNotes) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Replace Profile Photo (Optional)</label>
                            <input type="file" class="form-control form-control-custom" name="profile_photo" accept="image/jpeg,image/png,image/webp">
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-4">
                    <a href="<?= BASE_URL ?>/views/members/view.php?id=<?= $id ?>" class="btn btn-outline-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary-custom px-4">
                        <i class="fa-solid fa-save me-1"></i> Update Member Record
                    </button>
                </div>
            </form>
        </div>
    </main>

    <script>
    // Prevent negative numbers on height and weight inputs
    [document.getElementById('editHeight'), document.getElementById('editWeight')].forEach(el => {
        el?.addEventListener('keydown', function(e) {
            if (e.key === '-' || e.key === '+' || e.key === 'e' || e.key === 'E') {
                e.preventDefault();
            }
        });
        el?.addEventListener('input', function() {
            if (this.value !== '' && parseFloat(this.value) <= 0) {
                this.value = '';
            }
        });
    });
    </script>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>
