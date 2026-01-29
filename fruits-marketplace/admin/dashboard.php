<?php
require_once '../includes/init.php';
requireRole('admin');
checkPasswordExpiry();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard - FreshFruits Market</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>
  <div class="dashboard-container">
    <!-- Sidebar -->
    <aside class="sidebar">
      <div class="sidebar-header">
        <h2>🍎 FreshFruits Admin</h2>
        <p><?= htmlspecialchars($_SESSION['username']) ?></p>
      </div>

      <nav class="sidebar-nav">
        <a href="dashboard.php" class="active">
          <span>📊 Dashboard</span>
        </a>
        <a href="manage_users.php">
          <span>👥 Manage Users</span>
        </a>
        <a href="manage_products.php">
          <span>🍎 Manage Products</span>
        </a>
        <a href="manage_categories.php">
          <span>📁 Categories</span>
        </a>
        <a href="view_logs.php">
          <span>📝 System Logs</span>
        </a>
        <a href="analytics.php">
          <span>📈 Analytics</span>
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
        <h1>Admin Dashboard</h1>
        <div class="header-actions">
          <span class="welcome">Welcome, <?= htmlspecialchars($_SESSION['username']) ?></span>
        </div>
      </header>

      <!-- Stats Cards -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon">👥</div>
          <div class="stat-info">
            <h3>Total Users</h3>
            <?php
                        $stmt = db_prepare("SELECT COUNT(*) as count FROM users");
                        $stmt->execute();
                        $count = $stmt->fetch()['count'];
                        ?>
            <p class="stat-number"><?= $count ?></p>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">🍎</div>
          <div class="stat-info">
            <h3>Total Products</h3>
            <?php
                        $stmt = db_prepare("SELECT COUNT(*) as count FROM products");
                        $stmt->execute();
                        $count = $stmt->fetch()['count'];
                        ?>
            <p class="stat-number"><?= $count ?></p>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">💰</div>
          <div class="stat-info">
            <h3>Total Orders</h3>
            <?php
                        $stmt = db_prepare("SELECT COUNT(*) as count FROM orders");
                        $stmt->execute();
                        $count = $stmt->fetch()['count'];
                        ?>
            <p class="stat-number"><?= $count ?></p>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">📈</div>
          <div class="stat-info">
            <h3>Total Sales</h3>
            <?php
                        $stmt = db_prepare("SELECT SUM(total_amount) as total FROM orders WHERE status = 'delivered'");
                        $stmt->execute();
                        $total = $stmt->fetch()['total'] ?? 0;
                        ?>
            <p class="stat-number">$<?= number_format($total, 2) ?></p>
          </div>
        </div>
      </div>

      <!-- Recent Activity -->
      <div class="dashboard-section">
        <h2>Recent Activity</h2>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Time</th>
                <th>User</th>
                <th>Event</th>
                <th>Details</th>
              </tr>
            </thead>
            <tbody>
              <?php
                            $stmt = db_prepare("
                                SELECT al.*, u.username 
                                FROM audit_logs al 
                                LEFT JOIN users u ON al.user_id = u.id 
                                ORDER BY al.created_at DESC 
                                LIMIT 10
                            ");
                            $stmt->execute();
                            $logs = $stmt->fetchAll();
                            
                            foreach ($logs as $log):
                            ?>
              <tr>
                <td><?= date('Y-m-d H:i', strtotime($log['created_at'])) ?></td>
                <td><?= htmlspecialchars($log['username'] ?? 'System') ?></td>
                <td><?= htmlspecialchars($log['event_type']) ?></td>
                <td><?= htmlspecialchars(substr($log['metadata'] ?? '', 0, 50)) ?>...</td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Security Alerts -->
      <div class="dashboard-section">
        <h2>Security Alerts</h2>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Time</th>
                <th>IP Address</th>
                <th>Event</th>
                <th>Details</th>
              </tr>
            </thead>
            <tbody>
              <?php
                            $stmt = db_prepare("
                                SELECT * FROM security_logs 
                                WHERE event_type IN ('failed_login', 'account_lockout') 
                                ORDER BY created_at DESC 
                                LIMIT 10
                            ");
                            $stmt->execute();
                            $alerts = $stmt->fetchAll();
                            
                            foreach ($alerts as $alert):
                            ?>
              <tr class="<?= $alert['event_type'] === 'failed_login' ? 'warning' : 'danger' ?>">
                <td><?= date('Y-m-d H:i', strtotime($alert['created_at'])) ?></td>
                <td><?= htmlspecialchars($alert['ip_address']) ?></td>
                <td><?= htmlspecialchars($alert['event_type']) ?></td>
                <td><?= htmlspecialchars($alert['details']) ?></td>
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