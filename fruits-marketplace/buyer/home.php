<?php
require_once '../includes/init.php';
requireRole('buyer');
checkPasswordExpiry();

// Handle search and filter
$search = $_GET['search'] ?? '';
$category_id = $_GET['category_id'] ?? '';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';

// Build query
$query = "
    SELECT p.*, u.username as seller_name, c.name as category_name, 
           (SELECT COUNT(*) FROM cart_items ci 
            JOIN cart ca ON ci.cart_id = ca.id 
            WHERE ci.product_id = p.id AND ca.buyer_id = ?) as in_cart
    FROM products p 
    JOIN users u ON p.seller_id = u.id 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.is_active = TRUE AND p.stock > 0
";

$params = [$_SESSION['user_id']];
$types = 'i';

if ($search) {
    $query .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'ss';
}

if ($category_id && is_numeric($category_id)) {
    $query .= " AND p.category_id = ?";
    $params[] = $category_id;
    $types .= 'i';
}

if ($min_price && is_numeric($min_price)) {
    $query .= " AND p.price >= ?";
    $params[] = $min_price;
    $types .= 'd';
}

if ($max_price && is_numeric($max_price)) {
    $query .= " AND p.price <= ?";
    $params[] = $max_price;
    $types .= 'd';
}

$query .= " ORDER BY p.created_at DESC";

// Get categories for filter
$stmt = db_prepare("SELECT id, name FROM categories ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll();

// Execute product query
$stmt = db_prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Browse Products - FreshFruits Market</title>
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
        <a href="home.php" class="active">
          <span>🏠 Home</span>
        </a>
        <a href="browse.php">
          <span>🛒 Browse Products</span>
        </a>
        <a href="cart.php">
          <span>🛍️ Cart (<span id="cart-count"><?= getCartCount($_SESSION['user_id']) ?></span>)</span>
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
        <h1>Browse Fresh Products</h1>
        <div class="header-actions">
          <a href="cart.php" class="btn btn-primary">
            🛍️ Cart (<span id="cart-count-header"><?= getCartCount($_SESSION['user_id']) ?></span>)
          </a>
        </div>
      </header>

      <!-- Search and Filter -->
      <div class="filter-section">
        <form method="GET" class="filter-form">
          <div class="filter-row">
            <div class="form-group">
              <input type="text" name="search" placeholder="Search products..."
                value="<?= htmlspecialchars($search) ?>">
            </div>

            <div class="form-group">
              <select name="category_id">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $category_id == $cat['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($cat['name']) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <input type="number" name="min_price" placeholder="Min Price" value="<?= htmlspecialchars($min_price) ?>"
                step="0.01">
            </div>

            <div class="form-group">
              <input type="number" name="max_price" placeholder="Max Price" value="<?= htmlspecialchars($max_price) ?>"
                step="0.01">
            </div>

            <div class="form-group">
              <button type="submit" class="btn btn-primary">Filter</button>
              <a href="home.php" class="btn btn-outline">Clear</a>
            </div>
          </div>
        </form>
      </div>

      <!-- Products Grid -->
      <div class="products-grid">
        <?php if (empty($products)): ?>
        <div class="empty-state">
          <p>No products found. Try different filters.</p>
        </div>
        <?php else: ?>
        <?php foreach ($products as $product): ?>
        <div class="product-card">
          <div class="product-image">
            <?php
                $imgPath = $product['image_path'] ?? '';

                if ($imgPath === '') {
                    $imgPath = '../assets/images/default-product.jpg';
                }

                // Convert DB path → full URL
                if (!preg_match('~^https?://~', $imgPath)) {
                    if (str_starts_with($imgPath, '/')) {
                        $imgPath = BASE_URL . $imgPath;
                    } else if (!str_starts_with($imgPath, '../')) {
                        $imgPath = BASE_URL . '/' . $imgPath;
                    }
                }
                ?>
            <img src="<?= htmlspecialchars($imgPath) ?>" alt="<?= htmlspecialchars($product['name']) ?>">

          </div>
          <div class="product-info">
            <h3><?= htmlspecialchars($product['name']) ?></h3>
            <p class="category"><?= htmlspecialchars($product['category_name']) ?></p>
            <p class="description"><?= htmlspecialchars(substr($product['description'] ?? '', 0, 100)) ?>...</p>
            <p class="price"><?= formatPrice($product['price']) ?></p>
            <p class="stock">Stock: <?= $product['stock'] ?></p>
            <p class="seller">Sold by: <?= htmlspecialchars($product['seller_name']) ?></p>

            <form action="cart.php" method="POST" class="add-to-cart-form">
              <?= csrfField() ?>
              <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
              <div class="cart-controls">
                <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>"
                  class="quantity-input">
                <button type="submit" class="btn btn-primary" <?= $product['in_cart'] > 0 ? 'disabled' : '' ?>>
                  <?= $product['in_cart'] > 0 ? 'Already in Cart' : 'Add to Cart' ?>
                </button>
              </div>
            </form>
          </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </main>
  </div>

  <script src="../assets/js/cart.js"></script>
  <script src="../assets/js/main.js"></script>
</body>

</html>