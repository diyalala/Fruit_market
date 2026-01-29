<?php

require_once '../includes/init.php';
requireRole('admin');
checkPasswordExpiry();

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';

// Build query
$query = "SELECT * FROM users WHERE 1=1";
$count_query = "SELECT COUNT(*) as total FROM users WHERE 1=1";
$params = [];
$types = '';

if ($search) {
    $query .= " AND (username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
    $count_query .= " AND (username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $types .= 'sss';
}

if ($role_filter && in_array($role_filter, ['admin', 'seller', 'buyer'])) {
    $query .= " AND role = ?";
    $count_query .= " AND role = ?";
    $params[] = $role_filter;
    $types .= 's';
}

$query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params_count = $params;
$params = array_merge($params, [$limit, $offset]);
$types .= 'ii';

// Get total count
$stmt = db_prepare($count_query);
if (!empty($params_count)) {
    $stmt->execute($params_count);
} else {
    $stmt->execute();
}
$total_result = $stmt->fetch();
$total_users = $total_result['total'];
$total_pages = ceil($total_users / $limit);

// Get users
$stmt = db_prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

$page_title = "Manage Users";
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/admin_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>Manage Users</h1>
      <div class="header-actions">
        <button class="btn btn-primary" onclick="showAddUserModal()">+ Add User</button>
      </div>
    </header>

    <!-- Filters -->
    <div class="filters-card">
      <form method="GET" class="filter-form">
        <div class="filter-grid">
          <div class="form-group">
            <input type="text" name="search" placeholder="Search users..." value="<?= htmlspecialchars($search) ?>">
          </div>
          <div class="form-group">
            <select name="role">
              <option value="">All Roles</option>
              <option value="admin" <?= $role_filter == 'admin' ? 'selected' : '' ?>>Admin</option>
              <option value="seller" <?= $role_filter == 'seller' ? 'selected' : '' ?>>Seller</option>
              <option value="buyer" <?= $role_filter == 'buyer' ? 'selected' : '' ?>>Buyer</option>
            </select>
          </div>
          <div class="form-group">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="manage_users.php" class="btn btn-outline">Reset</a>
          </div>
        </div>
      </form>
    </div>

    <!-- Users Table -->
    <div class="table-card">
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>User</th>
              <th>Role</th>
              <th>Status</th>
              <th>Joined</th>
              <th>Last Login</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $user): ?>
            <tr>
              <td><?= $user['id'] ?></td>
              <td>
                <div class="user-cell">
                  <?php if ($user['profile_photo']): ?>
                  <img src="<?= htmlspecialchars($user['profile_photo']) ?>" class="user-avatar">
                  <?php else: ?>
                  <div class="user-avatar-initial"><?= strtoupper(substr($user['username'], 0, 1)) ?></div>
                  <?php endif; ?>
                  <div>
                    <strong><?= htmlspecialchars($user['full_name'] ?: $user['username']) ?></strong>
                    <div class="text-muted"><?= htmlspecialchars($user['email']) ?></div>
                  </div>
                </div>
              </td>
              <td>
                <span class="role-badge role-<?= $user['role'] ?>">
                  <?= ucfirst($user['role']) ?>
                </span>
              </td>
              <td>
                <span class="status-badge status-<?= $user['status'] ?>">
                  <?= ucfirst($user['status']) ?>
                </span>
                <?php if ($user['lockout_until'] && strtotime($user['lockout_until']) > time()): ?>
                <span class="lockout-badge">🔒</span>
                <?php endif; ?>
              </td>
              <td><?= date('Y-m-d', strtotime($user['created_at'])) ?></td>
              <td>
                <?php if ($user['last_login_at']): ?>
                <?= date('Y-m-d', strtotime($user['last_login_at'])) ?>
                <?php else: ?>
                <span class="text-muted">Never</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="action-buttons">
                  <a href="edit_user.php?id=<?= $user['id'] ?>" class="btn btn-small btn-outline">Edit</a>
                  <button
                    onclick="showResetPasswordModal(<?= $user['id'] ?>, '<?= htmlspecialchars($user['username']) ?>')"
                    class="btn btn-small">Reset PW</button>
                  <?php if ($user['id'] != $_SESSION['user_id']): ?>
                  <button onclick="confirmDelete(<?= $user['id'] ?>)" class="btn btn-small btn-danger">Delete</button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <?php if ($total_pages > 1): ?>
      <div class="pagination">
        <?php if ($page > 1): ?>
        <a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&role=<?= $role_filter ?>"
          class="page-link">Previous</a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <?php if ($i == 1 || $i == $total_pages || ($i >= $page-2 && $i <= $page+2)): ?>
        <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&role=<?= $role_filter ?>"
          class="page-link <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php elseif ($i == $page-3 || $i == $page+3): ?>
        <span class="page-dots">...</span>
        <?php endif; ?>
        <?php endfor; ?>

        <?php if ($page < $total_pages): ?>
        <a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&role=<?= $role_filter ?>"
          class="page-link">Next</a>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>

    <div class="stats-summary">
      <div class="stat-item">
        <span class="stat-label">Total Users</span>
        <span class="stat-value"><?= $total_users ?></span>
      </div>
      <div class="stat-item">
        <span class="stat-label">Admins</span>
        <span class="stat-value">
          <?php 
                    $stmt = db_prepare("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
                    $stmt->execute();
                    echo $stmt->fetch()['count'];
                    ?>
        </span>
      </div>
      <div class="stat-item">
        <span class="stat-label">Sellers</span>
        <span class="stat-value">
          <?php 
                    $stmt = db_prepare("SELECT COUNT(*) as count FROM users WHERE role = 'seller'");
                    $stmt->execute();
                    echo $stmt->fetch()['count'];
                    ?>
        </span>
      </div>
      <div class="stat-item">
        <span class="stat-label">Buyers</span>
        <span class="stat-value">
          <?php 
                    $stmt = db_prepare("SELECT COUNT(*) as count FROM users WHERE role = 'buyer'");
                    $stmt->execute();
                    echo $stmt->fetch()['count'];
                    ?>
        </span>
      </div>
    </div>
  </main>
</div>

<!-- Add User Modal -->
<div id="addUserModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Add New User</h3>
      <button class="modal-close" onclick="closeModal('addUserModal')">&times;</button>
    </div>
    <div class="modal-body">
      <form id="addUserForm" method="POST" action="add_user.php">
        <?= csrfField() ?>
        <div class="form-group">
          <label>Username *</label>
          <input type="text" name="username" required>
        </div>
        <div class="form-group">
          <label>Email *</label>
          <input type="email" name="email" required>
        </div>
        <div class="form-group">
          <label>Password *</label>
          <input type="password" name="password" required>
          <div class="password-strength"></div>
        </div>
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="full_name">
        </div>
        <div class="form-group">
          <label>Role *</label>
          <select name="role" required>
            <option value="buyer">Buyer</option>
            <option value="seller">Seller</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <div class="form-group">
          <label>Phone</label>
          <input type="tel" name="phone">
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Create User</button>
          <button type="button" class="btn btn-outline" onclick="closeModal('addUserModal')">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Reset Password Modal -->
<div id="resetPasswordModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Reset Password</h3>
      <button class="modal-close" onclick="closeModal('resetPasswordModal')">&times;</button>
    </div>
    <div class="modal-body">
      <form id="resetPasswordForm" method="POST" action="reset_user_password.php">
        <?= csrfField() ?>
        <input type="hidden" name="user_id" id="reset_user_id">
        <p>Reset password for <strong id="reset_username"></strong></p>
        <div class="form-group">
          <label>New Password *</label>
          <input type="password" name="new_password" required>
        </div>
        <div class="form-group">
          <label>Confirm Password *</label>
          <input type="password" name="confirm_password" required>
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Reset Password</button>
          <button type="button" class="btn btn-outline" onclick="closeModal('resetPasswordModal')">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function showAddUserModal() {
  document.getElementById('addUserModal').style.display = 'block';
}

function showResetPasswordModal(userId, username) {
  document.getElementById('reset_user_id').value = userId;
  document.getElementById('reset_username').textContent = username;
  document.getElementById('resetPasswordModal').style.display = 'block';
}

function closeModal(modalId) {
  document.getElementById(modalId).style.display = 'none';
}

function confirmDelete(userId) {
  if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
    window.location.href = 'delete_user.php?id=' + userId + '&csrf_token=' + window.csrfToken;
  }
}

// Close modal when clicking outside
window.onclick = function(event) {
  if (event.target.classList.contains('modal')) {
    event.target.style.display = 'none';
  }
}
</script>
<?php include '../includes/footer.php'; ?>