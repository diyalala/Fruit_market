<?php
http_response_code(500);
$page_title = "Server Error";
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Server Error - FreshFruits Market</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="error-page">
  <div class="error-container">
    <div class="error-content">
      <div class="error-icon">⚙️</div>
      <h1>500 - Server Error</h1>
      <p class="error-message">Something went wrong on our end. Please try again later.</p>

      <div class="error-details">
        <p>Our technical team has been notified of this issue.</p>
        <?php if (APP_ENV === 'development' && isset($error_message)): ?>
        <div class="debug-info">
          <p><strong>Debug Information:</strong></p>
          <pre><?= htmlspecialchars($error_message) ?></pre>
        </div>
        <?php endif; ?>
      </div>

      <div class="error-actions">
        <a href="javascript:location.reload()" class="btn btn-primary">Try Again</a>
        <a href="index.php" class="btn btn-outline">Go to Home</a>
      </div>

      <div class="error-status">
        <p><strong>Status:</strong> <span class="status-indicator">🔄 Processing</span></p>
        <p><strong>Time:</strong> <?= date('Y-m-d H:i:s') ?></p>
      </div>

      <div class="error-help">
        <p>If the problem persists, please <a href="contact.php">contact our support team</a>.</p>
        <p>Reference ID: ERR-<?= bin2hex(random_bytes(4)) ?></p>
      </div>
    </div>
  </div>
</body>

</html>