<?php
require_once '../includes/init.php';
requireRole('seller');
checkPasswordExpiry();

// Get seller stats
$user_id = $_SESSION['user_id'];

$stmt = db_prepare("SELECT COUNT(*) as count FROM products WHERE seller_id = ?");
$stmt->execute([$user_id]);
$product_count = $stmt->fetch()['count'];

$stmt = db_prepare("
    SELECT COUNT(DISTINCT o.id) as count 
    FROM orders o 
    JOIN order_items oi ON o.id = oi.order_id 
    WHERE oi.seller_id = ? AND o.status = 'pending'
");
$stmt->execute([$user_id]);
$pending_orders = $stmt->fetch()['count'];

$stmt = db_prepare("
    SELECT SUM(oi.subtotal) as total 
    FROM order_items oi 
    JOIN orders o ON oi.order_id = o.id 
    WHERE oi.seller_id = ? AND o.status = 'delivered' 
    AND o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
");
$stmt->execute([$user_id]);
$monthly_sales = $stmt->fetch()['total'] ?? 0;

$stmt = db_prepare("
    SELECT p.name, p.stock 
    FROM products p 
    WHERE p.seller_id = ? AND p.stock < 10 
    ORDER BY p.stock ASC 
    LIMIT 5
");
$stmt->execute([$user_id]);
$low_stock = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Seller Dashboard - FreshFruits Market</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>
  <div class="dashboard-container">
    <!-- Seller Sidebar -->
    <aside class="sidebar">
      <div class="sidebar-header">
        <h2>🍎 FreshFruits</h2>
        <p>Seller Dashboard</p>
      </div>

      <nav class="sidebar-nav">
        <a href="dashboard.php" class="active">
          <span>📊 Dashboard</span>
        </a>
        <a href="manage_products.php">
          <span>🍎 My Products</span>
        </a>
        <a href="orders.php">
          <span>📦 Orders</span>
        </a>
        <a href="sales_history.php">
          <span>💰 Sales History</span>
        </a>
        <a href="profile.php">
          <span>👤 Profile</span>
        </a>
        <a href="change_password.php">
          <span>🔒 Change Password</span>
        </a>
        <a href="../logout.php" class="logout">
          <span>🚪 Logout</span>
        </a>
      </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
      <header class="main-header">
        <h1>Seller Dashboard</h1>
        <div class="header-actions">
          <a href="manage_products.php?action=add" class="btn btn-primary">+ Add Product</a>
        </div>
      </header>

      <!-- Stats Cards -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon">🍎</div>
          <div class="stat-info">
            <h3>My Products</h3>
            <p class="stat-number"><?= $product_count ?></p>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">📦</div>
          <div class="stat-info">
            <h3>Pending Orders</h3>
            <p class="stat-number"><?= $pending_orders ?></p>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">💰</div>
          <div class="stat-info">
            <h3>Monthly Sales</h3>
            <p class="stat-number">$<?= number_format($monthly_sales, 2) ?></p>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">⭐</div>
          <div class="stat-info">
            <h3>Performance</h3>
            <p class="stat-number"><?= $product_count > 0 ? 'Good' : 'Setup Needed' ?></p>
          </div>
        </div>
      </div>

      <!-- Low Stock Alert -->
      <?php if (!empty($low_stock)): ?>
      <div class="dashboard-section">
        <h2>⚠️ Low Stock Alert</h2>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Product Name</th>
                <th>Current Stock</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($low_stock as $product): ?>
              <tr>
                <td><?= htmlspecialchars($product['name']) ?></td>
                <td class="<?= $product['stock'] < 3 ? 'text-danger' : 'text-warning' ?>">
                  <?= $product['stock'] ?>
                </td>
                <td>
                  <a href="manage_products.php?action=edit&id=<?= $product['id'] ?>" class="btn btn-small">Restock</a>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>

      <!-- Recent Orders -->
      <div class="dashboard-section">
        <h2>Recent Orders</h2>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Order #</th>
                <th>Product</th>
                <th>Quantity</th>
                <th>Total</th>
                <th>Status</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              <?php
                            $stmt = db_prepare("
                                SELECT o.order_number, p.name, oi.quantity, oi.subtotal, o.status, o.created_at 
                                FROM order_items oi 
                                JOIN orders o ON oi.order_id = o.id 
                                JOIN products p ON oi.product_id = p.id 
                                WHERE oi.seller_id = ? 
                                ORDER BY o.created_at DESC 
                                LIMIT 10
                            ");
                            $stmt->execute([$user_id]);
                            $orders = $stmt->fetchAll();
                            
                            foreach ($orders as $order):
                            ?>
              <tr>
                <td><?= htmlspecialchars($order['order_number']) ?></td>
                <td><?= htmlspecialchars($order['name']) ?></td>
                <td><?= $order['quantity'] ?></td>
                <td><?= formatPrice($order['subtotal']) ?></td>
                <td>
                  <span class="status-badge status-<?= $order['status'] ?>">
                    <?= ucfirst($order['status']) ?>
                  </span>
                </td>
                <td><?= date('Y-m-d', strtotime($order['created_at'])) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>

  <script src="../assets/js/main.js"></script>
</body>

</html>