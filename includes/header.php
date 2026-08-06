<?php
/**
 * FitTrack - Header Partial
 */
if (!defined('APP_ROOT')) {
    require_once dirname(__DIR__) . '/config/config.php';
}
require_once PATH_INCLUDES . '/functions.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_INCLUDES . '/auth_guard.php';

$pageTitle = $pageTitle ?? 'Dashboard';
$currentUser = currentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= APP_NAME ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <!-- Custom FitTrack CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= file_exists(PATH_ASSETS . '/css/style.css') ? filemtime(PATH_ASSETS . '/css/style.css') : time() ?>">
</head>
<body>
