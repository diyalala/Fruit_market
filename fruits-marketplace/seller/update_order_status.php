<?php
require_once '../includes/init.php';
requireRole('seller');
checkPasswordExpiry();

// Must be POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: orders.php');
  exit;
}

// CSRF check (your project uses this)
verifyCSRF();

$seller_id = $_SESSION['user_id'] ?? 0;
$order_id  = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
$status    = $_POST['status'] ?? '';

$allowed_statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
if ($order_id <= 0 || !in_array($status, $allowed_statuses, true)) {
  header('Location: orders.php?error=invalid_request');
  exit;
}

// Ensure this seller actually has items in this order
$stmt = db_prepare("
  SELECT COUNT(*) AS cnt
  FROM order_items
  WHERE order_id = ? AND seller_id = ?
");
$stmt->execute([$order_id, $seller_id]);
$hasAccess = (int)$stmt->fetchColumn();

if ($hasAccess <= 0) {
  http_response_code(403);
  echo "Forbidden";
  exit;
}

// Get current order status
$stmt = db_prepare("SELECT status FROM orders WHERE id = ?");
$stmt->execute([$order_id]);
$current = $stmt->fetchColumn();

if (!$current) {
  header('Location: orders.php?error=order_not_found');
  exit;
}

// Enforce valid transitions
$transitions = [
  'pending'    => ['processing', 'cancelled'],
  'processing' => ['shipped', 'cancelled'],
  'shipped'    => ['delivered'],
  'delivered'  => [],              // final
  'cancelled'  => []               // final
];

if (!isset($transitions[$current]) || !in_array($status, $transitions[$current], true)) {
  // If they clicked same status, just return silently
  header('Location: orders.php?error=invalid_transition');
  exit;
}

// Update the order status
$stmt = db_prepare("UPDATE orders SET status = ? WHERE id = ?");
$stmt->execute([$status, $order_id]);

// Redirect back (prefer HTTP_REFERER, fallback to orders list)
$back = $_SERVER['HTTP_REFERER'] ?? 'orders.php';
header("Location: $back");
exit;