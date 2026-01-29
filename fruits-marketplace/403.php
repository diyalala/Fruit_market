<?php
http_response_code(403);
$page_title = "Access Denied";
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Access Denied - FreshFruits Market</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="error-page">
  <div class="error-container">
    <div class="error-content">
      <div class="error-icon">⛔</div>
      <h1>403 - Access Denied</h1>
      <p class="error-message">You don't have permission to access this page.</p>

      <div class="error-details">
        <p>This could be because:</p>
        <ul>
          <li>Your account doesn't have the required permissions</li>
          <li>You're trying to access a restricted area</li>
          <li>Your session has expired</li>
        </ul>
      </div>

      <div class="error-actions">
        <?php if (isset($_SESSION['user_id'])): ?>
        <?php 
                    $user = Auth::getCurrentUser();
                    $dashboard = $user['role'] . '/dashboard.php';
                    ?>
        <a href="<?= $dashboard ?>" class="btn btn-primary">Go to Dashboard</a>
        <?php else: ?>
        <a href="login.php" class="btn btn-primary">Go to Login</a>
        <?php endif; ?>
        <a href="index.php" class="btn btn-outline">Return to Home</a>
      </div>

      <div class="error-help">
        <p>If you believe this is an error, please <a href="contact.php">contact support</a>.</p>
      </div>
    </div>
  </div>
</body>

</html>