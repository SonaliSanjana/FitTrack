<?php
/**
 * FitTrack - New Member Registration Portal
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_INCLUDES . '/csrf.php';
require_once PATH_CLASSES . '/Member.php';
require_once PATH_CLASSES . '/MembershipPlan.php';
require_once PATH_CLASSES . '/Membership.php';
require_once PATH_CLASSES . '/Payment.php';
require_once PATH_CLASSES . '/ActivityLog.php';

requireRole(['Admin', 'Receptionist']);

$pageTitle = 'Register New Member';
$activePage = 'members';
$errors = [];

// Pre-fill plan if passed via URL parameter
$selectedPlanId = (int) ($_GET['plan_id'] ?? 0);
$activePlans = MembershipPlan::getActivePlans();

// Form default values
$firstName = '';
$lastName = '';
$gender = 'Male';
$dob = '1998-01-01';
$nic = '';
$email = '';
$phone = '';
$address = '';
$emergencyName = '';
$emergencyPhone = '';
$heightCm = '';
$weightKg = '';
$fitnessGoal = 'General Fitness';
$medicalNotes = '';
$joinedDate = date('Y-m-d');
$discountAmount = 0.00;
$paidAmount = 0.00;
$paymentMethod = 'Cash';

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
        $joinedDate = $_POST['joined_date'] ?? date('Y-m-d');
        $selectedPlanId = (int) ($_POST['plan_id'] ?? 0);
        $discountAmount = (float) ($_POST['discount_amount'] ?? 0);
        $paidAmount = (float) ($_POST['paid_amount'] ?? 0);
        $paymentMethod = $_POST['payment_method'] ?? 'Cash';

        // Validations
        if (empty($firstName) || empty($lastName)) {
            $errors[] = 'First name and Last name are required.';
        }
        if (empty($nic)) {
            $errors[] = 'NIC / Passport number is required.';
        } else {
            $existingNic = Member::findWhere('nic_passport', $nic);
            if ($existingNic) {
                $errors[] = 'A member with this NIC / Passport is already registered.';
            }
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid email address is required.';
        } else {
            $existingEmail = Member::findWhere('email', $email);
            if ($existingEmail) {
                $errors[] = 'This email is already registered to another member.';
            }
        }
        if (empty($phone)) {
            $errors[] = 'Primary contact phone number is required.';
        }
        if (empty($emergencyName) || empty($emergencyPhone)) {
            $errors[] = 'Emergency contact person name and phone are required.';
        }
        if ($heightCm !== null && ($heightCm <= 0 || $heightCm > 300)) {
            $errors[] = 'Height must be a positive number between 1 cm and 300 cm.';
        }
        if ($weightKg !== null && ($weightKg <= 0 || $weightKg > 500)) {
            $errors[] = 'Weight must be a positive number between 1 kg and 500 kg.';
        }

        // Photo Upload Handling
        $photoFilename = 'default_member.png';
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
            try {
                $memberCode = Member::generateMemberCode();

                $memberId = Member::create([
                    'member_code' => $memberCode,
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
                    'status' => 'Active',
                    'joined_date' => $joinedDate,
                ]);

                // If membership plan selected, assign subscription
                if ($selectedPlanId > 0) {
                    $membershipId = Membership::assignPlan(
                        $memberId,
                        $selectedPlanId,
                        $joinedDate,
                        $discountAmount,
                        $paidAmount,
                        'Initial Registration Subscription'
                    );

                    // If initial payment made, record transaction & invoice
                    if ($paidAmount > 0) {
                        Payment::recordPayment(
                            $membershipId,
                            $memberId,
                            $paidAmount,
                            $paymentMethod,
                            'REG-INIT',
                            'Initial membership enrollment payment',
                            $_SESSION['user_id'] ?? null
                        );
                    }
                }

                ActivityLog::log("Registered new member: {$firstName} {$lastName} ({$memberCode})", 'Members');
                setFlash('success', "Member {$firstName} {$lastName} ({$memberCode}) registered successfully!");
                redirect("views/members/view.php?id={$memberId}");
            } catch (Exception $e) {
                $errors[] = 'Failed to complete registration: ' . $e->getMessage();
            }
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
                <h3 class="fw-bold mb-1">New Member Registration</h3>
                <p class="text-secondary mb-0">Collect member profile data, emergency contacts, health composition stats, and assign initial membership.</p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/views/members/index.php" class="btn btn-outline-custom">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Directory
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

        <!-- Registration Multi-Section Form Card -->
        <div class="card card-custom p-4 p-md-5">
            <form action="<?= BASE_URL ?>/views/members/create.php" method="POST" enctype="multipart/form-data">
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
                            <input type="text" class="form-control form-control-custom" name="first_name" value="<?= e($firstName) ?>" placeholder="e.g. Kasun" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Last Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-custom" name="last_name" value="<?= e($lastName) ?>" placeholder="e.g. Perera" required>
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
                            <input type="text" class="form-control form-control-custom" name="nic_passport" value="<?= e($nic) ?>" placeholder="e.g. 199812345678 or 981234567V" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control form-control-custom" name="email" value="<?= e($email) ?>" placeholder="kasun@example.com" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Mobile Phone <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control form-control-custom" name="phone" value="<?= e($phone) ?>" placeholder="077 123 4567" required>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label fw-semibold small">Residential Address</label>
                            <input type="text" class="form-control form-control-custom" name="address" value="<?= e($address) ?>" placeholder="Street Address, City">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Joining Date</label>
                            <input type="date" class="form-control form-control-custom" name="joined_date" value="<?= e($joinedDate) ?>">
                        </div>
                    </div>
                </div>

                <!-- SECTION 2: Emergency Contact -->
                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                        <i class="fa-solid fa-phone-volume text-primary fs-5"></i>
                        <h5 class="fw-bold mb-0">2. Emergency Contact (Mandatory Safety Policy)</h5>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Contact Person Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-custom" name="emergency_contact_name" value="<?= e($emergencyName) ?>" placeholder="e.g. Sunimal Perera (Father/Spouse)" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Emergency Contact Phone <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control form-control-custom" name="emergency_contact_phone" value="<?= e($emergencyPhone) ?>" placeholder="071 987 6543" required>
                        </div>
                    </div>
                </div>

                <!-- SECTION 3: Health, Fitness & Interactive BMI -->
                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                        <i class="fa-solid fa-heart-pulse text-primary fs-5"></i>
                        <h5 class="fw-bold mb-0">3. Health Assessment & BMI Composition</h5>
                    </div>

                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Height (cm)</label>
                            <input type="number" step="0.1" min="1" max="300" class="form-control form-control-custom" id="memberHeight" name="height_cm" value="<?= e($heightCm) ?>" placeholder="175">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Weight (kg)</label>
                            <input type="number" step="0.1" min="1" max="500" class="form-control form-control-custom" id="memberWeight" name="weight_kg" value="<?= e($weightKg) ?>" placeholder="70">
                        </div>
                        <div class="col-md-6">
                            <div class="p-2 rounded bg-light border d-flex align-items-center justify-content-between">
                                <div>
                                    <span class="text-muted small d-block">Instant BMI Calculation:</span>
                                    <span class="fw-bold fs-5 text-dark" id="calcBmiValue">--.-</span>
                                </div>
                                <span class="badge bg-secondary" id="calcBmiBadge">Enter stats</span>
                            </div>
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
                            <label class="form-label fw-semibold small">Medical Notes / Allergies / Injuries</label>
                            <input type="text" class="form-control form-control-custom" name="medical_notes" value="<?= e($medicalNotes) ?>" placeholder="None or describe pre-existing conditions...">
                        </div>
                    </div>
                </div>

                <!-- SECTION 4: Profile Photo & Initial Plan Assignment -->
                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                        <i class="fa-solid fa-id-card-clip text-primary fs-5"></i>
                        <h5 class="fw-bold mb-0">4. Membership Plan & Initial Payment</h5>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Profile Photo (Optional)</label>
                            <input type="file" class="form-control form-control-custom" name="profile_photo" accept="image/jpeg,image/png,image/webp">
                            <small class="text-muted">JPG, PNG or WebP, max 2MB.</small>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Assign Initial Plan</label>
                            <select class="form-select form-select-custom" name="plan_id" id="planSelect">
                                <option value="0" data-price="0">-- No Plan / Assign Later --</option>
                                <?php foreach ($activePlans as $p): ?>
                                    <option value="<?= $p['id'] ?>" data-price="<?= $p['price'] + $p['registration_fee'] ?>" <?= ($selectedPlanId == $p['id']) ? 'selected' : '' ?>>
                                        <?= e($p['plan_name']) ?> (LKR <?= number_format($p['price'] + $p['registration_fee'], 0) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Discount Amount (LKR)</label>
                            <input type="number" step="50" min="0" class="form-control form-control-custom" id="discountInput" name="discount_amount" value="<?= e($discountAmount) ?>" placeholder="0">
                        </div>

                        <!-- Payment Type Selection (Full vs Partial vs Later) -->
                        <div class="col-12" id="paymentTypeContainer">
                            <label class="form-label fw-semibold small d-block">Payment Settlement Option <span class="text-danger">*</span></label>
                            <div class="d-flex flex-wrap gap-3">
                                <div class="form-check form-check-inline p-2 border rounded bg-light flex-grow-1">
                                    <input class="form-check-input ms-1" type="radio" name="payment_type" id="payTypeFull" value="full" checked>
                                    <label class="form-check-label fw-semibold text-success ms-1" for="payTypeFull">
                                        <i class="fa-solid fa-circle-check me-1"></i> Full Payment (100% Settle)
                                    </label>
                                </div>
                                <div class="form-check form-check-inline p-2 border rounded bg-light flex-grow-1">
                                    <input class="form-check-input ms-1" type="radio" name="payment_type" id="payTypePartial" value="partial">
                                    <label class="form-check-label fw-semibold text-warning-emphasis ms-1" for="payTypePartial">
                                        <i class="fa-solid fa-coins me-1"></i> Partial / Advance Payment
                                    </label>
                                </div>
                                <div class="form-check form-check-inline p-2 border rounded bg-light flex-grow-1">
                                    <input class="form-check-input ms-1" type="radio" name="payment_type" id="payTypeLater" value="later">
                                    <label class="form-check-label fw-semibold text-secondary ms-1" for="payTypeLater">
                                        <i class="fa-solid fa-clock me-1"></i> Pay Later (0 Advance)
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6" id="paidAmountWrapper">
                            <label class="form-label fw-semibold small">Paid Amount Today (LKR)</label>
                            <input type="number" step="50" min="0" class="form-control form-control-custom fw-bold" id="paidInput" name="paid_amount" value="<?= e($paidAmount) ?>">
                            <small class="text-muted" id="paidAmountHelp">Full amount auto-calculated.</small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Payment Method</label>
                            <select class="form-select form-select-custom" name="payment_method" id="paymentMethodSelect">
                                <option value="Cash">Cash</option>
                                <option value="Credit Card">Credit Card</option>
                                <option value="Debit Card">Debit Card</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Online">Online Gateway</option>
                            </select>
                        </div>

                        <!-- Live Billing & Balance Summary Banner -->
                        <div class="col-12" id="billingSummaryBox">
                            <div class="p-3 rounded border bg-light d-flex flex-wrap align-items-center justify-content-between gap-3">
                                <div>
                                    <span class="text-muted small d-block">Plan Cost: <strong id="sumPlanCost">LKR 0.00</strong> | Discount: <strong id="sumDiscount" class="text-danger">LKR 0.00</strong></span>
                                    <span class="fw-bold fs-6">Net Payable: <span id="sumNetPayable" class="text-primary">LKR 0.00</span></span>
                                </div>
                                <div class="text-end">
                                    <span class="text-muted small d-block">Remaining Balance Due:</span>
                                    <span class="fw-bold fs-5" id="sumBalanceDue">LKR 0.00</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-4">
                    <a href="<?= BASE_URL ?>/views/members/index.php" class="btn btn-outline-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary-custom px-4">
                        <i class="fa-solid fa-user-check me-1"></i> Complete Member Registration
                    </button>
                </div>
            </form>
        </div>
    </main>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>

<script>
// Real-time BMI calculation in registration form
const hInput = document.getElementById('memberHeight');
const wInput = document.getElementById('memberWeight');
const bmiVal = document.getElementById('calcBmiValue');
const bmiBadge = document.getElementById('calcBmiBadge');

[hInput, wInput].forEach(el => {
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

function updateBmi() {
    const h = parseFloat(hInput.value);
    const w = parseFloat(wInput.value);

    if (h > 0 && w > 0 && h <= 300 && w <= 500) {
        const hm = h / 100;
        const bmi = (w / (hm * hm)).toFixed(1);
        bmiVal.textContent = bmi;

        if (bmi < 18.5) {
            bmiBadge.className = 'badge bg-warning text-dark';
            bmiBadge.textContent = 'Underweight';
        } else if (bmi <= 24.9) {
            bmiBadge.className = 'badge bg-success';
            bmiBadge.textContent = 'Normal';
        } else if (bmi <= 29.9) {
            bmiBadge.className = 'badge bg-warning text-dark';
            bmiBadge.textContent = 'Overweight';
        } else {
            bmiBadge.className = 'badge bg-danger';
            bmiBadge.textContent = 'Obese';
        }
    } else {
        bmiVal.textContent = '--.-';
        bmiBadge.className = 'badge bg-secondary';
        bmiBadge.textContent = 'Enter stats';
    }
}

hInput?.addEventListener('input', updateBmi);
wInput?.addEventListener('input', updateBmi);
updateBmi();

// Payment & Balance Calculation Engine
const planSelect = document.getElementById('planSelect');
const discountInput = document.getElementById('discountInput');
const paidInput = document.getElementById('paidInput');
const paidHelp = document.getElementById('paidAmountHelp');
const payTypeFull = document.getElementById('payTypeFull');
const payTypePartial = document.getElementById('payTypePartial');
const payTypeLater = document.getElementById('payTypeLater');
const sumPlanCost = document.getElementById('sumPlanCost');
const sumDiscount = document.getElementById('sumDiscount');
const sumNetPayable = document.getElementById('sumNetPayable');
const sumBalanceDue = document.getElementById('sumBalanceDue');

function calculatePayment() {
    const opt = planSelect.options[planSelect.selectedIndex];
    const planPrice = parseFloat(opt?.getAttribute('data-price') || 0);
    const discount = Math.max(0, parseFloat(discountInput.value || 0));
    const netPayable = Math.max(0, planPrice - discount);

    if (payTypeFull.checked) {
        paidInput.value = netPayable;
        paidInput.readOnly = true;
        paidHelp.textContent = '100% full payment automatically calculated.';
    } else if (payTypeLater.checked) {
        paidInput.value = 0;
        paidInput.readOnly = true;
        paidHelp.textContent = 'No payment collected today (Full balance will be due).';
    } else if (payTypePartial.checked) {
        paidInput.readOnly = false;
        paidHelp.textContent = 'Enter the advance / partial amount received today.';
        if (parseFloat(paidInput.value || 0) > netPayable) {
            paidInput.value = netPayable;
        }
    }

    const paid = Math.min(netPayable, Math.max(0, parseFloat(paidInput.value || 0)));
    const balance = Math.max(0, netPayable - paid);

    sumPlanCost.textContent = 'LKR ' + planPrice.toLocaleString('en-US', { minimumFractionDigits: 2 });
    sumDiscount.textContent = 'LKR ' + discount.toLocaleString('en-US', { minimumFractionDigits: 2 });
    sumNetPayable.textContent = 'LKR ' + netPayable.toLocaleString('en-US', { minimumFractionDigits: 2 });

    if (balance === 0 && netPayable > 0) {
        sumBalanceDue.innerHTML = '<span class="badge bg-success fs-6"><i class="fa-solid fa-check me-1"></i> Fully Settled (LKR 0.00)</span>';
    } else if (balance > 0) {
        sumBalanceDue.innerHTML = '<span class="text-danger fw-bold fs-5">LKR ' + balance.toLocaleString('en-US', { minimumFractionDigits: 2 }) + '</span>';
    } else {
        sumBalanceDue.innerHTML = '<span class="text-muted">LKR 0.00</span>';
    }
}

planSelect?.addEventListener('change', calculatePayment);
discountInput?.addEventListener('input', calculatePayment);
paidInput?.addEventListener('input', calculatePayment);
[payTypeFull, payTypePartial, payTypeLater].forEach(radio => {
    radio?.addEventListener('change', calculatePayment);
});

// Initial trigger
calculatePayment();
</script>
