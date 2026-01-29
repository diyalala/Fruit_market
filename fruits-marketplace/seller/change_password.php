<?php
require_once '../includes/init.php';
requireRole('seller');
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
        $errors[] = 'New passwords do not match';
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
            Auth::logSecurityEvent('password_change', $user['id'], 'Password changed via seller panel');
            
            $pdo->commit();
            
            $success = true;
            $_SESSION['require_password_change'] = false;
            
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
  <?php include '../includes/seller_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>Change Password</h1>
    </header>

    <?php if ($success): ?>
    <div class="alert alert-success">
      <h3>Password Changed Successfully</h3>
      <p>Your password has been updated. You will be redirected to your profile.</p>
      <script>
      setTimeout(() => {
        window.location.href = 'profile.php';
      }, 3000);
      </script>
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

    <div class="form-card">
      <form method="POST" action="" id="changePasswordForm">
        <?= csrfField() ?>

        <div class="form-group">
          <label for="current_password">Current Password</label>
          <input type="password" id="current_password" name="current_password" required>
        </div>

        <div class="form-group">
          <label for="new_password">New Password</label>
          <input type="password" id="new_password" name="new_password" required
            oninput="checkPasswordStrength(this.value)">
          <div class="password-strength">
            <div class="strength-meter"></div>
            <div class="strength-feedback"></div>
          </div>
        </div>

        <div class="form-group">
          <label for="confirm_password">Confirm New Password</label>
          <input type="password" id="confirm_password" name="confirm_password" required>
        </div>

        <div class="form-group">
          <button type="submit" class="btn btn-primary">Change Password</button>
          <a href="profile.php" class="btn btn-outline">Cancel</a>
        </div>
      </form>
    </div>

    <div class="password-requirements">
      <h3>Password Requirements:</h3>
      <ul>
        <li>Minimum 12 characters</li>
        <li>At least one uppercase letter</li>
        <li>At least one lowercase letter</li>
        <li>At least one number</li>
        <li>At least one special character</li>
        <li>Cannot be the same as current password</li>
        <li>Cannot reuse recent passwords (last 5)</li>
      </ul>
    </div>
    <?php endif; ?>
  </main>
</div>

<script>
document.getElementById('changePasswordForm').addEventListener('submit', function(e) {
  const newPassword = document.getElementById('new_password').value;
  const confirmPassword = document.getElementById('confirm_password').value;

  if (newPassword !== confirmPassword) {
    e.preventDefault();
    alert('Passwords do not match');
    return false;
  }

  return true;
});
</script>

<?php include '../includes/footer.php'; ?>