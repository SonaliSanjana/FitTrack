<?php
/**
 * FitTrack - Secure Login Portal
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_CLASSES . '/User.php';

// If already logged in, redirect straight to dashboard
if (isLoggedIn()) {
    redirect('views/dashboard/index.php');
}

$error = '';
$username = '';

// Handle POST Login Request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($token)) {
        $error = 'Security session expired. Please refresh and try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = 'Please enter both username/email and password.';
        } else {
            $user = User::authenticate($username, $password);
            if ($user) {
                User::login($user);
                setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');
                redirect('views/dashboard/index.php');
            } else {
                $error = 'Invalid credentials or inactive account. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | <?= APP_NAME ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <!-- Custom Theme CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            padding: 1.5rem;
        }
        .login-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.35);
        }
        .brand-icon-box {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, #ff5722, #ff8a65);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1.75rem;
            margin: 0 auto 1.25rem;
            box-shadow: 0 8px 20px rgba(255, 87, 34, 0.3);
        }
        .demo-badge {
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .demo-badge:hover {
            transform: translateY(-2px);
            opacity: 0.9;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <!-- Logo & Header -->
        <div class="text-center mb-4">
            <div class="brand-icon-box">
                <i class="fa-solid fa-dumbbell"></i>
            </div>
            <h3 class="fw-bold text-dark mb-1" style="font-family: 'Outfit', sans-serif;"><?= APP_NAME ?></h3>
            <p class="text-muted small mb-0">Smart Gym Management & Operations Platform</p>
        </div>

        <!-- Error Notification -->
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger d-flex align-items-center mb-4 py-2 px-3 rounded-3" role="alert">
                <i class="fa-solid fa-circle-exclamation me-2 fs-5"></i>
                <div class="small"><?= e($error) ?></div>
            </div>
        <?php endif; ?>

        <!-- Flash Message (if any) -->
        <?php $flash = getFlash(); if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> d-flex align-items-center mb-4 py-2 px-3 rounded-3" role="alert">
                <i class="fa-solid fa-info-circle me-2"></i>
                <div class="small"><?= e($flash['message']) ?></div>
            </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form action="<?= BASE_URL ?>/views/auth/login.php" method="POST">
            <?= csrfField() ?>

            <div class="mb-3">
                <label for="username" class="form-label fw-semibold small text-secondary">Username or Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-user text-muted"></i></span>
                    <input type="text" class="form-control form-control-custom border-start-0 ps-0" id="username" name="username" value="<?= e($username) ?>" placeholder="e.g. admin or admin@fittrack.lk" required autofocus>
                </div>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label for="password" class="form-label fw-semibold small text-secondary mb-0">Password</label>
                </div>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-lock text-muted"></i></span>
                    <input type="password" class="form-control form-control-custom border-start-0 border-end-0 ps-0" id="password" name="password" placeholder="Enter your password" required>
                    <button class="btn btn-light border border-start-0" type="button" id="togglePassword">
                        <i class="fa-regular fa-eye text-muted" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary-custom w-100 py-2 mt-2">
                <i class="fa-solid fa-arrow-right-to-bracket me-2"></i> Sign In to FitTrack
            </button>
        </form>

        <!-- Quick Demo Credentials for Fast Evaluation -->
        <div class="mt-4 pt-3 border-top text-center">
            <small class="text-muted d-block mb-2 fw-semibold">Quick Demo Login (Click to Fill):</small>
            <div class="d-flex flex-wrap justify-content-center gap-1">
                <span class="badge bg-dark demo-badge px-2 py-1" onclick="fillDemo('admin', 'admin123')">
                    <i class="fa-solid fa-shield-halved me-1"></i>Admin
                </span>
                <span class="badge bg-secondary demo-badge px-2 py-1" onclick="fillDemo('manager', 'manager123')">
                    <i class="fa-solid fa-user-tie me-1"></i>Manager
                </span>
                <span class="badge bg-primary demo-badge px-2 py-1" onclick="fillDemo('receptionist', 'rec123')">
                    <i class="fa-solid fa-headset me-1"></i>Receptionist
                </span>
            </div>
        </div>
    </div>

    <!-- Script for password toggle and demo fill -->
    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');

        if (togglePassword) {
            togglePassword.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                eyeIcon.classList.toggle('fa-eye');
                eyeIcon.classList.toggle('fa-eye-slash');
            });
        }

        function fillDemo(user, pass) {
            document.getElementById('username').value = user;
            document.getElementById('password').value = pass;
        }
    </script>
</body>
</html>
