<?php
require_once '../includes/init.php';
requireRole('admin');
checkPasswordExpiry();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: manage_products.php');
    exit;
}

verifyCSRF();

$product_id = (int)($_POST['product_id'] ?? 0);
if ($product_id <= 0) {
    $_SESSION['flash_message'] = 'Invalid product selected.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: manage_products.php');
    exit;
}

$stmt = db_prepare("SELECT id, name, is_active FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    $_SESSION['flash_message'] = 'Product not found.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: manage_products.php');
    exit;
}

$new_status = $product['is_active'] ? 0 : 1;

try {
    $stmt = db_prepare("UPDATE products SET is_active = ? WHERE id = ?");
    $stmt->execute([$new_status, $product_id]);

    Auth::logAuditEvent('admin_toggle_product_status', [
        'product_id' => $product_id,
        'product_name' => $product['name'],
        'new_is_active' => $new_status,
        'admin_id' => $_SESSION['user_id'] ?? null
    ]);

    $_SESSION['flash_message'] = $new_status ? 'Product activated.' : 'Product deactivated.';
    $_SESSION['flash_type'] = 'success';
} catch (Exception $e) {
    error_log("Toggle product status failed: " . $e->getMessage());
    $_SESSION['flash_message'] = 'Failed to update product status.';
    $_SESSION['flash_type'] = 'danger';
}

header('Location: manage_products.php');
exit;