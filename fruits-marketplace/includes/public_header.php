<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $page_title ?? 'FreshFruits Market' ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <link rel="icon" type="image/x-icon" href="<?= BASE_URL ?>/assets/images/favicon.ico">
</head>

<body>
  <div class="public-container">
    <!-- Header -->
    <header class="public-header">
      <nav class="navbar">
        <div class="nav-container">
          <div class="nav-left">
            <a href="<?= BASE_URL ?>/index.php" class="logo">
              <span class="logo-icon">🍎</span>
              <span class="logo-text">FreshFruits Market</span>
            </a>
          </div>

          <div class="nav-center">
            <a href="<?= BASE_URL ?>/index.php"
              class="nav-link <?= $current_page == 'index.php' ? 'active' : '' ?>">Home</a>
            <a href="<?= BASE_URL ?>/about.php"
              class="nav-link <?= $current_page == 'about.php' ? 'active' : '' ?>">About</a>
            <a href="<?= BASE_URL ?>/contact.php"
              class="nav-link <?= $current_page == 'contact.php' ? 'active' : '' ?>">Contact</a>
          </div>

          <div class="nav-right">
            <?php if (Auth::isLoggedIn()): ?>
            <?php 
                            $user = Auth::getCurrentUser();
                            $dashboard = $user['role'] . '/dashboard.php';
                            ?>
            <div class="user-menu">
              <div class="user-info">
                <?php if ($user['profile_photo']): ?>
                <img src="<?= htmlspecialchars($user['profile_photo']) ?>" alt="Profile" class="user-avatar">
                <?php else: ?>
                <div class="user-avatar-initial"><?= strtoupper(substr($user['username'], 0, 1)) ?></div>
                <?php endif; ?>
                <span class="user-name"><?= htmlspecialchars($user['full_name'] ?? $user['username']) ?></span>
              </div>
              <div class="dropdown-menu">
                <a href="<?= BASE_URL ?>/<?= $dashboard ?>" class="dropdown-item">Dashboard</a>
                <a href="<?= BASE_URL ?>/logout.php" class="dropdown-item logout">Logout</a>
              </div>
            </div>
            <?php else: ?>
            <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline">Login</a>
            <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary">Register</a>
            <?php endif; ?>

            <button class="menu-toggle" onclick="toggleMobileMenu()">
              <span></span>
              <span></span>
              <span></span>
            </button>
          </div>
        </div>

        <!-- Mobile Menu -->
        <div class="mobile-menu" id="mobileMenu">
          <a href="<?= BASE_URL ?>/index.php"
            class="mobile-link <?= $current_page == 'index.php' ? 'active' : '' ?>">Home</a>
          <a href="<?= BASE_URL ?>/about.php"
            class="mobile-link <?= $current_page == 'about.php' ? 'active' : '' ?>">About</a>
          <a href="<?= BASE_URL ?>/contact.php"
            class="mobile-link <?= $current_page == 'contact.php' ? 'active' : '' ?>">Contact</a>

          <?php if (Auth::isLoggedIn()): ?>
          <hr>
          <a href="<?= BASE_URL ?>/<?= $dashboard ?>" class="mobile-link">Dashboard</a>
          <a href="<?= BASE_URL ?>/logout.php" class="mobile-link logout">Logout</a>
          <?php else: ?>
          <hr>
          <a href="<?= BASE_URL ?>/login.php" class="mobile-link">Login</a>
          <a href="<?= BASE_URL ?>/register.php" class="mobile-link">Register</a>
          <?php endif; ?>
        </div>
      </nav>
    </header>

    <!-- Flash Messages -->
    <?php if (isset($_SESSION['flash_message'])): ?>
    <div class="flash-message <?= $_SESSION['flash_type'] ?? 'info' ?>">
      <div class="flash-content">
        <p><?= htmlspecialchars($_SESSION['flash_message']) ?></p>
        <button class="flash-close" onclick="this.parentElement.parentElement.remove()">&times;</button>
      </div>
    </div>
    <?php 
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        endif; ?>

    <!-- Password Expiry Warning -->
    <?php if (Auth::isLoggedIn() && isset($_SESSION['require_password_change'])): ?>
    <div class="password-warning">
      <div class="warning-content">
        <span class="warning-icon">⚠️</span>
        <div>
          <strong>Password Expired</strong>
          <p>Your password has expired. Please <a
              href="<?= BASE_URL ?>/<?= Auth::getCurrentUser()['role'] ?>/change_password.php?expired=1">change it
              now</a>.</p>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <main class="public-main"></main>