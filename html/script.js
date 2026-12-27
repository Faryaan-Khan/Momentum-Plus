// Neumorphism Login Form JavaScript
class NeumorphismLoginForm {
    constructor() {
        this.form = document.getElementById('loginForm');
        this.emailInput = document.getElementById('email');
        this.passwordInput = document.getElementById('password');
        this.passwordToggle = document.getElementById('passwordToggle');
        this.submitButton = this.form.querySelector('.login-btn');
        this.successMessage = document.getElementById('successMessage');
        this.socialButtons = document.querySelectorAll('.neu-social:enabled');
        // Add these two lines
        this.firstNameInput = document.getElementById('firstName');
        this.lastNameInput = document.getElementById('lastName');

         // ADD THIS LINE (you're missing it!):
         this.termsCheckbox = document.getElementById('terms');
         this.dobInput = document.getElementById('dob'); // Add this
         this.confirmPasswordInput = document.getElementById('confirmPassword');
        
        this.init();
    }
     // ADD THIS METHOD RIGHT HERE (after constructor, before init):
     initCheckboxSync() {
        if (!this.termsCheckbox) return;
        
        this.termsCheckbox.addEventListener('change', () => {
            this.validateTerms();
        });
    }
    init() {
        this.bindEvents();
        this.setupPasswordToggle();
        this.setupSocialButtons();
        this.setupNeumorphicEffects();
        // ADD THIS:
        this.initCheckboxSync();
        this.showGoogleResult();
        document.getElementById('forgot')?.addEventListener('click', () => { window.location.href = 'forgot.html'; });
    }

    // google.php sends people back here with ?google=... when it could not log them in
    showGoogleResult() {
        const address = new URLSearchParams(window.location.search);
        if (address.has('deleted')) {
            document.querySelector('.login-header h2').textContent = 'Goodbye';
            document.getElementById('hello').textContent = 'Your account and all its data are deleted';
        }
        const result = address.get('google');
        if (result === 'off') this.showError('email', 'Google login is not set up yet');
        if (result === 'failed') this.showError('email', 'Google login failed. Please try again.');
        if (result === 'link') this.showError('password', 'Enter your password once to connect Google');
    }
    
    bindEvents() {
        this.form.addEventListener('submit', (e) => this.handleSubmit(e));
        this.emailInput.addEventListener('blur', () => this.validateEmail());
        this.passwordInput.addEventListener('blur', () => this.validatePassword());
        this.emailInput.addEventListener('input', () => this.clearError('email'));
        this.passwordInput.addEventListener('input', () => this.clearError('password'));
        
        // ADD THESE FOR FIRST/LAST NAME:
    if (this.firstNameInput) {
        this.firstNameInput.addEventListener('blur', () => this.validateFirstName());
        this.firstNameInput.addEventListener('input', () => this.clearError('firstName'));
    }
    if (this.lastNameInput) {
        this.lastNameInput.addEventListener('blur', () => this.validateLastName());
        this.lastNameInput.addEventListener('input', () => this.clearError('lastName'));
    }
    if (this.dobInput) { // ADD DOB
        this.dobInput.addEventListener('blur', () => this.validateDOB());
        this.dobInput.addEventListener('input', () => this.clearError('dob'));
    }
    // In bindEvents() or init():
    if (this.confirmPasswordInput) {
        this.confirmPasswordInput.addEventListener('blur', () => this.validateConfirmPassword());
        this.confirmPasswordInput.addEventListener('input', () => this.clearError('confirmPassword'));
    }
        // Add soft press effects to inputs
        [this.emailInput, this.passwordInput].forEach(input => {
            input.addEventListener('focus', (e) => this.addSoftPress(e));
            input.addEventListener('blur', (e) => this.removeSoftPress(e));
        
        });
    }
    
