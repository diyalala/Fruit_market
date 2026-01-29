<?php
require_once '../includes/init.php';
requireRole('buyer');
checkPasswordExpiry();

$user_id = $_SESSION['user_id'];
$status = $_GET['status'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query
$query = "SELECT * FROM orders WHERE buyer_id = ?";
$count_query = "SELECT COUNT(*) as total FROM orders WHERE buyer_id = ?";
$params = [$user_id];
$count_params = [$user_id];

if ($status && in_array($status, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'])) {
    $query .= " AND status = ?";
    $count_query .= " AND status = ?";
    $params[] = $status;
    $count_params[] = $status;
}

$query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params = array_merge($params, [$limit, $offset]);

// Get total count
$stmt = db_prepare($count_query);
$stmt->execute($count_params);
$total_result = $stmt->fetch();
$total_orders = $total_result['total'];
$total_pages = ceil($total_orders / $limit);

// Get orders
$stmt = db_prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Get order stats
$stmt = db_prepare("
    SELECT 
        COUNT(*) as total_orders,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
        SUM(CASE WHEN status = 'shipped' THEN 1 ELSE 0 END) as shipped,
        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
        SUM(total_amount) as total_spent
    FROM orders 
    WHERE buyer_id = ?
");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();

$page_title = "Order History";
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/buyer_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>Order History</h1>
      <div class="header-actions">
        <a href="cart.php" class="btn btn-primary">🛍️ Continue Shopping</a>
      </div>
    </header>

    <!-- Order Statistics -->
    <div class="stats-grid compact">
      <div class="stat-card">
        <div class="stat-icon">📦</div>
        <div class="stat-info">
          <h3>Total Orders</h3>
          <p class="stat-number"><?= $stats['total_orders'] ?? 0 ?></p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">💰</div>
        <div class="stat-info">
          <h3>Total Spent</h3>
          <p class="stat-number">$<?= number_format($stats['total_spent'] ?? 0, 2) ?></p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">✅</div>
        <div class="stat-info">
          <h3>Delivered</h3>
          <p class="stat-number"><?= $stats['delivered'] ?? 0 ?></p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">⏳</div>
        <div class="stat-info">
          <h3>Pending</h3>
          <p class="stat-number"><?= $stats['pending'] ?? 0 ?></p>
        </div>
      </div>
    </div>

    <!-- Order Filters -->
    <div class="filters-card">
      <div class="filter-tabs">
        <a href="order_history.php" class="<?= !$status ? 'active' : '' ?>">All Orders
          (<?= $stats['total_orders'] ?? 0 ?>)</a>
        <a href="?status=pending" class="<?= $status == 'pending' ? 'active' : '' ?>">Pending
          (<?= $stats['pending'] ?? 0 ?>)</a>
        <a href="?status=processing" class="<?= $status == 'processing' ? 'active' : '' ?>">Processing
          (<?= $stats['processing'] ?? 0 ?>)</a>
        <a href="?status=shipped" class="<?= $status == 'shipped' ? 'active' : '' ?>">Shipped
          (<?= $stats['shipped'] ?? 0 ?>)</a>
        <a href="?status=delivered" class="<?= $status == 'delivered' ? 'active' : '' ?>">Delivered
          (<?= $stats['delivered'] ?? 0 ?>)</a>
      </div>
    </div>

    <!-- Orders List -->
    <div class="orders-history">
      <?php if (empty($orders)): ?>
      <div class="empty-state">
        <div class="empty-icon">📦</div>
        <h3>No orders found</h3>
        <p>You haven't placed any orders yet.</p>
        <a href="browse.php" class="btn btn-primary">Start Shopping</a>
      </div>
      <?php else: ?>
      <?php foreach ($orders as $order): ?>
      <div class="order-card">
        <div class="order-header">
          <div class="order-info">
            <h3>Order #<?= htmlspecialchars($order['order_number']) ?></h3>
            <div class="order-meta">
              <span class="date">Placed on <?= date('F j, Y', strtotime($order['created_at'])) ?></span>
              <span class="amount">Total: $<?= number_format($order['total_amount'], 2) ?></span>
              <span class="payment">Payment: <?= strtoupper($order['payment_method']) ?></span>
            </div>
          </div>
          <div class="order-status">
            <span class="status-badge status-<?= $order['status'] ?>">
              <?= ucfirst($order['status']) ?>
            </span>
            <div class="order-actions">
              <a href="order_details.php?id=<?= $order['id'] ?>" class="btn btn-small btn-outline">View Details</a>
              <?php if ($order['status'] === 'delivered'): ?>
              <button class="btn btn-small" onclick="leaveReview(<?= $order['id'] ?>)">Leave Review</button>
              <?php endif; ?>
              <?php if (in_array($order['status'], ['pending', 'processing'])): ?>
              <button class="btn btn-small btn-danger" onclick="cancelOrder(<?= $order['id'] ?>)">Cancel Order</button>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Order Items Preview -->
        <div class="order-items-preview">
          <?php
                        $stmt = db_prepare("
                            SELECT oi.*, p.name as product_name, p.image_path, u.username as seller_name
                            FROM order_items oi
                            JOIN products p ON oi.product_id = p.id
                            JOIN users u ON oi.seller_id = u.id
                            WHERE oi.order_id = ?
                            LIMIT 3
                        ");
                        $stmt->execute([$order['id']]);
                        $items = $stmt->fetchAll();
                        
                        foreach ($items as $item):
                        ?>
          <<div class="order-item-preview">
            <?php
            $imgPath = $item['image_path'] ?? '';

            if ($imgPath) {
              // Fix /uploads/... path to include project base URL
              if (!preg_match('~^https?://~', $imgPath)) {
                if (str_starts_with($imgPath, '/')) {
                  $imgPath = BASE_URL . $imgPath;
                } else {
                  $imgPath = BASE_URL . '/' . $imgPath;
                }
              }
            }
          ?>

            <?php if (!empty($imgPath)): ?>
            <div class="product-thumb">
              <img src="<?= htmlspecialchars($imgPath) ?>"
                alt="<?= htmlspecialchars($item['product_name'] ?? 'Product') ?>" loading="lazy">
            </div>
            <?php else: ?>
            <div class="item-thumbnail placeholder">🍎</div>
            <?php endif; ?>


            <div class="item-info">
              <h4><?= htmlspecialchars($item['product_name']) ?></h4>
              <div class="item-meta">
                <span>Qty: <?= $item['quantity'] ?></span>
                <span>Price: $<?= number_format($item['price_at_purchase'], 2) ?></span>
                <span>Seller: <?= htmlspecialchars($item['seller_name']) ?></span>
              </div>
            </div>
        </div>

        <?php endforeach; ?>

        <?php
                        // Check if there are more items
                        $stmt = db_prepare("SELECT COUNT(*) as count FROM order_items WHERE order_id = ?");
                        $stmt->execute([$order['id']]);
                        $item_count = $stmt->fetch()['count'];
                        
                        if ($item_count > 3):
                        ?>
        <div class="more-items">
          +<?= $item_count - 3 ?> more item(s)
        </div>
        <?php endif; ?>
      </div>

      <!-- Order Timeline -->
      <div class="order-timeline">
        <?php
                        $timeline = [
                            'ordered' => [
                                'date' => $order['created_at'],
                                'active' => true,
                                'label' => 'Order Placed'
                            ],
                            'processing' => [
                                'date' => $order['status'] === 'pending' ? null : date('Y-m-d H:i:s', strtotime($order['created_at'] . ' +1 hour')),
                                'active' => in_array($order['status'], ['processing', 'shipped', 'delivered']),
                                'label' => 'Processing'
                            ],
                            'shipped' => [
                                'date' => $order['status'] === 'shipped' || $order['status'] === 'delivered' ? date('Y-m-d H:i:s', strtotime($order['created_at'] . ' +1 day')) : null,
                                'active' => in_array($order['status'], ['shipped', 'delivered']),
                                'label' => 'Shipped'
                            ],
                            'delivered' => [
                                'date' => $order['status'] === 'delivered' ? date('Y-m-d H:i:s', strtotime($order['created_at'] . ' +3 days')) : null,
                                'active' => $order['status'] === 'delivered',
                                'label' => 'Delivered'
                            ]
                        ];
                        ?>

        <div class="timeline">
          <?php foreach ($timeline as $key => $step): ?>
          <div class="timeline-step <?= $step['active'] ? 'active' : '' ?>">
            <div class="timeline-marker"></div>
            <div class="timeline-content">
              <div class="timeline-title"><?= $step['label'] ?></div>
              <?php if ($step['date']): ?>
              <div class="timeline-date">
                <?= date('M j', strtotime($step['date'])) ?>
              </div>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="pagination">
  <?php if ($page > 1): ?>
  <a href="?page=<?= $page-1 ?><?= $status ? '&status=' . $status : '' ?>" class="page-link">Previous</a>
  <?php endif; ?>

  <?php for ($i = 1; $i <= $total_pages; $i++): ?>
  <?php if ($i == 1 || $i == $total_pages || ($i >= $page-2 && $i <= $page+2)): ?>
  <a href="?page=<?= $i ?><?= $status ? '&status=' . $status : '' ?>"
    class="page-link <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
  <?php elseif ($i == $page-3 || $i == $page+3): ?>
  <span class="page-dots">...</span>
  <?php endif; ?>
  <?php endfor; ?>

  <?php if ($page < $total_pages): ?>
  <a href="?page=<?= $page+1 ?><?= $status ? '&status=' . $status : '' ?>" class="page-link">Next</a>
  <?php endif; ?>
</div>
<?php endif; ?>
</main>
</div>

<script>
function leaveReview(orderId) {
  window.location.href = `leave_review.php?order_id=${orderId}`;
}

function cancelOrder(orderId) {
  if (confirm('Are you sure you want to cancel this order? This action cannot be undone.')) {
    fetch('cancel_order.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `order_id=${orderId}&csrf_token=${window.csrfToken}`
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          alert('Order cancelled successfully');
          location.reload();
        } else {
          alert(data.message || 'Failed to cancel order');
        }
      });
  }
}

// Track order
function trackOrder(orderNumber) {
  window.open(`https://tracking.example.com/${orderNumber}`, '_blank');
}

// Reorder
function reorder(orderId) {
  if (confirm('Add all items from this order to cart?')) {
    fetch('reorder.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `order_id=${orderId}&csrf_token=${window.csrfToken}`
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          alert('Items added to cart!');
          window.location.href = 'cart.php';
        } else {
          alert(data.message || 'Failed to reorder');
        }
      });
  }
}
</script>
<?php include '../includes/footer.php'; ?>