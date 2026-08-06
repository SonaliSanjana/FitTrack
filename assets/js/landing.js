/**
 * FitTrack - Public Landing Page Interactive JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Sticky Navbar Scroll Effect
    const navbar = document.querySelector('.landing-navbar');
    const backToTopBtn = document.getElementById('backToTop');

    window.addEventListener('scroll', function () {
        if (window.scrollY > 40) {
            navbar?.classList.add('scrolled');
        } else {
            navbar?.classList.remove('scrolled');
        }

        if (window.scrollY > 400) {
            backToTopBtn?.classList.add('show');
        } else {
            backToTopBtn?.classList.remove('show');
        }
    });

    // 2. Back to Top Button Click
    backToTopBtn?.addEventListener('click', function () {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // 3. Interactive BMI Calculator
    const bmiForm = document.getElementById('bmiForm');
    const heightInput = document.getElementById('bmiHeight');
    const weightInput = document.getElementById('bmiWeight');
    const bmiValueEl = document.getElementById('bmiValue');
    const bmiStatusBadge = document.getElementById('bmiStatusBadge');
    const bmiAdviceEl = document.getElementById('bmiAdvice');
    const bmiRecommendedPlan = document.getElementById('bmiRecommendedPlan');

    // Prevent negative numbers and invalid characters in BMI inputs
    [heightInput, weightInput].forEach(input => {
        if (!input) return;
        input.addEventListener('keydown', function (e) {
            if (e.key === '-' || e.key === '+' || e.key === 'e' || e.key === 'E') {
                e.preventDefault();
            }
        });
        input.addEventListener('input', function () {
            if (this.value !== '' && parseFloat(this.value) <= 0) {
                this.value = '';
            }
        });
    });

    if (bmiForm) {
        bmiForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const heightCm = parseFloat(heightInput.value);
            const weightKg = parseFloat(weightInput.value);

            if (!heightCm || heightCm <= 0 || !weightKg || weightKg <= 0) {
                alert('Please enter valid positive numbers greater than 0 for both height and weight.');
                return;
            }

            if (heightCm < 30 || heightCm > 300) {
                alert('Please enter a realistic height between 30 cm and 300 cm.');
                return;
            }

            if (weightKg < 10 || weightKg > 500) {
                alert('Please enter a realistic weight between 10 kg and 500 kg.');
                return;
            }

            const heightM = heightCm / 100;
            const bmi = weightKg / (heightM * heightM);
            const formattedBmi = bmi.toFixed(1);

            bmiValueEl.textContent = formattedBmi;

            let status = '';
            let badgeBg = '';
            let textColor = '#fff';
            let advice = '';
            let plan = '';

            if (bmi < 18.5) {
                status = 'Underweight';
                badgeBg = '#f59e0b';
                advice = 'You may need to build lean muscle mass. Our trainers recommend heavy strength training combined with a high-protein nutrition plan.';
                plan = 'Quarterly Power or Monthly Standard';
            } else if (bmi >= 18.5 && bmi <= 24.9) {
                status = 'Normal / Healthy Weight';
                badgeBg = '#10b981';
                advice = 'Great job! Your body weight is in the optimal healthy range. Focus on cardiovascular fitness, strength endurance, and flexibility.';
                plan = 'Half-Year Elite or Annual VIP Platinum';
            } else if (bmi >= 25 && bmi <= 29.9) {
                status = 'Overweight';
                badgeBg = '#f97316';
                advice = 'Consider targeted fat loss and high-intensity interval training (HIIT). Group CrossFit and Zumba classes will accelerate your results.';
                plan = 'Half-Year Elite with Group Classes';
            } else {
                status = 'Obese';
                badgeBg = '#ef4444';
                advice = 'A structured, progressive workout program guided by a certified Personal Trainer with customized diet guidance is highly recommended.';
                plan = 'Annual VIP Platinum (Includes 5 Free PT Sessions)';
            }

            bmiStatusBadge.textContent = status;
            bmiStatusBadge.style.backgroundColor = badgeBg;
            bmiStatusBadge.style.color = textColor;
            bmiStatusBadge.classList.remove('d-none');

            if (bmiAdviceEl) bmiAdviceEl.textContent = advice;
            if (bmiRecommendedPlan) bmiRecommendedPlan.textContent = 'Recommended: ' + plan;
        });
    }

    // 4. Class Day Filter Tabs
    const filterButtons = document.querySelectorAll('.class-filter-btn');
    const classCards = document.querySelectorAll('.class-card-item');

    filterButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            filterButtons.forEach(b => {
                b.classList.remove('btn-primary-custom');
                b.classList.add('btn-outline-secondary');
            });
            this.classList.remove('btn-outline-secondary');
            this.classList.add('btn-primary-custom');

            const filterDay = this.getAttribute('data-day');

            classCards.forEach(card => {
                const cardDay = card.getAttribute('data-day');
                if (filterDay === 'all' || cardDay === filterDay) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    });

    // 5. Inquire Plan Modal Autofill
    const joinButtons = document.querySelectorAll('.btn-select-plan');
    const modalPlanInput = document.getElementById('inquiryPlanName');

    joinButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const planName = this.getAttribute('data-plan-name');
            if (modalPlanInput) {
                modalPlanInput.value = planName || '';
            }
        });
    });

    // 6. Contact & Inquiry Form Simulation
    const contactForm = document.getElementById('publicContactForm');
    const inquiryForm = document.getElementById('planInquiryForm');

    function handleSubmission(form, successMessage) {
        if (!form) return;
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Message Received!',
                    text: successMessage,
                    confirmButtonColor: '#ff5722'
                });
            } else {
                alert(successMessage);
            }
            form.reset();
            const modalEl = document.getElementById('inquiryModal');
            if (modalEl && typeof bootstrap !== 'undefined') {
                const modal = bootstrap.Modal.getInstance(modalEl);
                modal?.hide();
            }
        });
    }

    handleSubmission(contactForm, 'Thank you for reaching out to FitTrack! Our front desk team will contact you shortly.');
    handleSubmission(inquiryForm, 'Your membership inquiry has been registered. We look forward to welcoming you!');
});
