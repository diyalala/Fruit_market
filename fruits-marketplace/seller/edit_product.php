<?php
require_once '../includes/init.php';
requireRole('seller');
checkPasswordExpiry();

$product_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Get product details (only if owned by seller)
$stmt = db_prepare("
    SELECT p.*, c.name as category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.id = ? AND p.seller_id = ?
");
$stmt->execute([$product_id, $user_id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    include '../404.php';
    exit;
}

// Get categories for dropdown
$stmt = db_prepare("SELECT id, name FROM categories ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll();

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF();
    
    // Validate and sanitize inputs
    $name = trim($_POST['name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $price = floatval($_POST['price'] ?? 0);
    $stock = intval($_POST['stock'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Validation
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
    
    if (empty($errors)) {
        try {
            $pdo = Database::getConnection();
            $pdo->beginTransaction();
            
            // Update product
            $stmt = db_prepare("
                UPDATE products 
                SET category_id = ?, name = ?, description = ?, price = ?, stock = ?, is_active = ?, updated_at = NOW() 
                WHERE id = ? AND seller_id = ?
            ");
            $stmt->execute([
                $category_id,
                $name,
                $description,
                $price,
                $stock,
                $is_active,
                $product_id,
                $user_id
            ]);
            
            // Handle image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
                $upload_errors = FileUpload::validateFile($_FILES['image']);
                
                if (empty($upload_errors)) {
                    // Delete old image if exists
                    if ($product['image_path']) {
                        FileUpload::deleteFile($product['image_path']);
                    }
                    
                    $image_path = FileUpload::uploadProductImage($_FILES['image'], $product_id);
                    
                    // Update product with new image path
                    $stmt = db_prepare("UPDATE products SET image_path = ? WHERE id = ?");
                    $stmt->execute([$image_path, $product_id]);
                } else {
                    $errors = array_merge($errors, $upload_errors);
                }
            }
            
            // Handle image removal
            if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1' && $product['image_path']) {
                FileUpload::deleteFile($product['image_path']);
                $stmt = db_prepare("UPDATE products SET image_path = NULL WHERE id = ?");
                $stmt->execute([$product_id]);
            }
            
            if (empty($errors)) {
                $pdo->commit();
                
                Auth::logAuditEvent('product_updated', [
                    'product_id' => $product_id,
                    'product_name' => $name,
                    'seller_id' => $user_id
                ]);
                
                $success = 'Product updated successfully!';
                
                // Refresh product data
                $stmt = db_prepare("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
                $stmt->execute([$product_id]);
                $product = $stmt->fetch();
                
            } else {
                $pdo->rollBack();
            }
            
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Product update failed: " . $e->getMessage());
            $errors[] = 'Failed to update product. Please try again.';
        }
    }
}

$page_title = "Edit Product";
$page_scripts = ['validation.js'];
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/seller_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>Edit Product</h1>
      <div class="header-actions">
        <a href="manage_products.php" class="btn btn-outline">← Back to Products</a>
      </div>
    </header>

    <?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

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
      <form method="POST" action="" enctype="multipart/form-data" id="editProductForm">
        <?= csrfField() ?>

        <div class="form-section">
          <h3>Basic Information</h3>

          <div class="form-group">
            <label for="name">Product Name *</label>
            <input type="text" id="name" name="name" required value="<?= htmlspecialchars($product['name']) ?>"
              maxlength="200">
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="category_id">Category *</label>
              <select id="category_id" name="category_id" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $category): ?>
                <option value="<?= $category['id'] ?>"
                  <?= $product['category_id'] == $category['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($category['name']) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="stock">Stock Quantity *</label>
              <input type="number" id="stock" name="stock" required value="<?= $product['stock'] ?>" min="0" step="1">
            </div>
          </div>
        </div>

        <div class="form-section">
          <h3>Pricing</h3>

          <div class="form-group">
            <label for="price">Price ($) *</label>
            <input type="number" id="price" name="price" required value="<?= $product['price'] ?>" min="0.01"
              step="0.01">
          </div>
        </div>

        <div class="form-section">
          <h3>Description</h3>

          <div class="form-group">
            <label for="description">Product Description</label>
            <textarea id="description" name="description" rows="6"
              maxlength="2000"><?= htmlspecialchars($product['description']) ?></textarea>
            <div class="char-counter">
              <span id="charCount"><?= strlen($product['description'] ?? '') ?></span> / 2000 characters
            </div>
          </div>
        </div>

        <div class="form-section">
          <h3>Product Image</h3>

          <?php if ($product['image_path']): ?>
          <div class="current-image">
            <p>Current Image:</p>
            <img src="<?= htmlspecialchars($product['image_path']) ?>" class="product-image-preview">
            <div class="image-actions">
              <label class="checkbox">
                <input type="checkbox" name="remove_image" value="1">
                <span>Remove current image</span>
              </label>
            </div>
          </div>
          <?php endif; ?>

          <div class="form-group">
            <label for="image">Upload New Image</label>
            <input type="file" id="image" name="image" accept="image/*">
            <small class="form-text">
              Recommended: JPG, PNG, or WEBP, max 5MB. Image will be resized to 1200x1200px.
            </small>
          </div>

          <div class="image-preview" id="imagePreview">
            <p>No new image selected</p>
          </div>
        </div>

        <div class="form-section">
          <h3>Settings</h3>

          <div class="form-group">
            <label class="checkbox">
              <input type="checkbox" name="is_active" value="1" <?= $product['is_active'] ? 'checked' : '' ?>>
              <span>Make this product visible to buyers</span>
            </label>
          </div>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary btn-large">Update Product</button>
          <a href="manage_products.php" class="btn btn-outline">Cancel</a>
        </div>
      </form>
    </div>
  </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  // Character counter for description
  const description = document.getElementById('description');
  const charCount = document.getElementById('charCount');

  if (description && charCount) {
    description.addEventListener('input', function() {
      charCount.textContent = this.value.length;
    });
  }

  // Image preview
  const imageInput = document.getElementById('image');
  const imagePreview = document.getElementById('imagePreview');

  if (imageInput && imagePreview) {
    imageInput.addEventListener('change', function() {
      const file = this.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
          imagePreview.innerHTML = `
                        <img src="${e.target.result}" alt="Preview">
                        <p>${file.name} (${(file.size / 1024).toFixed(2)} KB)</p>
                    `;
        };
        reader.readAsDataURL(file);
      } else {
        imagePreview.innerHTML = '<p>No new image selected</p>';
      }
    });
  }

  // Form validation
  const form = document.getElementById('editProductForm');
  if (form) {
    form.addEventListener('submit', function(e) {
      const price = parseFloat(document.getElementById('price').value);
      const stock = parseInt(document.getElementById('stock').value);

      if (price <= 0) {
        e.preventDefault();
        alert('Price must be greater than 0');
        return false;
      }

      if (stock < 0) {
        e.preventDefault();
        alert('Stock quantity cannot be negative');
        return false;
      }

      return true;
    });
  }
});
</script>
<?php include '../includes/footer.php'; ?>