// Neumorphism Login Form JavaScript
class NeumorphismLoginForm {
    constructor() {
        this.form = document.getElementById('loginForm');
        this.emailInput = document.getElementById('email');
        this.passwordInput = document.getElementById('password');
        this.passwordToggle = document.getElementById('passwordToggle');
        this.submitButton = this.form.querySelector('.login-btn');
        this.successMessage = document.getElementById('successMessage');
        this.socialButtons = document.querySelectorAll('.neu-social');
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
        
        const visibleBox = this.termsCheckbox.closest('.checkbox-label')?.querySelector('.neu-checkbox');
        if (!visibleBox) return;
        
        visibleBox.addEventListener('click', () => {
            this.termsCheckbox.checked = !this.termsCheckbox.checked;
            this.validateTerms();
        });
        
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
    }

    // google.php sends people back here with ?google=... when it could not log them in
    showGoogleResult() {
        const result = new URLSearchParams(window.location.search).get('google');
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
        this.socialButtons.forEach(button => {
            button.addEventListener('click', (e) => {
                this.animateSoftPress(button);
                
                // Determine which social platform based on SVG content
                const svgPath = button.querySelector('svg path').getAttribute('d');
                let provider = 'Social';
                if (svgPath.includes('22.56')) provider = 'Google';
                else if (svgPath.includes('github')) provider = 'GitHub';
                else if (svgPath.includes('23.953')) provider = 'Twitter';
                
                this.handleSocialLogin(provider, button);
            });
        });
    }
    
    setupNeumorphicEffects() {
        // Add hover effects to all neumorphic elements
        const neuElements = document.querySelectorAll('.neu-icon, .neu-checkbox, .neu-social');
        neuElements.forEach(element => {
            element.addEventListener('mouseenter', () => {
                element.style.transform = 'scale(1.05)';
            });
            
            element.addEventListener('mouseleave', () => {
                element.style.transform = 'scale(1)';
            });
        });
        
        // Add ambient light effect on mouse move
        document.addEventListener('mousemove', (e) => {
            this.updateAmbientLight(e);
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
        console.log("validateEmail() called");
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
            
            console.log("Response status:", response.status);
            const result = await response.json();
            console.log("Database result:", result);
    
            if (!this.firstNameInput && result.exists === false) {
                this.showError('email', 'No account found');
                return false;
            }
            if (this.firstNameInput && result.exists) {
                console.log("EMAIL EXISTS - returning false");
                this.showError('email', 'Email already registered. Please login instead.');
                return false;
            }
            console.log("Email available");
            // Green means "free to use", so only on sign-up and only if it was not edited meanwhile
            if (this.firstNameInput && this.emailInput.value.trim() === email) this.showSuccess('email');
        } catch (error) {
            console.log('Email check failed (continuing):', error);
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
        console.log("=== validateTerms() called ===");
        console.log("this.termsCheckbox exists?", !!this.termsCheckbox);
        
        if (!this.termsCheckbox) {
            console.log("No checkbox - must be login page, returning true");
            return true; 
        }
        
        console.log("Checkbox checked?", this.termsCheckbox.checked);
        
        const label = this.termsCheckbox.closest('.checkbox-label');
        const termsErrorMsg = document.getElementById('termsErrorMsg'); // Get error message element
        
        if (!this.termsCheckbox.checked) {
            console.log("❌ NOT checked - should return FALSE");
            if (label) {
                label.classList.add('error');
            }
            
            // SHOW ERROR MESSAGE
            if (termsErrorMsg) {
                termsErrorMsg.style.color = '#ff3b5c';
                termsErrorMsg.textContent = 'Please agree to Terms and Conditions';
                termsErrorMsg.style.display = 'block';
            }
            
            return false;
        }
        
        console.log("✅ IS checked - returning TRUE");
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

        if (selectedDate > today) {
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
        console.log("🚨 handleSubmit STARTED");
        e.preventDefault();
        console.log("Form submission prevented");
            
        // Add firstName validation for register page only
        let isFirstNameValid = true;
        let isTermsValid = true;
        let isDOBValid = true;
        let isConfirmPasswordValid = true; // Add this


        console.log("Checking if register page...");
        if (this.firstNameInput) { // Only check if element exists (register page)
            console.log("✓ Register page detected");
            isFirstNameValid = this.validateFirstName();
            this.validateLastName(); // Optional - just for styling
            isTermsValid = this.validateTerms();
            isDOBValid = this.validateDOB(); // Add this
            isConfirmPasswordValid = this.validateConfirmPassword(); // Add this
        }
        
        console.log("Calling validateEmail from handleSubmit...");
        const isEmailValid = await this.validateEmail();
        console.log("validateEmail result:", isEmailValid);
        const isPasswordValid = this.validatePassword();
        // Debug: console.log values
        console.log('Terms valid:', isTermsValid, 'First name valid:', isFirstNameValid);

        
        // Include firstName in validation for register page
        if (!isEmailValid || !isPasswordValid || !isFirstNameValid|| !isTermsValid || !isDOBValid || !isConfirmPasswordValid) {
            this.animateSoftPress(this.submitButton);
            return;
        }
        
            this.setLoading(true);
            
            try {
                // Simulate soft authentication
                await new Promise(resolve => setTimeout(resolve, 2000));

                // Send data to PHP via AJAX
                const formData = new FormData(this.form);
                const phpFile = this.firstNameInput ? '../php/register.php' : '../php/login.php';

                const response = await fetch(phpFile, {
                    method: 'POST',
                    body: formData
                });

                console.log("Response status:", response.status);
                console.log("Response ok?", response.ok);

                const result = await response.json();
                console.log("PHP result:", result);

                if (result.success) {
                    console.log("✅ PHP says SUCCESS");
                    // === ONLY SHOW SUCCESS IF PHP SAYS SUCCESS ===
                    this.showNeumorphicSuccess();
                    // PHP success - redirect after delay
                    setTimeout(() => {
                        window.location.href = result.redirect;
                    }, 2500);
                } else {
                    console.log("❌ PHP says ERROR:", result.error);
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
    
    async handleSocialLogin(provider, button) {
        if (provider === 'Google') {
            window.location.href = '../php/google.php';
            return;
        }
        console.log(`Initiating ${provider} login...`);
        
        // Add loading state to button
        button.style.pointerEvents = 'none';
        button.style.opacity = '0.7';
        
        try {
            await new Promise(resolve => setTimeout(resolve, 1500));
            console.log(`Redirecting to ${provider} authentication...`);
            // window.location.href = `/auth/${provider.toLowerCase()}`;
        } catch (error) {
            console.error(`${provider} authentication failed: ${error.message}`);
        } finally {
            button.style.pointerEvents = 'auto';
            button.style.opacity = '1';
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

// Initialize the form when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new NeumorphismLoginForm();
});