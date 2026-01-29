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
      <span class="section-title">Products</span>
      <a href="manage_products.php" class="<?= $current_page == 'manage_products.php' ? 'active' : '' ?>">
        <span class="icon">🍎</span>
        <span class="text">My Products</span>
      </a>
      <a href="add_product.php" class="<?= $current_page == 'add_product.php' ? 'active' : '' ?>">
        <span class="icon">➕</span>
        <span class="text">Add Product</span>
      </a>
    </div>

    <div class="nav-section">
      <span class="section-title">Orders</span>
      <a href="orders.php" class="<?= $current_page == 'orders.php' ? 'active' : '' ?>">
        <span class="icon">📦</span>
        <span class="text">Orders</span>
      </a>
      <a href="sales_history.php" class="<?= $current_page == 'sales_history.php' ? 'active' : '' ?>">
        <span class="icon">💰</span>
        <span class="text">Sales History</span>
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
    <p>Seller ID: <?= $user['id'] ?></p>
    <small>Member since <?= date('M Y', strtotime($user['created_at'])) ?></small>
  </div>
</aside>