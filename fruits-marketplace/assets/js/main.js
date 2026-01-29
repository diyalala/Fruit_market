// Main JavaScript file for common functionality

document.addEventListener('DOMContentLoaded', function () {
  // Mobile menu toggle
  initMobileMenu();

  // Form validation
  initFormValidation();

  // Auto-hide alerts
  initAutoHideAlerts();

  // Tab navigation
  initTabs();

  // Image preview for file uploads
  initImagePreview();
});

function initMobileMenu() {
  const menuToggle = document.querySelector('.menu-toggle');
  const sidebar = document.querySelector('.sidebar');

  if (menuToggle && sidebar) {
    menuToggle.addEventListener('click', () => {
      sidebar.classList.toggle('active');
      menuToggle.classList.toggle('active');
    });
  }
}

function initFormValidation() {
  const forms = document.querySelectorAll('form[novalidate]');

  forms.forEach((form) => {
    form.addEventListener('submit', function (e) {
      if (!this.checkValidity()) {
        e.preventDefault();
        e.stopPropagation();

        // Add validation styles
        this.classList.add('was-validated');

        // Focus on first invalid field
        const invalidField = this.querySelector(':invalid');
        if (invalidField) {
          invalidField.focus();
        }
      }
    });
  });
}

function initAutoHideAlerts() {
  const alerts = document.querySelectorAll('.alert');

  alerts.forEach((alert) => {
    if (!alert.classList.contains('alert-persistent')) {
      setTimeout(() => {
        alert.style.transition = 'opacity 0.5s ease';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
      }, 5000);
    }
  });
}

function initTabs() {
  const tabButtons = document.querySelectorAll('[data-tab]');

  tabButtons.forEach((button) => {
    button.addEventListener('click', () => {
      const tabId = button.getAttribute('data-tab');
      const tabContainer = button.closest('.tabs');

      // Update active button
      tabContainer.querySelectorAll('[data-tab]').forEach((btn) => {
        btn.classList.remove('active');
      });
      button.classList.add('active');

      // Show corresponding tab content
      tabContainer.querySelectorAll('.tab-content').forEach((content) => {
        content.classList.remove('active');
      });
      document.getElementById(tabId).classList.add('active');
    });
  });
}

function initImagePreview() {
  const imageInputs = document.querySelectorAll('input[type="file"][accept^="image/"]');

  imageInputs.forEach((input) => {
    input.addEventListener('change', function () {
      const previewId = this.getAttribute('data-preview');
      if (!previewId) return;

      const preview = document.getElementById(previewId);
      if (!preview) return;

      const file = this.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function (e) {
          preview.src = e.target.result;
          preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
      } else {
        preview.src = '';
        preview.style.display = 'none';
      }
    });
  });
}

// Utility function for AJAX requests
async function makeRequest(url, method = 'GET', data = null) {
  const options = {
    method: method,
    headers: {
      'X-Requested-With': 'XMLHttpRequest',
    },
  };

  if (data) {
    if (data instanceof FormData) {
      options.body = data;
    } else {
      options.headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(data);
    }
  }

  try {
    const response = await fetch(url, options);
    const contentType = response.headers.get('content-type');

    if (contentType && contentType.includes('application/json')) {
      return await response.json();
    } else {
      return await response.text();
    }
  } catch (error) {
    console.error('Request failed:', error);
    throw error;
  }
}

// Debounce function for search inputs
function debounce(func, wait) {
  let timeout;
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout);
      func(...args);
    };
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
}

// Format price function
function formatPrice(price) {
  return '$' + parseFloat(price).toFixed(2);
}

// Export for use in other modules
window.utils = {
  makeRequest,
  debounce,
  formatPrice,
};
