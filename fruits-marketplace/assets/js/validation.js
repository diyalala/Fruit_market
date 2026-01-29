class FormValidator {
  constructor(formId) {
    this.form = document.getElementById(formId);
    if (!this.form) return;

    this.init();
  }

  init() {
    this.form.addEventListener('submit', (e) => this.validateForm(e));
    this.setupLiveValidation();
  }

  setupLiveValidation() {
    const inputs = this.form.querySelectorAll(
      'input[required], select[required], textarea[required]',
    );
    inputs.forEach((input) => {
      input.addEventListener('blur', () => this.validateField(input));
      input.addEventListener('input', () => this.clearFieldError(input));
    });
  }

  validateField(field) {
    const value = field.value.trim();
    const fieldName = field.name || field.id;

    // Clear previous error
    this.clearFieldError(field);

    // Required field validation
    if (field.required && !value) {
      this.showFieldError(field, `${this.getFieldLabel(field)} is required`);
      return false;
    }

    // Email validation
    if (field.type === 'email' && value) {
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailRegex.test(value)) {
        this.showFieldError(field, 'Please enter a valid email address');
        return false;
      }
    }

    // Phone validation
    if (field.name === 'phone' && value) {
      const phoneRegex = /^[\+]?[1-9][\d]{0,15}$/;
      if (!phoneRegex.test(value.replace(/[^\d+]/g, ''))) {
        this.showFieldError(field, 'Please enter a valid phone number');
        return false;
      }
    }

    // Password validation
    if (field.type === 'password' && value) {
      const errors = this.validatePassword(value);
      if (errors.length > 0) {
        this.showFieldError(field, errors[0]);
        return false;
      }
    }

    // Confirm password validation
    if (field.name === 'confirm_password' && value) {
      const password = this.form.querySelector('input[name="password"]');
      if (password && password.value !== value) {
        this.showFieldError(field, 'Passwords do not match');
        return false;
      }
    }

    // Number validation
    if (field.type === 'number' && value) {
      const min = parseFloat(field.min);
      const max = parseFloat(field.max);
      const numValue = parseFloat(value);

      if (!isNaN(min) && numValue < min) {
        this.showFieldError(field, `Minimum value is ${min}`);
        return false;
      }

      if (!isNaN(max) && numValue > max) {
        this.showFieldError(field, `Maximum value is ${max}`);
        return false;
      }
    }

    return true;
  }

  validateForm(e) {
    e.preventDefault();

    let isValid = true;
    const fields = this.form.querySelectorAll(
      'input[required], select[required], textarea[required]',
    );

    // Clear all errors
    this.clearAllErrors();

    // Validate each field
    fields.forEach((field) => {
      if (!this.validateField(field)) {
        isValid = false;
      }
    });

    // Custom validations
    if (!this.customValidations()) {
      isValid = false;
    }

    if (isValid) {
      this.form.submit();
    } else {
      this.scrollToFirstError();
    }

    return isValid;
  }

  customValidations() {
    let isValid = true;

    // Check if terms are accepted
    const terms = this.form.querySelector('input[name="terms"]');
    if (terms && !terms.checked) {
      this.showError('Please accept the terms and conditions');
      isValid = false;
    }

    // File upload validation
    const fileInputs = this.form.querySelectorAll('input[type="file"]');
    fileInputs.forEach((input) => {
      if (input.files.length > 0) {
        const file = input.files[0];
        const maxSize = 5 * 1024 * 1024; // 5MB

        if (file.size > maxSize) {
          this.showFieldError(input, 'File size must be less than 5MB');
          isValid = false;
        }

        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
          this.showFieldError(input, 'Only JPG, PNG, GIF, and WEBP images are allowed');
          isValid = false;
        }
      }
    });

    return isValid;
  }

  validatePassword(password) {
    const errors = [];

    if (password.length < 12) {
      errors.push('Password must be at least 12 characters long');
    }

    if (!/[A-Z]/.test(password)) {
      errors.push('Password must contain at least one uppercase letter');
    }

    if (!/[a-z]/.test(password)) {
      errors.push('Password must contain at least one lowercase letter');
    }

    if (!/[0-9]/.test(password)) {
      errors.push('Password must contain at least one number');
    }

    if (!/[\W_]/.test(password)) {
      errors.push('Password must contain at least one special character');
    }

    return errors;
  }

  showFieldError(field, message) {
    // Remove existing error
    this.clearFieldError(field);

    // Add error class to field
    field.classList.add('error');

    // Create error message element
    const error = document.createElement('div');
    error.className = 'field-error';
    error.textContent = message;

    // Insert after field
    field.parentNode.appendChild(error);

    // Focus on field
    field.focus();
  }

  clearFieldError(field) {
    field.classList.remove('error');
    const error = field.parentNode.querySelector('.field-error');
    if (error) {
      error.remove();
    }
  }

  clearAllErrors() {
    const errors = this.form.querySelectorAll('.field-error');
    errors.forEach((error) => error.remove());

    const fields = this.form.querySelectorAll('.error');
    fields.forEach((field) => field.classList.remove('error'));
  }

  showError(message) {
    // Remove existing form-level error
    const existingError = this.form.querySelector('.form-error');
    if (existingError) {
      existingError.remove();
    }

    // Create form error element
    const error = document.createElement('div');
    error.className = 'form-error alert alert-danger';
    error.textContent = message;

    // Insert at beginning of form
    this.form.insertBefore(error, this.form.firstChild);
  }

  getFieldLabel(field) {
    // Try to get label text
    const label =
      field.labels?.[0]?.textContent ||
      field.getAttribute('placeholder') ||
      field.name.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());

    return label.replace('*', '').trim();
  }

  scrollToFirstError() {
    const firstError = this.form.querySelector('.error');
    if (firstError) {
      firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  }
}

