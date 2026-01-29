<?php
require_once '../includes/init.php';
requireRole('admin');
checkPasswordExpiry();

$user_id = $_GET['id'] ?? 0;

// Get user to edit
$stmt = db_prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['flash_message'] = 'User not found';
    $_SESSION['flash_type'] = 'danger';
    header('Location: manage_users.php');
    exit;
}

// Prevent editing own account via this page (use profile.php instead)
if ($user_id == $_SESSION['user_id']) {
    header('Location: profile.php');
    exit;
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF();
    
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $role = $_POST['role'] ?? '';
    $status = $_POST['status'] ?? '';
    
    // Validation
    if (empty($full_name)) {
        $errors[] = 'Full name is required';
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required';
    }
    
    // Check if email is already used by another user
    $stmt = db_prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $user_id]);
    if ($stmt->fetch()) {
        $errors[] = 'Email already exists';
    }
    
    if (!in_array($role, ['admin', 'seller', 'buyer'])) {
        $errors[] = 'Invalid role';
    }
    
    if (!in_array($status, ['active', 'inactive', 'locked'])) {
        $errors[] = 'Invalid status';
    }
    
    if (empty($errors)) {
        try {
            $pdo = Database::getConnection();
            $pdo->beginTransaction();
            
            // Update user
            $stmt = db_prepare("
                UPDATE users 
                SET full_name = ?, email = ?, phone = ?, address = ?, role = ?, status = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$full_name, $email, $phone, $address, $role, $status, $user_id]);
            
            // If role changed from seller to non-seller, deactivate products
            if ($user['role'] === 'seller' && $role !== 'seller') {
                $stmt = db_prepare("UPDATE products SET is_active = FALSE WHERE seller_id = ?");
                $stmt->execute([$user_id]);
            }
            
            // If role changed to seller, ensure they have products active
            if ($user['role'] !== 'seller' && $role === 'seller') {
                $stmt = db_prepare("UPDATE products SET is_active = TRUE WHERE seller_id = ?");
                $stmt->execute([$user_id]);
            }
            
            // Log the event
            Auth::logAuditEvent('user_updated_by_admin', [
                'user_id' => $user_id,
                'admin_id' => $_SESSION['user_id'],
                'changes' => [
                    'full_name' => $full_name != $user['full_name'],
                    'email' => $email != $user['email'],
                    'phone' => $phone != $user['phone'],
                    'role' => $role != $user['role'],
                    'status' => $status != $user['status']
                ]
            ]);
            
            $pdo->commit();
            
            $success = 'User updated successfully';
            
            // Refresh user data
            $stmt = db_prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("User update failed: " . $e->getMessage());
            $errors[] = 'Failed to update user. Please try again.';
        }
    }
}

