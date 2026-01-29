<?php
$user = Auth::getCurrentUser();
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
  <div class="sidebar-header">
    <div class="user-info">
      <h4><?= htmlspecialchars($_SESSION['username'] ?? $user['username'] ?? '') ?></h4>
      <span class="user-role"><?= htmlspecialchars(ucfirst($user['role'] ?? '')) ?></span>
    </div>

  </div>

  <nav class="sidebar-nav">
    <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
      <span class="icon">📊</span>
      <span class="text">Dashboard</span>
    </a>

    <div class="nav-section">
      <span class="section-title">Management</span>
      <a href="manage_users.php" class="<?= $current_page == 'manage_users.php' ? 'active' : '' ?>">
        <span class="icon">👥</span>
        <span class="text">Manage Users</span>
      </a>
      <a href="manage_products.php" class="<?= $current_page == 'manage_products.php' ? 'active' : '' ?>">
        <span class="icon">🍎</span>
        <span class="text">Manage Products</span>
      </a>
      <a href="manage_categories.php" class="<?= $current_page == 'manage_categories.php' ? 'active' : '' ?>">
        <span class="icon">📁</span>
        <span class="text">Categories</span>
      </a>
    </div>

    <div class="nav-section">
      <span class="section-title">Monitoring</span>
      <a href="view_logs.php" class="<?= $current_page == 'view_logs.php' ? 'active' : '' ?>">
        <span class="icon">📝</span>
        <span class="text">System Logs</span>
      </a>
      <a href="analytics.php" class="<?= $current_page == 'analytics.php' ? 'active' : '' ?>">
        <span class="icon">📈</span>
        <span class="text">Analytics</span>
      </a>
    </div>

    <div class="nav-section">
      <span class="section-title">Account</span>
      <a href="profile.php" class="<?= $current_page == 'profile.php' ? 'active' : '' ?>">
        <span class="icon">👤</span>
        <span class="text">Profile</span>
      </a>
      <a href="change_password.php" class="<?= $current_page == 'change_password.php' ? 'active' : '' ?>">
        <span class="icon">🔒</span>
        <span class="text">Change Password</span>
      </a>
    </div>

    <a href="<?= BASE_URL ?>/logout.php" class="logout">
      <span class="icon">🚪</span>
      <span class="text">Logout</span>
    </a>
  </nav>

  <div class="sidebar-footer">
    <p>System: <span class="status-indicator active">●</span> Online</p>
    <small>Last login:
      <?= $user['last_login_at'] ? date('M j, g:i A', strtotime($user['last_login_at'])) : 'Never' ?></small>
  </div>
</aside>