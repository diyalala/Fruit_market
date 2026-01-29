<?php
require_once '../includes/init.php';
requireRole('admin');
checkPasswordExpiry();

$user = Auth::getCurrentUser();
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF();
    
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($current_password)) {
        $errors[] = 'Current password is required';
    }
    
    if (empty($new_password)) {
        $errors[] = 'New password is required';
    }
    
    if ($new_password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
    
    // Verify current password
    if (!Auth::verifyPassword($current_password, $user['password_hash'])) {
        $errors[] = 'Current password is incorrect';
    }
    
    // Check if new password is same as current
    if (Auth::verifyPassword($new_password, $user['password_hash'])) {
        $errors[] = 'New password cannot be the same as current password';
    }
    
    // Password policy validation
    $password_errors = Auth::validatePassword($new_password);
    if (!empty($password_errors)) {
        $errors = array_merge($errors, $password_errors);
    }
    
    // Check password history
    if (Auth::isPasswordReused($user['id'], $new_password)) {
        $errors[] = 'Cannot reuse recent passwords';
    }
    
    if (empty($errors)) {
        try {
            $pdo = Database::getConnection();
            $pdo->beginTransaction();
            
            // Update password
            $new_hash = Auth::hashPassword($new_password);
            $stmt = db_prepare("UPDATE users SET password_hash = ?, password_changed_at = NOW() WHERE id = ?");
            $stmt->execute([$new_hash, $user['id']]);
            
            // Log the event
            Auth::logAuditEvent('password_changed', [], $user['id']);
            Auth::logSecurityEvent('password_change', $user['id'], 'Password changed via admin panel');
            
            $pdo->commit();
            
            $success = true;
            $_SESSION['require_password_change'] = false;
            
            // Force logout from all other sessions
            session_regenerate_id(true);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Password change failed: " . $e->getMessage());
            $errors[] = 'Failed to change password. Please try again.';
        }
    }
}

$page_title = "Change Password";
$page_scripts = ['password-strength.js'];
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/admin_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>Change Password</h1>
      <div class="header-actions">
        <a href="profile.php" class="btn btn-outline">← Back to Profile</a>
      </div>
    </header>

    <?php if ($success): ?>
    <div class="alert alert-success">
      <h3>✅ Password Changed Successfully</h3>
      <p>Your password has been updated. For security, you have been logged out of all other sessions.</p>
      <div class="alert-actions">
        <a href="dashboard.php" class="btn btn-primary">Go to Dashboard</a>
      </div>
    </div>
    <?php else: ?>
    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
      <h4>Please fix the following errors:</h4>
      <ul>
        <?php foreach ($errors as $error): ?>
        <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <?php if (isset($_GET['expired'])): ?>
    <div class="alert alert-warning">
      <h4>⚠️ Password Expired</h4>
      <p>Your password has expired. Please set a new password to continue.</p>
    </div>
    <?php endif; ?>

    <div class="form-card">
      <form method="POST" action="" id="changePasswordForm">
        <?= csrfField() ?>

        <div class="form-section">
          <h3>Current Password</h3>
          <div class="form-group">
            <label for="current_password">Current Password *</label>
            <div class="password-input-group">
              <input type="password" id="current_password" name="current_password" required>
              <button type="button" class="password-toggle" onclick="togglePassword('current_password')">
                👁️
              </button>
            </div>
          </div>
        </div>

        <div class="form-section">
          <h3>New Password</h3>

          <div class="form-group">
            <label for="new_password">New Password *</label>
            <div class="password-input-group">
              <input type="password" id="new_password" name="new_password" required
                oninput="checkPasswordStrength(this.value)">
              <button type="button" class="password-toggle" onclick="togglePassword('new_password')">
                👁️
              </button>
            </div>
            <div class="password-strength">
              <div class="strength-meter">
                <div class="strength-bar" id="strengthBar"></div>
              </div>
              <div class="strength-feedback" id="strengthFeedback"></div>
            </div>
          </div>

          <div class="form-group">
            <label for="confirm_password">Confirm New Password *</label>
            <div class="password-input-group">
              <input type="password" id="confirm_password" name="confirm_password" required>
              <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                👁️
              </button>
            </div>
          </div>
        </div>

        <div class="password-requirements">
          <h4>Password Requirements:</h4>
          <ul>
            <li>Minimum 12 characters long</li>
            <li>At least one uppercase letter (A-Z)</li>
            <li>At least one lowercase letter (a-z)</li>
            <li>At least one number (0-9)</li>
            <li>At least one special character (!@#$%^&*)</li>
            <li>Cannot be the same as current password</li>
            <li>Cannot reuse your last 5 passwords</li>
          </ul>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary btn-large">Change Password</button>
          <a href="profile.php" class="btn btn-outline">Cancel</a>
        </div>
      </form>
    </div>
    <?php endif; ?>
  </main>
</div>

<script>
function togglePassword(inputId) {
  const input = document.getElementById(inputId);
  const toggle = input.nextElementSibling;

  if (input.type === 'password') {
    input.type = 'text';
    toggle.textContent = '🙈';
  } else {
    input.type = 'password';
    toggle.textContent = '👁️';
  }
}

function checkPasswordStrength(password) {
  const strengthBar = document.getElementById('strengthBar');
  const feedback = document.getElementById('strengthFeedback');

  let score = 0;
  let messages = [];

  // Length check
  if (password.length >= 12) score += 25;
  else messages.push('At least 12 characters');

  // Uppercase check
  if (/[A-Z]/.test(password)) score += 25;
  else messages.push('One uppercase letter');

  // Lowercase check
  if (/[a-z]/.test(password)) score += 25;
  else messages.push('One lowercase letter');

  // Number check
  if (/[0-9]/.test(password)) score += 15;
  else messages.push('One number');

  // Special character check
  if (/[\W_]/.test(password)) score += 10;
  else messages.push('One special character');

  // Update strength bar
  strengthBar.style.width = score + '%';

  // Set color based on score
  if (score < 50) {
    strengthBar.style.backgroundColor = '#e74c3c';
    feedback.textContent = 'Weak password';
    feedback.style.color = '#e74c3c';
  } else if (score < 80) {
    strengthBar.style.backgroundColor = '#f39c12';
    strengthBar.style.backgroundColor = '#f39c12';
    feedback.textContent = 'Moderate password';
    feedback.style.color = '#f39c12';
  } else {
    strengthBar.style.backgroundColor = '#2ecc71';
    feedback.textContent = 'Strong password';
    feedback.style.color = '#2ecc71';
  }

  // Show requirements if not met
  if (messages.length > 0 && score < 100) {
    feedback.textContent += '. Missing: ' + messages.slice(0, 2).join(', ');
  }
}

// Form validation
document.getElementById('changePasswordForm').addEventListener('submit', function(e) {
  const newPassword = document.getElementById('new_password').value;
  const confirmPassword = document.getElementById('confirm_password').value;

  if (newPassword !== confirmPassword) {
    e.preventDefault();
    alert('Passwords do not match');
    return false;
  }

  // Check password requirements
  if (newPassword.length < 12) {
    e.preventDefault();
    alert('Password must be at least 12 characters long');
    return false;
  }

  return true;
});

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
  const newPasswordInput = document.getElementById('new_password');
  if (newPasswordInput) {
    newPasswordInput.addEventListener('input', function() {
      checkPasswordStrength(this.value);
    });
  }
});
</script>
<?php include '../includes/footer.php'; ?>