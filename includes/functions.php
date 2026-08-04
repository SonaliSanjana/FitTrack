<?php
/**
 * FitTrack - Common Utility & Helper Functions
 */

/**
 * Escape string for safe HTML output (XSS Protection)
 */
function e(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to a given internal URL
 */
function redirect(string $path): void {
    $url = (strpos($path, 'http') === 0) ? $path : BASE_URL . '/' . ltrim($path, '/');
    header("Location: " . $url);
    exit();
}

/**
 * Set a flash message for display on the next request
 */
function setFlash(string $type, string $message): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

/**
 * Get and clear flash message
 */
function getFlash(): ?array {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Format currency amount (LKR / USD)
 */
function formatCurrency(float $amount): string {
    return 'LKR ' . number_format($amount, 2);
}

/**
 * Format date for display
 */
function formatDate(?string $dateStr, string $format = 'd M Y'): string {
    if (!$dateStr) return 'N/A';
    return date($format, strtotime($dateStr));
}

/**
 * Calculate BMI value
 */
function calculateBMI(float $weightKg, float $heightCm): array {
    if ($heightCm <= 0 || $weightKg <= 0) {
        return ['bmi' => 0, 'category' => 'Invalid data', 'class' => 'secondary'];
    }
    
    $heightM = $heightCm / 100;
    $bmi = round($weightKg / ($heightM * $heightM), 1);

    if ($bmi < 18.5) {
        $category = 'Underweight';
        $class = 'warning';
    } elseif ($bmi < 24.9) {
        $category = 'Normal weight';
        $class = 'success';
    } elseif ($bmi < 29.9) {
        $category = 'Overweight';
        $class = 'info';
    } else {
        $category = 'Obese';
        $class = 'danger';
    }

    return ['bmi' => $bmi, 'category' => $category, 'class' => $class];
}
