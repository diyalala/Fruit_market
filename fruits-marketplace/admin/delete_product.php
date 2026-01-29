<?php
require_once '../includes/init.php';

requireRole('admin');
checkPasswordExpiry();

// ✅ Validate CSRF token from GET (your delete uses GET)
$token = $_GET['csrf_token'] ?? '';
if (!CSRF::validateToken($token)) {
    http_response_code(403);
    die('Invalid CSRF token');
}

$product_id = (int)($_GET['id'] ?? 0);

$stmt = db_prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    include '../404.php';
    exit;
}

// Block delete if product is already used in orders
$stmt = db_prepare("SELECT COUNT(*) as count FROM order_items WHERE product_id = ?");
$stmt->execute([$product_id]);
$order_count = (int)($stmt->fetch()['count'] ?? 0);

if ($order_count > 0) {
    $_SESSION['flash_message'] = 'Cannot delete a product that has existing orders. Consider deactivating instead.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: manage_products.php');
    exit;
}

try {
    $pdo = Database::getConnection();
    $pdo->beginTransaction();

    // Delete image file (if any)
    if (!empty($product['image_path'])) {
        FileUpload::deleteFile($product['image_path']);
    }

    // Delete product row
    $stmt = db_prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$product_id]);

    // Remove from carts
    $stmt = db_prepare("
        DELETE ci FROM cart_items ci
        JOIN cart c ON ci.cart_id = c.id
        WHERE ci.product_id = ?
    ");
    $stmt->execute([$product_id]);

    // Audit log
    Auth::logAuditEvent('product_deleted', [
        'product_id'   => $product_id,
        'product_name' => $product['name'] ?? '',
        'deleted_by'   => $_SESSION['user_id'] ?? null,
        'role'         => 'admin'
    ]);

    $pdo->commit();

    $_SESSION['flash_message'] = 'Product deleted successfully';
    $_SESSION['flash_type'] = 'success';

} catch (Exception $e) {
    if (isset($pdo)) $pdo->rollBack();
    error_log("Admin product deletion failed: " . $e->getMessage());

    $_SESSION['flash_message'] = 'Failed to delete product';
    $_SESSION['flash_type'] = 'danger';
}

header('Location: manage_products.php');
exit;