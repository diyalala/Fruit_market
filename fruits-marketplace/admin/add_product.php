<?php
require_once '../includes/init.php';

requireRole('admin');
checkPasswordExpiry();

$errors = [];

// Get categories for dropdown
$stmt = db_prepare("SELECT id, name FROM categories ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll();

// Get sellers for dropdown (Admin can add product on behalf of seller)
$stmt = db_prepare("
    SELECT id, username, full_name 
    FROM users 
    WHERE role = 'seller' 
    ORDER BY COALESCE(full_name, username)
");
$stmt->execute();
$sellers = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF();

    // Inputs
    $seller_id   = (int)($_POST['seller_id'] ?? 0);
    $name        = trim($_POST['name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $price       = floatval($_POST['price'] ?? 0);
    $stock       = intval($_POST['stock'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $is_active   = isset($_POST['is_active']) ? 1 : 0;

    // Validation
    if ($seller_id <= 0) {
        $errors[] = 'Please select a seller';
    }

    if (empty($name)) {
        $errors[] = 'Product name is required';
    } elseif (strlen($name) > 200) {
        $errors[] = 'Product name must be less than 200 characters';
    }

    if ($category_id <= 0) {
        $errors[] = 'Please select a category';
    }

    if ($price <= 0) {
        $errors[] = 'Price must be greater than 0';
    }

    if ($stock < 0) {
        $errors[] = 'Stock quantity cannot be negative';
    }

    // Insert
    if (empty($errors)) {
        try {
            $pdo = Database::getConnection();
            $pdo->beginTransaction();

            // Insert product
            $stmt = db_prepare("
                INSERT INTO products (seller_id, category_id, name, description, price, stock, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $seller_id,
                $category_id,
                $name,
                $description,
                $price,
                $stock,
                $is_active
            ]);

            $product_id = Database::lastInsertId();

            // Handle image upload (optional)
            if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
                $upload_errors = FileUpload::validateFile($_FILES['image']);

                if (empty($upload_errors)) {
                    $image_path = FileUpload::uploadProductImage($_FILES['image'], $product_id);

                    // Update product with image path
                    $stmt = db_prepare("UPDATE products SET image_path = ? WHERE id = ?");
                    $stmt->execute([$image_path, $product_id]);
                } else {
                    $errors = array_merge($errors, $upload_errors);
                }
            }

            if (empty($errors)) {
                $pdo->commit();

                Auth::logAuditEvent('admin_product_added', [
                    'product_id' => $product_id,
                    'product_name' => $name,
                    'seller_id' => $seller_id
                ]);

                $_SESSION['flash_message'] = 'Product added successfully!';
                $_SESSION['flash_type'] = 'success';
                header('Location: manage_products.php');
                exit;
            } else {
                $pdo->rollBack();
            }

        } catch (Exception $e) {
            if (isset($pdo)) $pdo->rollBack();
            error_log("Admin product addition failed: " . $e->getMessage());
            $errors[] = 'Failed to add product. Please try again.';
        }
    }
}

$page_title = "Add Product (Admin)";
$page_scripts = ['validation.js'];
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/admin_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>Add Product</h1>
      <div class="header-actions">
        <a href="manage_products.php" class="btn btn-outline">← Back to Products</a>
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

    <div class="form-card">
      <form method="POST" action="" enctype="multipart/form-data" id="addProductForm">
        <?= csrfField() ?>

        <div class="form-section">
          <h3>Seller</h3>

          <div class="form-group">
            <label for="seller_id">Select Seller *</label>
            <select id="seller_id" name="seller_id" required>
              <option value="">Select Seller</option>
              <?php foreach ($sellers as $seller): ?>
              <?php
                  $label = $seller['full_name']
                    ? $seller['full_name'] . " (" . $seller['username'] . ")"
                    : $seller['username'];
                ?>
              <option value="<?= (int)$seller['id'] ?>"
                <?= ($_POST['seller_id'] ?? '') == $seller['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($label) ?>
              </option>
              <?php endforeach; ?>
            </select>
            <small class="form-text">Admin can add a product under a specific seller account</small>
          </div>
        </div>

        <div class="form-section">
          <h3>Basic Information</h3>

          <div class="form-group">
            <label for="name">Product Name *</label>
            <input type="text" id="name" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
              maxlength="200">
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="category_id">Category *</label>
              <select id="category_id" name="category_id" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $category): ?>
                <option value="<?= $category['id'] ?>"
                  <?= ($_POST['category_id'] ?? '') == $category['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($category['name']) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="stock">Stock Quantity *</label>
              <input type="number" id="stock" name="stock" required
                value="<?= htmlspecialchars($_POST['stock'] ?? 0) ?>" min="0" step="1">
            </div>
          </div>
        </div>

        <div class="form-section">
          <h3>Pricing</h3>

          <div class="form-group">
            <label for="price">Price ($) *</label>
            <input type="number" id="price" name="price" required value="<?= htmlspecialchars($_POST['price'] ?? '') ?>"
              min="0.01" step="0.01">
          </div>
        </div>

        <div class="form-section">
          <h3>Description</h3>

          <div class="form-group">
            <label for="description">Product Description</label>
            <textarea id="description" name="description" rows="6"
              maxlength="2000"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
          </div>
        </div>

        <div class="form-section">
          <h3>Product Image</h3>

          <div class="form-group">
            <label for="image">Upload Image</label>
            <input type="file" id="image" name="image" accept="image/*">
            <small class="form-text">
              Recommended: JPG, PNG, or WEBP, max 5MB. Image will be resized to 1200x1200px.
            </small>
          </div>
        </div>

        <div class="form-section">
          <h3>Settings</h3>

          <div class="form-group">
            <label class="checkbox">
              <input type="checkbox" name="is_active" value="1" checked>
              <span>Make this product visible to buyers</span>
            </label>
          </div>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary btn-large">Add Product</button>
          <a href="manage_products.php" class="btn btn-outline">Cancel</a>
        </div>
      </form>
    </div>
  </main>
</div>

<?php include '../includes/footer.php'; ?>