$page_title = "Edit User";
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/admin_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>Edit User: <?= htmlspecialchars($user['username']) ?></h1>
      <div class="header-actions">
        <a href="manage_users.php" class="btn btn-outline">← Back to Users</a>
      </div>
    </header>

    <?php if ($success): ?>
    <div class="alert alert-success">
      <h3>✅ User Updated</h3>
      <p><?= htmlspecialchars($success) ?></p>
      <div class="alert-actions">
        <a href="manage_users.php" class="btn btn-primary">Back to Users</a>
        <a href="edit_user.php?id=<?= $user_id ?>" class="btn btn-outline">Continue Editing</a>
      </div>
    </div>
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

    <div class="user-edit-container">
      <div class="user-basic-info">
        <div class="user-avatar-large">
          <?php if ($user['profile_photo']): ?>
          <img src="<?= htmlspecialchars($user['profile_photo']) ?>" alt="Profile">
          <?php else: ?>
          <div class="avatar-placeholder">
            <?= strtoupper(substr($user['username'], 0, 1)) ?>
          </div>
          <?php endif; ?>
        </div>
        <div class="user-details">
          <h3><?= htmlspecialchars($user['full_name'] ?? $user['username']) ?></h3>
          <p class="user-email"><?= htmlspecialchars($user['email']) ?></p>
          <div class="user-meta">
            <span class="meta-badge role-<?= $user['role'] ?>"><?= ucfirst($user['role']) ?></span>
            <span class="meta-badge status-<?= $user['status'] ?>"><?= ucfirst($user['status']) ?></span>
            <span class="meta-text">ID: <?= $user['id'] ?></span>
          </div>
        </div>
      </div>

      <div class="form-card">
        <form method="POST" action="" id="editUserForm">
          <?= csrfField() ?>

          <div class="form-section">
            <h3>Basic Information</h3>

            <div class="form-group">
              <label for="username">Username</label>
              <input type="text" id="username" value="<?= htmlspecialchars($user['username']) ?>" disabled>
              <small class="form-text">Username cannot be changed</small>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" required
                  value="<?= htmlspecialchars($user['full_name'] ?? '') ?>">
              </div>

              <div class="form-group">
                <label for="email">Email Address *</label>
                <input type="email" id="email" name="email" required value="<?= htmlspecialchars($user['email']) ?>">
              </div>
            </div>
          </div>

          <div class="form-section">
            <h3>Account Settings</h3>

            <div class="form-row">
              <div class="form-group">
                <label for="role">Role *</label>
                <select id="role" name="role" required>
                  <option value="buyer" <?= $user['role'] == 'buyer' ? 'selected' : '' ?>>Buyer</option>
                  <option value="seller" <?= $user['role'] == 'seller' ? 'selected' : '' ?>>Seller</option>
                  <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
                <small class="form-text">
                  <?php if ($user['role'] === 'seller'): ?>
                  Changing from Seller will deactivate their products
                  <?php endif; ?>
                </small>
              </div>

              <div class="form-group">
                <label for="status">Status *</label>
                <select id="status" name="status" required>
                  <option value="active" <?= $user['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                  <option value="inactive" <?= $user['status'] == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                  <option value="locked" <?= $user['status'] == 'locked' ? 'selected' : '' ?>>Locked</option>
                </select>
              </div>
            </div>
          </div>

          <div class="form-section">
            <h3>Contact Information</h3>

            <div class="form-group">
              <label for="phone">Phone Number</label>
              <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
            </div>

            <div class="form-group">
              <label for="address">Address</label>
              <textarea id="address" name="address" rows="3"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
            </div>
          </div>

          <div class="form-section">
            <h3>Account Statistics</h3>

            <div class="stats-grid compact">
              <div class="stat-item">
                <span class="stat-label">Created</span>
                <span class="stat-value"><?= date('Y-m-d', strtotime($user['created_at'])) ?></span>
              </div>
              <div class="stat-item">
                <span class="stat-label">Last Login</span>
                <span class="stat-value">
                  <?= $user['last_login_at'] ? date('Y-m-d', strtotime($user['last_login_at'])) : 'Never' ?>
                </span>
              </div>
              <div class="stat-item">
                <span class="stat-label">Failed Attempts</span>
                <span class="stat-value"><?= $user['failed_attempts'] ?></span>
              </div>
              <div class="stat-item">
                <span class="stat-label">Lockout Until</span>
                <span class="stat-value">
                  <?php if ($user['lockout_until'] && strtotime($user['lockout_until']) > time()): ?>
                  <?= date('Y-m-d H:i', strtotime($user['lockout_until'])) ?>
                  <?php else: ?>
                  Not locked
                  <?php endif; ?>
                </span>
              </div>
            </div>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn btn-primary btn-large">Update User</button>
            <a href="manage_users.php" class="btn btn-outline">Cancel</a>

            <div class="action-links">
              <a href="reset_user_password.php?id=<?= $user_id ?>" class="link"
                onclick="return confirm('Reset password for this user?')">Reset Password</a>
              <?php if ($user['id'] != $_SESSION['user_id']): ?>
              <a href="delete_user.php?id=<?= $user_id ?>" class="link danger" onclick="return confirmDelete()">Delete
                User</a>
              <?php endif; ?>
            </div>
          </div>
        </form>
      </div>

      <!-- User Activity -->
      <div class="card">
        <div class="card-header">
          <h3>Recent Activity</h3>
        </div>
        <div class="card-body">
          <?php
                    $stmt = db_prepare("
                        SELECT * FROM audit_logs 
                        WHERE user_id = ? 
                        ORDER BY created_at DESC 
                        LIMIT 5
                    ");
                    $stmt->execute([$user_id]);
                    $activities = $stmt->fetchAll();
                    ?>

          <?php if (empty($activities)): ?>
          <p class="text-muted">No recent activity</p>
          <?php else: ?>
          <div class="activity-list">
            <?php foreach ($activities as $activity): ?>
            <div class="activity-item">
              <div class="activity-icon">
                <?php 
                                    $icons = [
                                        'login' => '🔐',
                                        'logout' => '🚪',
                                        'profile_update' => '👤',
                                        'password_change' => '🔒',
                                        'order_placed' => '🛒'
                                    ];
                                    echo $icons[$activity['event_type']] ?? '📝';
                                    ?>
              </div>
              <div class="activity-details">
                <div class="activity-title">
                  <?= ucfirst(str_replace('_', ' ', $activity['event_type'])) ?>
                </div>
                <div class="activity-meta">
                  <span><?= date('M j, g:i A', strtotime($activity['created_at'])) ?></span>
                  <span>IP: <?= htmlspecialchars($activity['ip_address']) ?></span>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
function confirmDelete() {
  return confirm('Are you sure you want to delete this user? This action cannot be undone.');
}

// Form validation
document.getElementById('editUserForm').addEventListener('submit', function(e) {
  const role = document.getElementById('role').value;
  const currentRole = '<?= $user['role'] ?>';

  if (currentRole === 'seller' && role !== 'seller') {
    if (!confirm('Changing role from Seller will deactivate all their products. Continue?')) {
      e.preventDefault();
      return false;
    }
  }

  return true;
});
</script>
<?php include '../includes/footer.php'; ?>