/**
 * SAMS Form Validation Framework
 * Real-time form validation with customizable rules and feedback
 * Version: 1.0.0
 */

class SAMSValidator {
    constructor(formSelector, options = {}) {
        this.form = typeof formSelector === 'string' 
            ? document.querySelector(formSelector) 
            : formSelector;
        
        if (!this.form) {
            throw new Error('Form not found');
        }

        this.options = {
            validateOnBlur: options.validateOnBlur !== false,
            validateOnInput: options.validateOnInput !== false,
            showSuccessState: options.showSuccessState !== false,
            scrollToError: options.scrollToError !== false,
            onSubmit: options.onSubmit || null,
            onValidate: options.onValidate || null,
            customRules: options.customRules || {},
            messages: {
                required: 'This field is required',
                email: 'Please enter a valid email address',
                minLength: 'Must be at least {min} characters',
                maxLength: 'Must not exceed {max} characters',
                pattern: 'Please enter a valid value',
                min: 'Value must be at least {min}',
                max: 'Value must not exceed {max}',
                match: 'Fields do not match',
                ...options.messages
            }
        };

        this.fields = new Map();
        this.errors = new Map();
        this.isValidating = false;

        this.init();
    }

    /**
     * Initialize validator
     */
    init() {
        // Find all validatable fields
        const fields = this.form.querySelectorAll('input, textarea, select');
        fields.forEach(field => {
            if (this.shouldValidateField(field)) {
                this.registerField(field);
            }
        });

        // Prevent default form submission
        this.form.addEventListener('submit', (e) => this.handleSubmit(e));

        // Mark form as initialized
        this.form.setAttribute('data-validator-initialized', 'true');
    }

    /**
     * Check if field should be validated
     */
    shouldValidateField(field) {
        return !field.disabled && 
               field.type !== 'hidden' && 
               field.type !== 'submit' && 
               field.type !== 'button';
    }

    /**
     * Register a field for validation
     */
    registerField(field) {
        const fieldName = field.name || field.id;
        if (!fieldName) return;

        // Store field info
        this.fields.set(fieldName, {
            element: field,
            rules: this.parseRules(field),
            pristine: true,
            valid: true
        });

        // Add event listeners
        if (this.options.validateOnBlur) {
            field.addEventListener('blur', () => this.validateField(fieldName));
        }

        if (this.options.validateOnInput) {
            field.addEventListener('input', () => {
                const fieldInfo = this.fields.get(fieldName);
                // Only validate on input if field has been touched
                if (!fieldInfo.pristine) {
                    this.validateField(fieldName);
                }
            });
        }

        // Mark as touched on first interaction
        field.addEventListener('input', () => {
            const fieldInfo = this.fields.get(fieldName);
            if (fieldInfo.pristine) {
                fieldInfo.pristine = false;
            }
        }, { once: true });
    }

    /**
     * Parse validation rules from field attributes
     */
    parseRules(field) {
        const rules = [];

        // Required
        if (field.hasAttribute('required')) {
            rules.push({ type: 'required' });
        }

        // Email
        if (field.type === 'email') {
            rules.push({ type: 'email' });
        }

        // Pattern
        if (field.hasAttribute('pattern')) {
            rules.push({
                type: 'pattern',
                value: new RegExp(field.getAttribute('pattern'))
            });
        }

        // Min/Max length
        if (field.hasAttribute('minlength')) {
            rules.push({
                type: 'minLength',
                value: parseInt(field.getAttribute('minlength'))
            });
        }

        if (field.hasAttribute('maxlength')) {
            rules.push({
                type: 'maxLength',
                value: parseInt(field.getAttribute('maxlength'))
            });
        }

        // Min/Max value
        if (field.hasAttribute('min')) {
            rules.push({
                type: 'min',
                value: parseFloat(field.getAttribute('min'))
            });
        }

        if (field.hasAttribute('max')) {
            rules.push({
                type: 'max',
                value: parseFloat(field.getAttribute('max'))
            });
        }

        // Match (for password confirmation, etc.)
        if (field.hasAttribute('data-match')) {
            rules.push({
                type: 'match',
                value: field.getAttribute('data-match')
            });
        }

        // Custom validation attribute
        if (field.hasAttribute('data-validate')) {
            const customRule = field.getAttribute('data-validate');
            if (this.options.customRules[customRule]) {
                rules.push({
                    type: 'custom',
                    validator: this.options.customRules[customRule],
                    name: customRule
                });
            }
        }

        return rules;
    }

