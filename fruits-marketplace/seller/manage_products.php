<?php
require_once '../includes/init.php';
requireRole('seller');
checkPasswordExpiry();

$user_id = $_SESSION['user_id'];
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';
$category_id = $_GET['category_id'] ?? '';
$status = $_GET['status'] ?? '';

// Build query
$query = "
    SELECT p.*, c.name as category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.seller_id = ?
";
$count_query = "
    SELECT COUNT(*) as total 
    FROM products p 
    WHERE p.seller_id = ?
";
$params = [$user_id];
$count_params = [$user_id];

if ($search) {
    $query .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $count_query .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term]);
    $count_params = array_merge($count_params, [$search_term, $search_term]);
}

if ($category_id && is_numeric($category_id)) {
    $query .= " AND p.category_id = ?";
    $count_query .= " AND p.category_id = ?";
    $params[] = $category_id;
    $count_params[] = $category_id;
}

if ($status === 'active') {
    $query .= " AND p.is_active = TRUE";
    $count_query .= " AND p.is_active = TRUE";
} elseif ($status === 'inactive') {
    $query .= " AND p.is_active = FALSE";
    $count_query .= " AND p.is_active = FALSE";
}

$query .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$params = array_merge($params, [$limit, $offset]);

// Get categories for filter
$stmt = db_prepare("SELECT id, name FROM categories ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll();

// Get total count
$stmt = db_prepare($count_query);
$stmt->execute($count_params);
$total_result = $stmt->fetch();
$total_products = $total_result['total'];
$total_pages = ceil($total_products / $limit);

// Get products
$stmt = db_prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get product stats
$stmt = db_prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN is_active = TRUE THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN stock > 0 THEN 1 ELSE 0 END) as in_stock,
        SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) as out_of_stock
    FROM products 
    WHERE seller_id = ?
");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();

