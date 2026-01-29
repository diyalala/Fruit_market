<?php
require_once '../includes/init.php';
requireRole('admin');
checkPasswordExpiry();

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';
$category_id = $_GET['category_id'] ?? '';
$status = $_GET['status'] ?? '';

// Build query
$query = "
    SELECT p.*, u.username as seller_name, u.full_name as seller_full_name, c.name as category_name 
    FROM products p 
    JOIN users u ON p.seller_id = u.id 
    JOIN categories c ON p.category_id = c.id 
    WHERE 1=1
";
$count_query = "
    SELECT COUNT(*) as total 
    FROM products p 
    JOIN users u ON p.seller_id = u.id 
    JOIN categories c ON p.category_id = c.id 
    WHERE 1=1
";
$params = [];
$types = '';

if ($search) {
    $query .= " AND (p.name LIKE ? OR p.description LIKE ? OR u.username LIKE ?)";
    $count_query .= " AND (p.name LIKE ? OR p.description LIKE ? OR u.username LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $types .= 'sss';
}

if ($category_id && is_numeric($category_id)) {
    $query .= " AND p.category_id = ?";
    $count_query .= " AND p.category_id = ?";
    $params[] = $category_id;
    $types .= 'i';
}

if ($status !== '') {
    $query .= " AND p.is_active = ?";
    $count_query .= " AND p.is_active = ?";
    $params[] = ($status == 'active' ? 1 : 0);
    $types .= 'i';
}

$query .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$params_count = $params;
$params = array_merge($params, [$limit, $offset]);
$types .= 'ii';

// Get categories for filter
$stmt = db_prepare("SELECT id, name FROM categories ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll();

// Get total count
$stmt = db_prepare($count_query);
if (!empty($params_count)) {
    $stmt->execute($params_count);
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

$page_title = "Manage Products";
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/admin_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>Manage Products</h1>
      <div class="header-actions">
        <a href="add_product.php" class="btn btn-primary">+ Add Product</a>
      </div>
    </header>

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
              <th>Seller</th>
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
                      $rawImg = $product['image_path'] ?? '';

                      if (!empty($rawImg)) {
                        $rawImg = str_replace('\\', '/', $rawImg);

                        if (preg_match('#^https?://#i', $rawImg)) {
                          $imgUrl = $rawImg;
                        } else {
                          $imgUrl = '../' . ltrim($rawImg, '/');
                        }
                      }
                    ?>

                  <?php if (!empty($imgUrl)): ?>
                  <div class="table-thumb">
                    <img src="<?= htmlspecialchars($imgUrl) ?>" class="product-thumbnail"
                      alt="<?= htmlspecialchars($product['name'] ?? 'Product') ?>" loading="lazy">
                  </div>
                  <?php else: ?>
                  <div class="table-thumb placeholder">🍎</div>
                  <?php endif; ?>

                  <div>
                    <strong><?= htmlspecialchars($product['name'] ?? '') ?></strong>
                    <?php if (!empty($product['description'])): ?>
                    <div class="text-muted small">
                      <?= htmlspecialchars(substr($product['description'], 0, 80)) ?>...
                    </div>
                    <?php endif; ?>
                  </div>
                </div>

              </td>
              <td><?= htmlspecialchars($product['category_name']) ?></td>
              <td>
                <div class="seller-cell">
                  <strong><?= htmlspecialchars($product['seller_name']) ?></strong>
                  <?php if ($product['seller_full_name']): ?>
                  <div class="text-muted small"><?= htmlspecialchars($product['seller_full_name']) ?></div>
                  <?php endif; ?>
                </div>
              </td>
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
                  <button onclick="confirmDeleteProduct(<?= $product['id'] ?>)"
                    class="btn btn-small btn-danger">Delete</button>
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

    <div class="stats-summary">
      <div class="stat-item">
        <span class="stat-label">Total Products</span>
        <span class="stat-value"><?= $total_products ?></span>
      </div>
      <div class="stat-item">
        <span class="stat-label">Active Products</span>
        <span class="stat-value">
          <?php 
                    $stmt = db_prepare("SELECT COUNT(*) as count FROM products WHERE is_active = 1");
                    $stmt->execute();
                    echo $stmt->fetch()['count'];
                    ?>
        </span>
      </div>
      <div class="stat-item">
        <div>Low Stock (&lt;10): <?= (int)$lowStockCount ?></div>

        <span class="stat-value">
          <?php 
                    $stmt = db_prepare("SELECT COUNT(*) as count FROM products WHERE stock < 10 AND is_active = 1");
                    $stmt->execute();
                    echo $stmt->fetch()['count'];
                    ?>
        </span>
      </div>
      <div class="stat-item">
        <span class="stat-label">Out of Stock</span>
        <span class="stat-value">
          <?php 
                    $stmt = db_prepare("SELECT COUNT(*) as count FROM products WHERE stock = 0 AND is_active = 1");
                    $stmt->execute();
                    echo $stmt->fetch()['count'];
                    ?>
        </span>
      </div>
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

function confirmDeleteProduct(productId) {
  if (confirm('Are you sure you want to delete this product? This action cannot be undone.')) {
    window.location.href = 'delete_product.php?id=' + productId + '&csrf_token=' + window.csrfToken;
  }
}
</script>
<?php include '../includes/footer.php'; ?>