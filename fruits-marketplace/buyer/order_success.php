<?php
require_once '../includes/init.php';
requireRole('buyer');
checkPasswordExpiry();

if (!isset($_SESSION['order_confirmation'])) {
    header('Location: home.php');
    exit;
}

$confirmation = $_SESSION['order_confirmation'];
unset($_SESSION['order_confirmation']);

$page_title = "Order Confirmation";
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/buyer_sidebar.php'; ?>

  <main class="main-content">
    <div class="success-container">
      <div class="success-icon">🎉</div>
      <h1>Order Placed Successfully!</h1>
      <p class="success-message">Thank you for your order. We've sent a confirmation to your email.</p>

      <div class="order-confirmation">
        <div class="confirmation-card">
          <div class="confirmation-header">
            <h3>Order Confirmation</h3>
            <span class="order-status status-pending">Pending</span>
          </div>

          <div class="confirmation-details">
            <div class="detail-row">
              <span class="detail-label">Order Number:</span>
              <span class="detail-value"><?= htmlspecialchars($confirmation['order_number']) ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Order Date:</span>
              <span class="detail-value"><?= date('F j, Y') ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Total Amount:</span>
              <span class="detail-value">$<?= number_format($confirmation['total'], 2) ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Estimated Delivery:</span>
              <span class="detail-value"><?= date('F j, Y', strtotime('+5 days')) ?></span>
            </div>
          </div>

          <div class="confirmation-actions">
            <a href="order_details.php?id=<?= $confirmation['order_id'] ?>" class="btn btn-primary">View Order
              Details</a>
            <a href="order_history.php" class="btn btn-outline">View All Orders</a>
            <a href="home.php" class="btn btn-outline">Continue Shopping</a>
          </div>
        </div>

        <div class="next-steps">
          <h3>What's Next?</h3>
          <ul class="steps-list">
            <li>
              <span class="step-icon">📧</span>
              <div>
                <strong>Order Confirmation</strong>
                <p>Check your email for order details and tracking information</p>
              </div>
            </li>
            <li>
              <span class="step-icon">🚚</span>
              <div>
                <strong>Order Processing</strong>
                <p>Seller will prepare your items for shipping (1-2 business days)</p>
              </div>
            </li>
            <li>
              <span class="step-icon">📦</span>
              <div>
                <strong>Shipment</strong>
                <p>Your order will be shipped with tracking information provided</p>
              </div>
            </li>
            <li>
              <span class="step-icon">🏠</span>
              <div>
                <strong>Delivery</strong>
                <p>Your order will be delivered to your shipping address</p>
              </div>
            </li>
          </ul>
        </div>
      </div>

      <div class="support-info">
        <h3>Need Help?</h3>
        <div class="support-options">
          <a href="contact.php" class="support-option">
            <span class="option-icon">📞</span>
            <span>Contact Support</span>
          </a>
          <a href="faq.php" class="support-option">
            <span class="option-icon">❓</span>
            <span>View FAQ</span>
          </a>
          <a href="order_history.php" class="support-option">
            <span class="option-icon">📋</span>
            <span>Track Order</span>
          </a>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
// Print order confirmation
function printConfirmation() {
  window.print();
}

// Save as PDF (in real app, this would generate a PDF)
function saveAsPDF() {
  alert('PDF generation would be implemented here in a production environment');
}
</script>
<?php include '../includes/footer.php'; ?>