    setupPasswordToggle() {
        this.passwordToggle.addEventListener('click', () => {
            const type = this.passwordInput.type === 'password' ? 'text' : 'password';
            this.passwordInput.type = type;
            
            this.passwordToggle.classList.toggle('show-password', type === 'text');
            
            // Add soft click animation
            this.animateSoftPress(this.passwordToggle);
        });
        // ADD FOR CONFIRM PASSWORD
        const confirmToggle = document.getElementById('confirmPasswordToggle');
        if (confirmToggle && this.confirmPasswordInput) {
            confirmToggle.addEventListener('click', () => {
                const type = this.confirmPasswordInput.type === 'password' ? 'text' : 'password';
                this.confirmPasswordInput.type = type;
                confirmToggle.classList.toggle('show-password', type === 'text');
                this.animateSoftPress(confirmToggle);
            });
        }
    }
    
    setupSocialButtons() {
        const line = document.querySelector('.divider span');
        const text = line.textContent;
        this.socialButtons.forEach(button => {
            // The focus stays where it is. Leaving an empty box would say that it is required
            button.addEventListener('mousedown', (e) => e.preventDefault());
            button.addEventListener('click', (e) => {
                this.animateSoftPress(button);
                ['firstName', 'lastName', 'email', 'password', 'confirmPassword', 'dob'].forEach(field => { if (this[`${field}Input`]) this.clearError(field); });
                line.textContent = 'Opening Google...';
                // Sign-up has no "Remember me"
                window.location.href = '../php/google.php' + (document.getElementById('remember')?.checked === false ? '?once' : '');
            });
        });
        // Coming back with the back button can show this page as it was left
        window.addEventListener('pageshow', () => { line.textContent = text; });
    }
    
    setupNeumorphicEffects() {
        // Add ambient light effect on mouse move
        // Once per picture on the screen: a mouse can move many times in between
        let waiting = false;
        document.addEventListener('mousemove', (e) => {
            if (waiting) return;
            waiting = true;
            requestAnimationFrame(() => {
                waiting = false;
                this.updateAmbientLight(e);
            });
        });
    }
    
    updateAmbientLight(e) {
        const card = document.querySelector('.login-card');
        const rect = card.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        
        const centerX = rect.width / 2;
        const centerY = rect.height / 2;
        
        const angleX = (x - centerX) / centerX;
        const angleY = (y - centerY) / centerY;
        
        const shadowX = angleX * 30;
        const shadowY = angleY * 30;
        
        card.style.boxShadow = `
            ${shadowX}px ${shadowY}px 60px #bec3cf,
            ${-shadowX}px ${-shadowY}px 60px #ffffff
        `;
    }
    
    addSoftPress(e) {
        const inputGroup = e.target.closest('.neu-input');
        inputGroup.style.transform = 'scale(0.98)';
    }
    
    removeSoftPress(e) {
        const inputGroup = e.target.closest('.neu-input');
        inputGroup.style.transform = 'scale(1)';
    }
    
    animateSoftPress(element) {
        // "scale" leaves "transform" alone, which keeps the eye button centred
        element.style.scale = '0.95';
        setTimeout(() => {
            element.style.scale = '';
        }, 150);
    }
    
    async validateEmail() {
        const email = this.emailInput.value.trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (!email) {
            this.showError('email', 'Email is required');
            return false;
        }
        
        if (!emailRegex.test(email)) {
            this.showError('email', 'Please enter a valid email');
            return false;
        }

        // Sign-up needs a new email, login needs one that has an account
        try {
            const response = await fetch('../php/valmail.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ email: email })
            });
            
            const result = await response.json();
    
            if (!this.firstNameInput && result.exists === false) {
                this.showError('email', result.waiting ? 'Open the link we emailed you first' : 'No account found');
                return false;
            }
            if (this.firstNameInput && result.exists) {
                this.showError('email', 'Email already registered. Please login instead.');
                return false;
            }
            // Green means "free to use", so only on sign-up and only if it was not edited meanwhile
            if (this.firstNameInput && this.emailInput.value.trim() === email) this.showSuccess('email');
        } catch (error) {
            // Don't block the form if the check fails
        }
        
