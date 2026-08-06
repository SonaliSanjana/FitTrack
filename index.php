<?php
/**
 * FitTrack - Public Home & Landing Page
 * Smart Gym Management & Operations Platform
 */
require_once __DIR__ . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_CLASSES . '/Database.php';

// Safe Database Fetching for Dynamic Landing Page Content
$membershipPlans = [];
$trainers = [];
$classes = [];
$gymSettings = [
    'gym_name' => APP_NAME . ' Fitness Center',
    'gym_email' => 'contact@fittrackgym.lk',
    'gym_phone' => '+94 11 234 5678',
    'gym_address' => 'No. 124, High Level Road, Colombo 05, Sri Lanka',
];

try {
    // 1. Fetch Active Membership Plans
    $membershipPlans = Database::fetchAll(
        "SELECT * FROM membership_plans WHERE is_active = 1 ORDER BY duration_months ASC"
    );

    // 2. Fetch Active Trainers
    $trainers = Database::fetchAll(
        "SELECT * FROM trainers WHERE status = 'Active' ORDER BY id ASC"
    );

    // 3. Fetch Active Classes with Trainer Names
    $classes = Database::fetchAll(
        "SELECT c.*, CONCAT(t.first_name, ' ', t.last_name) AS trainer_name 
         FROM classes c 
         LEFT JOIN trainers t ON c.trainer_id = t.id 
         WHERE c.status = 'Active' 
         ORDER BY FIELD(c.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'), c.start_time ASC"
    );

    // 4. Fetch System Settings if available
    $settingsRows = Database::fetchAll("SELECT setting_key, setting_value FROM settings");
    foreach ($settingsRows as $row) {
        $gymSettings[$row['setting_key']] = $row['setting_value'];
    }

    // 5. Fetch Real-time Database Counts for Hero Stats
    $heroActiveMembers = (int) Database::fetchColumn("SELECT COUNT(*) FROM members WHERE status = 'Active'");
    $heroTrainers = count($trainers);
    $heroClasses = count($classes);
    $heroEquipment = (int) Database::fetchColumn("SELECT COUNT(*) FROM equipment WHERE condition_status = 'Operational'");
} catch (Exception $e) {
    // Graceful fallback if database tables are not yet populated
    error_log("Landing Page DB Query Notice: " . $e->getMessage());
    $heroActiveMembers = 500;
    $heroTrainers = 15;
    $heroClasses = 30;
    $heroEquipment = 50;
}

$isUserLoggedIn = isLoggedIn();
$currentUserData = $isUserLoggedIn ? currentUser() : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($gymSettings['gym_name']) ?> | Premium Fitness & Gym Operations</title>
    <meta name="description" content="Welcome to FitTrack. Explore premier gym facilities, certified trainers, dynamic workout classes, and flexible membership plans.">

    <!-- Google Fonts (Outfit & Inter) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <!-- FitTrack Landing Page Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/landing.css">
</head>
<body>

    <!-- ========================================== -->
    <!-- 1. NAVIGATION BAR                          -->
    <!-- ========================================== -->
    <nav class="navbar navbar-expand-lg landing-navbar fixed-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 text-white fw-bold fs-4" href="<?= BASE_URL ?>">
                <div class="navbar-brand-logo">
                    <i class="fa-solid fa-dumbbell"></i>
                </div>
                <span><?= APP_NAME ?></span>
            </a>

            <button class="navbar-toggler text-white border-0" type="button" data-bs-toggle="collapse" data-bs-target="#landingNavbar">
                <i class="fa-solid fa-bars fs-3"></i>
            </button>

            <div class="collapse navbar-collapse" id="landingNavbar">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-1">
                    <li class="nav-item"><a class="nav-link nav-link-custom" href="#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-custom" href="#facilities">Facilities</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-custom" href="#plans">Packages</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-custom" href="#classes">Classes</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-custom" href="#trainers">Trainers</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-custom" href="#bmi">BMI Calculator</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-custom" href="#inquiry">Inquiry</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-custom" href="#contact">Contact</a></li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <?php if ($isUserLoggedIn): ?>
                        <a href="<?= BASE_URL ?>/views/dashboard/index.php" class="btn btn-cta-primary btn-sm px-3">
                            <i class="fa-solid fa-chart-pie"></i> Go to Dashboard (<?= e($currentUserData['full_name'] ?? 'Account') ?>)
                        </a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/views/auth/login.php" class="btn btn-cta-outline btn-sm px-3">
                            <i class="fa-solid fa-arrow-right-to-bracket"></i> Portal Login
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- ========================================== -->
    <!-- 2. HERO SECTION                            -->
    <!-- ========================================== -->
    <section class="hero-section" id="home">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-7 text-center text-lg-start mb-5 mb-lg-0">
                    <div class="hero-badge">
                        <i class="fa-solid fa-fire"></i> #1 Smart Fitness Center in Colombo
                    </div>
                    <h1 class="hero-title">
                        TRANSFORM YOUR BODY, <br>
                        <span class="highlight-text">ELEVATE YOUR LIFE</span>
                    </h1>
                    <p class="hero-lead">
                        Experience world-class strength & cardio facilities, certified elite coaches, high-energy group fitness classes, and intelligent progress tracking tailored for your peak health.
                    </p>
                    <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start">
                        <a href="#plans" class="btn btn-cta-primary">
                            <i class="fa-solid fa-bolt"></i> Explore Membership Plans
                        </a>
                        <a href="#bmi" class="btn btn-cta-outline">
                            <i class="fa-solid fa-calculator"></i> Calculate BMI
                        </a>
                        <a href="<?= BASE_URL ?>/views/auth/login.php" class="btn btn-cta-outline">
                            <i class="fa-solid fa-user-shield"></i> Staff Portal
                        </a>
                    </div>
                </div>

                <div class="col-lg-5 text-center">
                    <div class="p-4 rounded-4" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); backdrop-filter: blur(10px);">
                        <div class="mb-3 text-warning">
                            <i class="fa-solid fa-award fa-3x"></i>
                        </div>
                        <h4 class="text-white fw-bold mb-2">Join FitTrack Today</h4>
                        <p class="text-muted small mb-4">Start your transformation with cutting-edge equipment and personalized fitness regimens.</p>
                        <div class="d-grid gap-2">
                            <a href="#plans" class="btn btn-cta-primary w-100 justify-content-center">
                                <i class="fa-solid fa-tag"></i> View Pricing & Discounts
                            </a>
                            <a href="#contact" class="btn btn-outline-light btn-sm rounded-pill">
                                <i class="fa-solid fa-phone me-1"></i> Book a Free Walkthrough
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Bar -->
            <div class="hero-stats-row">
                <div class="row g-3">
                    <div class="col-6 col-md-3 stat-item">
                        <div class="stat-number"><?= $heroActiveMembers ?><span>+</span></div>
                        <div class="stat-label">Active Members</div>
                    </div>
                    <div class="col-6 col-md-3 stat-item">
                        <div class="stat-number"><?= $heroTrainers ?><span>+</span></div>
                        <div class="stat-label">Certified Coaches</div>
                    </div>
                    <div class="col-6 col-md-3 stat-item">
                        <div class="stat-number"><?= $heroClasses ?><span>+</span></div>
                        <div class="stat-label">Weekly Classes</div>
                    </div>
                    <div class="col-6 col-md-3 stat-item">
                        <div class="stat-number"><?= $heroEquipment ?><span>+</span></div>
                        <div class="stat-label">Gym Machines</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================================== -->
    <!-- 3. FACILITIES & SERVICES SECTION           -->
    <!-- ========================================== -->
    <section class="py-5 bg-light" id="facilities">
        <div class="container py-5">
            <div class="text-center mb-5">
                <span class="section-tag">World-Class Experience</span>
                <h2 class="section-title">Why Train at FitTrack?</h2>
                <p class="section-subtitle">We blend state-of-the-art gym infrastructure with intelligent tracking systems to ensure your fitness journey is efficient and rewarding.</p>
            </div>

            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon-box bg-primary-subtle text-primary">
                            <i class="fa-solid fa-dumbbell"></i>
                        </div>
                        <h4 class="fw-bold mb-2">Olympic Free Weights</h4>
                        <p class="text-muted mb-0">Heavy-duty power racks, competition barbells, bumper plates, and a vast dumbbell selection up to 60kg for serious strength gains.</p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon-box bg-success-subtle text-success">
                            <i class="fa-solid fa-heart-pulse"></i>
                        </div>
                        <h4 class="fw-bold mb-2">High-Tech Cardio Zone</h4>
                        <p class="text-muted mb-0">Commercial treadmills, stairmasters, assault bikes, and rowing machines with built-in heart rate monitors and interactive screens.</p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon-box bg-warning-subtle text-warning">
                            <i class="fa-solid fa-person-running"></i>
                        </div>
                        <h4 class="fw-bold mb-2">CrossFit & Functional Arena</h4>
                        <p class="text-muted mb-0">Turf track, battle ropes, kettlebells, plyo boxes, and calisthenics rigs for peak athletic conditioning and fat loss.</p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon-box bg-info-subtle text-info">
                            <i class="fa-solid fa-spa"></i>
                        </div>
                        <h4 class="fw-bold mb-2">Yoga & Mobility Studio</h4>
                        <p class="text-muted mb-0">Peaceful climate-controlled studio for Vinyasa Yoga, Pilates, dynamic stretching, and joint mobility sessions.</p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon-box bg-danger-subtle text-danger">
                            <i class="fa-solid fa-hot-tub-person"></i>
                        </div>
                        <h4 class="fw-bold mb-2">Recovery & Steam Sauna</h4>
                        <p class="text-muted mb-0">Accelerate muscle recovery, soothe soreness, and detoxify your body with our premium steam rooms and sauna suites.</p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon-box bg-dark-subtle text-dark">
                            <i class="fa-solid fa-apple-whole"></i>
                        </div>
                        <h4 class="fw-bold mb-2">Nutrition & Diet Coaching</h4>
                        <p class="text-muted mb-0">Certified nutritionists craft tailored macronutrient guidelines and meal advice to fast-track your body goals.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================================== -->
    <!-- 4. MEMBERSHIP PACKAGES SECTION (Dynamic)   -->
    <!-- ========================================== -->
    <section class="pricing-section" id="plans">
        <div class="container">
            <div class="text-center mb-5">
                <span class="section-tag" style="color: #ff8a65;">Transparent Pricing</span>
                <h2 class="section-title text-white">Membership Packages</h2>
                <p class="section-subtitle">Choose the membership tier that suits your lifestyle. All plans include full gym floor access and locker facilities.</p>
            </div>

            <div class="row g-4 justify-content-center">
                <?php if (!empty($membershipPlans)): ?>
                    <?php foreach ($membershipPlans as $index => $plan): 
                        $isFeatured = ($plan['duration_months'] == 6 || $plan['duration_months'] == 12);
                        $featuresList = !empty($plan['features']) ? explode(',', $plan['features']) : ['Full Gym Floor Access', 'Locker Room & Shower Access', 'Free Fitness Assessment'];
                    ?>
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="plan-card <?= $isFeatured ? 'featured' : '' ?>">
                            <?php if ($isFeatured): ?>
                                <div class="popular-ribbon"><i class="fa-solid fa-star me-1"></i> Best Value</div>
                            <?php endif; ?>

                            <h4 class="fw-bold text-white mb-1"><?= e($plan['plan_name']) ?></h4>
                            <p class="text-light-50 small mb-3" style="color: #94a3b8;"><?= e($plan['description'] ?: ($plan['duration_months'] . ' Months Unlimited Gym Access')) ?></p>

                            <div class="plan-price mb-2">
                                <span class="currency">LKR</span> <?= number_format($plan['price'], 0) ?>
                                <span class="period">/ <?= $plan['duration_months'] ?> <?= ($plan['duration_months'] == 1) ? 'Month' : 'Months' ?></span>
                            </div>

                            <div class="mb-3">
                                <?php if ($plan['registration_fee'] > 0): ?>
                                    <span class="badge bg-secondary-subtle text-dark-emphasis">Reg. Fee: LKR <?= number_format($plan['registration_fee'], 0) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-success-subtle text-success">🎉 FREE Registration</span>
                                <?php endif; ?>
                            </div>

                            <ul class="plan-features-list">
                                <?php foreach ($featuresList as $feat): ?>
                                    <li><i class="fa-solid fa-circle-check"></i> <?= e(trim($feat)) ?></li>
                                <?php endforeach; ?>
                            </ul>

                            <button class="btn btn-cta-primary w-100 justify-content-center btn-select-plan" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#inquiryModal" 
                                    data-plan-name="<?= e($plan['plan_name']) ?> (LKR <?= number_format($plan['price'], 0) ?>)">
                                <i class="fa-solid fa-paper-plane"></i> Inquire & Join
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center text-muted py-5">
                        <p>No active membership packages currently available. Please contact our reception desk.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ========================================== -->
    <!-- 5. INTERACTIVE BMI CALCULATOR WIDGET       -->
    <!-- ========================================== -->
    <section class="py-5" id="bmi">
        <div class="container py-5">
            <div class="bmi-calculator-box">
                <div class="row align-items-center g-4">
                    <div class="col-lg-7">
                        <span class="section-tag" style="color: #ff8a65;">Instant Health Tool</span>
                        <h2 class="text-white fw-bold mb-2">Check Your Body Mass Index (BMI)</h2>
                        <p class="section-subtitle mb-4 text-start ms-0" style="color: #cbd5e1;">Calculate your BMI in seconds to understand your current body composition and receive actionable fitness recommendations.</p>

                        <form id="bmiForm" class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label text-white fw-medium">Height (cm)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-dark border-secondary text-light"><i class="fa-solid fa-ruler-vertical"></i></span>
                                    <input type="number" step="0.1" min="1" max="300" id="bmiHeight" class="form-control bg-dark text-white border-secondary" placeholder="e.g. 175" required>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-white fw-medium">Weight (kg)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-dark border-secondary text-light"><i class="fa-solid fa-weight-scale"></i></span>
                                    <input type="number" step="0.1" min="1" max="500" id="bmiWeight" class="form-control bg-dark text-white border-secondary" placeholder="e.g. 72" required>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-white fw-medium">Gender</label>
                                <select class="form-select bg-dark text-white border-secondary">
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>
                            <div class="col-sm-6 d-flex align-items-end">
                                <button type="submit" class="btn btn-cta-primary w-100 justify-content-center">
                                    <i class="fa-solid fa-calculator"></i> Calculate BMI Now
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="col-lg-5">
                        <div class="bmi-result-card">
                            <h5 class="text-white-50 fw-semibold mb-2">Your BMI Score</h5>
                            <div class="bmi-value-display" id="bmiValue">--.-</div>
                            <div>
                                <span class="bmi-status-badge d-none" id="bmiStatusBadge">Normal</span>
                            </div>
                            <p class="text-light small mt-2 mb-2" id="bmiAdvice">
                                Enter your height and weight on the left and click "Calculate" to view your customized recommendation.
                            </p>
                            <div class="text-warning small fw-bold" id="bmiRecommendedPlan"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================================== -->
    <!-- 6. WORKOUT CLASSES & SCHEDULE (Dynamic)    -->
    <!-- ========================================== -->
    <section class="py-5 bg-light" id="classes">
        <div class="container py-5">
            <div class="text-center mb-5">
                <span class="section-tag">Weekly Timetable</span>
                <h2 class="section-title">Workout Classes Schedule</h2>
                <p class="section-subtitle">Boost your motivation and burn calories together in our energetic, trainer-led group fitness classes.</p>

                <!-- Filter Day Buttons -->
                <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
                    <button class="btn btn-primary-custom btn-sm class-filter-btn px-3" data-day="all">All Days</button>
                    <button class="btn btn-outline-secondary btn-sm class-filter-btn px-3" data-day="Monday">Monday</button>
                    <button class="btn btn-outline-secondary btn-sm class-filter-btn px-3" data-day="Tuesday">Tuesday</button>
                    <button class="btn btn-outline-secondary btn-sm class-filter-btn px-3" data-day="Wednesday">Wednesday</button>
                    <button class="btn btn-outline-secondary btn-sm class-filter-btn px-3" data-day="Thursday">Thursday</button>
                    <button class="btn btn-outline-secondary btn-sm class-filter-btn px-3" data-day="Friday">Friday</button>
                    <button class="btn btn-outline-secondary btn-sm class-filter-btn px-3" data-day="Saturday">Saturday</button>
                </div>
            </div>

            <div class="row g-4" id="classesContainer">
                <?php if (!empty($classes)): ?>
                    <?php foreach ($classes as $class): ?>
                    <div class="col-md-6 col-lg-3 class-card-item" data-day="<?= e($class['day_of_week']) ?>">
                        <div class="class-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="badge bg-primary-subtle text-primary fw-bold"><?= e($class['day_of_week']) ?></span>
                                <span class="class-time-badge">
                                    <i class="fa-regular fa-clock me-1"></i>
                                    <?= date('g:i A', strtotime($class['start_time'])) ?>
                                </span>
                            </div>

                            <h5 class="fw-bold mb-2"><?= e($class['class_name']) ?></h5>
                            <p class="text-muted small mb-3"><?= e($class['description'] ?: 'High energy trainer guided session.') ?></p>

                            <hr class="opacity-10 my-2">

                            <div class="d-flex justify-content-between align-items-center mt-2 small">
                                <div class="class-trainer-badge">
                                    <i class="fa-solid fa-user-tie text-primary"></i>
                                    <span><?= e($class['trainer_name'] ?? 'Pro Trainer') ?></span>
                                </div>
                                <span class="text-muted">
                                    <i class="fa-solid fa-location-dot me-1"></i><?= e($class['room_location'] ?? 'Studio') ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center text-muted py-4">
                        <p>No workout classes are scheduled at this time.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ========================================== -->
    <!-- 7. CERTIFIED TRAINERS SHOWCASE (Dynamic)   -->
    <!-- ========================================== -->
    <section class="py-5" id="trainers">
        <div class="container py-5">
            <div class="text-center mb-5">
                <span class="section-tag">Expert Guidance</span>
                <h2 class="section-title">Meet Our Elite Trainers</h2>
                <p class="section-subtitle">Our certified coaches are committed to guiding you safely through progressive overload, correct form, and nutritional support.</p>
            </div>

            <div class="row g-4 justify-content-center">
                <?php if (!empty($trainers)): ?>
                    <?php foreach ($trainers as $trainer): ?>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="trainer-card">
                            <div class="trainer-avatar-wrapper">
                                <i class="fa-solid fa-person-chalkboard"></i>
                            </div>
                            <div class="trainer-body">
                                <span class="trainer-spec-badge"><?= e($trainer['specialization']) ?></span>
                                <h5 class="fw-bold mb-1"><?= e($trainer['first_name'] . ' ' . $trainer['last_name']) ?></h5>
                                <small class="text-muted d-block mb-2">
                                    <i class="fa-solid fa-certificate text-warning me-1"></i> <?= e($trainer['experience_years']) ?>+ Years Experience
                                </small>
                                <p class="text-secondary small mb-3" style="min-height: 48px;">
                                    <?= e($trainer['bio'] ?? 'Dedicated personal coach passionate about empowering individuals through structured fitness.') ?>
                                </p>
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                    <span class="fw-bold text-primary">LKR <?= number_format($trainer['hourly_rate'], 0) ?><small class="text-muted fw-normal">/hr</small></span>
                                    <a href="#inquiry" class="btn btn-sm btn-outline-custom">Book PT</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center text-muted py-4">
                        <p>Trainer profiles will load here shortly.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ========================================== -->
    <!-- 8. SEND US AN INQUIRY SECTION              -->
    <!-- ========================================== -->
    <section class="py-5 bg-light" id="inquiry">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-lg-8 col-xl-7">
                    <div class="text-center mb-4">
                        <span class="section-tag">Questions & Assistance</span>
                        <h2 class="section-title">Send Us an Inquiry</h2>
                        <p class="section-subtitle">Have questions about gym memberships, personal training packages, or scheduling a walkthrough? Drop us a message and our team will get back to you today.</p>
                    </div>

                    <div class="card card-custom p-4 p-md-5 shadow-sm border-0">
                        <form id="publicContactForm">
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Full Name <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-user"></i></span>
                                    <input type="text" class="form-control form-control-custom border-start-0 ps-0" placeholder="e.g. Kasun Silva" required>
                                </div>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold small">Email Address <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-envelope"></i></span>
                                        <input type="email" class="form-control form-control-custom border-start-0 ps-0" placeholder="kasun@gmail.com" required>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold small">Phone Number <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-phone"></i></span>
                                        <input type="tel" class="form-control form-control-custom border-start-0 ps-0" placeholder="077 123 4567" required>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Interested Service</label>
                                <select class="form-select form-select-custom">
                                    <option value="membership">Gym Membership Package</option>
                                    <option value="pt">Personal Training Coaching</option>
                                    <option value="classes">Group Workout Classes</option>
                                    <option value="other">General Inquiry / Gym Tour</option>
                                </select>
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-semibold small">Your Message / Special Requirements</label>
                                <textarea class="form-control form-control-custom" rows="3" placeholder="Tell us about your fitness targets, preferred workout times, or questions..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-cta-primary w-100 justify-content-center py-3 fs-6">
                                <i class="fa-solid fa-paper-plane me-2"></i> Submit Inquiry
                            </button>
                            <div class="d-flex justify-content-center gap-4 mt-3 text-muted small">
                                <span><i class="fa-solid fa-shield-check text-success me-1"></i> Data Kept Confidential</span>
                                <span><i class="fa-solid fa-bolt text-warning me-1"></i> Fast 2-Hour Reply</span>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================================== -->
    <!-- 9. FOOTER SECTION (Location, Hours, Portals)-->
    <!-- ========================================== -->
    <footer class="landing-footer" id="contact">
        <div class="container">
            <div class="row g-4">
                <!-- Column 1: Brand & Bio -->
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="navbar-brand-logo">
                            <i class="fa-solid fa-dumbbell"></i>
                        </div>
                        <h4 class="text-white fw-bold mb-0"><?= APP_NAME ?></h4>
                    </div>
                    <p class="pe-lg-3" style="color: #cbd5e1; font-size: 0.92rem; line-height: 1.6;">
                        FitTrack is an enterprise-grade Gym Management & Operations Platform blending robust software engineering with modern fitness industry standards.
                    </p>
                    <div class="d-flex gap-3 mt-3 text-light fs-5">
                        <a href="#" class="text-secondary hover-primary"><i class="fa-brands fa-facebook"></i></a>
                        <a href="#" class="text-secondary hover-primary"><i class="fa-brands fa-instagram"></i></a>
                        <a href="#" class="text-secondary hover-primary"><i class="fa-brands fa-whatsapp"></i></a>
                        <a href="#" class="text-secondary hover-primary"><i class="fa-brands fa-youtube"></i></a>
                    </div>
                </div>

                <!-- Column 2: Quick Links -->
                <div class="col-6 col-lg-2 col-md-6 mb-3">
                    <h6 class="text-white fw-bold mb-3"><i class="fa-solid fa-compass text-primary me-2"></i>Navigation</h6>
                    <a href="#home" class="footer-link">Home</a>
                    <a href="#facilities" class="footer-link">Facilities</a>
                    <a href="#plans" class="footer-link">Membership Plans</a>
                    <a href="#classes" class="footer-link">Class Schedule</a>
                    <a href="#trainers" class="footer-link">Trainers</a>
                    <a href="#bmi" class="footer-link">BMI Calculator</a>
                    <a href="<?= BASE_URL ?>/views/auth/login.php" class="footer-link"><i class="fa-solid fa-shield-halved me-1 text-primary"></i> Staff Login</a>
                </div>

                <!-- Column 3: Contact Details & Location -->
                <div class="col-12 col-lg-4 col-md-6 mb-3">
                    <h6 class="text-white fw-bold mb-3"><i class="fa-solid fa-location-dot text-primary me-2"></i>Visit & Contact Us</h6>
                    
                    <div class="footer-contact-item">
                        <div class="footer-contact-icon">
                            <i class="fa-solid fa-map-location-dot"></i>
                        </div>
                        <div>
                            <div class="small text-white fw-semibold">Gym Location</div>
                            <div style="color: #cbd5e1; font-size: 0.9rem;"><?= e($gymSettings['gym_address']) ?></div>
                        </div>
                    </div>

                    <div class="footer-contact-item">
                        <div class="footer-contact-icon">
                            <i class="fa-solid fa-phone-volume"></i>
                        </div>
                        <div>
                            <div class="small text-white fw-semibold">Direct Hotline</div>
                            <a href="tel:<?= preg_replace('/[^0-9+]/', '', $gymSettings['gym_phone']) ?>" class="text-decoration-none fw-bold" style="color: #ff8a65; font-size: 0.95rem;">
                                <?= e($gymSettings['gym_phone']) ?>
                            </a>
                        </div>
                    </div>

                    <div class="footer-contact-item">
                        <div class="footer-contact-icon">
                            <i class="fa-solid fa-envelope"></i>
                        </div>
                        <div>
                            <div class="small text-white fw-semibold">Email Support</div>
                            <a href="mailto:<?= e($gymSettings['gym_email']) ?>" class="text-decoration-none" style="color: #cbd5e1; font-size: 0.9rem;">
                                <?= e($gymSettings['gym_email']) ?>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Column 4: Operating Hours -->
                <div class="col-12 col-lg-3 col-md-6 mb-3">
                    <h6 class="text-white fw-bold mb-3"><i class="fa-solid fa-clock text-primary me-2"></i>Operating Hours</h6>
                    
                    <div class="p-3 rounded-3 mb-3" style="background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08);">
                        <div class="d-flex justify-content-between mb-2 pb-2 border-bottom border-secondary border-opacity-25" style="font-size: 0.88rem;">
                            <span style="color: #94a3b8;">Mon – Fri</span>
                            <strong class="text-white">5:30 AM – 10:00 PM</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2 pb-2 border-bottom border-secondary border-opacity-25" style="font-size: 0.88rem;">
                            <span style="color: #94a3b8;">Sat – Sun</span>
                            <strong class="text-white">6:00 AM – 8:00 PM</strong>
                        </div>
                        <div class="d-flex justify-content-between" style="font-size: 0.88rem;">
                            <span style="color: #94a3b8;">Public Holidays</span>
                            <strong class="text-white">7:00 AM – 5:00 PM</strong>
                        </div>
                    </div>

                    <span class="badge bg-success-subtle text-success p-2 w-100 text-center">
                        <i class="fa-solid fa-circle-dot me-1"></i> Gym Currently Open for Workouts
                    </span>
                </div>
            </div>

            <div class="footer-bottom d-flex flex-wrap justify-content-between align-items-center">
                <div>
                    &copy; <?= date('Y') ?> <strong><?= APP_NAME ?></strong> – Smart Gym Operations Platform. All rights reserved.
                </div>
                <div class="small mt-2 mt-sm-0" style="color: #94a3b8;">
                    Built for CST 226-2 Web Application Development
                </div>
            </div>
        </div>
    </footer>

    <!-- Floating Back to Top Button -->
    <button id="backToTop" class="back-to-top" title="Back to Top">
        <i class="fa-solid fa-arrow-up"></i>
    </button>

    <!-- ========================================== -->
    <!-- 10. PLAN INQUIRY MODAL                     -->
    <!-- ========================================== -->
    <div class="modal fade" id="inquiryModal" tabindex="-1" aria-labelledby="inquiryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold" id="inquiryModalLabel">
                        <i class="fa-solid fa-bolt text-primary me-2"></i>Inquire Membership Package
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-toggle="modal"></button>
                </div>
                <form id="planInquiryForm">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Selected Package</label>
                            <input type="text" id="inquiryPlanName" class="form-control form-control-custom bg-light" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Your Full Name</label>
                            <input type="text" class="form-control form-control-custom" placeholder="Kasun Perera" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Phone / WhatsApp Number</label>
                            <input type="tel" class="form-control form-control-custom" placeholder="077 123 4567" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Preferred Start Date</label>
                            <input type="date" class="form-control form-control-custom" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-cta-primary">
                            <i class="fa-solid fa-check me-1"></i> Confirm & Submit
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle & SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Landing Page Interactive JS -->
    <script src="<?= BASE_URL ?>/assets/js/landing.js"></script>
</body>
</html>
