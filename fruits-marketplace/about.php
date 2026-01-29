<?php require_once 'includes/init.php'; 
if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin') {
  header('Location: ' . BASE_URL . '/admin/dashboard.php');
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>About Us - FreshFruits Market</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
  <div class="public-container">
    <?php include 'includes/public_header.php'; ?>

    <main class="public-main">
      <div class="container">
        <div class="page-header">
          <h1>About FreshFruits Market</h1>
          <p class="subtitle">Connecting farmers directly with consumers since 2024</p>
        </div>

        <div class="about-section">
          <div class="about-content">
            <h2>Our Mission</h2>
            <p>At FreshFruits Market, we believe in bringing the freshest, highest-quality fruits and vegetables
              directly from local farmers to your table. We eliminate middlemen to ensure farmers get fair prices while
              consumers enjoy farm-fresh produce.</p>

            <h2>Our Story</h2>
            <p>Founded in 2024 by a group of passionate farmers and tech enthusiasts, FreshFruits Market started as a
              small local initiative. Today, we've grown into a trusted platform connecting hundreds of farmers with
              thousands of customers nationwide.</p>

            <h2>Why Choose Us?</h2>
            <div class="features-grid">
              <div class="feature-card">
                <div class="feature-icon">🚜</div>
                <h3>Direct from Farmers</h3>
                <p>Buy directly from verified local farmers, cutting out middlemen.</p>
              </div>
              <div class="feature-card">
                <div class="feature-icon">🌱</div>
                <h3>100% Organic</h3>
                <p>All our produce is certified organic and pesticide-free.</p>
              </div>
              <div class="feature-card">
                <div class="feature-icon">🚚</div>
                <h3>Fast Delivery</h3>
                <p>Fresh delivery to your doorstep within 24-48 hours.</p>
              </div>
              <div class="feature-card">
                <div class="feature-icon">💚</div>
                <h3>Sustainable</h3>
                <p>Supporting sustainable farming practices and local economies.</p>
              </div>
            </div>

            <h2>Our Team</h2>
            <div class="team-grid">
              <div class="team-card">
                <div class="team-photo">👨‍🌾</div>
                <h3>John Farmer</h3>
                <p>Founder & CEO</p>
                <p>20+ years of farming experience</p>
              </div>
              <div class="team-card">
                <div class="team-photo">👩‍💼</div>
                <h3>Sarah Green</h3>
                <p>Operations Manager</p>
                <p>Supply chain expert</p>
              </div>
              <div class="team-card">
                <div class="team-photo">👨‍💻</div>
                <h3>Mike Tech</h3>
                <p>Tech Lead</p>
                <p>Ensuring platform security & reliability</p>
              </div>
            </div>

            <h2>Contact Information</h2>
            <div class="contact-info">
              <p><strong>Address:</strong> 123 Farm Fresh Street, Green Valley, CA 90210</p>
              <p><strong>Email:</strong> info@freshfruitsmarket.com</p>
              <p><strong>Phone:</strong> (555) 123-4567</p>
              <p><strong>Hours:</strong> Mon-Fri 9AM-6PM, Sat 10AM-4PM</p>
            </div>
          </div>
        </div>
      </div>
    </main>

    <?php include 'includes/public_footer.php'; ?>
  </div>
</body>

</html>