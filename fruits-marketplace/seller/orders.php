<?php
require_once '../includes/init.php';
requireRole('seller');
checkPasswordExpiry();

$user_id = $_SESSION['user_id'];
$status = $_GET['status'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Build query for seller's orders
$query = "
    SELECT o.*, 
           u.username as buyer_name,
           u.full_name as buyer_full_name,
           COUNT(DISTINCT oi.id) as item_count,
           SUM(oi.subtotal) as order_total
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN users u ON o.buyer_id = u.id
    WHERE oi.seller_id = ?
";

if ($status && in_array($status, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'])) {
    $query .= " AND o.status = ?";
    $params = [$user_id, $status];
    $types = 'is';
} else {
    $params = [$user_id];
    $types = 'i';
}

$query .= " GROUP BY o.id ORDER BY o.created_at DESC LIMIT ? OFFSET ?";
$params = array_merge($params, [$limit, $offset]);
$types .= 'ii';

// Get orders
$stmt = db_prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Get order statistics
$stats_query = "
    SELECT 
        SUM(CASE WHEN o.status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN o.status = 'processing' THEN 1 ELSE 0 END) as processing,
        SUM(CASE WHEN o.status = 'shipped' THEN 1 ELSE 0 END) as shipped,
        SUM(CASE WHEN o.status = 'delivered' THEN 1 ELSE 0 END) as delivered,
        SUM(CASE WHEN o.status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
        COUNT(*) as total
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    WHERE oi.seller_id = ?
";
$stmt = db_prepare($stats_query);
$stmt->execute([$user_id]);
$stats = $stmt->fetch();

$page_title = "Manage Orders";
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/seller_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>Manage Orders</h1>
    </header>

    <!-- Order Statistics -->
    <div class="stats-grid compact">
      <div class="stat-card">
        <div class="stat-icon">⏳</div>
        <div class="stat-info">
          <h3>Pending</h3>
          <p class="stat-number"><?= $stats['pending'] ?? 0 ?></p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">🔄</div>
        <div class="stat-info">
          <h3>Processing</h3>
          <p class="stat-number"><?= $stats['processing'] ?? 0 ?></p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">🚚</div>
        <div class="stat-info">
          <h3>Shipped</h3>
          <p class="stat-number"><?= $stats['shipped'] ?? 0 ?></p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">✅</div>
        <div class="stat-info">
          <h3>Delivered</h3>
          <p class="stat-number"><?= $stats['delivered'] ?? 0 ?></p>
        </div>
      </div>
    </div>

    <!-- Order Filters -->
    <div class="filters-card">
      <div class="filter-tabs">
        <a href="orders.php" class="<?= !$status ? 'active' : '' ?>">All (<?= $stats['total'] ?? 0 ?>)</a>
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
    <div class="orders-list">
      <?php if (empty($orders)): ?>
      <div class="empty-state">
        <div class="empty-icon">📦</div>
        <h3>No orders found</h3>
        <p>You don't have any orders <?= $status ? 'with this status' : 'yet' ?>.</p>
      </div>
      <?php else: ?>
      <?php foreach ($orders as $order): ?>
      <div class="order-card">
        <div class="order-header">
          <div class="order-info">
            <h3>Order #<?= htmlspecialchars($order['order_number']) ?></h3>
            <div class="order-meta">
              <span class="buyer">Buyer: <?= htmlspecialchars($order['buyer_name']) ?></span>
              <span class="date">Date: <?= date('F j, Y', strtotime($order['created_at'])) ?></span>
              <span class="items">Items: <?= $order['item_count'] ?></span>
            </div>
          </div>
          <div class="order-status">
            <span class="status-badge status-<?= $order['status'] ?>">
              <?= ucfirst($order['status']) ?>
            </span>
            <div class="order-amount">$<?= number_format($order['order_total'], 2) ?></div>
          </div>
        </div>

        <div class="order-items">
          <?php
                        // Get items for this order from this seller
                        $stmt = db_prepare("
                            SELECT oi.*, p.name as product_name, p.image_path
                            FROM order_items oi
                            JOIN products p ON oi.product_id = p.id
                            WHERE oi.order_id = ? AND oi.seller_id = ?
                        ");
                        $stmt->execute([$order['id'], $user_id]);
                        $items = $stmt->fetchAll();
                        
                        foreach ($items as $item):
                        ?>
          <div class="order-item">
            <?php if ($item['image_path']): ?>
            <?php
              $imgPath = $item['image_path'] ?? ($order['image_path'] ?? '');

              if ($imgPath) {
                // Convert DB path (/uploads/... or uploads/...) → correct URL under /fruits-marketplace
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
                alt="<?= htmlspecialchars($item['product_name'] ?? $item['name'] ?? 'Product') ?>" loading="lazy">
            </div>
            <?php else: ?>
            <div class="product-thumb placeholder">🍎</div>
            <?php endif; ?>

            <?php endif; ?>
            <div class="item-details">
              <h4><?= htmlspecialchars($item['product_name']) ?></h4>
              <div class="item-meta">
                <span>Qty: <?= $item['quantity'] ?></span>
                <span>Price: $<?= number_format($item['price_at_purchase'], 2) ?></span>
                <span>Subtotal: $<?= number_format($item['subtotal'], 2) ?></span>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="order-actions">
          <a href="order_details.php?id=<?= $order['id'] ?>" class="btn btn-outline">View Details</a>

          <?php if ($order['status'] == 'pending'): ?>
          <button onclick="updateOrderStatus(<?= $order['id'] ?>, 'processing')" class="btn btn-primary">Start
            Processing</button>
          <?php elseif ($order['status'] == 'processing'): ?>
          <button onclick="updateOrderStatus(<?= $order['id'] ?>, 'shipped')" class="btn btn-primary">Mark as
            Shipped</button>
          <?php elseif ($order['status'] == 'shipped'): ?>
          <button onclick="updateOrderStatus(<?= $order['id'] ?>, 'delivered')" class="btn btn-success">Mark as
            Delivered</button>
          <?php endif; ?>

          <?php if (in_array($order['status'], ['pending', 'processing'])): ?>
          <button onclick="cancelOrder(<?= $order['id'] ?>)" class="btn btn-danger">Cancel Order</button>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if (count($orders) == $limit): ?>
    <div class="pagination">
      <?php if ($page > 1): ?>
      <a href="?page=<?= $page-1 ?><?= $status ? '&status=' . $status : '' ?>" class="page-link">Previous</a>
      <?php endif; ?>

      <a href="?page=<?= $page+1 ?><?= $status ? '&status=' . $status : '' ?>" class="page-link">Next</a>
    </div>
    <?php endif; ?>
  </main>
</div>

<script>
function updateOrderStatus(orderId, newStatus) {
  const statusNames = {
    'processing': 'Start Processing',
    'shipped': 'Mark as Shipped',
    'delivered': 'Mark as Delivered'
  };

  if (confirm(`Are you sure you want to ${statusNames[newStatus] || 'update'} this order?`)) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'update_order_status.php';

    const csrfInput = document.createElement('input');
    csrfInput.type = 'hidden';
    csrfInput.name = 'csrf_token';
    csrfInput.value = window.csrfToken;

    const orderInput = document.createElement('input');
    orderInput.type = 'hidden';
    orderInput.name = 'order_id';
    orderInput.value = orderId;

    const statusInput = document.createElement('input');
    statusInput.type = 'hidden';
    statusInput.name = 'new_status';
    statusInput.value = newStatus;

    form.appendChild(csrfInput);
    form.appendChild(orderInput);
    form.appendChild(statusInput);
    document.body.appendChild(form);
    form.submit();
  }
}

function cancelOrder(orderId) {
  if (confirm('Are you sure you want to cancel this order? This action cannot be undone.')) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'cancel_order.php';

    const csrfInput = document.createElement('input');
    csrfInput.type = 'hidden';
    csrfInput.name = 'csrf_token';
    csrfInput.value = window.csrfToken;

    const orderInput = document.createElement('input');
    orderInput.type = 'hidden';
    orderInput.name = 'order_id';
    orderInput.value = orderId;

    form.appendChild(csrfInput);
    form.appendChild(orderInput);
    document.body.appendChild(form);
    form.submit();
  }
}
</script>
<?php include '../includes/footer.php'; ?>