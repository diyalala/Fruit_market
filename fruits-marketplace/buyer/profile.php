<?php
require_once '../includes/init.php';
requireRole('buyer');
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

// Get buyer stats
$stmt = db_prepare("
    SELECT 
        COUNT(*) as total_orders,
        SUM(total_amount) as total_spent,
        AVG(total_amount) as avg_order_value
    FROM orders 
    WHERE buyer_id = ? AND status = 'delivered'
");
$stmt->execute([$user['id']]);
$stats = $stmt->fetch();

$page_title = "My Profile";
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/buyer_sidebar.php'; ?>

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
        <!-- Left Column: Profile Information -->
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
                <p class="profile-role buyer">Buyer</p>
                <p class="profile-meta">
                  <span>Member since <?= date('F Y', strtotime($user['created_at'])) ?></span>
                  <span>Last login:
                    <?= $user['last_login_at'] ? date('M j, g:i A', strtotime($user['last_login_at'])) : 'Never' ?></span>
                </p>
              </div>
            </div>

            <div class="profile-stats">
              <div class="stat-item">
                <span class="stat-label">Total Orders</span>
                <span class="stat-value"><?= $stats['total_orders'] ?? 0 ?></span>
              </div>
              <div class="stat-item">
                <span class="stat-label">Total Spent</span>
                <span class="stat-value">$<?= number_format($stats['total_spent'] ?? 0, 2) ?></span>
              </div>
              <div class="stat-item">
                <span class="stat-label">Avg Order</span>
                <span class="stat-value">$<?= number_format($stats['avg_order_value'] ?? 0, 2) ?></span>
              </div>
            </div>
          </div>

          <!-- Security Information -->
          <div class="card">
            <div class="card-header">
              <h3>Account Security</h3>
            </div>
            <div class="card-body">
              <div class="security-info">
                <div class="security-item">
                  <span class="security-label">Password Strength</span>
                  <span class="security-value">
                    <?php if ($user['password_changed_at']): ?>
                    <span class="badge badge-success">Strong</span>
                    <?php else: ?>
                    <span class="badge badge-warning">Setup Required</span>
                    <?php endif; ?>
                  </span>
                </div>
                <div class="security-item">
                  <span class="security-label">Last Password Change</span>
                  <span
                    class="security-value"><?= $user['password_changed_at'] ? date('M j, Y', strtotime($user['password_changed_at'])) : 'Never' ?></span>
                </div>
                <div class="security-item">
                  <span class="security-label">Two-Factor Auth</span>
                  <span class="security-value">
                    <span class="badge badge-warning">Disabled</span>
                    <a href="#" class="btn btn-small">Enable</a>
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Right Column: Edit Profile Form -->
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
                  <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                </div>

                <div class="form-group">
                  <label for="address">Shipping Address</label>
                  <textarea id="address" name="address"
                    rows="3"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                  <small class="form-text">This will be used as your default shipping address</small>
                </div>

                <div class="form-group">
                  <label for="profile_photo">Profile Photo</label>
                  <input type="file" id="profile_photo" name="profile_photo" accept="image/*">
                  <small class="form-text">Max 5MB. JPG, PNG, or GIF format.</small>

                  <?php if ($user['profile_photo']): ?>
                  <div class="current-photo">
                    <p>Current Photo:</p>
                    <img src="<?= htmlspecialchars($user['profile_photo']) ?>" class="photo-thumbnail">
                  </div>
                  <?php endif; ?>
                </div>

                <div class="form-actions">
                  <button type="submit" class="btn btn-primary">Update Profile</button>
                </div>
              </form>
            </div>
          </div>

          <!-- Account Actions -->
          <div class="card">
            <div class="card-header">
              <h3>Account Actions</h3>
            </div>
            <div class="card-body">
              <div class="account-actions">
                <a href="change_password.php" class="btn btn-outline btn-block">Change Password</a>
                <a href="order_history.php" class="btn btn-outline btn-block">View Order History</a>
                <a href="wishlist.php" class="btn btn-outline btn-block">My Wishlist</a>
                <button onclick="exportData()" class="btn btn-outline btn-block">Export My Data</button>
                <button onclick="deactivateAccount()" class="btn btn-danger btn-block">Deactivate Account</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
function exportData() {
  if (confirm('This will export all your personal data as a JSON file. Continue?')) {
    fetch('export_user_data.php')
      .then(response => response.blob())
      .then(blob => {
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `user-data-${new Date().toISOString().split('T')[0]}.json`;
        document.body.appendChild(a);
        a.click();
        window.URL.revokeObjectURL(url);
      });
  }
}

function deactivateAccount() {
  if (confirm('Are you sure you want to deactivate your account? You will be logged out immediately.')) {
    fetch('deactivate_account.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `csrf_token=${window.csrfToken}`
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          alert('Account deactivated. You will be logged out.');
          window.location.href = '../logout.php';
        } else {
          alert('Failed to deactivate account');
        }
      });
  }
}
</script>
<?php include '../includes/footer.php'; ?>