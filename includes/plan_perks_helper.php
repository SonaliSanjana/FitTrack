<?php
/**
 * FitTrack - Predefined Plan Perks & Benefits Helper
 * Renders a modern, responsive, and interactive Benefits Picker UI
 */

$predefinedBenefits = [
    'Gym Access & Facilities' => [
        ['name' => 'Full Gym Floor Access', 'icon' => 'fa-dumbbell', 'color' => '#ff5722'],
        ['name' => 'Cardio & Free Weights Zone', 'icon' => 'fa-heart-pulse', 'color' => '#e11d48'],
        ['name' => '24/7 Unlimited Gym Access', 'icon' => 'fa-clock', 'color' => '#2563eb'],
        ['name' => 'Locker Room & Hot Shower Access', 'icon' => 'fa-shower', 'color' => '#0891b2'],
        ['name' => 'Sauna & Steam Bath Access', 'icon' => 'fa-temperature-arrow-up', 'color' => '#d97706'],
        ['name' => 'VIP Lounge & Relaxation Zone', 'icon' => 'fa-couch', 'color' => '#7c3aed'],
        ['name' => 'Complimentary Towel Service', 'icon' => 'fa-rug', 'color' => '#059669'],
    ],
    'Training & Guidance' => [
        ['name' => 'Free Initial Fitness Assessment', 'icon' => 'fa-clipboard-check', 'color' => '#10b981'],
        ['name' => 'Personal Trainer Consultation (1 Session)', 'icon' => 'fa-user-tie', 'color' => '#f59e0b'],
        ['name' => 'Customized Workout Routine Plan', 'icon' => 'fa-file-lines', 'color' => '#6366f1'],
        ['name' => 'Diet & Nutritional Guide', 'icon' => 'fa-apple-whole', 'color' => '#84cc16'],
        ['name' => 'Unlimited Group Fitness Classes', 'icon' => 'fa-users', 'color' => '#ec4899'],
        ['name' => 'Monthly InBody Composition Scan', 'icon' => 'fa-chart-pie', 'color' => '#14b8a6'],
    ],
    'VIP Perks & Discounts' => [
        ['name' => 'Monthly Free Guest Passes (2 Passes)', 'icon' => 'fa-ticket', 'color' => '#8b5cf6'],
        ['name' => '10% Discount on Supplements & Bar', 'icon' => 'fa-percent', 'color' => '#f97316'],
        ['name' => 'Priority Group Class Booking', 'icon' => 'fa-star', 'color' => '#eab308'],
    ]
];

