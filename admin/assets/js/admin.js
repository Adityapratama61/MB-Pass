// ========================================
// SIDEBAR TOGGLE
// ========================================
const sidebar = document.getElementById('sidebar');
const sidebarToggleMobile = document.getElementById('sidebarToggleMobile');

if (sidebarToggleMobile) {
    sidebarToggleMobile.addEventListener('click', () => {
        sidebar.classList.toggle('show');
    });
}

// Close sidebar when clicking outside on mobile
document.addEventListener('click', (e) => {
    if (window.innerWidth <= 1024) {
        if (!sidebar.contains(e.target) && !sidebarToggleMobile.contains(e.target)) {
            sidebar.classList.remove('show');
        }
    }
});

// ========================================
// NOTIFICATION DROPDOWN
// ========================================
const notificationBtn = document.getElementById('notificationBtn');
const notificationDropdown = document.getElementById('notificationDropdown');

if (notificationBtn) {
    notificationBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        notificationDropdown.classList.toggle('show');
        // Close user dropdown if open
        if (userDropdown) {
            userDropdown.classList.remove('show');
        }
    });
}

// ========================================
// USER MENU DROPDOWN
// ========================================
const userMenuBtn = document.getElementById('userMenuBtn');
const userDropdown = document.getElementById('userDropdown');

if (userMenuBtn) {
    userMenuBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        userDropdown.classList.toggle('show');
        // Close notification dropdown if open
        if (notificationDropdown) {
            notificationDropdown.classList.remove('show');
        }
    });
}

// Close dropdowns when clicking outside
document.addEventListener('click', () => {
    if (notificationDropdown) {
        notificationDropdown.classList.remove('show');
    }
    if (userDropdown) {
        userDropdown.classList.remove('show');
    }
});

// ========================================
// LOGOUT MODAL
// ========================================
const logoutModal = document.createElement('div');
logoutModal.className = 'logout-modal';
logoutModal.id = 'logoutModal';
logoutModal.innerHTML = `
    <div class="logout-box">
        <i class="fa fa-sign-out logout-icon"></i>
        <h3>Keluar dari Admin Panel?</h3>
        <p>Anda akan logout dari sistem administrasi.</p>
        <div class="logout-actions">
            <button class="btn-cancel" id="cancelLogout">Batal</button>
            <a href="../auth/logout.php" class="btn-logout">Ya, Keluar</a>
        </div>
    </div>
`;
document.body.appendChild(logoutModal);

// Show logout modal
const logoutBtns = document.querySelectorAll('#logoutBtnSidebar, #logoutBtnHeader');
logoutBtns.forEach(btn => {
    btn.addEventListener('click', (e) => {
        e.preventDefault();
        logoutModal.classList.add('show');
    });
});

// Cancel logout
const cancelLogout = document.getElementById('cancelLogout');
if (cancelLogout) {
    cancelLogout.addEventListener('click', () => {
        logoutModal.classList.remove('show');
    });
}

// Close modal when clicking outside
logoutModal.addEventListener('click', (e) => {
    if (e.target === logoutModal) {
        logoutModal.classList.remove('show');
    }
});

// ========================================
// MARK NOTIFICATIONS AS READ
// ========================================
const markReadBtn = document.querySelector('.mark-read');
if (markReadBtn) {
    markReadBtn.addEventListener('click', () => {
        // AJAX call to mark all notifications as read
        fetch('includes/mark_notifications_read.php', {
            method: 'POST'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Remove unread class from all notifications
                document.querySelectorAll('.notification-item.unread').forEach(item => {
                    item.classList.remove('unread');
                });
                // Update badge
                const badge = document.querySelector('.notification-badge');
                if (badge) {
                    badge.style.display = 'none';
                }
            }
        });
    });
}

// ========================================
// AUTO-HIDE ALERTS
// ========================================
const alerts = document.querySelectorAll('.alert');
alerts.forEach(alert => {
    setTimeout(() => {
        alert.style.opacity = '0';
        setTimeout(() => {
            alert.remove();
        }, 300);
    }, 5000);
});

// ========================================
// CONFIRM DELETE
// ========================================
const deleteButtons = document.querySelectorAll('.btn-delete');
deleteButtons.forEach(btn => {
    btn.addEventListener('click', (e) => {
        if (!confirm('Apakah Anda yakin ingin menghapus data ini?')) {
            e.preventDefault();
        }
    });
});

// ========================================
// TOOLTIP INITIALIZATION
// ========================================
const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
if (tooltipTriggerList.length > 0 && typeof bootstrap !== 'undefined') {
    const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));
}

// ========================================
// FORM VALIDATION HELPER
// ========================================
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;

    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;

    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            isValid = false;
            field.classList.add('is-invalid');
        } else {
            field.classList.remove('is-invalid');
        }
    });

    return isValid;
}

// ========================================
// TABLE SEARCH FUNCTIONALITY
// ========================================
const searchInput = document.querySelector('.table-search');
if (searchInput) {
    searchInput.addEventListener('keyup', function() {
        const searchTerm = this.value.toLowerCase();
        const tableRows = document.querySelectorAll('tbody tr');

        tableRows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    });
}

// ========================================
// NUMBER FORMATTING
// ========================================
function formatNumber(num) {
    return new Intl.NumberFormat('id-ID').format(num);
}

function formatCurrency(num) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(num);
}

// ========================================
// DATE FORMATTING
// ========================================
function formatDate(dateString) {
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('id-ID', options);
}

// ========================================
// LOADING STATE HELPER
// ========================================
function showLoading(element) {
    if (!element) return;
    element.disabled = true;
    element.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Loading...';
}

function hideLoading(element, originalText) {
    if (!element) return;
    element.disabled = false;
    element.innerHTML = originalText;
}

// ========================================
// COPY TO CLIPBOARD
// ========================================
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Berhasil disalin ke clipboard!', 'success');
    }).catch(err => {
        console.error('Failed to copy:', err);
    });
}

// ========================================
// TOAST NOTIFICATION
// ========================================
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.style.cssText = `
        position: fixed;
        top: 90px;
        right: 30px;
        background: ${type === 'success' ? '#16a34a' : type === 'error' ? '#ef4444' : '#3b82f6'};
        color: white;
        padding: 15px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 10000;
        animation: slideIn 0.3s ease;
    `;
    toast.innerHTML = `
        <i class="fa fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        <span style="margin-left: 10px;">${message}</span>
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Add animation styles
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(400px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(400px);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);

// ========================================
// INITIALIZE
// ========================================
document.addEventListener('DOMContentLoaded', () => {
    console.log('Admin Dashboard Loaded');
});