    /**
     * Validate a single field
     */
    validateField(fieldName) {
        const fieldInfo = this.fields.get(fieldName);
        if (!fieldInfo) return true;

        const field = fieldInfo.element;
        const value = field.value.trim();
        let error = null;

        // Run validation rules
        for (const rule of fieldInfo.rules) {
            error = this.validateRule(field, value, rule);
            if (error) break;
        }

        // Update field state
        if (error) {
            this.setFieldError(fieldName, error);
            fieldInfo.valid = false;
            return false;
        } else {
            this.clearFieldError(fieldName);
            fieldInfo.valid = true;
            return true;
        }
    }

    /**
     * Validate a single rule
     */
    validateRule(field, value, rule) {
        switch (rule.type) {
            case 'required':
                if (!value) {
                    return this.options.messages.required;
                }
                break;

            case 'email':
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (value && !emailRegex.test(value)) {
                    return this.options.messages.email;
                }
                break;

            case 'minLength':
                if (value && value.length < rule.value) {
                    return this.options.messages.minLength.replace('{min}', rule.value);
                }
                break;

            case 'maxLength':
                if (value && value.length > rule.value) {
                    return this.options.messages.maxLength.replace('{max}', rule.value);
                }
                break;

            case 'pattern':
                if (value && !rule.value.test(value)) {
                    return this.options.messages.pattern;
                }
                break;

            case 'min':
                if (value && parseFloat(value) < rule.value) {
                    return this.options.messages.min.replace('{min}', rule.value);
                }
                break;

            case 'max':
                if (value && parseFloat(value) > rule.value) {
                    return this.options.messages.max.replace('{max}', rule.value);
                }
                break;

            case 'match':
                const matchField = this.form.querySelector(`[name="${rule.value}"]`);
                if (matchField && value !== matchField.value) {
                    return this.options.messages.match;
                }
                break;

            case 'custom':
                const customError = rule.validator(value, field, this.form);
                if (customError) {
                    return customError;
                }
                break;
        }

        return null;
    }

    /**
     * Set field error state
     */
    setFieldError(fieldName, message) {
        const fieldInfo = this.fields.get(fieldName);
        if (!fieldInfo) return;

        const field = fieldInfo.element;
        this.errors.set(fieldName, message);

        // Add error class
        field.classList.add('is-invalid');
        field.classList.remove('is-valid');

        // Find or create feedback element
        let feedback = field.parentElement.querySelector('.invalid-feedback');
        if (!feedback) {
            feedback = document.createElement('div');
            feedback.className = 'invalid-feedback';
            field.parentElement.appendChild(feedback);
        }

        feedback.textContent = message;
        feedback.style.display = 'block';

        // Remove success feedback if exists
        const successFeedback = field.parentElement.querySelector('.valid-feedback');
        if (successFeedback) {
            successFeedback.style.display = 'none';
        }
    }

    /**
     * Clear field error state
     */
    clearFieldError(fieldName) {
        const fieldInfo = this.fields.get(fieldName);
        if (!fieldInfo) return;

        const field = fieldInfo.element;
        this.errors.delete(fieldName);

        // Remove error class
        field.classList.remove('is-invalid');

        // Hide error feedback
        const feedback = field.parentElement.querySelector('.invalid-feedback');
        if (feedback) {
            feedback.style.display = 'none';
        }

        // Show success state if enabled and field has value
        if (this.options.showSuccessState && field.value.trim()) {
            field.classList.add('is-valid');

            // Show success feedback if exists
            const successFeedback = field.parentElement.querySelector('.valid-feedback');
            if (successFeedback) {
                successFeedback.style.display = 'block';
            }
        } else {
            field.classList.remove('is-valid');
        }
    }