        return true;
    }
    
    validatePassword() {
        const password = this.passwordInput.value;
        
        if (!password) {
            this.showError('password', 'Password is required');
            return false;
        }
        
        if (password.length < 6) {
            this.showError('password', 'Password must be at least 6 characters');
            return false;
        }

        // ADD THIS: Check for spaces
        if (password.includes(' ')) {
            this.showError('password', 'Password cannot contain spaces');
            return false;
        }
        
        this.clearError('password');
        if (this.firstNameInput) this.showSuccess('password');
        return true;
    }
    validateFirstName() {
        const firstName = this.firstNameInput.value.trim();
        
        if (!firstName) {
            this.showError('firstName', 'First name is required');
            return false;
        }
        
        this.showSuccess('firstName');
        return true;
    }
    
    validateLastName() {
        const lastName = this.lastNameInput.value.trim();
        
        if (lastName) {
            this.showSuccess('lastName');
        } else {
            this.clearError('lastName');
        }
        return true; // Optional field
    }
    validateTerms() {
        
        if (!this.termsCheckbox) {
            return true; 
        }
        
        
        const label = this.termsCheckbox.closest('.checkbox-label');
        const termsErrorMsg = document.getElementById('termsErrorMsg'); // Get error message element
        
        if (!this.termsCheckbox.checked) {
            if (label) {
                label.classList.add('error');
            }
            
            // SHOW ERROR MESSAGE
            if (termsErrorMsg) {
                termsErrorMsg.style.color = '#ff3b5c';
                termsErrorMsg.textContent = 'Please agree to the terms first';
                termsErrorMsg.style.display = 'block';
            }
            
            return false;
        }
        
        if (label) {
            label.classList.remove('error');
        }
        
        // HIDE/CLEAR ERROR MESSAGE
        if (termsErrorMsg) {
            termsErrorMsg.style.display = 'none';
        }
        
        return true;
    }

    validateDOB() {
        const dob = this.dobInput.value.trim();
        
        if (!dob) {
            this.showError('dob', 'Date of Birth is required');
            return false;
        }
        
        // Optional: Validate date format
        const dateRegex = /^\d{2}\/\d{2}\/\d{4}$/;
        if (!dateRegex.test(dob)) {
            this.showError('dob', 'Please enter DD/MM/YYYY format');
            return false;
        }

        // ADD: Check if date is in future
        const [day, month, year] = dob.split('/').map(Number);
        const selectedDate = new Date(year, month - 1, day);
        const today = new Date();

        // JavaScript turns 31/02 into 02/03
        if (selectedDate > today || selectedDate.getDate() !== day || selectedDate.getMonth() !== month - 1) {
            this.showError('dob', 'Please enter a valid date');
            return false;
        }

        // Optional: Check if too old (e.g., > 120 years)
        const maxAgeDate = new Date();
        maxAgeDate.setFullYear(today.getFullYear() - 150);
        if (selectedDate < maxAgeDate) {
            this.showError('dob', 'Please enter a valid date');
            return false;
        }
        
        this.showSuccess('dob');
        return true;
    } 

    validateConfirmPassword() {
        const password = this.passwordInput.value;
        const confirmPassword = this.confirmPasswordInput.value;
        
        if (!confirmPassword) {
            this.showError('confirmPassword', 'Please confirm your password');
            return false;
        }
        
        if (password !== confirmPassword) {
            this.showError('confirmPassword', 'Passwords do not match');
            return false;
        }
        
        this.showSuccess('confirmPassword');
        return true;
    }
        
    // Add this method to your class (near your showError method)
