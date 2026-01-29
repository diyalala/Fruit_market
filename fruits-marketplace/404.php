<?php
http_response_code(404);
$page_title = "Page Not Found";
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Page Not Found - FreshFruits Market</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="error-page">
  <div class="error-container">
    <div class="error-content">
      <div class="error-icon">🔍</div>
      <h1>404 - Page Not Found</h1>
      <p class="error-message">The page you're looking for doesn't exist or has been moved.</p>

      <div class="error-search">
        <form action="search.php" method="GET" class="search-form">
          <input type="text" name="q" placeholder="Search for products..." class="search-input">
          <button type="submit" class="search-btn">Search</button>
        </form>
      </div>

      <div class="error-suggestions">
        <p>You might be looking for:</p>
        <div class="suggestion-links">
          <a href="index.php">Home Page</a>
          <a href="browse.php">Browse Products</a>
          <a href="about.php">About Us</a>
          <a href="contact.php">Contact Support</a>
        </div>
      </div>

      <div class="error-actions">
        <a href="javascript:history.back()" class="btn btn-outline">Go Back</a>
        <a href="index.php" class="btn btn-primary">Go to Home</a>
      </div>

      <div class="error-help">
        <p>Need help? <a href="contact.php">Contact our support team</a>.</p>
      </div>
    </div>
  </div>
</body>

</html>