<?php
require_once 'includes/init.php';
if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin') {
  header('Location: ' . BASE_URL . '/admin/dashboard.php');
  exit;
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF();
    
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $user_id = Auth::isLoggedIn() ? $_SESSION['user_id'] : null;
    
    // Validation
    if (empty($name)) {
        $errors[] = 'Name is required';
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required';
    }
    
    if (empty($subject)) {
        $errors[] = 'Subject is required';
    }
    
    if (empty($message) || strlen($message) < 10) {
        $errors[] = 'Message must be at least 10 characters';
    }
    
    if (empty($errors)) {
        // In a real application, you would send an email here
        // For now, we'll just log it and show success
        
        Auth::logAuditEvent('contact_form_submitted', [
            'name' => $name,
            'email' => $email,
            'subject' => $subject,
            'user_id' => $user_id
        ], $user_id);
        
        $success = true;
        $_POST = []; // Clear form
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Contact Us - FreshFruits Market</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
  <div class="public-container">
    <?php include 'includes/public_header.php'; ?>

    <main class="public-main">
      <div class="container">
        <div class="page-header">
          <h1>Contact Us</h1>
          <p class="subtitle">We're here to help with any questions or concerns</p>
        </div>

        <div class="contact-container">
          <?php if ($success): ?>
          <div class="alert alert-success">
            <h3>Thank You!</h3>
            <p>Your message has been sent successfully. We'll get back to you within 24 hours.</p>
            <a href="index.php" class="btn btn-primary">Return to Home</a>
          </div>
          <?php else: ?>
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

          <div class="contact-grid">
            <div class="contact-info">
              <h2>Get in Touch</h2>
              <div class="contact-details">
                <div class="contact-item">
                  <div class="contact-icon">📍</div>
                  <div>
                    <h3>Address</h3>
                    <p>123 Farm Fresh Street<br>Green Valley, CA 90210</p>
                  </div>
                </div>
                <div class="contact-item">
                  <div class="contact-icon">📧</div>
                  <div>
                    <h3>Email</h3>
                    <p>support@freshfruitsmarket.com<br>sales@freshfruitsmarket.com</p>
                  </div>
                </div>
                <div class="contact-item">
                  <div class="contact-icon">📞</div>
                  <div>
                    <h3>Phone</h3>
                    <p>(555) 123-4567<br>Mon-Fri 9AM-6PM PST</p>
                  </div>
                </div>
                <div class="contact-item">
                  <div class="contact-icon">💬</div>
                  <div>
                    <h3>Live Chat</h3>
                    <p>Available 24/7 for urgent inquiries</p>
                  </div>
                </div>
              </div>
            </div>

            <div class="contact-form">
              <h2>Send us a Message</h2>
              <form method="POST" action="">
                <?= csrfField() ?>

                <div class="form-group">
                  <label for="name">Full Name *</label>
                  <input type="text" id="name" name="name" required
                    value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                </div>

                <div class="form-group">
                  <label for="email">Email Address *</label>
                  <input type="email" id="email" name="email" required
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                  <label for="subject">Subject *</label>
                  <select id="subject" name="subject" required>
                    <option value="">Select a subject</option>
                    <option value="general" <?= ($_POST['subject'] ?? '') == 'general' ? 'selected' : '' ?>>General
                      Inquiry</option>
                    <option value="order" <?= ($_POST['subject'] ?? '') == 'order' ? 'selected' : '' ?>>Order Support
                    </option>
                    <option value="seller" <?= ($_POST['subject'] ?? '') == 'seller' ? 'selected' : '' ?>>Seller Account
                    </option>
                    <option value="technical" <?= ($_POST['subject'] ?? '') == 'technical' ? 'selected' : '' ?>>
                      Technical Support</option>
                    <option value="feedback" <?= ($_POST['subject'] ?? '') == 'feedback' ? 'selected' : '' ?>>Feedback &
                      Suggestions</option>
                    <option value="other" <?= ($_POST['subject'] ?? '') == 'other' ? 'selected' : '' ?>>Other</option>
                  </select>
                </div>

                <div class="form-group">
                  <label for="message">Message *</label>
                  <textarea id="message" name="message" rows="6"
                    required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                  <small class="form-text">Please include any relevant order numbers or account details</small>
                </div>

                <div class="form-group">
                  <button type="submit" class="btn btn-primary btn-block">Send Message</button>
                </div>
              </form>
            </div>
          </div>

          <div class="faq-section">
            <h2>Frequently Asked Questions</h2>
            <div class="faq-grid">
              <div class="faq-item">
                <h3>How do I track my order?</h3>
                <p>Once your order ships, you'll receive a tracking number via email. You can also check your order
                  status in your account dashboard.</p>
              </div>
              <div class="faq-item">
                <h3>What is your return policy?</h3>
                <p>We accept returns within 30 days of delivery for fresh produce in its original condition. Contact
                  support to initiate a return.</p>
              </div>
              <div class="faq-item">
                <h3>How do I become a seller?</h3>
                <p>Visit our registration page and select "Seller" as your role. We'll review your application within 2
                  business days.</p>
              </div>
              <div class="faq-item">
                <h3>Do you offer bulk discounts?</h3>
                <p>Yes! Contact our sales team for custom pricing on bulk orders over 100 units.</p>
              </div>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </main>

    <?php include 'includes/public_footer.php'; ?>
  </div>
</body>

</html>