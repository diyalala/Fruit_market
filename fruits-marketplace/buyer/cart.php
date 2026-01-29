<?php
require_once '../includes/init.php';
requireRole('buyer');
checkPasswordExpiry();


// AJAX: return cart count only (used by assets/js/cart.js)
if (isset($_GET['ajax']) && $_GET['ajax'] === 'count') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo (int) getCartCount($_SESSION['user_id']);
    exit;
}

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF();
    
    $action = $_POST['action'] ?? '';
    $product_id = $_POST['product_id'] ?? 0;
    $quantity = $_POST['quantity'] ?? 1;
    
    // Get or create cart
    $stmt = db_prepare("SELECT id FROM cart WHERE buyer_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cart = $stmt->fetch();
    
    if (!$cart) {
        $stmt = db_prepare("INSERT INTO cart (buyer_id) VALUES (?)");
        $stmt->execute([$_SESSION['user_id']]);
        $cart_id = Database::lastInsertId();
    } else {
        $cart_id = $cart['id'];
    }
    
    if ($action === 'add' || $action === 'update') {
        // Check stock
        $stmt = db_prepare("SELECT stock FROM products WHERE id = ? AND is_active = TRUE");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        
        if (!$product) {
            $_SESSION['error'] = 'Product not available';
        } elseif ($product['stock'] < $quantity) {
            $_SESSION['error'] = 'Insufficient stock';
        } else {
            // Add or update cart item
            $stmt = db_prepare("
                INSERT INTO cart_items (cart_id, product_id, quantity) 
                VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE quantity = ?
            ");
            $stmt->execute([$cart_id, $product_id, $quantity, $quantity]);
            
            Auth::logAuditEvent('cart_update', [
                'product_id' => $product_id,
                'quantity' => $quantity,
                'action' => $action
            ]);
        }
    } elseif ($action === 'remove') {
        $stmt = db_prepare("DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?");
        $stmt->execute([$cart_id, $product_id]);
        
        Auth::logAuditEvent('cart_remove', ['product_id' => $product_id]);
    }
    
    redirect('cart.php');
}

// Get cart items
$stmt = db_prepare("
    SELECT ci.*, p.name, p.price, p.stock, p.image_path, 
           (p.price * ci.quantity) as subtotal,
           u.username as seller_name
    FROM cart_items ci
    JOIN cart c ON ci.cart_id = c.id
    JOIN products p ON ci.product_id = p.id
    JOIN users u ON p.seller_id = u.id
    WHERE c.buyer_id = ?
    ORDER BY ci.added_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll();

// Calculate total
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['subtotal'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shopping Cart - FreshFruits Market</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>
  <div class="dashboard-container">
    <!-- Buyer Sidebar -->
    <aside class="sidebar">
      <div class="sidebar-header">
        <h2>🍎 FreshFruits</h2>
        <p>Buyer Dashboard</p>
      </div>

      <nav class="sidebar-nav">
        <a href="home.php">
          <span>🏠 Home</span>
        </a>
        <a href="browse.php">
          <span>🛒 Browse Products</span>
        </a>
        <a href="cart.php" class="active">
          <span>🛍️ Cart (<span id="cart-count"><?= count($cart_items) ?></span>)</span>
        </a>
        <a href="order_history.php">
          <span>📋 Order History</span>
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
        <h1>Shopping Cart</h1>
        <div class="header-actions">
          <a href="home.php" class="btn btn-outline">Continue Shopping</a>
          <?php if (!empty($cart_items)): ?>
          <a href="checkout.php" class="btn btn-primary">Proceed to Checkout</a>
          <?php endif; ?>
        </div>
      </header>

      <?php if (isset($_SESSION['error'])): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error']) ?></div>
      <?php unset($_SESSION['error']); ?>
      <?php endif; ?>

      <?php if (empty($cart_items)): ?>
      <div class="empty-cart">
        <p>Your cart is empty</p>
        <a href="home.php" class="btn btn-primary">Start Shopping</a>
      </div>
      <?php else: ?>
      <div class="cart-container">
        <div class="cart-items">
          <?php foreach ($cart_items as $item): ?>
          <div class="cart-item">
            <div class="cart-item-image">
              <?php
                  $imgPath = $item['image_path'] ?: '../assets/images/default-product.jpg';

                  // If it is the DB stored path like "/uploads/...." or "uploads/....", convert to full URL
                  if ($imgPath && !preg_match('~^https?://~', $imgPath)) {
                    if (str_starts_with($imgPath, '/')) {
                      $imgPath = BASE_URL . $imgPath;
                    } else if (!str_starts_with($imgPath, '../')) {
                      $imgPath = BASE_URL . '/' . $imgPath;
                    }
                  }
                  ?>
              <img src="<?= htmlspecialchars($imgPath) ?>" alt="<?= htmlspecialchars($item['name']) ?>">

              alt="<?= htmlspecialchars($item['name']) ?>">
            </div>

            <div class="cart-item-details">
              <h3><?= htmlspecialchars($item['name']) ?></h3>
              <p class="seller">Seller: <?= htmlspecialchars($item['seller_name']) ?></p>
              <p class="price">Price: <?= formatPrice($item['price']) ?></p>

              <form method="POST" class="cart-item-form">
                <?= csrfField() ?>
                <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">

                <div class="quantity-control">
                  <label>Quantity:</label>
                  <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1"
                    max="<?= $item['stock'] ?>" class="quantity-input">
                  <button type="submit" name="action" value="update" class="btn btn-small">Update</button>
                  <button type="submit" name="action" value="remove" class="btn btn-small btn-danger">Remove</button>
                </div>
              </form>

              <p class="subtotal">Subtotal: <?= formatPrice($item['subtotal']) ?></p>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="cart-summary">
          <h2>Order Summary</h2>
          <div class="summary-details">
            <div class="summary-row">
              <span>Subtotal</span>
              <span><?= formatPrice($total) ?></span>
            </div>
            <div class="summary-row">
              <span>Shipping</span>
              <span>$5.00</span>
            </div>
            <div class="summary-row total">
              <span>Total</span>
              <span><?= formatPrice($total + 5) ?></span>
            </div>
          </div>

          <div class="cart-actions">
            <a href="home.php" class="btn btn-outline">Continue Shopping</a>
            <a href="checkout.php" class="btn btn-primary">Proceed to Checkout</a>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </main>
  </div>

  <script src="../assets/js/cart.js"></script>
</body>

</html>