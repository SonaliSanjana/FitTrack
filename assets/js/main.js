/**
 * FitTrack - Main JavaScript Utilities & UI Interactions
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Mobile Sidebar Toggle & Backdrop
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.querySelector('.app-sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');

    function toggleSidebar() {
        if (sidebar) {
            sidebar.classList.toggle('show');
        }
        if (backdrop) {
            backdrop.classList.toggle('show');
        }
    }

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', toggleSidebar);
    }

    if (backdrop) {
        backdrop.addEventListener('click', toggleSidebar);
    }

    // 2. Initialize Bootstrap Tooltips & Popovers
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // 3. Auto-dismiss alerts after 5 seconds
    const autoAlerts = document.querySelectorAll('.alert-dismissible');
    autoAlerts.forEach(function (alert) {
        setTimeout(function () {
            try {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                bsAlert.close();
            } catch (e) {}
        }, 5000);
    });

    // 4. Live Real-Time Date & Clock in Navbar
    function updateNavbarClock() {
        const dateEl = document.getElementById('navLiveDate');
        const timeEl = document.getElementById('navLiveTime');
        if (!dateEl && !timeEl) return;

        const now = new Date();

        if (dateEl) {
            const dateOptions = { weekday: 'short', month: 'short', day: '2-digit', year: 'numeric' };
            dateEl.textContent = now.toLocaleDateString('en-US', dateOptions);
        }

        if (timeEl) {
            const timeOptions = { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true };
            timeEl.textContent = now.toLocaleTimeString('en-US', timeOptions);
        }
    }

    if (document.getElementById('navLiveTime') || document.getElementById('navLiveDate')) {
        updateNavbarClock();
        setInterval(updateNavbarClock, 1000);
    }
});

/**
 * Universal Confirmation Dialog using SweetAlert2
 * 
 * @param {string} message - Message text
 * @param {Function} onConfirm - Callback if user confirms
 * @param {string} title - Optional title
 */
function confirmAction(message, onConfirm, title = 'Are you sure?') {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: title,
            text: message || 'This action cannot be undone!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ff5722',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, proceed',
            cancelButtonText: 'Cancel',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed && typeof onConfirm === 'function') {
                onConfirm();
            }
        });
    } else {
        if (confirm(message || 'Are you sure you want to proceed?')) {
            if (typeof onConfirm === 'function') {
                onConfirm();
            }
        }
    }
}

/**
 * Confirm deletion helper for forms or links
 */
function confirmDelete(urlOrForm, itemName = 'this item') {
    confirmAction(`Are you sure you want to delete ${itemName}? This record will be permanently removed.`, function() {
        if (typeof urlOrForm === 'string') {
            window.location.href = urlOrForm;
        } else if (urlOrForm instanceof HTMLFormElement) {
            urlOrForm.submit();
        }
    }, 'Delete Confirmation');
}
