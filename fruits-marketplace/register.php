<?php
require_once 'includes/init.php';

if (Auth::isLoggedIn()) {
    redirect('index.php');
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF();
    
    // Sanitize inputs
    $username = sanitize($_POST['username']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = sanitize($_POST['full_name']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $role = in_array($_POST['role'], ['seller', 'buyer']) ? $_POST['role'] : 'buyer';
    
    // Validation
    if (empty($username)) $errors[] = 'Username is required';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
    if (empty($password)) $errors[] = 'Password is required';
    if ($password !== $confirm_password) $errors[] = 'Passwords do not match';
    
    $password_errors = Auth::validatePassword($password);
    if (!empty($password_errors)) {
        $errors = array_merge($errors, $password_errors);
    }
    
    // Check if username/email exists
    $stmt = db_prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) {
        $errors[] = 'Username or email already exists';
    }
    
    if (empty($errors)) {
        try {
            $pdo = Database::getConnection();
            $pdo->beginTransaction();
            
            $stmt = db_prepare("
                INSERT INTO users (username, email, phone, password_hash, role, full_name, address, password_changed_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $password_hash = Auth::hashPassword($password);
            $stmt->execute([$username, $email, $phone, $password_hash, $role, $full_name, $address]);
            $user_id = Database::lastInsertId();
            
            // Create cart for buyers
            if ($role === 'buyer') {
                $stmt = db_prepare("INSERT INTO cart (buyer_id) VALUES (?)");
                $stmt->execute([$user_id]);
            }
            
            // Log event
            Auth::logAuditEvent('user_registration', [
                'username' => $username,
                'email' => $email,
                'role' => $role
            ], $user_id);
            
            $pdo->commit();
            
            $success = 'Registration successful! You can now login.';
            $_POST = []; // Clear form
            
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Registration failed: " . $e->getMessage());
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register - FreshFruits Market</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="assets/js/password-strength.js" defer></script>
</head>

<body class="auth-page">
  <div class="auth-container">
    <div class="auth-card">
      <h1 class="auth-title">Create Account</h1>

      <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?>
        <p><?= htmlspecialchars($error) ?></p>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($success): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>

      <form method="POST" action="" id="registerForm">
        <?= csrfField() ?>

        <div class="form-group">
          <label for="role">I want to:</label>
          <select id="role" name="role" required>
            <option value="buyer" <?= ($_POST['role'] ?? '') === 'buyer' ? 'selected' : '' ?>>Buy Products</option>
            <option value="seller" <?= ($_POST['role'] ?? '') === 'seller' ? 'selected' : '' ?>>Sell Products</option>
          </select>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="username">Username *</label>
            <input type="text" id="username" name="username" required
              value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
          </div>

          <div class="form-group">
            <label for="email">Email *</label>
            <input type="email" id="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
          </div>
        </div>

        <div class="form-group">
          <label for="full_name">Full Name</label>
          <input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="phone">Phone</label>
            <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
          </div>

          <div class="form-group">
            <label for="password">Password *</label>
            <input type="password" id="password" name="password" required oninput="checkPasswordStrength(this.value)">
            <div class="password-strength">
              <div class="strength-meter"></div>
              <div class="strength-feedback"></div>
            </div>
          </div>
        </div>

        <div class="form-group">
          <label for="confirm_password">Confirm Password *</label>
          <input type="password" id="confirm_password" name="confirm_password" required>
        </div>

        <div class="form-group">
          <label for="address">Address</label>
          <textarea id="address" name="address" rows="3"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
          <button type="submit" class="btn btn-primary btn-block">Register</button>
        </div>

        <div class="auth-links">
          <p>Already have an account? <a href="login.php">Login here</a></p>
        </div>
      </form>
    </div>
  </div>
</body>

</html>