$page_title = "My Products";
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/seller_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>My Products</h1>
      <div class="header-actions">
        <a href="add_product.php" class="btn btn-primary">+ Add Product</a>
      </div>
    </header>

    <!-- Product Statistics -->
    <div class="stats-grid compact">
      <div class="stat-card">
        <div class="stat-icon">📊</div>
        <div class="stat-info">
          <h3>Total Products</h3>
          <p class="stat-number"><?= $stats['total'] ?? 0 ?></p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">✅</div>
        <div class="stat-info">
          <h3>Active</h3>
          <p class="stat-number"><?= $stats['active'] ?? 0 ?></p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">📦</div>
        <div class="stat-info">
          <h3>In Stock</h3>
          <p class="stat-number"><?= $stats['in_stock'] ?? 0 ?></p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">⚠️</div>
        <div class="stat-info">
          <h3>Out of Stock</h3>
          <p class="stat-number"><?= $stats['out_of_stock'] ?? 0 ?></p>
        </div>
      </div>
    </div>

    <!-- Filters -->
    <div class="filters-card">
      <form method="GET" class="filter-form">
        <div class="filter-grid">
          <div class="form-group">
            <input type="text" name="search" placeholder="Search products..." value="<?= htmlspecialchars($search) ?>">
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
            <select name="status">
              <option value="">All Status</option>
              <option value="active" <?= $status == 'active' ? 'selected' : '' ?>>Active</option>
              <option value="inactive" <?= $status == 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
          </div>

          <div class="form-group">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="manage_products.php" class="btn btn-outline">Reset</a>
          </div>
        </div>
      </form>
    </div>

    <!-- Products Table -->
    <div class="table-card">
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Product</th>
              <th>Category</th>
              <th>Price</th>
              <th>Stock</th>
              <th>Status</th>
              <th>Created</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($products as $product): ?>
            <tr>
              <td><?= $product['id'] ?></td>
              <td>
                <div class="product-cell">
                  <?php
                      $imgUrl = '';
                      $raw = $product['image_path'] ?? '';

                      if ($raw !== '') {
                        $raw = str_replace('\\', '/', $raw);

                        if (preg_match('#^https?://#i', $raw)) {
                          $imgUrl = $raw;
                        } else {
                          $imgUrl = BASE_URL . '/' . ltrim($raw, '/');
                        }
                      }
                    ?>

                  <?php if ($imgUrl): ?>
                  <img src="<?= htmlspecialchars($imgUrl) ?>"
                    alt="<?= htmlspecialchars($product['name'] ?? 'Product') ?>" class="product-thumbnail"
                    loading="lazy" style="width:70px;height:70px;object-fit:cover;border-radius:10px;flex:0 0 70px;">
                  <?php else: ?>
                  <div class="product-thumbnail placeholder"
                    style="width:70px;height:70px;display:flex;align-items:center;justify-content:center;border-radius:10px;background:#f3f4f6;flex:0 0 70px;">
                    🍎
                  </div>
                  <?php endif; ?>

                  <div class="product-info">
                    <strong><?= htmlspecialchars($product['name']) ?></strong>
                    <?php if (!empty($product['description'])): ?>
                    <div class="text-muted small"><?= htmlspecialchars(substr($product['description'], 0, 80)) ?>...
                    </div>
                    <?php endif; ?>
                  </div>
                </div>


      </div>
      </td>
      <td><?= htmlspecialchars($product['category_name']) ?></td>
      <td>$<?= number_format($product['price'], 2) ?></td>
      <td>
        <span class="<?= $product['stock'] < 10 ? 'text-danger' : '' ?>">
          <?= $product['stock'] ?>
        </span>
      </td>
      <td>
        <span class="status-badge status-<?= $product['is_active'] ? 'active' : 'inactive' ?>">
          <?= $product['is_active'] ? 'Active' : 'Inactive' ?>
        </span>
      </td>
      <td><?= date('Y-m-d', strtotime($product['created_at'])) ?></td>
      <td>
        <div class="action-buttons">
          <a href="edit_product.php?id=<?= $product['id'] ?>" class="btn btn-small btn-outline">Edit</a>
          <button onclick="toggleProductStatus(<?= $product['id'] ?>, <?= $product['is_active'] ?>)"
            class="btn btn-small">
            <?= $product['is_active'] ? 'Deactivate' : 'Activate' ?>
          </button>
          <button onclick="deleteProduct(<?= $product['id'] ?>)" class="btn btn-small btn-danger">Delete</button>
        </div>
      </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
      <?php if ($page > 1): ?>
      <a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&category_id=<?= $category_id ?>&status=<?= $status ?>"
        class="page-link">Previous</a>
      <?php endif; ?>

      <?php for ($i = 1; $i <= $total_pages; $i++): ?>
      <?php if ($i == 1 || $i == $total_pages || ($i >= $page-2 && $i <= $page+2)): ?>
      <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&category_id=<?= $category_id ?>&status=<?= $status ?>"
        class="page-link <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
      <?php elseif ($i == $page-3 || $i == $page+3): ?>
      <span class="page-dots">...</span>
      <?php endif; ?>
      <?php endfor; ?>

      <?php if ($page < $total_pages): ?>
      <a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&category_id=<?= $category_id ?>&status=<?= $status ?>"
        class="page-link">Next</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
</main>
</div>

<script>
function toggleProductStatus(productId, currentStatus) {
  if (confirm(currentStatus ? 'Deactivate this product?' : 'Activate this product?')) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'toggle_product_status.php';

    const csrfInput = document.createElement('input');
    csrfInput.type = 'hidden';
    csrfInput.name = 'csrf_token';
    csrfInput.value = window.csrfToken;

    const idInput = document.createElement('input');
    idInput.type = 'hidden';
    idInput.name = 'product_id';
    idInput.value = productId;

    form.appendChild(csrfInput);
    form.appendChild(idInput);
    document.body.appendChild(form);
    form.submit();
  }
}

function deleteProduct(productId) {
  if (confirm('Are you sure you want to delete this product? This action cannot be undone.')) {
    window.location.href = 'delete_product.php?id=' + productId + '&csrf_token=' + window.csrfToken;
  }
}
</script>
<?php include '../includes/footer.php'; ?>