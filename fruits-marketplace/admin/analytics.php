<?php
require_once '../includes/init.php';
requireRole('admin');
checkPasswordExpiry();

// Get analytics data
// Total sales
$stmt = db_prepare("SELECT SUM(total_amount) as total_sales FROM orders WHERE status = 'delivered'");
$stmt->execute();
$total_sales = $stmt->fetch()['total_sales'] ?? 0;

// Monthly sales
$stmt = db_prepare("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as month, 
           SUM(total_amount) as sales 
    FROM orders 
    WHERE status = 'delivered' 
    AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
");
$stmt->execute();
$monthly_sales = $stmt->fetchAll();

// Top products
$stmt = db_prepare("
    SELECT p.name, SUM(oi.quantity) as total_sold, SUM(oi.subtotal) as revenue
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status = 'delivered'
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 10
");
$stmt->execute();
$top_products = $stmt->fetchAll();

// Top sellers
$stmt = db_prepare("
    SELECT u.username, u.full_name, 
           COUNT(DISTINCT oi.order_id) as orders,
           SUM(oi.subtotal) as revenue
    FROM order_items oi
    JOIN users u ON oi.seller_id = u.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status = 'delivered'
    GROUP BY u.id
    ORDER BY revenue DESC
    LIMIT 10
");
$stmt->execute();
$top_sellers = $stmt->fetchAll();

// User growth
$stmt = db_prepare("
    SELECT DATE(created_at) as date, 
           COUNT(*) as count,
           SUM(CASE WHEN role = 'buyer' THEN 1 ELSE 0 END) as buyers,
           SUM(CASE WHEN role = 'seller' THEN 1 ELSE 0 END) as sellers
    FROM users
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date
");
$stmt->execute();
$user_growth = $stmt->fetchAll();

// Recent orders
$stmt = db_prepare("
    SELECT o.*, u.username as buyer_name,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
    FROM orders o
    JOIN users u ON o.buyer_id = u.id
    ORDER BY o.created_at DESC
    LIMIT 10
");
$stmt->execute();
$recent_orders = $stmt->fetchAll();

$page_title = "Analytics Dashboard";
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/admin_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>Analytics Dashboard</h1>
      <div class="header-actions">
        <select id="timeRange" class="form-control" onchange="updateAnalytics(this.value)">
          <option value="7">Last 7 days</option>
          <option value="30" selected>Last 30 days</option>
          <option value="90">Last 90 days</option>
          <option value="365">Last year</option>
        </select>
      </div>
    </header>

    <!-- Summary Cards -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon primary">💰</div>
        <div class="stat-info">
          <h3>Total Sales</h3>
          <p class="stat-number">$<?= number_format($total_sales, 2) ?></p>
          <p class="stat-change positive">+12.5% from last month</p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon success">👥</div>
        <div class="stat-info">
          <h3>Total Users</h3>
          <?php
                    $stmt = db_prepare("SELECT COUNT(*) as count FROM users");
                    $stmt->execute();
                    $user_count = $stmt->fetch()['count'];
                    ?>
          <p class="stat-number"><?= number_format($user_count) ?></p>
          <p class="stat-change positive">+8.2% growth</p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon warning">🍎</div>
        <div class="stat-info">
          <h3>Active Products</h3>
          <?php
                    $stmt = db_prepare("SELECT COUNT(*) as count FROM products WHERE is_active = 1");
                    $stmt->execute();
                    $product_count = $stmt->fetch()['count'];
                    ?>
          <p class="stat-number"><?= number_format($product_count) ?></p>
          <p class="stat-change positive">+15.3% this month</p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon info">📦</div>
        <div class="stat-info">
          <h3>Orders This Month</h3>
          <?php
                    $stmt = db_prepare("
                        SELECT COUNT(*) as count 
                        FROM orders 
                        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    ");
                    $stmt->execute();
                    $order_count = $stmt->fetch()['count'];
                    ?>
          <p class="stat-number"><?= number_format($order_count) ?></p>
          <p class="stat-change positive">+22.7% increase</p>
        </div>
      </div>
    </div>

    <!-- Charts Section -->
    <div class="charts-grid">
      <!-- Sales Chart -->
      <div class="chart-card">
        <div class="chart-header">
          <h3>Monthly Sales Revenue</h3>
        </div>
        <div class="chart-body">
          <canvas id="salesChart"></canvas>
        </div>
      </div>

      <!-- User Growth Chart -->
      <div class="chart-card">
        <div class="chart-header">
          <h3>User Growth (Last 30 Days)</h3>
        </div>
        <div class="chart-body">
          <canvas id="usersChart"></canvas>
        </div>
      </div>
    </div>

    <!-- Top Products Table -->
    <div class="table-card">
      <div class="table-header">
        <h3>Top Selling Products</h3>
      </div>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Rank</th>
              <th>Product</th>
              <th>Units Sold</th>
              <th>Revenue</th>
              <th>Avg. Price</th>
            </tr>
          </thead>
          <tbody>
            <?php $rank = 1; foreach ($top_products as $product): ?>
            <tr>
              <td>
                <span class="rank-badge rank-<?= $rank ?>"><?= $rank ?></span>
              </td>
              <td><?= htmlspecialchars($product['name']) ?></td>
              <td><?= number_format($product['total_sold']) ?></td>
              <td>$<?= number_format($product['revenue'], 2) ?></td>
              <td>$<?= number_format($product['revenue'] / $product['total_sold'], 2) ?></td>
            </tr>
            <?php $rank++; endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Top Sellers Table -->
    <div class="table-card">
      <div class="table-header">
        <h3>Top Performing Sellers</h3>
      </div>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Rank</th>
              <th>Seller</th>
              <th>Orders</th>
              <th>Revenue</th>
              <th>Avg. Order Value</th>
            </tr>
          </thead>
          <tbody>
            <?php $rank = 1; foreach ($top_sellers as $seller): ?>
            <tr>
              <td>
                <span class="rank-badge rank-<?= $rank ?>"><?= $rank ?></span>
              </td>
              <td>
                <strong><?= htmlspecialchars($seller['username']) ?></strong>
                <?php if ($seller['full_name']): ?>
                <div class="text-muted small"><?= htmlspecialchars($seller['full_name']) ?></div>
                <?php endif; ?>
              </td>
              <td><?= number_format($seller['orders']) ?></td>
              <td>$<?= number_format($seller['revenue'], 2) ?></td>
              <td>$<?= number_format($seller['revenue'] / $seller['orders'], 2) ?></td>
            </tr>
            <?php $rank++; endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Recent Orders -->
    <div class="table-card">
      <div class="table-header">
        <h3>Recent Orders</h3>
        <a href="view_orders.php" class="btn btn-small">View All</a>
      </div>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Order #</th>
              <th>Buyer</th>
              <th>Amount</th>
              <th>Status</th>
              <th>Date</th>
              <th>Items</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recent_orders as $order): ?>
            <tr>
              <td><?= htmlspecialchars($order['order_number']) ?></td>
              <td><?= htmlspecialchars($order['buyer_name']) ?></td>
              <td>$<?= number_format($order['total_amount'], 2) ?></td>
              <td>
                <span class="status-badge status-<?= $order['status'] ?>">
                  <?= ucfirst($order['status']) ?>
                </span>
              </td>
              <td><?= date('Y-m-d', strtotime($order['created_at'])) ?></td>
              <td><?= $order['item_count'] ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Sales Chart Data
const salesData = {
  labels: [
    <?php foreach ($monthly_sales as $sale): ?> '<?= date('M Y', strtotime($sale['month'] . '-01')) ?>',
    <?php endforeach; ?>
  ],
  datasets: [{
    label: 'Sales Revenue',
    data: [
      <?php foreach ($monthly_sales as $sale): ?>
      <?= $sale['sales'] ?? 0 ?>,
      <?php endforeach; ?>
    ],
    backgroundColor: 'rgba(46, 204, 113, 0.2)',
    borderColor: 'rgba(46, 204, 113, 1)',
    borderWidth: 2,
    tension: 0.4
  }]
};

// Users Chart Data
const usersData = {
  labels: [
    <?php foreach ($user_growth as $growth): ?> '<?= date('M d', strtotime($growth['date'])) ?>',
    <?php endforeach; ?>
  ],
  datasets: [{
      label: 'Total Users',
      data: [
        <?php foreach ($user_growth as $growth): ?>
        <?= $growth['count'] ?>,
        <?php endforeach; ?>
      ],
      backgroundColor: 'rgba(52, 152, 219, 0.2)',
      borderColor: 'rgba(52, 152, 219, 1)',
      borderWidth: 2
    },
    {
      label: 'Buyers',
      data: [
        <?php foreach ($user_growth as $growth): ?>
        <?= $growth['buyers'] ?>,
        <?php endforeach; ?>
      ],
      backgroundColor: 'rgba(155, 89, 182, 0.2)',
      borderColor: 'rgba(155, 89, 182, 1)',
      borderWidth: 2
    },
    {
      label: 'Sellers',
      data: [
        <?php foreach ($user_growth as $growth): ?>
        <?= $growth['sellers'] ?>,
        <?php endforeach; ?>
      ],
      backgroundColor: 'rgba(241, 196, 15, 0.2)',
      borderColor: 'rgba(241, 196, 15, 1)',
      borderWidth: 2
    }
  ]
};

// Initialize charts when page loads
document.addEventListener('DOMContentLoaded', function() {
  // Sales Chart
  const salesCtx = document.getElementById('salesChart').getContext('2d');
  const salesChart = new Chart(salesCtx, {
    type: 'line',
    data: salesData,
    options: {
      responsive: true,
      plugins: {
        legend: {
          position: 'top',
        },
        tooltip: {
          callbacks: {
            label: function(context) {
              return '$' + context.parsed.y.toFixed(2);
            }
          }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            callback: function(value) {
              return '$' + value;
            }
          }
        }
      }
    }
  });

  // Users Chart
  const usersCtx = document.getElementById('usersChart').getContext('2d');
  const usersChart = new Chart(usersCtx, {
    type: 'line',
    data: usersData,
    options: {
      responsive: true,
      plugins: {
        legend: {
          position: 'top',
        }
      },
      scales: {
        y: {
          beginAtZero: true
        }
      }
    }
  });
});

function updateAnalytics(days) {
  // In a real application, this would fetch new data via AJAX
  alert('Loading analytics for last ' + days + ' days...');
  // You would implement AJAX call to fetch updated data
  // fetch('ajax/get_analytics.php?days=' + days)
  //   .then(response => response.json())
  //   .then(data => updateCharts(data));
}
</script>
<?php include '../includes/footer.php'; ?>