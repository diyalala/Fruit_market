<?php
require_once '../includes/init.php';
requireRole('buyer');
checkPasswordExpiry();

$product_id = $_GET['id'] ?? 0;

// Get product details
$stmt = db_prepare("
    SELECT p.*, u.username as seller_name, u.full_name as seller_full_name, 
           c.name as category_name, c.description as category_description,
           (SELECT COUNT(*) FROM cart_items ci 
            JOIN cart ca ON ci.cart_id = ca.id 
            WHERE ci.product_id = p.id AND ca.buyer_id = ?) as in_cart
    FROM products p 
    JOIN users u ON p.seller_id = u.id 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.id = ? AND p.is_active = TRUE
");
$stmt->execute([$_SESSION['user_id'], $product_id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    include '../404.php';
    exit;
}

// Get similar products
$stmt = db_prepare("
    SELECT p.*, u.username as seller_name 
    FROM products p 
    JOIN users u ON p.seller_id = u.id 
    WHERE p.category_id = ? AND p.id != ? AND p.is_active = TRUE AND p.stock > 0 
    ORDER BY RAND() 
    LIMIT 4
");
$stmt->execute([$product['category_id'], $product_id]);
$similar_products = $stmt->fetchAll();

// Get seller stats
$stmt = db_prepare("
    SELECT 
        COUNT(DISTINCT p.id) as total_products,
        COUNT(DISTINCT oi.order_id) as total_orders,
        AVG(r.rating) as avg_rating
    FROM products p 
    LEFT JOIN order_items oi ON p.id = oi.product_id 
    LEFT JOIN reviews r ON p.id = r.product_id 
    WHERE p.seller_id = ?
");
$stmt->execute([$product['seller_id']]);
$seller_stats = $stmt->fetch();

// Add to recently viewed
if (!isset($_SESSION['recently_viewed'])) {
    $_SESSION['recently_viewed'] = [];
}

// Remove if already exists
$_SESSION['recently_viewed'] = array_filter($_SESSION['recently_viewed'], function($id) use ($product_id) {
    return $id != $product_id;
});

// Add to beginning
array_unshift($_SESSION['recently_viewed'], $product_id);

// Keep only last 10
$_SESSION['recently_viewed'] = array_slice($_SESSION['recently_viewed'], 0, 10);

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF();
    
    $action = $_POST['action'] ?? '';
    $quantity = (int)($_POST['quantity'] ?? 1);
    
    if ($action === 'add_to_cart' && $quantity > 0 && $quantity <= $product['stock']) {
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
        
        // Add or update cart item
        $stmt = db_prepare("
            INSERT INTO cart_items (cart_id, product_id, quantity) 
            VALUES (?, ?, ?) 
            ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)
        ");
        $stmt->execute([$cart_id, $product_id, $quantity]);
        
        Auth::logAuditEvent('product_added_to_cart', [
            'product_id' => $product_id,
            'quantity' => $quantity,
            'cart_id' => $cart_id
        ], $_SESSION['user_id']);
        
        $_SESSION['flash_message'] = 'Product added to cart successfully!';
        $_SESSION['flash_type'] = 'success';
        header('Location: cart.php');
        exit;
    }
}

$page_title = $product['name'] . " - FreshFruits Market";
$page_scripts = ['validation.js'];
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/buyer_sidebar.php'; ?>

  <main class="main-content">
    <div class="product-container">
      <!-- Breadcrumb -->
      <nav class="breadcrumb">
        <a href="home.php">Home</a>
        <span>›</span>
        <a href="browse.php">Browse</a>
        <span>›</span>
        <a
          href="browse.php?category_id=<?= $product['category_id'] ?>"><?= htmlspecialchars($product['category_name']) ?></a>
        <span>›</span>
        <span><?= htmlspecialchars($product['name']) ?></span>
      </nav>

      <!-- Product Details -->
      <div class="product-details">
        <div class="product-gallery">
          <?php if ($product['image_path']): ?>
          <div class="main-image">
            <img src="<?= htmlspecialchars($product['image_path']) ?>" alt="<?= htmlspecialchars($product['name']) ?>"
              id="mainImage">
          </div>
          <?php else: ?>
          <div class="main-image placeholder">
            <span>🍎</span>
            <p>No image available</p>
          </div>
          <?php endif; ?>
        </div>

        <div class="product-info">
          <div class="product-header">
            <h1><?= htmlspecialchars($product['name']) ?></h1>
            <div class="product-meta">
              <span class="category"><?= htmlspecialchars($product['category_name']) ?></span>
              <span class="product-id">ID: <?= $product['id'] ?></span>
            </div>

            <div class="price-section">
              <div class="current-price">$<?= number_format($product['price'], 2) ?></div>
              <?php if ($product['stock'] > 0): ?>
              <div class="availability in-stock">In Stock (<?= $product['stock'] ?> available)</div>
              <?php else: ?>
              <div class="availability out-of-stock">Out of Stock</div>
              <?php endif; ?>
            </div>

            <div class="seller-info">
              <h3>Sold by</h3>
              <div class="seller-details">
                <div class="seller-name"><?= htmlspecialchars($product['seller_name']) ?></div>
                <?php if ($product['seller_full_name']): ?>
                <div class="seller-full-name"><?= htmlspecialchars($product['seller_full_name']) ?></div>
                <?php endif; ?>

                <div class="seller-stats">
                  <div class="stat">
                    <span class="label">Products:</span>
                    <span class="value"><?= $seller_stats['total_products'] ?? 0 ?></span>
                  </div>
                  <div class="stat">
                    <span class="label">Orders:</span>
                    <span class="value"><?= $seller_stats['total_orders'] ?? 0 ?></span>
                  </div>
                  <div class="stat">
                    <span class="label">Rating:</span>
                    <span class="value"><?= number_format($seller_stats['avg_rating'] ?? 0, 1) ?> ⭐</span>
                  </div>
                </div>

                <a href="seller_profile.php?id=<?= $product['seller_id'] ?>" class="btn btn-outline btn-small">
                  View Seller Profile
                </a>
              </div>
            </div>
          </div>

          <!-- Add to Cart Form -->
          <div class="add-to-cart-section">
            <form method="POST" action="" id="addToCartForm">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="add_to_cart">

              <div class="quantity-selector">
                <label for="quantity">Quantity:</label>
                <div class="quantity-controls">
                  <button type="button" class="quantity-btn minus" onclick="adjustQuantity(-1)">-</button>
                  <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>"
                    class="quantity-input">
                  <button type="button" class="quantity-btn plus" onclick="adjustQuantity(1)">+</button>
                </div>
                <span class="max-quantity">Max: <?= $product['stock'] ?></span>
              </div>

              <div class="cart-actions">
                <button type="submit" class="btn btn-primary btn-large"
                  <?= $product['stock'] == 0 || $product['in_cart'] > 0 ? 'disabled' : '' ?>>
                  <?php if ($product['in_cart'] > 0): ?>
                  ✔ Already in Cart
                  <?php elseif ($product['stock'] == 0): ?>
                  Out of Stock
                  <?php else: ?>
                  🛍️ Add to Cart
                  <?php endif; ?>
                </button>

                <?php if ($product['in_cart'] > 0): ?>
                <a href="cart.php" class="btn btn-outline btn-large">View Cart</a>
                <?php endif; ?>

                <button type="button" class="btn btn-outline btn-large" onclick="addToWishlist(<?= $product['id'] ?>)">
                  ♡ Add to Wishlist
                </button>
              </div>
            </form>

            <div class="product-features">
              <div class="feature">
                <span class="icon">🚚</span>
                <span>Free shipping on orders over $50</span>
              </div>
              <div class="feature">
                <span class="icon">↩️</span>
                <span>30-day return policy</span>
              </div>
              <div class="feature">
                <span class="icon">🔒</span>
                <span>Secure payment</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Product Description -->
      <div class="product-tabs">
        <div class="tab-headers">
          <button class="tab-header active" onclick="switchTab('description')">Description</button>
          <button class="tab-header" onclick="switchTab('specifications')">Specifications</button>
          <button class="tab-header" onclick="switchTab('reviews')">Reviews</button>
          <button class="tab-header" onclick="switchTab('shipping')">Shipping & Returns</button>
        </div>

        <div class="tab-contents">
          <div id="description" class="tab-content active">
            <h3>Product Description</h3>
            <?php if ($product['description']): ?>
            <p><?= nl2br(htmlspecialchars($product['description'])) ?></p>
            <?php else: ?>
            <p>No description available for this product.</p>
            <?php endif; ?>

            <?php if ($product['category_description']): ?>
            <div class="category-info">
              <h4>About <?= htmlspecialchars($product['category_name']) ?></h4>
              <p><?= htmlspecialchars($product['category_description']) ?></p>
            </div>
            <?php endif; ?>
          </div>

          <div id="specifications" class="tab-content">
            <h3>Product Specifications</h3>
            <table class="specs-table">
              <tr>
                <th>Product ID</th>
                <td><?= $product['id'] ?></td>
              </tr>
              <tr>
                <th>Category</th>
                <td><?= htmlspecialchars($product['category_name']) ?></td>
              </tr>
              <tr>
                <th>Seller</th>
                <td><?= htmlspecialchars($product['seller_name']) ?></td>
              </tr>
              <tr>
                <th>Stock Available</th>
                <td><?= $product['stock'] ?> units</td>
              </tr>
              <tr>
                <th>Added Date</th>
                <td><?= date('F j, Y', strtotime($product['created_at'])) ?></td>
              </tr>
              <tr>
                <th>Last Updated</th>
                <td><?= date('F j, Y', strtotime($product['updated_at'])) ?></td>
              </tr>
            </table>
          </div>

          <div id="reviews" class="tab-content">
            <h3>Customer Reviews</h3>
            <div class="reviews-section">
              <!-- Reviews would be loaded here via AJAX in a real app -->
              <div class="no-reviews">
                <p>No reviews yet. Be the first to review this product!</p>
                <button class="btn btn-outline" onclick="writeReview()">Write a Review</button>
              </div>
            </div>
          </div>

          <div id="shipping" class="tab-content">
            <h3>Shipping & Returns</h3>
            <div class="shipping-info">
              <h4>Shipping Information</h4>
              <ul>
                <li>Standard shipping: 3-5 business days</li>
                <li>Express shipping: 1-2 business days</li>
                <li>Free shipping on orders over $50</li>
                <li>International shipping available</li>
              </ul>

              <h4>Return Policy</h4>
              <ul>
                <li>30-day return period</li>
                <li>Products must be in original condition</li>
                <li>Free returns for defective items</li>
                <li>Refund processed within 5-10 business days</li>
              </ul>
            </div>
          </div>
        </div>
      </div>

      <!-- Similar Products -->
      <?php if (!empty($similar_products)): ?>
      <div class="similar-products">
        <h2>You May Also Like</h2>
        <div class="products-grid compact">
          <?php foreach ($similar_products as $similar): ?>
          <div class="product-card compact">
            <div class="product-image">
              <?php if ($similar['image_path']): ?>
              <img src="<?= htmlspecialchars($similar['image_path']) ?>" alt="<?= htmlspecialchars($similar['name']) ?>"
                onclick="viewProduct(<?= $similar['id'] ?>)">
              <?php else: ?>
              <div class="image-placeholder" onclick="viewProduct(<?= $similar['id'] ?>)">
                <span>🍎</span>
              </div>
              <?php endif; ?>
            </div>
            <div class="product-info">
              <h4 onclick="viewProduct(<?= $similar['id'] ?>)"><?= htmlspecialchars($similar['name']) ?></h4>
              <p class="price">$<?= number_format($similar['price'], 2) ?></p>
              <a href="product.php?id=<?= $similar['id'] ?>" class="btn btn-outline btn-small">View Details</a>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </main>
</div>

<script>
function adjustQuantity(change) {
  const input = document.getElementById('quantity');
  let newValue = parseInt(input.value) + change;
  const max = parseInt(input.max);
  const min = parseInt(input.min);

  if (newValue > max) newValue = max;
  if (newValue < min) newValue = min;

  input.value = newValue;
}

function switchTab(tabName) {
  // Hide all tab contents
  document.querySelectorAll('.tab-content').forEach(tab => {
    tab.classList.remove('active');
  });

  // Remove active class from all tab headers
  document.querySelectorAll('.tab-header').forEach(header => {
    header.classList.remove('active');
  });

  // Show selected tab content
  document.getElementById(tabName).classList.add('active');

  // Activate selected tab header
  event.target.classList.add('active');
}

function addToWishlist(productId) {
  fetch('ajax/add_to_wishlist.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
      },
      body: `product_id=${productId}&csrf_token=${window.csrfToken}`
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        alert('Added to wishlist!');
      } else {
        alert(data.message || 'Failed to add to wishlist');
      }
    });
}

function writeReview() {
  const modal = document.createElement('div');
  modal.className = 'modal';
  modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3>Write a Review</h3>
                <button class="modal-close" onclick="this.parentElement.parentElement.remove()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="reviewForm">
                    <div class="form-group">
                        <label>Rating</label>
                        <div class="rating-stars">
                            ${[1,2,3,4,5].map(i => `<span onclick="setRating(${i})">☆</span>`).join('')}
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Review Title</label>
                        <input type="text" id="reviewTitle" required>
                    </div>
                    <div class="form-group">
                        <label>Review Content</label>
                        <textarea id="reviewContent" rows="4" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Submit Review</button>
                </form>
            </div>
        </div>
    `;
  document.body.appendChild(modal);

  document.getElementById('reviewForm').addEventListener('submit', function(e) {
    e.preventDefault();
    alert('Review submitted! (In a real app, this would save to database)');
    modal.remove();
  });
}

function setRating(rating) {
  const stars = document.querySelectorAll('.rating-stars span');
  stars.forEach((star, index) => {
    star.textContent = index < rating ? '★' : '☆';
  });
}
</script>
<?php include '../includes/footer.php'; ?>