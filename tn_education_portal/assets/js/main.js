// Global Variables
let currentUser = null;

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function () {
    initScrollReveal();
    initAccordion();
    initTabs();
    initPasswordToggle();
    initSearchFilter();
    initFormValidation();
    initRealTimeUpdates();
    initGoogleAuth();
    initLeavePageWarning();
    initLogin();
    initRegistration();
});

// Helper to get Root path
function getRootPath() {
    const isPagesDir = window.location.pathname.includes('/pages/');
    return isPagesDir ? '../' : '';
}

// Helper to get API base path
function getApiPath(endpoint) {
    const isPagesDir = window.location.pathname.includes('/pages/');
    const basePath = isPagesDir ? '../api/' : 'api/';
    return basePath + endpoint;
}

// ==================== AJAX Login ====================
function initLogin() {
    const loginForm = document.getElementById('loginForm');
    if (!loginForm) return;

    loginForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        const submitBtn = loginForm.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<div class="spinner"></div> Logging in...';
        submitBtn.disabled = true;

        const formData = new FormData(loginForm);
        try {
            const response = await fetch(getApiPath('login.php'), {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            if (data.success) {
                showToast('Login successful! Redirecting...', 'success');
                if (data.otp_required) {
                    showOTPModal(data.user_id);
                } else {
                    setTimeout(() => {
                        window.location.href = data.redirect || 'pages/dashboard.php';
                    }, 1000);
                }
            } else {
                showToast(data.message || 'Login failed', 'error');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        } catch (error) {
            showToast('Network error. Please try again.', 'error');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    });
}

// ==================== OTP Verification ====================
function showOTPModal(userId) {
    const modal = document.createElement('div');
    modal.className = 'modal-overlay active';
    modal.id = 'otpModal';
    modal.innerHTML = `
        <div class="modal">
            <div class="modal-header">
                <h3><i class="fas fa-shield-alt"></i> Enter OTP</h3>
            </div>
            <div class="modal-body">
                <p style="margin-bottom: 20px; color: #7f8c8d;">Enter the 6-digit code sent to your email/phone</p>
                <div class="otp-container">
                    <input type="text" class="otp-input" maxlength="1" data-index="0">
                    <input type="text" class="otp-input" maxlength="1" data-index="1">
                    <input type="text" class="otp-input" maxlength="1" data-index="2">
                    <input type="text" class="otp-input" maxlength="1" data-index="3">
                    <input type="text" class="otp-input" maxlength="1" data-index="4">
                    <input type="text" class="otp-input" maxlength="1" data-index="5">
                </div>
                <p style="text-align: center; margin-top: 20px;">
                    <a href="#" onclick="resendOTP(${userId})" style="color: var(--tn-primary);">Resend OTP</a>
                </p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" onclick="verifyOTP(${userId})">Verify</button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);

    const otpInputs = modal.querySelectorAll('.otp-input');
    otpInputs.forEach((input, index) => {
        input.addEventListener('input', function () {
            if (this.value.length === 1 && index < otpInputs.length - 1) {
                otpInputs[index + 1].focus();
            }
        });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && this.value === '' && index > 0) {
                otpInputs[index - 1].focus();
            }
        });
    });
    otpInputs[0].focus();
}

async function verifyOTP(userId) {
    const otpInputs = document.querySelectorAll('.otp-input');
    const otp = Array.from(otpInputs).map(input => input.value).join('');
    if (otp.length !== 6) {
        showToast('Please enter complete OTP', 'warning');
        return;
    }
    try {
        const response = await fetch(getApiPath('verify-otp.php'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId, otp: otp })
        });
        const data = await response.json();
        if (data.success) {
            showToast('OTP verified! Redirecting...', 'success');
            document.getElementById('otpModal').remove();
            setTimeout(() => {
                window.location.href = data.redirect || 'pages/dashboard.php';
            }, 1000);
        } else {
            showToast(data.message || 'Invalid OTP', 'error');
        }
    } catch (error) {
        showToast('Verification failed. Try again.', 'error');
    }
}

async function resendOTP(userId) {
    try {
        const response = await fetch(getApiPath('resend-otp.php'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId })
        });
        const data = await response.json();
        showToast(data.message, data.success ? 'success' : 'error');
    } catch (error) {
        showToast('Failed to resend OTP', 'error');
    }
}

// ==================== Registration ====================
function initRegistration() {
    const registerForm = document.getElementById('registerForm');
    if (!registerForm) return;

    registerForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        if (password !== confirmPassword) {
            showToast('Passwords do not match!', 'error');
            return;
        }
        const submitBtn = registerForm.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<div class="spinner"></div> Creating account...';
        submitBtn.disabled = true;
        const formData = new FormData(registerForm);
        try {
            const response = await fetch(getApiPath('register.php'), {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            if (data.success) {
                showToast('Registration successful! Redirecting to Login...', 'success');
                setTimeout(() => {
                    window.location.replace(getRootPath() + 'index.php');
                }, 1500);
            } else {
                showToast(data.message || 'Registration failed', 'error');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        } catch (error) {
            showToast('Network error. Please try again.', 'error');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    });
}

// ==================== Scroll Reveal Animation ====================
function initScrollReveal() {
    const reveals = document.querySelectorAll('.reveal');
    const revealOnScroll = () => {
        reveals.forEach(element => {
            const windowHeight = window.innerHeight;
            const elementTop = element.getBoundingClientRect().top;
            const revealPoint = 150;
            if (elementTop < windowHeight - revealPoint) {
                element.classList.add('active');
            }
        });
    };
    window.addEventListener('scroll', revealOnScroll);
    revealOnScroll();
}

// ==================== Accordion ====================
function initAccordion() {
    const accordionHeaders = document.querySelectorAll('.accordion-header');
    accordionHeaders.forEach(header => {
        header.addEventListener('click', function () {
            const item = this.parentElement;
            const isActive = item.classList.contains('active');
            document.querySelectorAll('.accordion-item').forEach(i => i.classList.remove('active'));
            if (!isActive) item.classList.add('active');
        });
    });
}

// ==================== Tabs ====================
function initTabs() {
    const tabBtns = document.querySelectorAll('.tab-btn');
    tabBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            const tabId = this.dataset.tab;
            tabBtns.forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            this.classList.add('active');
            document.getElementById(tabId).classList.add('active');
        });
    });
}

// ==================== Password Toggle ====================
function initPasswordToggle() {
    const toggles = document.querySelectorAll('.password-toggle');
    toggles.forEach(toggle => {
        toggle.addEventListener('click', function () {
            const input = this.previousElementSibling;
            input.type = input.type === 'password' ? 'text' : 'password';
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    });
}

// ==================== Search & Filter ====================
function initSearchFilter() {
    const searchInput = document.getElementById('courseSearch') || document.querySelector('.search-box input');
    if (!searchInput) return;
    searchInput.addEventListener('input', function () {
        const query = this.value.toLowerCase();
        document.querySelectorAll('.course-card, .video-card, .book-item, [data-searchable]').forEach(card => {
            const text = card.textContent.toLowerCase();
            card.style.display = text.includes(query) ? '' : 'none';
        });
    });
}

// ==================== Form Validation ====================
function initFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(form => {
        form.addEventListener('submit', function (e) {
            const inputs = form.querySelectorAll('input[required]');
            let valid = true;
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    valid = false;
                    input.classList.add('error');
                    input.style.animation = 'shake 0.5s';
                    setTimeout(() => {
                        input.classList.remove('error');
                        input.style.animation = '';
                    }, 3000);
                }
            });
            if (!valid) {
                e.preventDefault();
                showToast('Please fill all required fields', 'warning');
            }
        });
    });
}

// ==================== Real-time Updates ====================
function initRealTimeUpdates() {
    const updateStatus = async () => {
        try {
            await fetch(getApiPath('update-status.php'), { method: 'POST' });
        } catch (e) { }
    };
    updateStatus();
    setInterval(updateStatus, 60000);

    // Update notifications if on dashboard
    if (document.querySelector('.notification-badge')) {
        setInterval(async () => {
            try {
                const response = await fetch(getApiPath('notification-count.php'));
                const data = await response.json();
                if (data.success) {
                    const badge = document.querySelector('.notification-badge');
                    if (badge) {
                        badge.textContent = data.count > 0 ? data.count : '';
                        badge.style.display = data.count > 0 ? 'block' : 'none';
                    }
                }
            } catch (e) { }
        }, 30000);
    }
}

// ==================== UI Utilities ====================
function showToast(message, type = 'info') {
    let container = document.getElementById('toastContainer') || document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <i class="fas ${getIconForType(type)}"></i>
        <span>${message}</span>
        <button class="toast-close" onclick="this.parentElement.remove()">&times;</button>
    `;
    container.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '1';
        toast.style.transform = 'translateY(0)';
    }, 10);
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-20px)';
        setTimeout(() => toast.remove(), 500);
    }, 5000);
}