showSuccess(field) {
    const input = this[`${field}Input`];
    const formGroup = input.closest('.form-group');
    
    // Remove error class if present
    formGroup.classList.remove('error');
    
    // Add success class for green styling
    formGroup.classList.add('success');
    // HIDE ERROR MESSAGE - Add this
    const errorMessage = formGroup.querySelector('.error-message');
    if (errorMessage) {
        errorMessage.classList.remove('show');
    }
    // Optional: Add a success message
    const successMsg = formGroup.querySelector('.success-feedback');
    if (successMsg) {
        successMsg.textContent = '✓ Valid';  // Optional message
        successMsg.classList.add('show');
    }
}

// Also update your clearError method to clear success too:
clearError(field) {
    const input = this[`${field}Input`];
    const formGroup = input.closest('.form-group');
    const errorMessage = formGroup.querySelector('.error-message');
    
    if (errorMessage) {
        errorMessage.classList.remove('show');
    }
    
     // Remove BOTH classes
     formGroup.classList.remove('error', 'success');
}
    
    showError(field, message) {
        const input = this[`${field}Input`];
        if (!input) return;
        
        const formGroup = input.closest('.form-group');
        const errorMessage = formGroup.querySelector('.error-message');
        
        // Remove success class
        formGroup.classList.remove('success');
        
        // Add error class
        formGroup.classList.add('error');
        
        if (errorMessage) {
            errorMessage.textContent = message;
            errorMessage.classList.add('show');
        }
    }
    
    
    async handleSubmit(e) { 
        e.preventDefault();
        if (this.submitButton.disabled) return;
            
        // Add firstName validation for register page only
        let isFirstNameValid = true;
        let isTermsValid = true;
        let isDOBValid = true;
        let isConfirmPasswordValid = true; // Add this


        if (this.firstNameInput) { // Only check if element exists (register page)
            isFirstNameValid = this.validateFirstName();
            this.validateLastName(); // Optional - just for styling
            isTermsValid = this.validateTerms();
            isDOBValid = this.validateDOB(); // Add this
            isConfirmPasswordValid = this.validateConfirmPassword(); // Add this
        }
        
        // From here on, so a second Enter does not send everything twice
        this.setLoading(true);
        const isEmailValid = await this.validateEmail();
        const isPasswordValid = this.validatePassword();

        
        // Include firstName in validation for register page
        if (!isEmailValid || !isPasswordValid || !isFirstNameValid|| !isTermsValid || !isDOBValid || !isConfirmPasswordValid) {
            this.setLoading(false);
            this.animateSoftPress(this.submitButton);
            return;
        }
        
            try {
                // Send data to PHP via AJAX
                const formData = new FormData(this.form);
                const phpFile = this.firstNameInput ? '../php/register.php' : '../php/login.php';

                const response = await fetch(phpFile, {
                    method: 'POST',
                    body: formData
                });


                const result = await response.json();

                if (result.success) {
                    // === ONLY SHOW SUCCESS IF PHP SAYS SUCCESS ===
                    if (result.message) this.successMessage.querySelector('p').textContent = result.message;
                    this.showNeumorphicSuccess();
                    // PHP success - redirect after delay
                    setTimeout(() => {
                        window.location.href = result.redirect;
                    }, 900);
                } else {
                    // === DETERMINE ERROR TYPE ===
                    const isLoginFailure = result.error.includes('Invalid') || 
                                        result.error.includes('not registered');
                    
                    if (isLoginFailure && !this.firstNameInput) {
                        // LOGIN FAILURE → Show popup (red X animation)
                        this.showErrorRedirect(result.error); // Popup appears
                        this.passwordInput.value = '';
                        this.passwordInput.focus();
                    } else {
                        // OTHER ERRORS → Show below input field
                        this.showError('password', result.error);
                        if (!this.firstNameInput) {
                            this.passwordInput.value = '';
                            this.passwordInput.focus();
                        }
                    }
                }
            
            } catch (error) {
               // Show appropriate error based on page - network/js error
                const errorMsg = this.firstNameInput ? 
                    'Registration failed. Please try again.' : 
                    'Login failed. Please try again.';
                this.showError('password', errorMsg);
                 // ADD THESE TWO LINES:
                if (!this.firstNameInput) { // Login page
                    this.passwordInput.value = '';
                    this.passwordInput.focus();
                }
            } finally {
                this.setLoading(false);
            }
    }
    
    setLoading(loading) {
        this.submitButton.classList.toggle('loading', loading);
        this.submitButton.disabled = loading;
        
        // Disable social buttons during login
        this.socialButtons.forEach(button => {
            button.style.pointerEvents = loading ? 'none' : 'auto';
            button.style.opacity = loading ? '0.6' : '1';
        });
    }
    
    showNeumorphicSuccess() {
        // Soft fade out form
        this.form.style.transform = 'scale(0.95)';
        this.form.style.opacity = '0';
        
        setTimeout(() => {
            this.form.style.display = 'none';
            
            // Only hide if elements exist
            const socialLogin = document.querySelector('.social-login');
            const signupLink = document.querySelector('.signup-link');
            if (socialLogin) socialLogin.style.display = 'none';
            if (signupLink) signupLink.style.display = 'none';

            // Show success with soft animation
            this.successMessage.classList.add('show');

            // Animate success icon
            const successIcon = this.successMessage.querySelector('.neu-icon');
            successIcon.style.animation = 'successPulse 0.6s ease-out';
            
        }, 300);
        
    }

    showErrorRedirect(message) {
        // Soft fade out form (same as success)
        this.form.style.transform = 'scale(0.95)';
        this.form.style.opacity = '0';
        
        setTimeout(() => {
            this.form.style.display = 'none';
            
            // Hide optional elements
            const socialLogin = document.querySelector('.social-login');
            const signupLink = document.querySelector('.signup-link');
            if (socialLogin) socialLogin.style.display = 'none';
            if (signupLink) signupLink.style.display = 'none';
            
            // Show ERROR message
            const errorMsg = document.getElementById('errorMessage');
            errorMsg.querySelector('p').textContent = message; // Update text
            errorMsg.classList.add('show');
            
            // Animate error icon
            const errorIcon = errorMsg.querySelector('.neu-icon');
            errorIcon.style.animation = 'successPulse 0.6s ease-out';
            
            // Return to form after 3 seconds
            setTimeout(() => {
                errorMsg.classList.remove('show');
                this.form.style.display = 'block';
                if (socialLogin) socialLogin.style.display = '';
                if (signupLink) signupLink.style.display = '';
                // Hiding the form blurs the emptied password field, which marks it as missing
                this.clearError('password');
                setTimeout(() => {
                    this.form.style.opacity = '1';
                    this.form.style.transform = 'scale(1)';
                }, 50);
            }, 3000);
            
        }, 300);
    }
}


// Add custom animations
if (!document.querySelector('#neu-keyframes')) {
    const style = document.createElement('style');
    style.id = 'neu-keyframes';
    style.textContent = `
        @keyframes gentleShake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-3px); }
            75% { transform: translateX(3px); }
        }
        
        @keyframes successPulse {
            0% { transform: scale(0.8); opacity: 0; }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); opacity: 1; }
        }
    `;
    document.head.appendChild(style);
}

// The dashboard needs the time zone. Sent along with the login, it does not have to load twice
document.cookie = `tz=${Intl.DateTimeFormat().resolvedOptions().timeZone}; path=/; max-age=31536000; samesite=lax`;

// Initialize the form when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new NeumorphismLoginForm();
});

// The calendar of the sign-up page
if (window.jQuery) {
    jQuery('#dob').datepicker({
        // On a phone it is all taps: first the decade, then the year, the month and the day
        disableTouchKeyboard: true,
        startView: 'decades',
        defaultViewDate: { year: 2000, month: 0, day: 1 },
        startDate: '-150y',
        endDate: '0d',
        autoclose: true,
        format: 'dd/mm/yyyy'
    });
}
