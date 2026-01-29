<?php
require_once 'includes/init.php';

// Check if user is already logged in
if (Auth::isLoggedIn()) {
    $user = Auth::getCurrentUser();
    switch ($user['role']) {
        case 'admin':
            header('Location: admin/dashboard.php');
            exit;
        case 'seller':
            header('Location: seller/dashboard.php');
            exit;
        case 'buyer':
            header('Location: buyer/home.php');
            exit;
    }
}

// Check if reset token is valid
$token = $_GET['token'] ?? '';
$user_id = $_SESSION['reset_user_id'] ?? null;
$token_expires = $_SESSION['reset_expires'] ?? 0;
$stored_token = $_SESSION['reset_token'] ?? '';

if (empty($token) || $token !== $stored_token || time() > $token_expires || !$user_id) {
    $_SESSION['flash_message'] = 'Invalid or expired reset token';
    $_SESSION['flash_type'] = 'danger';
    header('Location: forgot_password.php');
    exit;
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF();
    
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($password)) {
        $errors[] = 'Password is required';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
    
    // Password policy validation
    $password_errors = Auth::validatePassword($password);
    if (!empty($password_errors)) {
        $errors = array_merge($errors, $password_errors);
    }
    
    // Check password history
    if (Auth::isPasswordReused($user_id, $password)) {
        $errors[] = 'Cannot reuse recent passwords';
    }
    
    if (empty($errors)) {
        try {
            $pdo = Database::getConnection();
            $pdo->beginTransaction();
            
            // Update password
            $new_hash = Auth::hashPassword($password);
            $stmt = db_prepare("UPDATE users SET password_hash = ?, password_changed_at = NOW(), failed_attempts = 0, lockout_until = NULL WHERE id = ?");
            $stmt->execute([$new_hash, $user_id]);
            
            // Clear reset token from session
            unset($_SESSION['reset_token']);
            unset($_SESSION['reset_user_id']);
            unset($_SESSION['reset_expires']);
            
            // Log the event
            Auth::logAuditEvent('password_reset_completed', [], $user_id);
            Auth::logSecurityEvent('password_change', $user_id, 'Password reset via forgot password');
            
            $pdo->commit();
            $success = true;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Password reset failed: " . $e->getMessage());
            $errors[] = 'Failed to reset password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Password - FreshFruits Market</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="assets/js/password-strength.js" defer></script>
</head>

<body class="auth-page">
  <div class="auth-container">
    <div class="auth-card">
      <h1 class="auth-title">Reset Password</h1>

      <?php if ($success): ?>
      <div class="alert alert-success">
        <h3>Password Reset Successful</h3>
        <p>Your password has been reset successfully. You can now login with your new password.</p>
        <div class="form-group">
          <a href="login.php" class="btn btn-primary btn-block">Go to Login</a>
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

      <p class="auth-subtitle">Please enter your new password below.</p>

      <form method="POST" action="" id="resetPasswordForm">
        <?= csrfField() ?>

        <div class="form-group">
          <label for="password">New Password</label>
          <input type="password" id="password" name="password" required oninput="checkPasswordStrength(this.value)">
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
          <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
        </div>

        <div class="auth-links">
          <a href="login.php">Back to Login</a>
        </div>
      </form>
      <?php endif; ?>
    </div>
  </div>
</body>

</html>