function renderPlanBenefitsPicker(string $currentFeatures = ''): void {
    global $predefinedBenefits;
    ?>
    <style>
        .perks-picker-wrapper {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.02);
        }
        .perks-category-header {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #64748b;
            margin-top: 1.25rem;
            margin-bottom: 0.75rem;
        }
        .perks-category-header:first-of-type {
            margin-top: 0;
        }
        .perks-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 0.75rem;
            margin-bottom: 0.5rem;
        }
        .perk-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            cursor: pointer;
            user-select: none;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }
        .perk-card:hover {
            background: #ffffff;
            border-color: #cbd5e1;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }
        .perk-card.active {
            background: #fff7ed;
            border-color: #ff5722;
            box-shadow: 0 4px 14px rgba(255, 87, 34, 0.12);
        }
        .perk-card-left {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-width: 0;
        }
        .perk-icon-badge {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            color: #475569;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }
        .perk-card.active .perk-icon-badge {
            background: #ff5722;
            border-color: #ff5722;
            color: #ffffff;
        }
        .perk-label {
            font-size: 0.85rem;
            font-weight: 500;
            color: #1e293b;
            line-height: 1.3;
            white-space: normal;
        }
        .perk-card.active .perk-label {
            font-weight: 600;
            color: #c2410c;
        }
        .perk-switch-indicator {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            border: 1.5px solid #cbd5e1;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            color: transparent;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }
        .perk-card.active .perk-switch-indicator {
            background: #ff5722;
            border-color: #ff5722;
            color: #ffffff;
        }
        
        /* Selected Active Perks Container & Pills */
        .selected-perks-panel {
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            padding: 1.25rem 1.25rem;
            margin-top: 1.5rem;
        }
        .selected-perks-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.65rem;
            min-height: 38px;
            align-items: center;
        }
        .selected-perk-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.45rem 0.85rem;
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 50rem;
            font-size: 0.84rem;
            font-weight: 600;
            color: #1e293b;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
            transition: all 0.2s ease;
            animation: perkPopIn 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .selected-perk-pill:hover {
            border-color: #cbd5e1;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.07);
        }
        .selected-perk-pill .pill-check-icon {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #10b981;
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.65rem;
            flex-shrink: 0;
        }
        .selected-perk-pill .btn-del-perk {
            border: none;
            background: #f1f5f9;
            color: #64748b;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            cursor: pointer;
            transition: all 0.15s ease;
            margin-left: 0.25rem;
            padding: 0;
            outline: none;
            line-height: 1;
        }
        .selected-perk-pill .btn-del-perk:hover {
            background: #ef4444;
            color: #ffffff;
            transform: scale(1.1);
        }
        @keyframes perkPopIn {
            0% { opacity: 0; transform: scale(0.85); }
            100% { opacity: 1; transform: scale(1); }
        }
    </style>

    <div class="col-12">
        <label class="form-label fw-bold d-flex justify-content-between align-items-center mb-2">
            <span><i class="fa-solid fa-sparkles text-warning me-1"></i> Included Plan Features & Benefits</span>
            <span class="text-muted fw-normal small">Toggle perks to include in this membership package</span>
        </label>

        <!-- Hidden input syncing final comma-separated features for POST -->
        <input type="hidden" id="features" name="features" value="<?= e($currentFeatures) ?>">

        <div class="perks-picker-wrapper">
            <!-- Categorized Predefined Perks Grid -->
            <?php foreach ($predefinedBenefits as $category => $perks): ?>
                <div class="perks-category-header">
                    <span><?= e($category) ?></span>
                </div>
                <div class="perks-grid">
                    <?php foreach ($perks as $p): ?>
                        <div class="perk-card" data-benefit="<?= e($p['name']) ?>">
                            <div class="perk-card-left">
                                <div class="perk-icon-badge">
                                    <i class="fa-solid <?= e($p['icon']) ?>"></i>
                                </div>
                                <div class="perk-label"><?= e($p['name']) ?></div>
                            </div>
                            <div class="perk-switch-indicator">
                                <i class="fa-solid fa-check"></i>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

            <!-- Add Custom Benefit Section -->
            <div class="pt-3 mt-3 border-top">
                <label for="custom_benefit_input" class="form-label text-secondary small fw-bold mb-2">
                    <i class="fa-solid fa-plus-circle text-primary me-1"></i> Add Custom / Special Perk (Optional):
                </label>
                <div class="input-group" style="max-width: 540px;">
                    <input type="text" id="custom_benefit_input" class="form-control form-control-custom" placeholder="e.g. Free 1kg Whey Protein Tub, Swimming Pool Access...">
                    <button type="button" id="btn_add_custom_benefit" class="btn btn-primary px-3 fw-medium">
                        <i class="fa-solid fa-plus me-1"></i> Add Perk
                    </button>
                </div>
            </div>

            <!-- Active Selected Perks Summary Box -->
            <div class="selected-perks-panel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold text-dark small d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center bg-success text-white rounded-circle" style="width: 20px; height: 20px; font-size: 0.7rem;">
                            <i class="fa-solid fa-check"></i>
                        </span>
                        Active Selected Perks (<span id="selected_count" class="badge bg-primary text-white rounded-pill px-2">0</span>)
                    </span>
                    <button type="button" id="btn_clear_benefits" class="btn btn-link text-danger text-decoration-none p-0 small fw-medium" style="font-size: 0.8rem;">
                        <i class="fa-solid fa-trash-can me-1"></i> Clear All
                    </button>
                </div>

                <div id="selected_benefits_container" class="selected-perks-list">
                    <!-- Populated dynamically via JS -->
                </div>
                <div id="no_benefits_hint" class="text-muted small py-2 d-none">
                    <i class="fa-solid fa-circle-info me-1"></i> No perks selected yet. Click any card above or type a custom perk to include it.
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const hiddenInput = document.getElementById('features');
        const perkCards = document.querySelectorAll('.perk-card');
        const container = document.getElementById('selected_benefits_container');
        const countBadge = document.getElementById('selected_count');
        const emptyHint = document.getElementById('no_benefits_hint');
        const customInput = document.getElementById('custom_benefit_input');
        const addCustomBtn = document.getElementById('btn_add_custom_benefit');
        const clearBtn = document.getElementById('btn_clear_benefits');

        let selectedPerks = [];

        // Parse initial value from hidden input
        if (hiddenInput && hiddenInput.value.trim()) {
            selectedPerks = hiddenInput.value.split(',').map(s => s.trim()).filter(s => s.length > 0);
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function syncState() {
            hiddenInput.value = selectedPerks.join(', ');
            countBadge.textContent = selectedPerks.length;

            // Update card active classes
            perkCards.forEach(card => {
                const name = card.getAttribute('data-benefit');
                if (selectedPerks.includes(name)) {
                    card.classList.add('active');
                } else {
                    card.classList.remove('active');
                }
            });

            // Render selected pills
            container.innerHTML = '';
            if (selectedPerks.length === 0) {
                emptyHint.classList.remove('d-none');
            } else {
                emptyHint.classList.add('d-none');
                selectedPerks.forEach(perk => {
                    const pill = document.createElement('div');
                    pill.className = 'selected-perk-pill';
                    pill.innerHTML = `
                        <span class="pill-check-icon"><i class="fa-solid fa-check"></i></span>
                        <span>${escapeHtml(perk)}</span>
                        <button type="button" class="btn-del-perk" title="Remove perk" data-perk="${escapeHtml(perk)}">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    `;
                    container.appendChild(pill);
                });
            }
        }

        function addPerk(name) {
            const trimmed = name.trim();
            if (trimmed && !selectedPerks.includes(trimmed)) {
                selectedPerks.push(trimmed);
                syncState();
            }
        }

        function removePerk(name) {
            selectedPerks = selectedPerks.filter(p => p !== name);
            syncState();
        }

        // Toggle card click
        perkCards.forEach(card => {
            card.addEventListener('click', function() {
                const name = this.getAttribute('data-benefit');
                if (selectedPerks.includes(name)) {
                    removePerk(name);
                } else {
                    addPerk(name);
                }
            });
        });

        // Remove perk from pill button
        container.addEventListener('click', function(e) {
            const delBtn = e.target.closest('.btn-del-perk');
            if (delBtn) {
                const perkName = delBtn.getAttribute('data-perk');
                removePerk(perkName);
            }
        });

        // Add custom perk
        function handleCustomAdd() {
            const val = customInput.value.trim();
            if (val) {
                if (val.includes(',')) {
                    val.split(',').forEach(item => addPerk(item));
                } else {
                    addPerk(val);
                }
                customInput.value = '';
                customInput.focus();
            }
        }

        addCustomBtn.addEventListener('click', handleCustomAdd);
        customInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                handleCustomAdd();
            }
        });

        // Clear all
        clearBtn.addEventListener('click', function() {
            selectedPerks = [];
            syncState();
        });

        // Initial sync
        syncState();
    });
    </script>
    <?php
}
