// Toggle Password Visibility
const togglePassword = document.getElementById('togglePassword');
const passwordInput = document.getElementById('password');
const eyeIcon = document.getElementById('eyeIcon');

if (togglePassword && passwordInput && eyeIcon) {
    togglePassword.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        
        if (type === 'text') {
            eyeIcon.classList.remove('fa-eye');
            eyeIcon.classList.add('fa-eye-slash');
        } else {
            eyeIcon.classList.remove('fa-eye-slash');
            eyeIcon.classList.add('fa-eye');
        }
    });
}

// Form Elements
const registerForm = document.getElementById('registerForm');
const firstNameInput = document.getElementById('firstName');
const lastNameInput = document.getElementById('lastName');
const emailInput = document.getElementById('email');
const phoneInput = document.getElementById('phone');
const termsCheckbox = document.getElementById('terms');
const btnRegister = document.getElementById('btnRegister');

// Password Strength Elements
const passwordStrength = document.getElementById('passwordStrength');
const strengthMeterFill = document.getElementById('strengthMeterFill');
const strengthText = document.getElementById('strengthText');

// Validation Functions
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function validatePhone(phone) {
    const re = /^(\+62|62|0)[0-9]{9,12}$/;
    return re.test(phone.replace(/\s/g, ''));
}

function validatePassword(password) {
    return password.length >= 8;
}

function validateName(name) {
    return name.trim().length >= 2;
}

// Password Strength Checker
function checkPasswordStrength(password) {
    let strength = 0;
    
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;
    
    return strength;
}

// Update Password Strength Indicator
if (passwordInput && passwordStrength && strengthMeterFill && strengthText) {
    passwordInput.addEventListener('input', function() {
        const password = this.value;
        
        if (password.length === 0) {
            passwordStrength.classList.remove('show');
            return;
        }
        
        passwordStrength.classList.add('show');
        const strength = checkPasswordStrength(password);
        
        // Remove all strength classes
        strengthMeterFill.classList.remove('weak', 'medium', 'strong');
        
        if (strength <= 1) {
            strengthMeterFill.classList.add('weak');
            strengthText.textContent = 'Kata sandi lemah';
            strengthText.style.color = '#f44336';
        } else if (strength <= 3) {
            strengthMeterFill.classList.add('medium');
            strengthText.textContent = 'Kata sandi sedang';
            strengthText.style.color = '#ff9800';
        } else {
            strengthMeterFill.classList.add('strong');
            strengthText.textContent = 'Kata sandi kuat';
            strengthText.style.color = '#4caf50';
        }
        
        // Validation
        if (this.value.length >= 8) {
            this.classList.remove('error');
            this.classList.add('success');
        } else {
            this.classList.remove('success');
            if (this.value.length > 0) {
                this.classList.add('error');
            }
        }
    });
}

// Real-time Validation
if (firstNameInput) {
    firstNameInput.addEventListener('blur', function() {
        if (this.value && !validateName(this.value)) {
            this.classList.add('error');
            this.classList.remove('success');
        } else if (this.value && validateName(this.value)) {
            this.classList.remove('error');
            this.classList.add('success');
        }
    });
}

if (lastNameInput) {
    lastNameInput.addEventListener('blur', function() {
        if (this.value && !validateName(this.value)) {
            this.classList.add('error');
            this.classList.remove('success');
        } else if (this.value && validateName(this.value)) {
            this.classList.remove('error');
            this.classList.add('success');
        }
    });
}

if (emailInput) {
    emailInput.addEventListener('blur', function() {
        if (this.value && !validateEmail(this.value)) {
            this.classList.add('error');
            this.classList.remove('success');
        } else if (this.value && validateEmail(this.value)) {
            this.classList.remove('error');
            this.classList.add('success');
        }
    });
}

if (phoneInput) {
    phoneInput.addEventListener('blur', function() {
        if (this.value && !validatePhone(this.value)) {
            this.classList.add('error');
            this.classList.remove('success');
        } else if (this.value && validatePhone(this.value)) {
            this.classList.remove('error');
            this.classList.add('success');
        }
    });
    
    // Format phone number input
    phoneInput.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        
        // Limit to 13 digits
        if (value.length > 13) {
            value = value.substring(0, 13);
        }
        
        e.target.value = value;
    });
}

// Enable/Disable submit button based on terms checkbox
if (termsCheckbox && btnRegister) {
    termsCheckbox.addEventListener('change', function() {
        if (!this.checked) {
            btnRegister.disabled = true;
            btnRegister.style.opacity = '0.5';
        } else {
            btnRegister.disabled = false;
            btnRegister.style.opacity = '1';
        }
    });
}

