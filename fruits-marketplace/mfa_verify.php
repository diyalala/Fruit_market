<?php
require_once 'includes/init.php';

if (empty($_SESSION['pending_user_id']) || empty($_SESSION['mfa_started_at'])) {
    redirect('login.php');
}

// Expire MFA step after 5 minutes
if (time() - (int)$_SESSION['mfa_started_at'] > 300) {
    unset($_SESSION['pending_user_id'], $_SESSION['mfa_started_at']);
    redirect('login.php?mfa_expired=1');
}

$error = '';
$success = '';

$userId = (int)$_SESSION['pending_user_id'];

// Load user details for redirect + ensure admin isn't here
$stmt = db_prepare("SELECT id, role, mfa_enabled FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    unset($_SESSION['pending_user_id'], $_SESSION['mfa_started_at']);
    redirect('login.php');
}

// Extra safety: admin should never do MFA
if (($user['role'] ?? '') === 'admin') {
    unset($_SESSION['pending_user_id'], $_SESSION['mfa_started_at']);
    Auth::completeLogin($user);
    redirect('/fruits-marketplace/admin/dashboard.php');
}

if ((int)$user['mfa_enabled'] !== 1) {
    // MFA disabled -> just log in
    Auth::completeLogin($user);
    unset($_SESSION['pending_user_id'], $_SESSION['mfa_started_at']);

    switch ($user['role']) {
        case 'seller':
            redirect('/fruits-marketplace/seller/dashboard.php');
        case 'buyer':
            redirect('/fruits-marketplace/buyer/home.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF();

    if (isset($_POST['resend'])) {
        if (!mfaOtpCanResend($userId)) {
            $error = "Please wait 30 seconds before requesting a new OTP.";
        } else {
            // Need identifier for log
            $stmt = db_prepare("SELECT email, username FROM users WHERE id=?");
            $stmt->execute([$userId]);
            $u = $stmt->fetch();
            $identifier = $u['email'] ?? ($u['username'] ?? 'user');

            mfaOtpCreateForUser($userId, $identifier);
            $success = "A new OTP was generated (check Dev OTP Inbox).";
        }
    }

    if (isset($_POST['verify'])) {
        $code = $_POST['otp_code'] ?? '';
        $verify = mfaOtpVerifyForUser($userId, $code);

        if (!$verify['success']) {
            $error = $verify['message'];
        } else {
            Auth::completeLogin($user);

            unset($_SESSION['pending_user_id'], $_SESSION['mfa_started_at']);

            switch ($user['role']) {
                case 'seller':
                    redirect('/fruits-marketplace/seller/dashboard.php');
                case 'buyer':
                    redirect('/fruits-marketplace/buyer/home.php');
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
  <title>OTP Verification - FreshFruits Market</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="auth-page">
  <div class="auth-container">
    <div class="auth-card">
      <h1 class="auth-title">OTP Verification</h1>

      <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
      <?php endif; ?>

      <?php if ($success): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
      <?php endif; ?>

      <p>Enter the 6-digit OTP. (On localhost, open Dev OTP Inbox to see the OTP.)</p>

      <form method="POST">
        <?= csrfField() ?>

        <div class="form-group">
          <label for="otp_code">OTP Code</label>
          <input type="text" id="otp_code" name="otp_code" required inputmode="numeric" pattern="\d{6}" maxlength="6"
            placeholder="123456">
        </div>

        <div class="form-group">
          <button class="btn btn-primary btn-block" type="submit" name="verify" value="1">Verify OTP</button>
        </div>

        <div class="form-group">
          <button class="btn btn-outline btn-block" type="submit" name="resend" value="1">Resend OTP</button>
        </div>
      </form>

      <div class="auth-links">
        <p><a href="dev_mfa_inbox.php">Open Dev OTP Inbox (localhost)</a></p>
        <p><a href="login.php">Back to login</a></p>
      </div>

    </div>
  </div>
</body>

</html>