function getIconForType(type) {
    const icons = { 'success': 'fa-check-circle', 'error': 'fa-times-circle', 'warning': 'fa-exclamation-triangle' };
    return icons[type] || 'fa-info-circle';
}

function formatTime(timestamp) {
    if (!timestamp) return '';
    const date = new Date(timestamp);
    const now = new Date();
    const diff = now - date;
    if (diff < 60000) return 'Just now';
    if (diff < 3600000) return Math.floor(diff / 60000) + ' min ago';
    if (diff < 86400000) return Math.floor(diff / 3600000) + ' hour ago';
    return date.toLocaleDateString('en-IN', { day: 'numeric', month: 'short' });
}

// ==================== Google OAuth ====================
function initGoogleAuth() {
    const googleBtn = document.querySelector('.btn-google');
    if (!googleBtn) return;
    googleBtn.addEventListener('click', function () {
        window.location.href = getRootPath() + 'api/google-auth.php';
    });
}

// ==================== Textbook & Exam Helpers ====================
function readBook(bookId) {
    window.open(getApiPath(`read-book.php?id=${bookId}`), '_blank');
}
function downloadBook(bookId) {
    window.location.href = getApiPath(`download-book.php?id=${bookId}`);
}
function startExam(examId) {
    if (confirm('Are you ready to start the exam?')) {
        window.location.href = getRootPath() + `pages/exam-start.php?id=${examId}`;
    }
}