    /**
     * Validate all fields
     */
    validateAll() {
        let isValid = true;
        let firstErrorField = null;

        this.fields.forEach((fieldInfo, fieldName) => {
            const valid = this.validateField(fieldName);
            if (!valid) {
                isValid = false;
                if (!firstErrorField) {
                    firstErrorField = fieldInfo.element;
                }
            }
        });

        // Scroll to first error
        if (!isValid && firstErrorField && this.options.scrollToError) {
            firstErrorField.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstErrorField.focus();
        }

        return isValid;
    }

    /**
     * Handle form submission
     */
    async handleSubmit(e) {
        e.preventDefault();

        if (this.isValidating) return;
        this.isValidating = true;

        // Validate all fields
        const isValid = this.validateAll();

        // Call validation callback
        if (this.options.onValidate) {
            this.options.onValidate(isValid, this.getFormData());
        }

        if (isValid) {
            // Call submit callback
            if (this.options.onSubmit) {
                try {
                    await this.options.onSubmit(this.getFormData(), this.form);
                } catch (error) {
                    console.error('Form submission error:', error);
                }
            } else {
                // Submit form normally if no callback
                this.form.submit();
            }
        }

        this.isValidating = false;
    }

    /**
     * Get form data as object
     */
    getFormData() {
        const data = {};
        this.fields.forEach((fieldInfo, fieldName) => {
            const field = fieldInfo.element;
            if (field.type === 'checkbox') {
                data[fieldName] = field.checked;
            } else if (field.type === 'radio') {
                if (field.checked) {
                    data[fieldName] = field.value;
                }
            } else {
                data[fieldName] = field.value;
            }
        });
        return data;
    }

    /**
     * Reset form validation
     */
    reset() {
        this.fields.forEach((fieldInfo, fieldName) => {
            fieldInfo.pristine = true;
            fieldInfo.valid = true;
            this.clearFieldError(fieldName);
        });
        this.errors.clear();
        this.form.reset();
    }

    /**
     * Add custom validation rule
     */
    addRule(fieldName, validator, message) {
        const fieldInfo = this.fields.get(fieldName);
        if (!fieldInfo) return;

        fieldInfo.rules.push({
            type: 'custom',
            validator: validator,
            message: message
        });
    }

    /**
     * Get validation errors
     */
    getErrors() {
        return Object.fromEntries(this.errors);
    }

    /**
     * Check if form is valid
     */
    isValid() {
        return this.errors.size === 0;
    }

    /**
     * Destroy validator
     */
    destroy() {
        this.fields.forEach((fieldInfo) => {
            const field = fieldInfo.element;
            // Clone and replace to remove all listeners
            const newField = field.cloneNode(true);
            field.parentNode.replaceChild(newField, field);
        });

        this.fields.clear();
        this.errors.clear();
        this.form.removeAttribute('data-validator-initialized');
    }
}

/**
 * Helper function to create validator
 */
function validateForm(formSelector, options = {}) {
    return new SAMSValidator(formSelector, options);
}

/**
 * Common custom validators
 */
const validators = {
    phone: (value) => {
        const phoneRegex = /^[\d\s\-\+\(\)]+$/;
        if (value && !phoneRegex.test(value)) {
            return 'Please enter a valid phone number';
        }
        return null;
    },

    url: (value) => {
        try {
            if (value) new URL(value);
            return null;
        } catch {
            return 'Please enter a valid URL';
        }
    },

    number: (value) => {
        if (value && isNaN(value)) {
            return 'Please enter a valid number';
        }
        return null;
    },

    date: (value) => {
        if (value && isNaN(Date.parse(value))) {
            return 'Please enter a valid date';
        }
        return null;
    },

    strongPassword: (value) => {
        if (!value) return null;
        
        const hasUpper = /[A-Z]/.test(value);
        const hasLower = /[a-z]/.test(value);
        const hasNumber = /\d/.test(value);
        const hasSpecial = /[!@#$%^&*(),.?":{}|<>]/.test(value);
        const minLength = value.length >= 8;

        if (!minLength) {
            return 'Password must be at least 8 characters';
        }
        if (!hasUpper || !hasLower) {
            return 'Password must include uppercase and lowercase letters';
        }
        if (!hasNumber) {
            return 'Password must include at least one number';
        }
        if (!hasSpecial) {
            return 'Password must include at least one special character';
        }
        return null;
    }
};

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { SAMSValidator, validateForm, validators };
}
