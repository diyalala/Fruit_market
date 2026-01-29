<?php
require_once 'includes/init.php';

// Only allow on localhost
$host = $_SERVER['HTTP_HOST'] ?? '';
$addr = $_SERVER['REMOTE_ADDR'] ?? '';
$isLocal = (stripos($host, 'localhost') !== false)
    || (stripos($host, '127.0.0.1') !== false)
    || ($addr === '127.0.0.1' || $addr === '::1');

if (!$isLocal) {
    http_response_code(403);
    die('Dev inbox is disabled outside localhost.');
}

// OPTIONAL: if you want, you can restrict this page to admin only.
// But you said admin won't use MFA; still admin can view inbox.
// Uncomment if you want admin-only:
// requireLogin();
// $u = Auth::getCurrentUser();
// if (($u['role'] ?? '') !== 'admin') { http_response_code(403); die('Forbidden'); }

$logFile = __DIR__ . '/storage/dev_mfa_otps.log';

$lines = [];
if (file_exists($logFile)) {
    $content = file($logFile, FILE_IGNORE_NEW_LINES);
    $lines = array_reverse(array_slice($content, -30)); // show last 30 newest first
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dev OTP Inbox</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="auth-page">
  <div class="auth-container">
    <div class="auth-card">
      <h1 class="auth-title">Dev OTP Inbox (Localhost Only)</h1>

      <p><strong>Note:</strong> OTP delivery is simulated for localhost. In production, OTP would be sent via email
        (SMTP/TLS).</p>

      <div
        style="text-align:left; background:#f7f7f7; padding:12px; border-radius:8px; max-height:420px; overflow:auto;">
        <?php if (empty($lines)): ?>
        <p>No OTPs logged yet. Trigger a buyer/seller login first.</p>
        <?php else: ?>
        <?php foreach ($lines as $line): ?>
        <div style="font-family: monospace; padding:6px 0; border-bottom:1px solid #e0e0e0;">
          <?= htmlspecialchars($line, ENT_QUOTES, 'UTF-8') ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="auth-links" style="margin-top:12px;">
        <p><a href="mfa_verify.php">Back to OTP Verification</a></p>
      </div>
    </div>
  </div>
</body>

</html>