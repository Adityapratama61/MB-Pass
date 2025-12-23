// Toggle Password Visibility
const togglePassword = document.getElementById('togglePassword');
const passwordInput = document.getElementById('password');
const eyeIcon = document.getElementById('eyeIcon');

togglePassword.addEventListener('click', function() {
    // Toggle password visibility
    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
    passwordInput.setAttribute('type', type);
    
    // Toggle eye icon
    if (type === 'text') {
        eyeIcon.classList.remove('fa-eye');
        eyeIcon.classList.add('fa-eye-slash');
    } else {
        eyeIcon.classList.remove('fa-eye-slash');
        eyeIcon.classList.add('fa-eye');
    }
});

// Form Validation and Submit
const loginForm = document.getElementById('loginForm');
const emailInput = document.getElementById('email');
const rememberCheckbox = document.getElementById('remember');

// Email validation
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// Add real-time validation
emailInput.addEventListener('blur', function() {
    if (this.value && !validateEmail(this.value)) {
        this.classList.add('error');
        this.classList.remove('success');
    } else if (this.value && validateEmail(this.value)) {
        this.classList.remove('error');
        this.classList.add('success');
    } else {
        this.classList.remove('error', 'success');
    }
});

passwordInput.addEventListener('input', function() {
    if (this.value.length > 0) {
        this.classList.remove('error');
    }
});

// Form Submit
loginForm.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const email = emailInput.value.trim();
    const password = passwordInput.value;
    let isValid = true;

    // Reset previous error states
    emailInput.classList.remove('error', 'success');
    passwordInput.classList.remove('error', 'success');

    // Validate email
    if (!email) {
        emailInput.classList.add('error');
        isValid = false;
    } else if (!validateEmail(email)) {
        emailInput.classList.add('error');
        isValid = false;
    } else {
        emailInput.classList.add('success');
    }

    // Validate password
    if (!password) {
        passwordInput.classList.add('error');
        isValid = false;
    } else if (password.length < 6) {
        passwordInput.classList.add('error');
        isValid = false;
    } else {
        passwordInput.classList.add('success');
    }

    // If form is valid, proceed with login
    if (isValid) {
        // Add loading state
        const submitBtn = loginForm.querySelector('.btn-login');
        submitBtn.classList.add('loading');
        submitBtn.disabled = true;

        // Simulate API call
        setTimeout(() => {
            console.log('Login successful!');
            console.log('Email:', email);
            console.log('Remember me:', rememberCheckbox.checked);
            
            // Store remember me preference
            if (rememberCheckbox.checked) {
                localStorage.setItem('rememberedEmail', email);
            } else {
                localStorage.removeItem('rememberedEmail');
            }

            // Remove loading state
            submitBtn.classList.remove('loading');
            submitBtn.disabled = false;

            // Redirect or show success message
            alert('Login berhasil! Anda akan diarahkan ke dashboard.');
            
            // In real application, redirect to dashboard
            // window.location.href = '/dashboard';
        }, 2000);
    }
});

// Check for remembered email on page load
window.addEventListener('DOMContentLoaded', function() {
    const rememberedEmail = localStorage.getItem('rememberedEmail');
    if (rememberedEmail) {
        emailInput.value = rememberedEmail;
        rememberCheckbox.checked = true;
    }
});

// Back to home functionality
const backLink = document.querySelector('.back-link');
backLink.addEventListener('click', function(e) {
    e.preventDefault();
    // In real application, navigate to home
    window.location.href = '/';
});

// Forgot password functionality
const forgotPasswordLink = document.querySelector('.forgot-password');
forgotPasswordLink.addEventListener('click', function(e) {
    e.preventDefault();
    alert('Fitur lupa kata sandi akan segera hadir!');
    // In real application, navigate to forgot password page
    // window.location.href = '/forgot-password';
});

// Register link functionality
const registerLink = document.querySelector('.register-link a');
registerLink.addEventListener('click', function(e) {
    e.preventDefault();
    // In real application, navigate to register page
    window.location.href = '/register';
});

// Add keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Enter key on email input
    if (e.key === 'Enter' && document.activeElement === emailInput) {
        passwordInput.focus();
        e.preventDefault();
    }
});

// Add input animations
const inputs = document.querySelectorAll('.form-group input');
inputs.forEach(input => {
    input.addEventListener('focus', function() {
        this.parentElement.classList.add('focused');
    });
    
    input.addEventListener('blur', function() {
        this.parentElement.classList.remove('focused');
    });
});

// Prevent form resubmission on page refresh
if (window.history.replaceState) {
    window.history.replaceState(null, null, window.location.href);
}