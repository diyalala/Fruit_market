<?php
require_once '../includes/init.php';
requireRole('buyer');
checkPasswordExpiry();

$user_id = $_SESSION['user_id'];
$user = Auth::getCurrentUser();

// Get cart items
$stmt = db_prepare("
    SELECT ci.*, p.name, p.price, p.stock, p.image_path,
       p.seller_id AS seller_id,
       u.username as seller_name,
       (p.price * ci.quantity) as subtotal
    FROM cart_items ci
    JOIN cart c ON ci.cart_id = c.id
    JOIN products p ON ci.product_id = p.id
    JOIN users u ON p.seller_id = u.id
    WHERE c.buyer_id = ?
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

// Check if cart is empty
if (empty($cart_items)) {
    $_SESSION['flash_message'] = 'Your cart is empty.';
    $_SESSION['flash_type'] = 'warning';
    header('Location: cart.php');
    exit;
}

// Check stock availability
$out_of_stock = [];
foreach ($cart_items as $item) {
    if ($item['quantity'] > $item['stock']) {
        $out_of_stock[] = $item['name'];
    }
}

if (!empty($out_of_stock)) {
    $_SESSION['flash_message'] = 'Some items are out of stock: ' . implode(', ', $out_of_stock);
    $_SESSION['flash_type'] = 'danger';
    header('Location: cart.php');
    exit;
}

// Calculate totals
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['subtotal'];
}
$shipping = 5.00; // Fixed shipping fee
$tax = $subtotal * 0.08; // 8% tax
$total = $subtotal + $shipping + $tax;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF();
    
    $shipping_address = trim($_POST['shipping_address'] ?? '');
    $payment_method = $_POST['payment_method'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    
    // Validation
    if (empty($shipping_address)) {
        $errors[] = 'Shipping address is required';
    }
    
    if (!in_array($payment_method, ['cod', 'card', 'paypal'])) {
        $errors[] = 'Please select a valid payment method';
    }
    
    if (empty($errors)) {
        try {
            $pdo = Database::getConnection();
            $pdo->beginTransaction();
            
            // Create order
            $order_number = generateOrderNumber();
            $stmt = db_prepare("
                INSERT INTO orders (order_number, buyer_id, total_amount, status, 
                                  shipping_address, payment_method, payment_status) 
                VALUES (?, ?, ?, 'pending', ?, ?, 'pending')
            ");
            $stmt->execute([
                $order_number,
                $user_id,
                $total,
                $shipping_address,
                $payment_method
            ]);
            
            $order_id = Database::lastInsertId();
            
            // Create order items and update product stock
            foreach ($cart_items as $item) {
                // Insert order item
                $stmt = db_prepare("
                    INSERT INTO order_items (order_id, product_id, seller_id, quantity, 
                                           price_at_purchase, subtotal) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $order_id,
                    $item['product_id'],
                    $item['seller_id'],
                    $item['quantity'],
                    $item['price'],
                    $item['subtotal']
                ]);
                
                // Update product stock
                $stmt = db_prepare("
                    UPDATE products 
                    SET stock = stock - ?, updated_at = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$item['quantity'], $item['product_id']]);
            }
            
            // Clear cart
            $stmt = db_prepare("DELETE ci FROM cart_items ci JOIN cart c ON ci.cart_id = c.id WHERE c.buyer_id = ?");
            $stmt->execute([$user_id]);
            
            // Log audit event
            Auth::logAuditEvent('order_placed', [
                'order_id' => $order_id,
                'order_number' => $order_number,
                'total_amount' => $total,
                'item_count' => count($cart_items)
            ], $user_id);
            
            $pdo->commit();
            
            // Send confirmation (in real app, send email)
            $_SESSION['order_confirmation'] = [
                'order_number' => $order_number,
                'total' => $total,
                'order_id' => $order_id
            ];
            
            header('Location: order_success.php');
            exit;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Checkout failed: " . $e->getMessage());
            $errors[] = 'Checkout failed. Please try again.';
        }
    }
}

