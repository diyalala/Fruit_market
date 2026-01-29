<?php
require_once '../includes/init.php';
requireRole('seller');
checkPasswordExpiry();

$user_id = $_SESSION['user_id'];
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$month = isset($_GET['month']) ? (int)$_GET['month'] : 0;

// Build date filter
$date_filter = '';
if ($month > 0 && $month <= 12) {
    $date_filter = " AND MONTH(o.created_at) = ? AND YEAR(o.created_at) = ?";
    $date_params = [$month, $year];
} else {
    $date_filter = " AND YEAR(o.created_at) = ?";
    $date_params = [$year];
}

// Get sales summary
$stmt = db_prepare("
    SELECT 
        COUNT(DISTINCT o.id) as total_orders,
        SUM(oi.subtotal) as total_revenue,
        AVG(oi.subtotal) as avg_order_value,
        COUNT(DISTINCT o.buyer_id) as unique_customers
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE oi.seller_id = ? AND o.status = 'delivered'
    $date_filter
");
$stmt->execute(array_merge([$user_id], $date_params));
$summary = $stmt->fetch();

// Get monthly sales for chart
$stmt = db_prepare("
    SELECT 
        MONTH(o.created_at) as month,
        YEAR(o.created_at) as year,
        SUM(oi.subtotal) as revenue,
        COUNT(DISTINCT o.id) as orders
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE oi.seller_id = ? AND o.status = 'delivered'
    GROUP BY YEAR(o.created_at), MONTH(o.created_at)
    ORDER BY year DESC, month DESC
    LIMIT 12
");
$stmt->execute([$user_id]);
$monthly_sales = $stmt->fetchAll();

// Get top products
$stmt = db_prepare("
    SELECT 
        p.name,
        SUM(oi.quantity) as total_quantity,
        SUM(oi.subtotal) as total_revenue,
        COUNT(DISTINCT o.id) as order_count
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE oi.seller_id = ? AND o.status = 'delivered'
    GROUP BY p.id
    ORDER BY total_revenue DESC
    LIMIT 10
");
$stmt->execute([$user_id]);
$top_products = $stmt->fetchAll();

// Get recent sales
$stmt = db_prepare("
    SELECT 
        o.*,
        u.username as buyer_name,
        (SELECT COUNT(*) FROM order_items WHERE order_id = o.id AND seller_id = ?) as item_count,
        (SELECT SUM(subtotal) FROM order_items WHERE order_id = o.id AND seller_id = ?) as order_total
    FROM orders o
    JOIN users u ON o.buyer_id = u.id
    WHERE EXISTS (
        SELECT 1 FROM order_items oi 
        WHERE oi.order_id = o.id AND oi.seller_id = ?
    )
    AND o.status = 'delivered'
    ORDER BY o.created_at DESC
    LIMIT 10
");
$stmt->execute([$user_id, $user_id, $user_id]);
$recent_sales = $stmt->fetchAll();

// Get years for filter
$stmt = db_prepare("
    SELECT DISTINCT YEAR(o.created_at) as year 
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE oi.seller_id = ?
    ORDER BY year DESC
");
$stmt->execute([$user_id]);
$years = $stmt->fetchAll();

$page_title = "Sales History";
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/seller_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>Sales History</h1>
      <div class="header-actions">
        <div class="date-filter">
          <select id="yearFilter" onchange="updateSalesChart()">
            <?php foreach ($years as $y): ?>
            <option value="<?= $y['year'] ?>" <?= $year == $y['year'] ? 'selected' : '' ?>>
              <?= $y['year'] ?>
            </option>
            <?php endforeach; ?>
          </select>
          <select id="monthFilter" onchange="updateSalesChart()">
            <option value="0" <?= $month == 0 ? 'selected' : '' ?>>All Months</option>
            <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?= $m ?>" <?= $month == $m ? 'selected' : '' ?>>
              <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
            </option>
            <?php endfor; ?>
          </select>
        </div>
      </div>
    </header>

    <!-- Sales Summary -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon">💰</div>
        <div class="stat-info">
          <h3>Total Revenue</h3>
          <p class="stat-number">$<?= number_format($summary['total_revenue'] ?? 0, 2) ?></p>
          <p class="stat-change"><?= $month > 0 ? 'This month' : 'This year' ?></p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">📦</div>
        <div class="stat-info">
          <h3>Total Orders</h3>
          <p class="stat-number"><?= $summary['total_orders'] ?? 0 ?></p>
          <p class="stat-change">Completed orders</p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">👥</div>
        <div class="stat-info">
          <h3>Customers</h3>
          <p class="stat-number"><?= $summary['unique_customers'] ?? 0 ?></p>
          <p class="stat-change">Unique buyers</p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">📊</div>
        <div class="stat-info">
          <h3>Avg Order</h3>
          <p class="stat-number">$<?= number_format($summary['avg_order_value'] ?? 0, 2) ?></p>
          <p class="stat-change">Average order value</p>
        </div>
      </div>
    </div>

    <!-- Sales Chart -->
    <div class="chart-card">
      <div class="chart-header">
        <h3>Monthly Revenue</h3>
      </div>
      <div class="chart-body">
        <canvas id="salesChart"></canvas>
      </div>
    </div>

    <div class="columns-grid">
      <!-- Top Products -->
      <div class="column">
        <div class="card">
          <div class="card-header">
            <h3>Top Selling Products</h3>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="data-table compact">
                <thead>
                  <tr>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Revenue</th>
                    <th>Orders</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($top_products as $product): ?>
                  <tr>
                    <td><?= htmlspecialchars($product['name']) ?></td>
                    <td><?= $product['total_quantity'] ?></td>
                    <td>$<?= number_format($product['total_revenue'], 2) ?></td>
                    <td><?= $product['order_count'] ?></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Recent Sales -->
      <div class="column">
        <div class="card">
          <div class="card-header">
            <h3>Recent Sales</h3>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="data-table compact">
                <thead>
                  <tr>
                    <th>Order #</th>
                    <th>Buyer</th>
                    <th>Amount</th>
                    <th>Date</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recent_sales as $sale): ?>
                  <tr>
                    <td><?= htmlspecialchars($sale['order_number']) ?></td>
                    <td><?= htmlspecialchars($sale['buyer_name']) ?></td>
                    <td>$<?= number_format($sale['order_total'], 2) ?></td>
                    <td><?= date('Y-m-d', strtotime($sale['created_at'])) ?></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Export Options -->
    <div class="card">
      <div class="card-header">
        <h3>Export Sales Data</h3>
      </div>
      <div class="card-body">
        <div class="export-options">
          <a href="export_sales.php?format=csv&year=<?= $year ?>&month=<?= $month ?>" class="btn btn-outline">Export as
            CSV</a>
          <a href="export_sales.php?format=pdf&year=<?= $year ?>&month=<?= $month ?>" class="btn btn-outline">Export as
            PDF</a>
          <button onclick="printSalesReport()" class="btn btn-outline">Print Report</button>
        </div>
      </div>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Prepare chart data
const monthlyData = [
  <?php foreach ($monthly_sales as $sale): ?> {
    month: '<?= date('M Y', mktime(0, 0, 0, $sale['month'], 1, $sale['year'])) ?>',
    revenue: <?= $sale['revenue'] ?? 0 ?>,
    orders: <?= $sale['orders'] ?? 0 ?>
  },
  <?php endforeach; ?>
].reverse();

// Initialize chart
const ctx = document.getElementById('salesChart').getContext('2d');
const salesChart = new Chart(ctx, {
  type: 'bar',
  data: {
    labels: monthlyData.map(d => d.month),
    datasets: [{
        label: 'Revenue ($)',
        data: monthlyData.map(d => d.revenue),
        backgroundColor: 'rgba(46, 204, 113, 0.5)',
        borderColor: 'rgba(46, 204, 113, 1)',
        borderWidth: 1,
        yAxisID: 'y'
      },
      {
        label: 'Orders',
        data: monthlyData.map(d => d.orders),
        backgroundColor: 'rgba(52, 152, 219, 0.5)',
        borderColor: 'rgba(52, 152, 219, 1)',
        borderWidth: 1,
        yAxisID: 'y1',
        type: 'line'
      }
    ]
  },
  options: {
    responsive: true,
    interaction: {
      mode: 'index',
      intersect: false,
    },
    scales: {
      y: {
        type: 'linear',
        display: true,
        position: 'left',
        title: {
          display: true,
          text: 'Revenue ($)'
        },
        ticks: {
          callback: function(value) {
            return '$' + value;
          }
        }
      },
      y1: {
        type: 'linear',
        display: true,
        position: 'right',
        title: {
          display: true,
          text: 'Orders'
        },
        grid: {
          drawOnChartArea: false,
        },
      }
    },
    plugins: {
      tooltip: {
        callbacks: {
          label: function(context) {
            let label = context.dataset.label || '';
            if (label.includes('Revenue')) {
              return label + ': $' + context.parsed.y.toFixed(2);
            }
            return label + ': ' + context.parsed.y;
          }
        }
      }
    }
  }
});

function updateSalesChart() {
  const year = document.getElementById('yearFilter').value;
  const month = document.getElementById('monthFilter').value;

  let url = `sales_history.php?year=${year}`;
  if (month > 0) {
    url += `&month=${month}`;
  }

  window.location.href = url;
}

function printSalesReport() {
  window.print();
}
</script>
<?php include '../includes/footer.php'; ?>