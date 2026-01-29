<?php
require_once '../includes/init.php';
requireRole('seller');
checkPasswordExpiry();

$user = Auth::getCurrentUser();
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF();
    
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        
        // Validation
        if (empty($full_name)) {
            $errors[] = 'Full name is required';
        }
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required';
        }
        
        // Check if email is already used by another user
        $stmt = db_prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user['id']]);
        if ($stmt->fetch()) {
            $errors[] = 'Email already exists';
        }
        
        if (empty($errors)) {
            // Handle profile photo upload
            $profile_photo = $user['profile_photo'];
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == UPLOAD_ERR_OK) {
                $upload_errors = FileUpload::validateFile($_FILES['profile_photo']);
                
                if (empty($upload_errors)) {
                    // Delete old photo if exists
                    if ($profile_photo) {
                        FileUpload::deleteFile($profile_photo);
                    }
                    
                    $profile_photo = FileUpload::uploadProfilePhoto($_FILES['profile_photo'], $user['id']);
                } else {
                    $errors = array_merge($errors, $upload_errors);
                }
            }
            
            if (empty($errors)) {
                $stmt = db_prepare("
                    UPDATE users 
                    SET full_name = ?, email = ?, phone = ?, address = ?, profile_photo = ?, updated_at = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$full_name, $email, $phone, $address, $profile_photo, $user['id']]);
                
                Auth::logAuditEvent('profile_updated', [
                    'user_id' => $user['id'],
                    'fields' => ['full_name', 'email', 'phone', 'address', 'profile_photo']
                ]);
                
                $success = 'Profile updated successfully';
                
                // Refresh user data
                $stmt = db_prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$user['id']]);
                $user = $stmt->fetch();
                $_SESSION['username'] = $user['username'];
            }
        }
    }
}

// Get seller stats (simple + safe)
$stmt = db_prepare("
    SELECT 
        (SELECT COUNT(*) FROM products WHERE seller_id = ?) as total_products,
        (SELECT COUNT(*) 
         FROM orders o 
         WHERE EXISTS (
            SELECT 1 FROM order_items oi 
            WHERE oi.order_id = o.id AND oi.seller_id = ?
         )
         AND o.status = 'delivered'
        ) as total_orders,
        (SELECT SUM(oi.subtotal)
         FROM order_items oi
         JOIN orders o ON oi.order_id = o.id
         WHERE oi.seller_id = ? AND o.status = 'delivered'
        ) as total_revenue
");
$stmt->execute([$user['id'], $user['id'], $user['id']]);
$stats = $stmt->fetch();

$page_title = "My Profile";
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/seller_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>My Profile</h1>
    </header>

    <?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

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

    <div class="profile-container">
      <div class="profile-columns">
        <!-- Left Column -->
        <div class="profile-left">
          <div class="profile-card">
            <div class="profile-header">
              <div class="profile-photo-large">
                <?php if ($user['profile_photo']): ?>
                <img src="<?= htmlspecialchars($user['profile_photo']) ?>" alt="Profile Photo">
                <?php else: ?>
                <div class="profile-initial-large">
                  <?= strtoupper(substr($user['username'], 0, 1)) ?>
                </div>
                <?php endif; ?>
              </div>

              <div class="profile-info">
                <h2><?= htmlspecialchars($user['full_name'] ?? $user['username']) ?></h2>
                <p class="profile-role seller">Seller</p>
                <p class="profile-meta">
                  <span>Member since <?= date('F Y', strtotime($user['created_at'])) ?></span>
                  <span>Last login:
                    <?= $user['last_login_at'] ? date('M j, g:i A', strtotime($user['last_login_at'])) : 'Never' ?></span>
                </p>
              </div>
            </div>

            <div class="profile-stats">
              <div class="stat-item">
                <span class="stat-label">Total Products</span>
                <span class="stat-value"><?= (int)($stats['total_products'] ?? 0) ?></span>
              </div>
              <div class="stat-item">
                <span class="stat-label">Total Orders</span>
                <span class="stat-value"><?= (int)($stats['total_orders'] ?? 0) ?></span>
              </div>
              <div class="stat-item">
                <span class="stat-label">Total Revenue</span>
                <span class="stat-value">$<?= number_format($stats['total_revenue'] ?? 0, 2) ?></span>
              </div>
            </div>
          </div>

          <!-- Security Card -->
          <div class="card">
            <div class="card-header">
              <h3>Account Security</h3>
            </div>
            <div class="card-body">
              <div class="security-info">
                <div class="security-item">
                  <span class="security-label">Last Password Change</span>
                  <span class="security-value">
                    <?= $user['password_changed_at'] ? date('M j, Y', strtotime($user['password_changed_at'])) : 'Never' ?>
                  </span>
                </div>
                <div class="security-item">
                  <span class="security-label">Change Password</span>
                  <span class="security-value">
                    <a href="change_password.php" class="btn btn-small">Update</a>
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Right Column: Edit Profile -->
        <div class="profile-right">
          <div class="card">
            <div class="card-header">
              <h3>Edit Profile Information</h3>
            </div>
            <div class="card-body">
              <form method="POST" action="" enctype="multipart/form-data">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update_profile">

                <div class="form-group">
                  <label for="username">Username</label>
                  <input type="text" id="username" value="<?= htmlspecialchars($user['username']) ?>" disabled>
                  <small class="form-text">Username cannot be changed</small>
                </div>

                <div class="form-group">
                  <label for="full_name">Full Name *</label>
                  <input type="text" id="full_name" name="full_name" required
                    value="<?= htmlspecialchars($user['full_name'] ?? '') ?>">
                </div>

                <div class="form-group">
                  <label for="email">Email Address *</label>
                  <input type="email" id="email" name="email" required value="<?= htmlspecialchars($user['email']) ?>">
                </div>

                <div class="form-group">
                  <label for="phone">Phone Number</label>
                  <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                </div>

                <div class="form-group">
                  <label for="address">Address</label>
                  <textarea id="address" name="address"
                    rows="3"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                  <label for="profile_photo">Profile Photo</label>
                  <input type="file" id="profile_photo" name="profile_photo" accept="image/*">
                </div>

                <div class="form-group">
                  <button type="submit" class="btn btn-primary">Save Changes</button>
                  <a href="change_password.php" class="btn btn-outline">Change Password</a>
                </div>

              </form>
            </div>
          </div>

        </div>
      </div>
    </div>

  </main>
</div>
<?php include '../includes/footer.php'; ?>