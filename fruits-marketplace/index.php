<?php require_once 'includes/init.php'; 
if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin') {
  header('Location: ' . BASE_URL . '/admin/dashboard.php');
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>FreshFruits Market - Buy Fresh Fruits & Vegetables</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
  <div class="public-container">
    <!-- Navigation -->
    <nav class="navbar">
      <div class="nav-container">
        <a href="index.php" class="logo">🍎 FreshFruits Market</a>
        <div class="nav-links">
          <a href="index.php" class="active">Home</a>
          <a href="about.php">About</a>
          <a href="contact.php">Contact</a>
          <?php if (!Auth::isLoggedIn()): ?>
          <a href="login.php" class="btn btn-outline">Login</a>
          <a href="register.php" class="btn btn-primary">Register</a>
          <?php else: 
                        $user = Auth::getCurrentUser();
                        $role_path = $user['role'] . '/dashboard.php';
                    ?>
          <a href="<?= $role_path ?>" class="btn btn-primary">Dashboard</a>
          <a href="logout.php" class="btn btn-outline">Logout</a>
          <?php endif; ?>
        </div>
      </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
      <div class="hero-content">
        <h1>Fresh Fruits & Vegetables Direct from Farmers</h1>
        <p>Buy fresh, organic produce directly from local sellers. Quality guaranteed.</p>
        <?php if (!Auth::isLoggedIn()): ?>
        <div class="hero-buttons">
          <a href="register.php?role=buyer" class="btn btn-primary btn-large">Start Shopping</a>
          <a href="register.php?role=seller" class="btn btn-secondary btn-large">Become a Seller</a>
        </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- Featured Products -->
    <section class="featured-products">
      <h2>Featured Products</h2>
      <div class="products-grid">
        <?php
                $stmt = db_prepare("
                    SELECT p.*, u.username as seller_name, c.name as category_name 
                    FROM products p 
                    JOIN users u ON p.seller_id = u.id 
                    JOIN categories c ON p.category_id = c.id 
                    WHERE p.is_active = TRUE 
                    ORDER BY p.created_at DESC 
                    LIMIT 6
                ");
                $stmt->execute();
                $products = $stmt->fetchAll();
                
                foreach ($products as $product):
                ?>
        <div class="product-card">
          <div class="product-image">
            <?php
              $img = $product['image_path'] ?: 'assets/images/default-product.jpg';

              // Normalize old bad values
              $img = ltrim($img, '/');      // removes leading /
              $img = ltrim($img, '_');      // removes leading _
              ?>
            <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
          </div>
          <div class="product-info">
            <h3><?= htmlspecialchars($product['name']) ?></h3>
            <p class="category"><?= htmlspecialchars($product['category_name']) ?></p>
            <p class="price"><?= formatPrice($product['price']) ?></p>
            <p class="seller">Sold by: <?= htmlspecialchars($product['seller_name']) ?></p>
            <?php if (Auth::isLoggedIn() && $_SESSION['role'] === 'buyer'): ?>
            <form action="buyer/cart.php" method="POST" class="add-to-cart-form">
              <?= csrfField() ?>
              <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
              <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>"
                style="width: 60px;">
              <button type="submit" class="btn btn-small">Add to Cart</button>
            </form>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
      <div class="footer-content">
        <p>&copy; <?= date('Y') ?> FreshFruits Market. All rights reserved.</p>
        <p>Secure shopping with SSL encryption</p>
      </div>
    </footer>
  </div>

  <script src="assets/js/main.js"></script>
</body>

</html>