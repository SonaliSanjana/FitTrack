<?php
/**
 * FitTrack - Member Smart ID Badge / Printable Membership Card
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_CLASSES . '/Member.php';

requireRole(['Admin', 'Receptionist']);

$memberId = (int) ($_GET['id'] ?? 0);
$member = Member::getProfile($memberId);

if (!$member) {
    setFlash('danger', 'Member not found.');
    redirect('views/members/index.php');
}

$pageTitle = 'Membership Card - ' . $member['first_name'] . ' ' . $member['last_name'];

$photoUrl = BASE_URL . '/assets/img/avatar.svg';
if (!empty($member['profile_photo']) && $member['profile_photo'] !== 'default_member.png' && file_exists(PATH_UPLOADS . '/members/' . $member['profile_photo'])) {
    $photoUrl = BASE_URL . '/uploads/members/' . $member['profile_photo'];
}

$currentMem = $member['current_membership'] ?? null;
$planName = $currentMem['plan_name'] ?? 'General Member';
$expiryDate = !empty($currentMem['end_date']) ? date('M d, Y', strtotime($currentMem['end_date'])) : 'Ongoing';
$statusClass = ($member['status'] === 'Active') ? 'text-success' : 'text-warning';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --card-width: 380px;
            --card-height: 235px;
            --card-bg: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            --accent-blue: #38bdf8;
            --accent-gold: #f59e0b;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            padding: 30px 15px;
            min-height: 100vh;
        }

        .action-bar {
            max-width: 820px;
            margin: 0 auto 30px auto;
        }

        .cards-wrapper {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 30px;
            max-width: 860px;
            margin: 0 auto;
        }

        /* Membership Card Container */
        .member-card {
            width: var(--card-width);
            height: var(--card-height);
            border-radius: 18px;
            background: var(--card-bg);
            color: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.25), 0 5px 15px rgba(0, 0, 0, 0.15);
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border: 1px solid rgba(255, 255, 255, 0.12);
        }

        /* Decorative holographic & mesh elements */
        .member-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -30%;
            width: 250px;
            height: 250px;
            background: radial-gradient(circle, rgba(56, 189, 248, 0.18) 0%, rgba(37, 99, 235, 0) 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .member-card::after {
            content: '';
            position: absolute;
            bottom: -50%;
            left: -20%;
            width: 220px;
            height: 220px;
            background: radial-gradient(circle, rgba(245, 158, 11, 0.15) 0%, rgba(245, 158, 11, 0) 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        /* Header Elements */
        .card-header-flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            z-index: 2;
        }

        .card-brand {
            display: flex;
            align-items: center;
            gap: 8px;
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.1rem;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .card-brand i {
            color: var(--accent-blue);
            font-size: 1.2rem;
        }

        .card-type-badge {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 4px 10px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: var(--accent-blue);
        }

        /* Body Details */
        .card-body-flex {
            display: flex;
            align-items: center;
            gap: 16px;
            position: relative;
            z-index: 2;
            margin: 5px 0;
        }

        .card-avatar {
            width: 76px;
            height: 76px;
            border-radius: 12px;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.4);
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            background: #ffffff;
            flex-shrink: 0;
        }

        .card-info {
            flex-grow: 1;
            overflow: hidden;
        }

        .card-member-name {
            font-weight: 700;
            font-size: 1.12rem;
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 3px;
        }

        .card-member-code {
            font-family: 'Space Grotesk', monospace;
            font-size: 0.88rem;
            color: var(--accent-blue);
            font-weight: 600;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .card-plan-pill {
            font-size: 0.72rem;
            color: rgba(255, 255, 255, 0.85);
            background: rgba(255, 255, 255, 0.08);
            padding: 2px 8px;
            border-radius: 6px;
            display: inline-block;
        }

        /* Footer / QR / Chip */
        .card-footer-flex {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            position: relative;
            z-index: 2;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 8px;
        }

        .card-meta-item {
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: rgba(255, 255, 255, 0.6);
        }

        .card-meta-value {
            font-size: 0.78rem;
            font-weight: 600;
            color: #ffffff;
        }

        .card-qr-box {
            background: #ffffff;
            padding: 4px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 6px rgba(0,0,0,0.3);
        }

        .card-qr-box img {
            width: 48px;
            height: 48px;
            display: block;
        }

        /* BACK OF CARD */
        .member-card-back {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        }

        .magnetic-strip {
            height: 38px;
            background: #000000;
            width: calc(100% + 40px);
            margin-left: -20px;
            margin-top: 5px;
        }

        .back-rules {
            font-size: 0.62rem;
            color: rgba(255, 255, 255, 0.7);
            line-height: 1.35;
        }

        .signature-box {
            background: rgba(255, 255, 255, 0.9);
            color: #334155;
            font-family: 'Space Grotesk', monospace;
            font-size: 0.75rem;
            padding: 4px 10px;
            border-radius: 4px;
            text-align: right;
            font-style: italic;
        }

        /* PRINT STYLES */
        @media print {
            body {
                background: #ffffff !important;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .cards-wrapper {
                gap: 20px;
                margin-top: 20px;
            }
            .member-card {
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

<div class="action-bar no-print d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-2">
        <a href="<?= BASE_URL ?>/views/members/view.php?id=<?= $member['id'] ?>" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Profile
        </a>
        <a href="<?= BASE_URL ?>/views/members/index.php" class="btn btn-outline-custom">
            <i class="fa-solid fa-users me-1"></i> Member Directory
        </a>
    </div>
    <div class="d-flex align-items-center gap-2">
        <button onclick="window.print()" class="btn btn-primary px-4 shadow-sm">
            <i class="fa-solid fa-print me-1"></i> Print Member Pass (Front & Back)
        </button>
    </div>
</div>

<div class="cards-wrapper">
    <!-- FRONT SIDE -->
    <div>
        <div class="text-center no-print mb-2 small fw-bold text-muted text-uppercase tracking-wider">
            <i class="fa-solid fa-id-card me-1"></i> Card Front Side
        </div>
        <div class="member-card">
            <!-- Header -->
            <div class="card-header-flex">
                <div class="card-brand">
                    <i class="fa-solid fa-dumbbell"></i>
                    <span>FITTRACK <span style="font-weight:300; font-size:0.85rem;">PASS</span></span>
                </div>
                <div class="card-type-badge">
                    <i class="fa-solid fa-shield-halved me-1"></i> <?= e($member['status']) ?>
                </div>
            </div>

            <!-- Body -->
            <div class="card-body-flex">
                <img src="<?= $photoUrl ?>" alt="<?= e($member['first_name']) ?>" class="card-avatar">
                <div class="card-info">
                    <div class="card-member-name"><?= e($member['first_name'] . ' ' . $member['last_name']) ?></div>
                    <div class="card-member-code"><?= e($member['member_code']) ?></div>
                    <div class="card-plan-pill">
                        <i class="fa-solid fa-certificate text-warning me-1"></i> <?= e($planName) ?>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="card-footer-flex">
                <div>
                    <div class="card-meta-item">Valid Thru</div>
                    <div class="card-meta-value"><?= e($expiryDate) ?></div>
                </div>
                <div>
                    <div class="card-meta-item">Member Since</div>
                    <div class="card-meta-value"><?= date('M Y', strtotime($member['joined_date'])) ?></div>
                </div>
                <div class="card-qr-box" title="Scan for attendance">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=<?= urlencode($member['member_code']) ?>" alt="QR Code" onerror="this.src='<?= BASE_URL ?>/assets/img/avatar.svg'">
                </div>
            </div>
        </div>
    </div>

    <!-- BACK SIDE -->
    <div>
        <div class="text-center no-print mb-2 small fw-bold text-muted text-uppercase tracking-wider">
            <i class="fa-solid fa-rotate me-1"></i> Card Back Side
        </div>
        <div class="member-card member-card-back">
            <div class="card-header-flex">
                <span class="small fw-bold text-secondary text-uppercase" style="letter-spacing:1px;">Gym Access Smart Pass</span>
                <span class="small font-monospace text-muted"><?= e($member['member_code']) ?></span>
            </div>

            <div class="magnetic-strip"></div>

            <div class="back-rules">
                • Please present or scan this card at the Smart Kiosk upon entry.<br>
                • Membership is non-transferable and subject to gym code of conduct.<br>
                • In case of emergency, contact: <strong><?= e($member['emergency_contact_phone'] ?: 'Gym Front Desk') ?></strong>
            </div>

            <div class="d-flex align-items-center justify-content-between pt-2 border-top border-secondary-subtle">
                <div>
                    <div class="card-meta-item">Authorized Signature</div>
                    <div class="signature-box mt-1">FITTRACK AUTH</div>
                </div>
                <div class="text-end">
                    <div class="card-meta-item">Gym Hotline</div>
                    <div class="card-meta-value font-monospace" style="font-size:0.75rem;">+94 11 234 5678</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="text-center mt-4 no-print text-muted small">
    <i class="fa-solid fa-circle-info me-1"></i> Tip: Use high-quality card stock or PVC badge printer for best durability. Dimensions comply with standard CR80 ID cards.
</div>

</body>
</html>
