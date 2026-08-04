<?php
/**
 * FitTrack - Day 02 Verification & Diagnostic Test Script
 * Run in browser via: http://localhost/WAD%20Project/FitTrack%20–%20Smart%20Gym%20Management%20&%20Operations%20Platform/tests/test_day2.php
 * Or via CLI: php tests/test_day2.php
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once PATH_INCLUDES . '/functions.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_CLASSES . '/Database.php';
require_once PATH_CLASSES . '/Model.php';

$isCli = (php_sapi_name() === 'cli');

function printResult(string $testName, bool $passed, string $details = '') {
    global $isCli;
    $statusText = $passed ? '[PASSED]' : '[FAILED]';
    if ($isCli) {
        $color = $passed ? "\033[32m" : "\033[31m";
        $reset = "\033[0m";
        echo "{$color}{$statusText}{$reset} {$testName}: {$details}\n";
    } else {
        $badgeClass = $passed ? 'bg-success' : 'bg-danger';
        echo "<div class='p-3 mb-2 rounded bg-white shadow-sm border-start border-4 " . ($passed ? 'border-success' : 'border-danger') . "'>";
        echo "<span class='badge {$badgeClass} me-2'>{$statusText}</span>";
        echo "<strong>" . htmlspecialchars($testName) . "</strong>";
        if ($details) {
            echo "<p class='mb-0 mt-1 text-secondary small'>" . htmlspecialchars($details) . "</p>";
        }
        echo "</div>";
    }
}

if (!$isCli) {
    echo '<!DOCTYPE html><html><head><title>Day 02 Diagnostic Test</title>';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '</head><body class="bg-light p-4"><div class="container" style="max-width: 800px;">';
    echo '<h3 class="fw-bold mb-4">FitTrack – Day 02 Diagnostic Test Suite</h3>';
}

// Test 1: Configuration Constants
$configPassed = defined('APP_NAME') && defined('DB_NAME') && defined('BASE_URL');
printResult('Configuration Constants', $configPassed, 'APP_NAME=' . APP_NAME . ', DB_NAME=' . DB_NAME);

// Test 2: Helper Functions - XSS Escaping
$xssInput = '<script>alert("hack")</script>';
$xssEscaped = e($xssInput);
$xssPassed = ($xssEscaped === '&lt;script&gt;alert(&quot;hack&quot;)&lt;/script&gt;');
printResult('XSS Sanitization Helper e()', $xssPassed, 'Input safely converted to HTML entities');

// Test 3: Helper Functions - BMI Calculator
$bmiTest = calculateBMI(70, 175); // 70kg, 1.75m -> BMI ~ 22.9
$bmiPassed = ($bmiTest['bmi'] >= 22.8 && $bmiTest['bmi'] <= 23.0 && $bmiTest['category'] === 'Normal weight');
printResult('BMI Calculation Function', $bmiPassed, 'Weight: 70kg, Height: 175cm => BMI: ' . $bmiTest['bmi'] . ' (' . $bmiTest['category'] . ')');

// Test 4: CSRF Token Generator & Validator
$csrfToken = generateCsrfToken();
$csrfValid = validateCsrfToken($csrfToken);
$csrfInvalid = !validateCsrfToken('tampered_fake_token_123');
$csrfPassed = (!empty($csrfToken) && $csrfValid && $csrfInvalid);
printResult('CSRF Security Token Validation', $csrfPassed, 'Token generated & successfully verified against tampering');

// Test 5: PDO Database Connection
$dbPassed = false;
$dbDetails = '';
try {
    $pdo = Database::getInstance();
    $dbPassed = ($pdo instanceof PDO);
    $dbDetails = 'Connected to MySQL server: ' . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
} catch (Exception $e) {
    $dbPassed = false;
    $dbDetails = 'Connection failed: ' . $e->getMessage();
}
printResult('Singleton PDO Database Connection', $dbPassed, $dbDetails);

// Test 6: Querying Seed Data Tables
if ($dbPassed) {
    try {
        $rolesCount = Database::fetchColumn("SELECT COUNT(*) FROM `roles`");
        $usersCount = Database::fetchColumn("SELECT COUNT(*) FROM `users`");
        $membersCount = Database::fetchColumn("SELECT COUNT(*) FROM `members`");
        $plansCount = Database::fetchColumn("SELECT COUNT(*) FROM `membership_plans`");

        $queryPassed = ($rolesCount > 0 && $usersCount > 0);
        $summary = "Roles: {$rolesCount}, Users: {$usersCount}, Members: {$membersCount}, Plans: {$plansCount}";
        printResult('Database Seed Data Query Check', $queryPassed, $summary);
    } catch (Exception $e) {
        printResult('Database Seed Data Query Check', false, 'Query error: ' . $e->getMessage());
    }
}

if (!$isCli) {
    echo '<div class="mt-4"><a href="../index.php" class="btn btn-primary">Go to FitTrack Home</a></div>';
    echo '</div></body></html>';
}
