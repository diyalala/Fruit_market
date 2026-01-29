<?php
$user = Auth::getCurrentUser();
$current_page = basename($_SERVER['PHP_SELF']);

/**
 * Defensive: if getCartCount() accidentally echoes/prints (or includes a page),
 * we discard that output so it won't break the sidebar UI.
 */
ob_start();
$cart_count_raw = getCartCount($user['id']);
ob_end_clean();

// Force to integer (if function returns numeric string etc.)
$cart_count = (int)$cart_count_raw;
?>
<aside class="sidebar">
  <div class="sidebar-header">
    <div class="user-info">
      <h4><?= htmlspecialchars($_SESSION['username'] ?? $user['username'] ?? '') ?></h4>
      <span class="user-role"><?= htmlspecialchars(ucfirst($user['role'] ?? '')) ?></span>
    </div>
  </div>

  <nav class="sidebar-nav">
    <a href="home.php" class="<?= $current_page == 'home.php' ? 'active' : '' ?>">
      <span class="icon">🏠</span>
      <span class="text">Home</span>
    </a>

    <a href="browse.php" class="<?= $current_page == 'browse.php' ? 'active' : '' ?>">
      <span class="icon">🛒</span>
      <span class="text">Browse Products</span>
    </a>

    <a href="cart.php" class="<?= $current_page == 'cart.php' ? 'active' : '' ?>">
      <span class="icon">🛍️</span>
      <span class="text">
        Cart
        <?php if ($cart_count > 0): ?>
        <span class="cart-count"><?= $cart_count ?></span>
        <?php endif; ?>
      </span>
    </a>

    <div class="nav-section">
      <span class="section-title">Orders</span>
      <a href="order_history.php" class="<?= $current_page == 'order_history.php' ? 'active' : '' ?>">
        <span class="icon">📋</span>
        <span class="text">Order History</span>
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
    <p>Balance: <strong>$0.00</strong></p>
    <small>Last order: <?= date('M j', strtotime('-5 days')) ?></small>
  </div>
</aside>