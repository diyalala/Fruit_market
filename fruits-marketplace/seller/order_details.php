<?php
require_once '../includes/init.php';
requireRole('seller');
checkPasswordExpiry();

$order_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Get order details (only if seller has items in this order)
$stmt = db_prepare("
    SELECT o.*, u.username as buyer_name, u.email as buyer_email, 
           u.phone as buyer_phone, u.address as buyer_address
    FROM orders o
    JOIN users u ON o.buyer_id = u.id
    WHERE o.id = ? AND EXISTS (
        SELECT 1 FROM order_items oi 
        WHERE oi.order_id = o.id AND oi.seller_id = ?
    )
");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    include '../404.php';
    exit;
}

// Get order items from this seller
$stmt = db_prepare("
    SELECT oi.*, p.name as product_name, p.image_path, 
           (oi.price_at_purchase * oi.quantity) as item_total
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ? AND oi.seller_id = ?
");
$stmt->execute([$order_id, $user_id]);
$items = $stmt->fetchAll();

// Calculate seller's total for this order
$seller_total = 0;
foreach ($items as $item) {
    $seller_total += $item['subtotal'];
}

// Get order status timeline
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

$page_title = "Order Details #" . $order['order_number'];
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/seller_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>Order Details</h1>
      <div class="header-actions">
        <a href="orders.php" class="btn btn-outline">← Back to Orders</a>
      </div>
    </header>

    <!-- Order Header -->
    <div class="order-header-card">
      <div class="order-header-info">
        <h2>Order #<?= htmlspecialchars($order['order_number']) ?></h2>
        <div class="order-meta">
          <div class="meta-item">
            <span class="meta-label">Order Date:</span>
            <span class="meta-value"><?= date('F j, Y', strtotime($order['created_at'])) ?></span>
          </div>
          <div class="meta-item">
            <span class="meta-label">Buyer:</span>
            <span class="meta-value"><?= htmlspecialchars($order['buyer_name']) ?></span>
          </div>
          <div class="meta-item">
            <span class="meta-label">Payment Method:</span>
            <span class="meta-value"><?= strtoupper($order['payment_method']) ?></span>
          </div>
        </div>
      </div>
      <div class="order-header-status">
        <span class="status-badge status-<?= $order['status'] ?>">
          <?= ucfirst($order['status']) ?>
        </span>
        <div class="order-total">Your Total: $<?= number_format($seller_total, 2) ?></div>
      </div>
    </div>

    <!-- Order Timeline -->
    <div class="order-timeline-card">
      <h3>Order Timeline</h3>
      <div class="timeline">
        <?php foreach ($timeline as $key => $step): ?>
        <div class="timeline-step <?= $step['active'] ? 'active' : '' ?>">
          <div class="timeline-marker"></div>
          <div class="timeline-content">
            <div class="timeline-title"><?= $step['label'] ?></div>
            <?php if ($step['date']): ?>
            <div class="timeline-date">
              <?= date('M j, g:i A', strtotime($step['date'])) ?>
            </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Buyer Information -->
    <div class="card">
      <div class="card-header">
        <h3>Buyer Information</h3>
      </div>
      <div class="card-body">
        <div class="buyer-info-grid">
          <div class="info-item">
            <span class="info-label">Name:</span>
            <span class="info-value"><?= htmlspecialchars($order['buyer_name']) ?></span>
          </div>
          <div class="info-item">
            <span class="info-label">Email:</span>
            <span class="info-value"><?= htmlspecialchars($order['buyer_email']) ?></span>
          </div>
          <div class="info-item">
            <span class="info-label">Phone:</span>
            <span class="info-value"><?= htmlspecialchars($order['buyer_phone'] ?? 'N/A') ?></span>
          </div>
          <div class="info-item full-width">
            <span class="info-label">Shipping Address:</span>
            <span class="info-value"><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></span>
          </div>
        </div>
      </div>
    </div>

    <!-- Order Items -->
    <div class="card">
      <div class="card-header">
        <h3>Order Items (Your Products)</h3>
      </div>
      <div class="card-body">
        <div class="order-items-list">
          <?php foreach ($items as $item): ?>
          <div class="order-item">
            <div class="item-image">
              <?php if ($item['image_path']): ?>
              <img src="<?= htmlspecialchars($item['image_path']) ?>" alt="Product Image">
              <?php else: ?>
              <div class="image-placeholder">🍎</div>
              <?php endif; ?>
            </div>
            <div class="item-details">
              <h4><?= htmlspecialchars($item['product_name']) ?></h4>
              <div class="item-meta">
                <span>Quantity: <?= $item['quantity'] ?></span>
                <span>Price: $<?= number_format($item['price_at_purchase'], 2) ?></span>
                <span>Subtotal: $<?= number_format($item['subtotal'], 2) ?></span>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="order-summary">
          <div class="summary-row">
            <span>Items Subtotal:</span>
            <span>$<?= number_format($seller_total, 2) ?></span>
          </div>
          <div class="summary-row">
            <span>Shipping:</span>
            <span>Calculated by platform</span>
          </div>
          <div class="summary-row total">
            <span>Your Earnings:</span>
            <span>$<?= number_format($seller_total, 2) ?></span>
          </div>
        </div>
      </div>
    </div>

    <!-- Order Actions -->
    <div class="card">
      <div class="card-header">
        <h3>Order Actions</h3>
      </div>
      <div class="card-body">
        <div class="order-actions">
          <?php if ($order['status'] == 'pending'): ?>
          <button onclick="updateOrderStatus('processing')" class="btn btn-primary">
            Start Processing Order
          </button>
          <?php elseif ($order['status'] == 'processing'): ?>
          <button onclick="updateOrderStatus('shipped')" class="btn btn-primary">
            Mark as Shipped
          </button>
          <?php elseif ($order['status'] == 'shipped'): ?>
          <button onclick="updateOrderStatus('delivered')" class="btn btn-success">
            Mark as Delivered
          </button>
          <?php endif; ?>

          <?php if (in_array($order['status'], ['pending', 'processing'])): ?>
          <button onclick="cancelOrder()" class="btn btn-danger">
            Cancel Order
          </button>
          <?php endif; ?>

          <a href="invoice.php?order_id=<?= $order_id ?>" class="btn btn-outline" target="_blank">
            Download Invoice
          </a>

          <button onclick="printOrder()" class="btn btn-outline">
            Print Order Details
          </button>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
function updateOrderStatus(newStatus) {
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
    orderInput.value = <?= $order_id ?>;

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

function cancelOrder() {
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
    orderInput.value = <?= $order_id ?>;

    form.appendChild(csrfInput);
    form.appendChild(orderInput);
    document.body.appendChild(form);
    form.submit();
  }
}

function printOrder() {
  window.print();
}
</script>
<?php include '../includes/footer.php'; ?>