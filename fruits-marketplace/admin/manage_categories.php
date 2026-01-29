<?php
require_once '../includes/init.php';
requireRole('admin');
checkPasswordExpiry();

$errors = [];
$success = '';

// Handle category actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF();
    
    $action = $_POST['action'] ?? '';
    $category_id = $_POST['category_id'] ?? 0;
    
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $name));
        
        if (empty($name)) {
            $errors[] = 'Category name is required';
        } else {
            // Check if category already exists
            $stmt = db_prepare("SELECT id FROM categories WHERE slug = ?");
            $stmt->execute([$slug]);
            if ($stmt->fetch()) {
                $errors[] = 'Category already exists';
            }
        }
        
        if (empty($errors)) {
            $stmt = db_prepare("INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)");
            $stmt->execute([$name, $slug, $description]);
            
            Auth::logAuditEvent('category_added', [
                'category_name' => $name,
                'category_slug' => $slug
            ]);
            
            $success = 'Category added successfully';
        }
    } elseif ($action === 'edit') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (empty($name)) {
            $errors[] = 'Category name is required';
        }
        
        if (empty($errors)) {
            $stmt = db_prepare("UPDATE categories SET name = ?, description = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$name, $description, $category_id]);
            
            Auth::logAuditEvent('category_updated', [
                'category_id' => $category_id,
                'category_name' => $name
            ]);
            
            $success = 'Category updated successfully';
        }
    } elseif ($action === 'delete') {
        // Check if category has products
        $stmt = db_prepare("SELECT COUNT(*) as count FROM products WHERE category_id = ?");
        $stmt->execute([$category_id]);
        $product_count = $stmt->fetch()['count'];
        
        if ($product_count > 0) {
            $errors[] = 'Cannot delete category with existing products';
        } else {
            $stmt = db_prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$category_id]);
            
            Auth::logAuditEvent('category_deleted', [
                'category_id' => $category_id
            ]);
            
            $success = 'Category deleted successfully';
        }
    }
}

// Get all categories
$stmt = db_prepare("SELECT * FROM categories ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll();

// Get category stats
$stmt = db_prepare("
    SELECT c.id, c.name, COUNT(p.id) as product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    GROUP BY c.id 
    ORDER BY product_count DESC
");
$stmt->execute();
$category_stats = $stmt->fetchAll();

$page_title = "Manage Categories";
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/admin_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>Manage Categories</h1>
      <div class="header-actions">
        <button class="btn btn-primary" onclick="showAddCategoryModal()">+ Add Category</button>
      </div>
    </header>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
      <?php foreach ($errors as $error): ?>
      <p><?= htmlspecialchars($error) ?></p>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <!-- Categories Table -->
    <div class="table-card">
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Category Name</th>
              <th>Slug</th>
              <th>Products</th>
              <th>Description</th>
              <th>Created</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $category): ?>
            <tr>
              <td><?= $category['id'] ?></td>
              <td>
                <strong><?= htmlspecialchars($category['name']) ?></strong>
              </td>
              <td>
                <code><?= htmlspecialchars($category['slug']) ?></code>
              </td>
              <td>
                <?php 
                                $count = 0;
                                foreach ($category_stats as $stat) {
                                    if ($stat['id'] == $category['id']) {
                                        $count = $stat['product_count'];
                                        break;
                                    }
                                }
                                ?>
                <span class="badge"><?= $count ?></span>
              </td>
              <td>
                <?= htmlspecialchars(substr($category['description'] ?? 'No description', 0, 80)) ?>
                <?php if (strlen($category['description'] ?? '') > 80): ?>...<?php endif; ?>
              </td>
              <td><?= date('Y-m-d', strtotime($category['created_at'])) ?></td>
              <td>
                <div class="action-buttons">
                  <button
                    onclick="editCategory(<?= $category['id'] ?>, '<?= htmlspecialchars($category['name']) ?>', '<?= htmlspecialchars($category['description'] ?? '') ?>')"
                    class="btn btn-small btn-outline">Edit</button>
                  <?php if ($count == 0): ?>
                  <button onclick="deleteCategory(<?= $category['id'] ?>, '<?= htmlspecialchars($category['name']) ?>')"
                    class="btn btn-small btn-danger">Delete</button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Category Statistics -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon">📁</div>
        <div class="stat-info">
          <h3>Total Categories</h3>
          <p class="stat-number"><?= count($categories) ?></p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">🍎</div>
        <div class="stat-info">
          <h3>Total Products</h3>
          <?php
                    $stmt = db_prepare("SELECT COUNT(*) as count FROM products");
                    $stmt->execute();
                    $product_count = $stmt->fetch()['count'];
                    ?>
          <p class="stat-number"><?= $product_count ?></p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">📊</div>
        <div class="stat-info">
          <h3>Avg Products/Category</h3>
          <p class="stat-number"><?= count($categories) > 0 ? round($product_count / count($categories), 1) : 0 ?></p>
        </div>
      </div>
    </div>
  </main>
</div>

<!-- Add/Edit Category Modal -->
<div id="categoryModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3 id="modalTitle">Add New Category</h3>
      <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>
    <div class="modal-body">
      <form id="categoryForm" method="POST" action="">
        <?= csrfField() ?>
        <input type="hidden" name="action" id="formAction" value="add">
        <input type="hidden" name="category_id" id="categoryId" value="">

        <div class="form-group">
          <label for="categoryName">Category Name *</label>
          <input type="text" id="categoryName" name="name" required>
        </div>

        <div class="form-group">
          <label for="categoryDescription">Description</label>
          <textarea id="categoryDescription" name="description" rows="4"></textarea>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Save Category</button>
          <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Delete Category</h3>
      <button class="modal-close" onclick="closeDeleteModal()">&times;</button>
    </div>
    <div class="modal-body">
      <p>Are you sure you want to delete category "<span id="deleteCategoryName"></span>"?</p>
      <p class="text-danger">This action cannot be undone.</p>

      <form id="deleteForm" method="POST" action="">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="category_id" id="deleteCategoryId" value="">

        <div class="form-actions">
          <button type="submit" class="btn btn-danger">Delete</button>
          <button type="button" class="btn btn-outline" onclick="closeDeleteModal()">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function showAddCategoryModal() {
  document.getElementById('modalTitle').textContent = 'Add New Category';
  document.getElementById('formAction').value = 'add';
  document.getElementById('categoryId').value = '';
  document.getElementById('categoryName').value = '';
  document.getElementById('categoryDescription').value = '';
  document.getElementById('categoryModal').style.display = 'block';
}

function editCategory(id, name, description) {
  document.getElementById('modalTitle').textContent = 'Edit Category';
  document.getElementById('formAction').value = 'edit';
  document.getElementById('categoryId').value = id;
  document.getElementById('categoryName').value = name;
  document.getElementById('categoryDescription').value = description;
  document.getElementById('categoryModal').style.display = 'block';
}

function deleteCategory(id, name) {
  document.getElementById('deleteCategoryId').value = id;
  document.getElementById('deleteCategoryName').textContent = name;
  document.getElementById('deleteModal').style.display = 'block';
}

function closeModal() {
  document.getElementById('categoryModal').style.display = 'none';
}

function closeDeleteModal() {
  document.getElementById('deleteModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
  const modal = document.getElementById('categoryModal');
  const deleteModal = document.getElementById('deleteModal');

  if (event.target == modal) {
    closeModal();
  }
  if (event.target == deleteModal) {
    closeDeleteModal();
  }
}
</script>
<?php include '../includes/footer.php'; ?>