<?php
require_once '../includes/init.php';
requireRole('buyer');
checkPasswordExpiry();

$order_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Get order details (only if belongs to buyer)
$stmt = db_prepare("
    SELECT o.*, 
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
    FROM orders o
    WHERE o.id = ? AND o.buyer_id = ?
");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    include '../404.php';
    exit;
}

// Get all order items
$stmt = db_prepare("
    SELECT oi.*, p.name as product_name, p.image_path, 
           u.username as seller_name, u.full_name as seller_full_name
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN users u ON oi.seller_id = u.id
    WHERE oi.order_id = ?
    ORDER BY oi.seller_id
");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll();

// Group items by seller
$items_by_seller = [];
foreach ($items as $item) {
    $seller_id = $item['seller_id'];
    if (!isset($items_by_seller[$seller_id])) {
        $items_by_seller[$seller_id] = [
            'seller_name' => $item['seller_name'],
            'seller_full_name' => $item['seller_full_name'],
            'items' => [],
            'subtotal' => 0
        ];
    }
    $items_by_seller[$seller_id]['items'][] = $item;
    $items_by_seller[$seller_id]['subtotal'] += $item['subtotal'];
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
  <?php include '../includes/buyer_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>Order Details</h1>
      <div class="header-actions">
        <a href="order_history.php" class="btn btn-outline">← Back to Orders</a>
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
            <span class="meta-label">Items:</span>
            <span class="meta-value"><?= $order['item_count'] ?></span>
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
        <div class="order-total">Total: $<?= number_format($order['total_amount'], 2) ?></div>
      </div>
    </div>

    <!-- Order Timeline -->
    <div class="order-timeline-card">
      <h3>Order Status</h3>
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

    <!-- Shipping Information -->
    <div class="card">
      <div class="card-header">
        <h3>Shipping Information</h3>
      </div>
      <div class="card-body">
        <div class="shipping-info">
          <p><strong>Shipping Address:</strong></p>
          <p><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></p>

          <?php if ($order['status'] === 'shipped' || $order['status'] === 'delivered'): ?>
          <div class="tracking-info">
            <p><strong>Estimated Delivery:</strong> <?= date('F j', strtotime($order['created_at'] . ' +5 days')) ?></p>
            <button onclick="trackOrder('<?= $order['order_number'] ?>')" class="btn btn-outline btn-small">
              Track Package
            </button>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Order Items by Seller -->
    <?php foreach ($items_by_seller as $seller_id => $seller_data): ?>
    <div class="card">
      <div class="card-header">
        <h3>Seller: <?= htmlspecialchars($seller_data['seller_name']) ?></h3>
        <?php if ($seller_data['seller_full_name']): ?>
        <p class="seller-full-name"><?= htmlspecialchars($seller_data['seller_full_name']) ?></p>
        <?php endif; ?>
      </div>
      <div class="card-body">
        <div class="order-items-list">
          <?php foreach ($seller_data['items'] as $item): ?>
          <div class="order-item">
            <div class="item-image">
              <?php if ($item['image_path']): ?>
              <?php
                  $imgPath = $item['image_path'] ?? '';

                if ($imgPath === '') {
                  $imgPath = '../assets/images/default-product.jpg';
                }

                // Convert DB path (/uploads/... or uploads/...) → correct URL under /fruits-marketplace
                if (!preg_match('~^https?://~', $imgPath)) {
                  if (str_starts_with($imgPath, '/')) {
                    $imgPath = BASE_URL . $imgPath;
                  } else if (!str_starts_with($imgPath, '../')) {
                    $imgPath = BASE_URL . '/' . $imgPath;
                  }
                }
                ?>
              <div class="product-thumb">
                <img src="<?= htmlspecialchars($imgPath) ?>" alt="<?= htmlspecialchars($item['name'] ?? 'Product') ?>"
                  loading="lazy">
              </div>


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

              <?php if ($order['status'] === 'delivered'): ?>
              <div class="item-actions">
                <button onclick="leaveReview(<?= $item['product_id'] ?>, <?= $order_id ?>)"
                  class="btn btn-small btn-outline">
                  Leave Review
                </button>
                <button onclick="returnItem(<?= $item['id'] ?>)" class="btn btn-small btn-outline">
                  Return Item
                </button>
              </div>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="seller-summary">
          <div class="summary-row">
            <span>Seller Subtotal:</span>
            <span>$<?= number_format($seller_data['subtotal'], 2) ?></span>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>

    <!-- Order Summary -->
    <div class="card">
      <div class="card-header">
        <h3>Order Summary</h3>
      </div>
      <div class="card-body">
        <div class="order-summary">
          <div class="summary-row">
            <span>Items Subtotal:</span>
            <span>$<?= number_format($order['total_amount'] - 5 - ($order['total_amount'] * 0.08), 2) ?></span>
          </div>
          <div class="summary-row">
            <span>Shipping:</span>
            <span>$5.00</span>
          </div>
          <div class="summary-row">
            <span>Tax (8%):</span>
            <span>$<?= number_format($order['total_amount'] * 0.08, 2) ?></span>
          </div>
          <div class="summary-row total">
            <span>Total:</span>
            <span>$<?= number_format($order['total_amount'], 2) ?></span>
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
          <?php if ($order['status'] === 'delivered'): ?>
          <button onclick="downloadInvoice()" class="btn btn-outline">
            Download Invoice
          </button>
          <button onclick="reorder()" class="btn btn-primary">
            Reorder Items
          </button>
          <?php endif; ?>

          <?php if (in_array($order['status'], ['pending', 'processing'])): ?>
          <button onclick="cancelOrder()" class="btn btn-danger">
            Cancel Order
          </button>
          <?php endif; ?>

          <button onclick="printOrder()" class="btn btn-outline">
            Print Order Details
          </button>

          <a href="contact.php?subject=order&order_id=<?= $order_id ?>" class="btn btn-outline">
            Contact Support
          </a>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
function trackOrder(orderNumber) {
  // In a real app, this would open tracking page
  window.open(`https://tracking.example.com/${orderNumber}`, '_blank');
}

function leaveReview(productId, orderId) {
  window.location.href = `leave_review.php?product_id=${productId}&order_id=${orderId}`;
}

function returnItem(itemId) {
  if (confirm('Initiate return for this item?')) {
    window.location.href = `return_item.php?item_id=${itemId}`;
  }
}

function downloadInvoice() {
  window.open(`invoice.php?order_id=<?= $order_id ?>`, '_blank');
}

function reorder() {
  if (confirm('Add all items from this order to cart?')) {
    fetch('reorder.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `order_id=<?= $order_id ?>&csrf_token=${window.csrfToken}`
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

function cancelOrder() {
  if (confirm('Are you sure you want to cancel this order? This action cannot be undone.')) {
    fetch('cancel_order.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `order_id=<?= $order_id ?>&csrf_token=${window.csrfToken}`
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

function printOrder() {
  window.print();
}
</script>
<?php include '../includes/footer.php'; ?>