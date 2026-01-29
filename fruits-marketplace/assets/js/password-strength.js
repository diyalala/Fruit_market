document.addEventListener('DOMContentLoaded', function () {
  const passwordInput = document.getElementById('password');
  const strengthMeter = document.querySelector('.strength-meter');
  const strengthFeedback = document.querySelector('.strength-feedback');

  if (!passwordInput || !strengthMeter) return;

  passwordInput.addEventListener('input', function () {
    const password = this.value;
    const strength = calculatePasswordStrength(password);

    // Update meter
    strengthMeter.style.width = strength.score * 25 + '%';
    strengthMeter.style.backgroundColor = getStrengthColor(strength.score);

    // Update feedback
    if (password.length === 0) {
      strengthFeedback.textContent = '';
    } else {
      strengthFeedback.textContent = strength.message;
      strengthFeedback.style.color = getStrengthColor(strength.score);
    }
  });

  function calculatePasswordStrength(password) {
    let score = 0;
    let messages = [];

    if (password.length >= 12) score++;
    else messages.push('At least 12 characters');

    if (/[A-Z]/.test(password)) score++;
    else messages.push('One uppercase letter');

    if (/[a-z]/.test(password)) score++;
    else messages.push('One lowercase letter');

    if (/[0-9]/.test(password)) score++;
    else messages.push('One number');

    if (/[\W_]/.test(password)) score++;
    else messages.push('One special character');

    const commonPasswords = ['password123', '123456789', 'qwerty123'];
    if (!commonPasswords.includes(password.toLowerCase())) {
      score++;
    } else {
      messages.push('Avoid common passwords');
    }
    let message = '';
    if (score === 5) message = 'Excellent! Password is strong.';
    else if (score >= 3) message = 'Good, but could be stronger.';
    else if (score >= 1) message = 'Weak password.';
    else message = 'Very weak password.';

    if (messages.length > 0 && score < 5) {
      message += ' Add: ' + messages.slice(0, 3).join(', ');
    }
    return { score, message };
  }

  function getStrengthColor(score) {
    switch (score) {
      case 0:
      case 1:
        return '#e74c3c'; // Red
      case 2:
        return '#f39c12'; // Orange
      case 3:
        return '#f1c40f'; // Yellow
      case 4:
        return '#2ecc71'; // Green
      case 5:
        return '#27ae60'; // Dark Green
      default:
        return '#95a5a6';
    }
  }
});