// Utility functions
window.FormValidation = {
  init: function (formId) {
    return new FormValidator(formId);
  },

  validateEmail: function (email) {
    const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return regex.test(email);
  },

  validatePhone: function (phone) {
    const regex = /^[\+]?[1-9][\d]{0,15}$/;
    return regex.test(phone.replace(/[^\d+]/g, ''));
  },

  validatePassword: function (password) {
    const validator = new FormValidator();
    return validator.validatePassword(password);
  },

  formatPhone: function (phone) {
    // Format phone number for display
    const cleaned = phone.replace(/\D/g, '');
    if (cleaned.length === 10) {
      return `(${cleaned.slice(0, 3)}) ${cleaned.slice(3, 6)}-${cleaned.slice(6)}`;
    }
    return phone;
  },

  formatDate: function (dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
    });
  },

  formatCurrency: function (amount) {
    return new Intl.NumberFormat('en-US', {
      style: 'currency',
      currency: 'USD',
    }).format(amount);
  },

  sanitizeInput: function (input) {
    // Basic XSS prevention
    return input.replace(/[<>]/g, '');
  },
};

// Initialize on page load
document.addEventListener('DOMContentLoaded', function () {
  // Auto-initialize forms with data-validate attribute
  document.querySelectorAll('form[data-validate]').forEach((form) => {
    new FormValidator(form.id);
  });

  // Add live character counters
  document.querySelectorAll('textarea[maxlength], input[maxlength]').forEach((field) => {
    const maxLength = field.getAttribute('maxlength');
    if (maxLength) {
      const counter = document.createElement('div');
      counter.className = 'char-counter';
      counter.innerHTML = `<span class="current">0</span> / ${maxLength} characters`;

      field.parentNode.appendChild(counter);

      field.addEventListener('input', function () {
        const current = this.value.length;
        counter.querySelector('.current').textContent = current;

        if (current > maxLength * 0.9) {
          counter.classList.add('warning');
        } else {
          counter.classList.remove('warning');
        }
      });

      // Initial count
      const current = field.value.length;
      counter.querySelector('.current').textContent = current;
    }
  });

  // Add password visibility toggles
  document.querySelectorAll('.password-toggle').forEach((toggle) => {
    const input = toggle.previousElementSibling;
    if (input && input.type === 'password') {
      toggle.addEventListener('click', function () {
        if (input.type === 'password') {
          input.type = 'text';
          this.textContent = '🙈';
        } else {
          input.type = 'password';
          this.textContent = '👁️';
        }
      });
    }
  });

  // Form submission confirmation
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', function (e) {
      const message = this.getAttribute('data-confirm');
      if (!confirm(message)) {
        e.preventDefault();
      }
    });
  });
});
