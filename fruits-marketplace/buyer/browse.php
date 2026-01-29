<?php
require_once '../includes/init.php';
requireRole('buyer');
checkPasswordExpiry();

// Search and filter parameters
$search = $_GET['search'] ?? '';
$category_id = $_GET['category_id'] ?? '';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';
$sort = $_GET['sort'] ?? 'newest';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Build query
$query = "
    SELECT p.*, u.username as seller_name, u.full_name as seller_full_name, c.name as category_name,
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
    $query .= " AND (p.name LIKE ? OR p.description LIKE ? OR u.username LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $types .= 'sss';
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

// Sorting
switch ($sort) {
    case 'price_asc':
        $query .= " ORDER BY p.price ASC";
        break;
    case 'price_desc':
        $query .= " ORDER BY p.price DESC";
        break;
    case 'name':
        $query .= " ORDER BY p.name ASC";
        break;
    case 'popular':
        $query .= " ORDER BY (SELECT COUNT(*) FROM order_items WHERE product_id = p.id) DESC";
        break;
    default:
        $query .= " ORDER BY p.created_at DESC";
}

$query .= " LIMIT ? OFFSET ?";
$params = array_merge($params, [$limit, $offset]);
$types .= 'ii';

// Get categories for filter
$stmt = db_prepare("SELECT id, name FROM categories ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll();

// Get products count for pagination
$count_query = "
    SELECT COUNT(*) as total 
    FROM products p 
    JOIN users u ON p.seller_id = u.id 
    WHERE p.is_active = TRUE AND p.stock > 0
";
$count_params = [];
$count_types = '';

if ($search) {
    $count_query .= " AND (p.name LIKE ? OR p.description LIKE ? OR u.username LIKE ?)";
    $count_params = array_merge($count_params, [$search_term, $search_term, $search_term]);
    $count_types .= 'sss';
}

if ($category_id && is_numeric($category_id)) {
    $count_query .= " AND p.category_id = ?";
    $count_params[] = $category_id;
    $count_types .= 'i';
}

if ($min_price && is_numeric($min_price)) {
    $count_query .= " AND p.price >= ?";
    $count_params[] = $min_price;
    $count_types .= 'd';
}

if ($max_price && is_numeric($max_price)) {
    $count_query .= " AND p.price <= ?";
    $count_params[] = $max_price;
    $count_types .= 'd';
}

$stmt = db_prepare($count_query);
if (!empty($count_params)) {
    $stmt->execute($count_params);
} else {
    $stmt->execute();
}
$total_result = $stmt->fetch();
$total_products = $total_result['total'];
$total_pages = ceil($total_products / $limit);

// Get products
$stmt = db_prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get recently viewed products (stored in session)
$recently_viewed = $_SESSION['recently_viewed'] ?? [];

$page_title = "Browse Products";
$page_scripts = ['search.js'];
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/buyer_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>Browse Products</h1>
      <div class="header-actions">
        <a href="cart.php" class="btn btn-primary">
          🛍️ Cart (<span id="cart-count"><?= getCartCount($_SESSION['user_id']) ?></span>)
        </a>
      </div>
    </header>

    <!-- Search and Filters -->
    <div class="filters-card">
      <form method="GET" class="filter-form" id="browseForm">
        <div class="filter-grid">
          <div class="form-group">
            <input type="text" name="search" placeholder="Search products..." value="<?= htmlspecialchars($search) ?>"
              id="searchInput">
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
            <select name="sort">
              <option value="newest" <?= $sort == 'newest' ? 'selected' : '' ?>>Newest First</option>
              <option value="price_asc" <?= $sort == 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
              <option value="price_desc" <?= $sort == 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
              <option value="name" <?= $sort == 'name' ? 'selected' : '' ?>>Name A-Z</option>
              <option value="popular" <?= $sort == 'popular' ? 'selected' : '' ?>>Most Popular</option>
            </select>
          </div>

          <div class="form-group">
            <div class="price-range">
              <input type="number" name="min_price" placeholder="Min $" value="<?= htmlspecialchars($min_price) ?>"
                step="0.01" min="0">
              <span>to</span>
              <input type="number" name="max_price" placeholder="Max $" value="<?= htmlspecialchars($max_price) ?>"
                step="0.01" min="0">
            </div>
          </div>

          <div class="form-group">
            <button type="submit" class="btn btn-primary">Apply Filters</button>
            <a href="browse.php" class="btn btn-outline">Clear All</a>
          </div>
        </div>
      </form>
    </div>

    <!-- Product Count and Results Info -->
    <div class="results-info">
      <p>
        <?php if ($search || $category_id || $min_price || $max_price): ?>
        Found <strong><?= $total_products ?></strong> product(s) matching your criteria
        <?php else: ?>
        Showing <strong><?= $total_products ?></strong> available products
        <?php endif; ?>
      </p>
    </div>

    <!-- Products Grid -->
    <?php if (empty($products)): ?>
    <div class="empty-state">
      <div class="empty-icon">🍎</div>
      <h3>No products found</h3>
      <p>Try adjusting your search or filters to find what you're looking for.</p>
      <a href="browse.php" class="btn btn-primary">View All Products</a>
    </div>
    <?php else: ?>
    <div class="products-grid">
      <?php foreach ($products as $product): ?>
      <div class="product-card">
        <div class="product-badge">
          <?php if ($product['stock'] < 10): ?>
          <span class="badge badge-warning">Low Stock</span>
          <?php endif; ?>
          <?php if ($product['in_cart'] > 0): ?>
          <span class="badge badge-success">In Cart</span>
          <?php endif; ?>
        </div>

        <div class="product-image">
          <?php if ($product['image_path']): ?>
          <?php
            $imgPath = $product['image_path'];

            if ($imgPath && !preg_match('~^https?://~', $imgPath)) {
              if (str_starts_with($imgPath, '/')) {
                $imgPath = BASE_URL . $imgPath;
              } else {
                $imgPath = BASE_URL . '/' . $imgPath;
              }
            }
            ?>
          <img src="<?= htmlspecialchars($imgPath) ?>" alt="<?= htmlspecialchars($product['name']) ?>"
            onclick="viewProduct(<?= $product['id'] ?>)">
          <?php else: ?>

          <div class="image-placeholder" onclick="viewProduct(<?= $product['id'] ?>)">
            <span>🍎</span>
          </div>
          <?php endif; ?>
        </div>

        <div class="product-info">
          <h3 onclick="viewProduct(<?= $product['id'] ?>)"><?= htmlspecialchars($product['name']) ?></h3>

          <div class="product-meta">
            <span class="category"><?= htmlspecialchars($product['category_name']) ?></span>
            <span class="seller">Sold by: <?= htmlspecialchars($product['seller_name']) ?></span>
          </div>

          <?php if ($product['description']): ?>
          <p class="description"><?= htmlspecialchars(substr($product['description'], 0, 100)) ?>...</p>
          <?php endif; ?>

          <div class="product-footer">
            <div class="price-stock">
              <span class="price">$<?= number_format($product['price'], 2) ?></span>
              <span class="stock <?= $product['stock'] < 10 ? 'low' : '' ?>">
                Stock: <?= $product['stock'] ?>
              </span>
            </div>

            <form action="cart.php" method="POST" class="add-to-cart-form">
              <?= csrfField() ?>
              <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
              <input type="hidden" name="action" value="add">

              <div class="cart-controls">
                <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>"
                  class="quantity-input">
                <button type="submit" class="btn btn-primary" <?= $product['in_cart'] > 0 ? 'disabled' : '' ?>>
                  <?= $product['in_cart'] > 0 ? 'In Cart' : 'Add to Cart' ?>
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
      <?php if ($page > 1): ?>
      <a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&category_id=<?= $category_id ?>&min_price=<?= $min_price ?>&max_price=<?= $max_price ?>&sort=<?= $sort ?>"
        class="page-link">Previous</a>
      <?php endif; ?>

      <?php for ($i = 1; $i <= $total_pages; $i++): ?>
      <?php if ($i == 1 || $i == $total_pages || ($i >= $page-2 && $i <= $page+2)): ?>
      <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&category_id=<?= $category_id ?>&min_price=<?= $min_price ?>&max_price=<?= $max_price ?>&sort=<?= $sort ?>"
        class="page-link <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
      <?php elseif ($i == $page-3 || $i == $page+3): ?>
      <span class="page-dots">...</span>
      <?php endif; ?>
      <?php endfor; ?>

      <?php if ($page < $total_pages): ?>
      <a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&category_id=<?= $category_id ?>&min_price=<?= $min_price ?>&max_price=<?= $max_price ?>&sort=<?= $sort ?>"
        class="page-link">Next</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <!-- Recently Viewed -->
    <?php if (!empty($recently_viewed)): ?>
    <div class="section">
      <h2>Recently Viewed</h2>
      <div class="recent-products">
        <?php 
                $stmt = db_prepare("
                    SELECT p.*, c.name as category_name 
                    FROM products p 
                    JOIN categories c ON p.category_id = c.id 
                    WHERE p.id IN (" . implode(',', array_slice($recently_viewed, 0, 5)) . ")
                ");
                $stmt->execute();
                $recent_products = $stmt->fetchAll();
                ?>

        <?php foreach ($recent_products as $product): ?>
        <div class="recent-product">
          <?php if ($product['image_path']): ?>
          <img src="<?= htmlspecialchars($product['image_path']) ?>" alt="<?= htmlspecialchars($product['name']) ?>"
            onclick="viewProduct(<?= $product['id'] ?>)">
          <?php else: ?>
          <div class="image-placeholder small" onclick="viewProduct(<?= $product['id'] ?>)">
            <span>🍎</span>
          </div>
          <?php endif; ?>
          <div>
            <h4><?= htmlspecialchars($product['name']) ?></h4>
            <p class="price">$<?= number_format($product['price'], 2) ?></p>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </main>
</div>

<script>
function viewProduct(productId) {
  window.location.href = 'product.php?id=' + productId;
}

// Add product to recently viewed
function addToRecentlyViewed(productId) {
  let recentlyViewed = JSON.parse(localStorage.getItem('recently_viewed') || '[]');

  // Remove if already exists
  recentlyViewed = recentlyViewed.filter(id => id !== productId);

  // Add to beginning
  recentlyViewed.unshift(productId);

  // Keep only last 10
  recentlyViewed = recentlyViewed.slice(0, 10);

  localStorage.setItem('recently_viewed', JSON.stringify(recentlyViewed));
}

// Live search
document.getElementById('searchInput')?.addEventListener('input', function(e) {
  const query = e.target.value;
  if (query.length >= 3) {
    // In a real app, you would make an AJAX request here
    // For now, we'll just submit the form after a delay
    clearTimeout(window.searchTimeout);
    window.searchTimeout = setTimeout(() => {
      document.getElementById('browseForm').submit();
    }, 500);
  }
});
</script>
<?php include '../includes/footer.php'; ?>