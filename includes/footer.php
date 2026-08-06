<?php
/**
 * FitTrack - Footer Partial
 */
?>
    <!-- Flash Messages (SweetAlert2 or standard Toast) -->
    <?php $flash = getFlash(); if ($flash): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: '<?= e($flash['type'] === 'danger' ? 'error' : $flash['type']) ?>',
                    title: '<?= e($flash['message']) ?>',
                    showConfirmButton: false,
                    timer: 4000,
                    timerProgressBar: true
                });
            }
        });
    </script>
    <?php endif; ?>

    <!-- App Footer -->
    <footer class="app-footer text-center">
        <span>&copy; <?= date('Y') ?> <strong><?= APP_NAME ?></strong> – Smart Gym Management Platform. All rights reserved.</span>
    </footer>

    </div> <!-- Close .main-wrapper -->

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Custom FitTrack JS -->
    <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