// ==================== Leave Page Confirmation ====================
function initLeavePageWarning() {
    let formChanged = false;
    const forms = document.querySelectorAll('form');
    if (forms.length === 0) return;
    const initialValues = new Map();
    document.querySelectorAll('input, textarea, select').forEach(el => {
        if (el.type === 'hidden' || el.type === 'submit' || el.type === 'button') return;
        initialValues.set(el, el.type === 'checkbox' ? el.checked : el.value);
    });
    document.addEventListener('input', function (e) {
        const el = e.target;
        if (!initialValues.has(el)) return;
        const initial = initialValues.get(el);
        const current = el.type === 'checkbox' ? el.checked : el.value;
        formChanged = current !== initial;
        if (!formChanged) {
            initialValues.forEach((val, field) => {
                if ((field.type === 'checkbox' ? field.checked : field.value) !== val) formChanged = true;
            });
        }
    });
    forms.forEach(form => form.addEventListener('submit', () => { formChanged = false; }));
    document.querySelectorAll('.nav-item, .sidebar-nav a, a[href*="logout"]').forEach(link => {
        link.addEventListener('click', () => { formChanged = false; });
    });
    window.addEventListener('beforeunload', function (e) {
        if (formChanged) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
}

// Add shake animation style
const style = document.createElement('style');
style.textContent = `
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-10px); }
        75% { transform: translateX(10px); }
    }
    .form-control.error { border-color: var(--tn-danger) !important; }
`;
document.head.appendChild(style);
