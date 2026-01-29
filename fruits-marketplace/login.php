<?php
require_once 'includes/init.php';

if (Auth::isLoggedIn()) {
    $user = Auth::getCurrentUser();
    switch ($user['role']) {
        case 'admin':
            redirect('/fruits-marketplace/admin/dashboard.php');
        case 'seller':
            redirect('/fruits-marketplace/seller/dashboard.php');
        case 'buyer':
            redirect('/fruits-marketplace/buyer/home.php');
    }
}

$error = '';
$success = '';

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$needCaptcha = captchaRequiredForLogin($ip);

if ($needCaptcha && empty($_SESSION['captcha_question'])) {
    captchaGenerate();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF();

    $needCaptcha = captchaRequiredForLogin($ip);

    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($needCaptcha) {
        $captcha_answer = $_POST['captcha_answer'] ?? '';

        if (!captchaValidate($captcha_answer)) {
            $error = "CAPTCHA failed. Please try again.";
            captchaGenerate();
        }
    }
    if (!$error) {
        $result = Auth::login($username, $password);

        if ($result['success']) {
            $user = $result['user'];
            // If MFA is required (buyer/seller), go to OTP page
            if (!empty($result['mfa_required'])) {
                redirect('mfa_verify.php');
            }


            // Clear any leftover captcha state
            unset($_SESSION['captcha_question'], $_SESSION['captcha_answer']);

            // Check if password needs to be changed
            if (Auth::isPasswordExpired($user['password_changed_at'])) {
                $_SESSION['require_password_change'] = true;
                redirect('change_password.php?expired=1');
            }

            // Redirect based on role
            switch ($user['role']) {
                case 'admin':
                    redirect('/fruits-marketplace/admin/dashboard.php');
                case 'seller':
                    redirect('/fruits-marketplace/seller/dashboard.php');
                case 'buyer':
                    redirect('/fruits-marketplace/buyer/home.php');
            }
        } else {
            $error = $result['message'];

            // If CAPTCHA is now required due to this failure, generate one
            $needCaptcha = captchaRequiredForLogin($ip);
            if ($needCaptcha && empty($_SESSION['captcha_question'])) {
                captchaGenerate();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - FreshFruits Market</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="auth-page">
  <div class="auth-container">
    <div class="auth-card">
      <h1 class="auth-title">Login</h1>

      <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
      <?php endif; ?>

      <?php if (isset($_GET['registered'])): ?>
      <div class="alert alert-success">Registration successful! Please login.</div>
      <?php endif; ?>

      <?php if (isset($_GET['logout'])): ?>
      <div class="alert alert-info">You have been logged out successfully.</div>
      <?php endif; ?>

      <form method="POST" action="">
        <?= csrfField() ?>

        <div class="form-group">
          <label for="username">Username or Email</label>
          <input type="text" id="username" name="username" required
            value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required>
        </div>

        <?php
          $ip = $_SERVER['REMOTE_ADDR'] ?? '';
          $needCaptcha = captchaRequiredForLogin($ip);
          if ($needCaptcha && empty($_SESSION['captcha_question'])) {
              captchaGenerate();
          }
        ?>
        <?php if ($needCaptcha): ?>
        <div class="form-group">
          <label for="captcha_answer">
            <?= htmlspecialchars($_SESSION['captcha_question'] ?? 'CAPTCHA', ENT_QUOTES, 'UTF-8') ?>
          </label>
          <input type="text" id="captcha_answer" name="captcha_answer" required placeholder="Enter answer">
          <small class="text-muted">Security check enabled due to repeated failed login attempts.</small>
        </div>
        <?php endif; ?>

        <div class="form-group">
          <button type="submit" class="btn btn-primary btn-block">Login</button>
        </div>

        <div class="auth-links">
          <p>Don't have an account? <a href="register.php">Register here</a></p>
          <p><a href="forgot_password.php">Forgot your password?</a></p>
        </div>

        <div class="role-selection">
          <p>Login as:</p>
          <div class="role-buttons">
            <button type="button" onclick="setRole('buyer')" class="btn btn-outline">Buyer</button>
            <button type="button" onclick="setRole('seller')" class="btn btn-outline">Seller</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <script>
  function setRole(role) {
    document.getElementById('username').value = role === 'buyer' ? 'buyer@example.com' : 'seller@example.com';
    document.getElementById('password').value = role === 'buyer' ? 'Buyer@Secure123' : 'Seller@Secure123';
  }
  </script>
</body>

</html>