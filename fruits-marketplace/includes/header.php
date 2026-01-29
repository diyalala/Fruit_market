<?php
$current_user = Auth::isLoggedIn() ? Auth::getCurrentUser() : null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $page_title ?? 'FreshFruits Market' ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <link rel="icon" type="image/x-icon" href="<?= BASE_URL ?>/assets/images/favicon.ico">

  <!-- Security Headers -->
  <meta http-equiv="Content-Security-Policy"
    content="default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob: <?= BASE_URL ?>; font-src 'self'; connect-src 'self'">
  <meta http-equiv="X-Frame-Options" content="DENY">
  <meta http-equiv="X-Content-Type-Options" content="nosniff">
  <meta name="referrer" content="strict-origin-when-cross-origin">

  <script>
  // Store CSRF token for AJAX requests
  window.csrfToken = '<?= $_SESSION['csrf_token'] ?? '' ?>';
  window.baseUrl = '<?= BASE_URL ?>';
  </script>
</head>

<body>
  <?php if (Auth::isLoggedIn() && isset($_SESSION['require_password_change'])): ?>
  <div class="password-expiry-warning">
    ⚠️ Your password has expired. Please <a href="change_password.php?expired=1">change it now</a>.
  </div>
  <?php endif; ?>

  <?php if (isset($_SESSION['flash_message'])): ?>
  <div class="flash-message <?= $_SESSION['flash_type'] ?? 'info' ?>">
    <?= htmlspecialchars($_SESSION['flash_message']) ?>
    <button class="close-flash">&times;</button>
  </div>
  <?php 
    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_type']);
    endif; ?>