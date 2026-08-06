<?php
/**
 * FitTrack - User Profile & Security Settings
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_CLASSES . '/ActivityLog.php';

$pageTitle = 'My Profile & Settings';
$activePage = 'profile';
$errors = [];
$successMsg = '';

$userId = $_SESSION['user_id'] ?? 0;
$user = Database::fetchOne("SELECT * FROM users WHERE id = :id", [':id' => $userId]);

if (!$user) {
    redirect('views/auth/login.php');
}

// Handle Profile Info Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_info') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($token)) {
        $errors[] = 'Security token expired. Please reload.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (empty($fullName)) {
            $errors[] = 'Full name is required.';
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid email address is required.';
        }

        if (empty($errors)) {
            Database::execute("UPDATE users SET full_name = :fn, email = :em, phone = :ph WHERE id = :id", [
                ':fn' => $fullName,
                ':em' => $email,
                ':ph' => $phone,
                ':id' => $userId,
            ]);

            $_SESSION['full_name'] = $fullName;
            ActivityLog::log("Updated profile information", 'Security');
            setFlash('success', 'Profile information updated successfully!');
            redirect('views/profile.php');
        }
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($token)) {
        $errors[] = 'Security token expired. Please reload.';
    } else {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (empty($currentPass) || empty($newPass)) {
            $errors[] = 'All password fields are required.';
        } elseif (!password_verify($currentPass, $user['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($newPass) < 6) {
            $errors[] = 'New password must be at least 6 characters long.';
        } elseif ($newPass !== $confirmPass) {
            $errors[] = 'New password and confirmation do not match.';
        }

        if (empty($errors)) {
            $newHash = password_hash($newPass, PASSWORD_BCRYPT);
            Database::execute("UPDATE users SET password_hash = :p WHERE id = :id", [
                ':p' => $newHash,
                ':id' => $userId,
            ]);

            ActivityLog::log("Changed account password", 'Security');
            setFlash('success', 'Password changed successfully!');
            redirect('views/profile.php');
        }
    }
}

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
                <h3 class="fw-bold mb-1">Account & Profile Settings</h3>
                <p class="text-secondary mb-0">Manage your system credentials, personal information, and password.</p>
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

        <div class="row g-4">
            <!-- LEFT: User Card Summary -->
            <div class="col-12 col-lg-4">
                <div class="card card-custom p-4 text-center mb-4">
                    <img src="<?= BASE_URL ?>/assets/img/avatar.svg" alt="Avatar" class="rounded-circle border border-3 mx-auto mb-3 shadow-sm" style="width: 100px; height: 100px;">
                    <h4 class="fw-bold mb-1"><?= e($user['full_name']) ?></h4>
                    <p class="text-muted font-monospace small mb-2">@<?= e($user['username']) ?></p>
                    <span class="badge bg-primary px-3 py-1 mb-4"><?= e($user['role']) ?></span>

                    <ul class="list-group list-group-flush text-start small border-top pt-2">
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between">
                            <span class="text-muted">Email:</span>
                            <span class="fw-semibold"><?= e($user['email']) ?></span>
                        </li>
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between">
                            <span class="text-muted">Phone:</span>
                            <span class="fw-semibold"><?= e($user['phone'] ?: '—') ?></span>
                        </li>
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between">
                            <span class="text-muted">Account Created:</span>
                            <span class="fw-semibold"><?= date('M d, Y', strtotime($user['created_at'])) ?></span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- RIGHT: Edit Profile & Change Password -->
            <div class="col-12 col-lg-8">
                <!-- Profile Info Form -->
                <div class="card card-custom p-4 p-md-5 mb-4">
                    <h5 class="fw-bold mb-3 d-flex align-items-center gap-2">
                        <i class="fa-solid fa-user-pen text-primary"></i> Personal Details
                    </h5>
                    <form action="<?= BASE_URL ?>/views/profile.php" method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="update_info">

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-custom" name="full_name" value="<?= e($user['full_name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Username (Immutable)</label>
                                <input type="text" class="form-control form-control-custom bg-light" value="<?= e($user['username']) ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Email Address <span class="text-danger">*</span></label>
                                <input type="email" class="form-control form-control-custom" name="email" value="<?= e($user['email']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Phone Number</label>
                                <input type="tel" class="form-control form-control-custom" name="phone" value="<?= e($user['phone']) ?>">
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary-custom px-4">
                                <i class="fa-solid fa-save me-1"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Change Password Form -->
                <div class="card card-custom p-4 p-md-5">
                    <h5 class="fw-bold mb-3 d-flex align-items-center gap-2 text-danger">
                        <i class="fa-solid fa-key"></i> Change Account Password
                    </h5>
                    <form action="<?= BASE_URL ?>/views/profile.php" method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="change_password">

                        <div class="row g-3 mb-3">
                            <div class="col-12">
                                <label class="form-label fw-semibold small">Current Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control form-control-custom" name="current_password" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">New Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control form-control-custom" name="new_password" minlength="6" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Confirm New Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control form-control-custom" name="confirm_password" minlength="6" required>
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-danger px-4">
                                <i class="fa-solid fa-lock me-1"></i> Update Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>
