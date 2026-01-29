<?php
require_once 'includes/init.php';

// If user is already logged in, redirect to dashboard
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

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF();
    
    $email = trim($_POST['email'] ?? '');
    
    // Validate email
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address';
    }
    
    if (empty($errors)) {
        // Check if user exists
        $stmt = db_prepare("SELECT id, username, email, status FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && $user['status'] === 'active') {
            // Generate reset token (in real app, store in database and send email)
            $reset_token = bin2hex(random_bytes(32));
            $expires = time() + 3600; // 1 hour
            
            // Store token in session (in real app, store in database)
            $_SESSION['reset_token'] = $reset_token;
            $_SESSION['reset_user_id'] = $user['id'];
            $_SESSION['reset_expires'] = $expires;
            
            // Log the request
            Auth::logAuditEvent('password_reset_requested', [
                'user_id' => $user['id'],
                'email' => $email
            ], $user['id']);
            
            // In a real application, you would send an email here
            // For demo purposes, we'll just show a success message
            $success = true;
            
        } else {
            // Still show success to prevent email enumeration
            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot Password - FreshFruits Market</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="auth-page">
  <div class="auth-container">
    <div class="auth-card">
      <h1 class="auth-title">Forgot Password</h1>

      <?php if ($success): ?>
      <div class="alert alert-success">
        <h3>Check Your Email</h3>
        <p>If an account exists with that email, you will receive password reset instructions.</p>
        <div class="auth-links">
          <a href="login.php">Back to Login</a>
        </div>
      </div>
      <?php else: ?>
      <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?>
        <p><?= htmlspecialchars($error) ?></p>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <p class="auth-subtitle">Enter your email address and we'll send you instructions to reset your password.</p>

      <form method="POST" action="">
        <?= csrfField() ?>

        <div class="form-group">
          <label for="email">Email Address</label>
          <input type="email" id="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>

        <div class="form-group">
          <button type="submit" class="btn btn-primary btn-block">Send Reset Instructions</button>
        </div>

        <div class="auth-links">
          <a href="login.php">Back to Login</a>
          <a href="register.php">Create New Account</a>
        </div>
      </form>
      <?php endif; ?>
    </div>
  </div>
</body>

</html>