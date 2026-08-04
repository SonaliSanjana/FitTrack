<?php
/**
 * FitTrack - 403 Forbidden / Access Denied
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
$pageTitle = 'Access Denied';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Access Denied | <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 bg-light">
    <div class="container text-center py-5">
        <div class="card card-custom mx-auto p-5 shadow-sm" style="max-width: 550px;">
            <div class="mb-4">
                <i class="fa-solid fa-shield-halved text-danger" style="font-size: 5rem;"></i>
            </div>
            <h1 class="display-4 fw-bold text-dark mb-2">403</h1>
            <h4 class="fw-semibold text-secondary mb-3">Access Restricted</h4>
            <p class="text-muted mb-4">
                You do not have the required administrative permissions to access this feature. Please contact your system administrator.
            </p>
            <div class="d-flex justify-content-center gap-2">
                <a href="<?= BASE_URL ?>/views/dashboard/index.php" class="btn btn-primary-custom">
                    <i class="fa-solid fa-house me-2"></i>Return to Dashboard
                </a>
                <button onclick="history.back()" class="btn btn-outline-custom">
                    <i class="fa-solid fa-arrow-left me-2"></i>Go Back
                </button>
            </div>
        </div>
    </div>
</body>
</html>