$page_title = "Checkout";
$page_scripts = ['validation.js'];
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/buyer_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>Checkout</h1>
      <div class="header-actions">
        <a href="cart.php" class="btn btn-outline">← Back to Cart</a>
      </div>
    </header>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
      <h4>Please fix the following errors:</h4>
      <ul>
        <?php foreach ($errors as $error): ?>
        <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <div class="checkout-container">
      <div class="checkout-steps">
        <div class="step active">1. Review Order</div>
        <div class="step active">2. Shipping & Payment</div>
        <div class="step">3. Confirmation</div>
      </div>

      <form method="POST" action="" id="checkoutForm">
        <?= csrfField() ?>

        <div class="checkout-columns">
          <!-- Left Column: Order Details -->
          <div class="checkout-left">
            <!-- Shipping Information -->
            <div class="checkout-section">
              <h3><span class="icon">📍</span> Shipping Information</h3>

              <div class="form-group">
                <label for="shipping_address">Shipping Address *</label>
                <textarea id="shipping_address" name="shipping_address" rows="4"
                  required><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                <small class="form-text">Enter complete shipping address including zip code</small>
              </div>

              <div class="form-group">
                <label for="notes">Delivery Notes (Optional)</label>
                <textarea id="notes" name="notes" rows="3"
                  placeholder="e.g., Leave at front door, ring bell, etc."></textarea>
              </div>
            </div>

            <!-- Payment Method -->
            <div class="checkout-section">
              <h3><span class="icon">💳</span> Payment Method</h3>

              <div class="payment-methods">
                <label class="payment-method">
                  <input type="radio" name="payment_method" value="cod" checked>
                  <div class="payment-card">
                    <span class="payment-icon">💵</span>
                    <div>
                      <strong>Cash on Delivery</strong>
                      <small>Pay when you receive your order</small>
                    </div>
                  </div>
                </label>

                <label class="payment-method">
                  <input type="radio" name="payment_method" value="card">
                  <div class="payment-card">
                    <span class="payment-icon">💳</span>
                    <div>
                      <strong>Credit/Debit Card</strong>
                      <small>Pay securely with your card</small>
                    </div>
                  </div>
                </label>

                <label class="payment-method">
                  <input type="radio" name="payment_method" value="paypal">
                  <div class="payment-card">
                    <span class="payment-icon">🅿️</span>
                    <div>
                      <strong>PayPal</strong>
                      <small>Pay with your PayPal account</small>
                    </div>
                  </div>
                </label>
              </div>
            </div>
          </div>

          <!-- Right Column: Order Summary -->
          <div class="checkout-right">
            <div class="order-summary">
              <h3>Order Summary</h3>

              <div class="order-items">
                <?php foreach ($cart_items as $item): ?>
                <div class="summary-item">
                  <div class="item-info">
                    <h4><?= htmlspecialchars($item['name']) ?></h4>
                    <div class="item-meta">
                      <span>Qty: <?= $item['quantity'] ?></span>
                      <span>Seller: <?= htmlspecialchars($item['seller_name']) ?></span>
                    </div>
                  </div>
                  <div class="item-price">
                    $<?= number_format($item['subtotal'], 2) ?>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>

              <div class="summary-totals">
                <div class="total-row">
                  <span>Subtotal</span>
                  <span>$<?= number_format($subtotal, 2) ?></span>
                </div>
                <div class="total-row">
                  <span>Shipping</span>
                  <span>$<?= number_format($shipping, 2) ?></span>
                </div>
                <div class="total-row">
                  <span>Tax (8%)</span>
                  <span>$<?= number_format($tax, 2) ?></span>
                </div>
                <div class="total-row grand-total">
                  <span>Total</span>
                  <span>$<?= number_format($total, 2) ?></span>
                </div>
              </div>

              <div class="terms-agreement">
                <label class="checkbox">
                  <input type="checkbox" required>
                  <span>I agree to the <a href="#" onclick="showTerms()">Terms and Conditions</a></span>
                </label>
              </div>

              <button type="submit" class="btn btn-primary btn-large btn-block">
                Place Order
              </button>

              <div class="security-notice">
                <span class="icon">🔒</span>
                <span>Your payment information is secure and encrypted</span>
              </div>
            </div>
          </div>
        </div>
      </form>
    </div>
  </main>
</div>

<script>
function showTerms() {
  alert(
    'Terms and Conditions:\n\n1. All products are sold as-is.\n2. Returns accepted within 30 days.\n3. Shipping times may vary.\n4. Payment is processed securely.'
  );
}

document.getElementById('checkoutForm').addEventListener('submit', function(e) {
  const address = document.getElementById('shipping_address').value.trim();
  if (!address) {
    e.preventDefault();
    alert('Please enter your shipping address');
    return false;
  }

  const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
  if (!paymentMethod) {
    e.preventDefault();
    alert('Please select a payment method');
    return false;
  }

  const terms = document.querySelector('input[type="checkbox"]');
  if (!terms.checked) {
    e.preventDefault();
    alert('Please agree to the terms and conditions');
    return false;
  }

  return true;
});
</script>
<?php include '../includes/footer.php'; ?>