// Form Submit - Client-side validation before PHP processing
if (registerForm) {
    registerForm.addEventListener('submit', function(e) {
        const firstName = firstNameInput ? firstNameInput.value.trim() : '';
        const lastName = lastNameInput ? lastNameInput.value.trim() : '';
        const email = emailInput ? emailInput.value.trim() : '';
        const phone = phoneInput ? phoneInput.value.trim() : '';
        const password = passwordInput ? passwordInput.value : '';
        let isValid = true;

        // Reset previous error states
        [firstNameInput, lastNameInput, emailInput, phoneInput, passwordInput].forEach(input => {
            if (input) {
                input.classList.remove('error', 'success');
            }
        });

        // Validate First Name
        if (!firstName) {
            if (firstNameInput) firstNameInput.classList.add('error');
            isValid = false;
        } else if (!validateName(firstName)) {
            if (firstNameInput) firstNameInput.classList.add('error');
            isValid = false;
        } else {
            if (firstNameInput) firstNameInput.classList.add('success');
        }

        // Validate Last Name
        if (!lastName) {
            if (lastNameInput) lastNameInput.classList.add('error');
            isValid = false;
        } else if (!validateName(lastName)) {
            if (lastNameInput) lastNameInput.classList.add('error');
            isValid = false;
        } else {
            if (lastNameInput) lastNameInput.classList.add('success');
        }

        // Validate Email
        if (!email) {
            if (emailInput) emailInput.classList.add('error');
            isValid = false;
        } else if (!validateEmail(email)) {
            if (emailInput) emailInput.classList.add('error');
            isValid = false;
        } else {
            if (emailInput) emailInput.classList.add('success');
        }

        // Validate Phone
        if (!phone) {
            if (phoneInput) phoneInput.classList.add('error');
            isValid = false;
        } else if (!validatePhone(phone)) {
            if (phoneInput) phoneInput.classList.add('error');
            isValid = false;
        } else {
            if (phoneInput) phoneInput.classList.add('success');
        }

        // Validate Password
        if (!password) {
            if (passwordInput) passwordInput.classList.add('error');
            isValid = false;
        } else if (!validatePassword(password)) {
            if (passwordInput) passwordInput.classList.add('error');
            isValid = false;
        } else {
            if (passwordInput) passwordInput.classList.add('success');
        }

        // Check terms
        if (termsCheckbox && !termsCheckbox.checked) {
            alert('Anda harus menyetujui syarat dan ketentuan untuk melanjutkan.');
            isValid = false;
        }

        // If validation fails, prevent form submission
        if (!isValid) {
            e.preventDefault();
            
            // Scroll to first error
            const firstError = document.querySelector('.error');
            if (firstError) {
                firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstError.focus();
            }
        } else {
            // Show loading state
            if (btnRegister) {
                btnRegister.classList.add('loading');
                btnRegister.disabled = true;
            }
        }
    });
}

// Auto-format name inputs (capitalize first letter)
function capitalizeFirstLetter(input) {
    if (input) {
        input.addEventListener('blur', function() {
            const value = this.value.trim();
            if (value) {
                this.value = value.charAt(0).toUpperCase() + value.slice(1).toLowerCase();
            }
        });
    }
}

capitalizeFirstLetter(firstNameInput);
capitalizeFirstLetter(lastNameInput);

// Add keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Enter key on inputs
    const inputs = [firstNameInput, lastNameInput, emailInput, phoneInput, passwordInput].filter(Boolean);
    const currentIndex = inputs.findIndex(input => input === document.activeElement);
    
    if (e.key === 'Enter' && currentIndex !== -1) {
        e.preventDefault();
        if (currentIndex < inputs.length - 1) {
            inputs[currentIndex + 1].focus();
        } else {
            // Last input, check terms and submit
            if (termsCheckbox && termsCheckbox.checked) {
                registerForm.dispatchEvent(new Event('submit'));
            } else if (termsCheckbox) {
                termsCheckbox.focus();
            }
        }
    }
});

// Initialize button state based on terms checkbox
window.addEventListener('DOMContentLoaded', function() {
    if (btnRegister && termsCheckbox) {
        if (!termsCheckbox.checked) {
            btnRegister.disabled = true;
            btnRegister.style.opacity = '0.5';
        }
    }
    
    // Auto-hide success message after 2 seconds
    const successAlert = document.querySelector('.alert-success');
    if (successAlert) {
        setTimeout(() => {
            successAlert.style.transition = 'opacity 0.3s ease';
            successAlert.style.opacity = '0';
            setTimeout(() => {
                successAlert.remove();
            }, 300);
        }, 2000);
    }
});

// Terms links
const termsLinks = document.querySelectorAll('.link-green');
termsLinks.forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        const text = this.textContent;
        if (text.includes('syarat')) {
            alert('Halaman syarat dan ketentuan akan segera tersedia.');
        } else if (text.includes('kebijakan')) {
            alert('Halaman kebijakan privasi akan segera tersedia.');
        }
    });
});

// Prevent form resubmission on page refresh
if (window.history.replaceState) {
    window.history.replaceState(null, null, window.location.href);
}