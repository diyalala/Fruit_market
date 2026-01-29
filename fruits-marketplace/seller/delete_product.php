<?php
require_once '../includes/init.php';
requireRole('seller');
checkPasswordExpiry();

verifyCSRF();

$product_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Check if product exists and belongs to seller
$stmt = db_prepare("SELECT * FROM products WHERE id = ? AND seller_id = ?");
$stmt->execute([$product_id, $user_id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    include '../404.php';
    exit;
}

// Check if product has orders
$stmt = db_prepare("SELECT COUNT(*) as count FROM order_items WHERE product_id = ?");
$stmt->execute([$product_id]);
$order_count = $stmt->fetch()['count'];

if ($order_count > 0) {
    $_SESSION['flash_message'] = 'Cannot delete product with existing orders. Consider deactivating instead.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: manage_products.php');
    exit;
}

// Delete product
try {
    $pdo = Database::getConnection();
    $pdo->beginTransaction();
    
    // Delete image file if exists
    if ($product['image_path']) {
        FileUpload::deleteFile($product['image_path']);
    }
    
    // Delete product
    $stmt = db_prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    
    // Delete from cart items
    $stmt = db_prepare("
        DELETE ci FROM cart_items ci 
        JOIN cart c ON ci.cart_id = c.id 
        WHERE ci.product_id = ?
    ");
    $stmt->execute([$product_id]);
    
    // Log the event
    Auth::logAuditEvent('product_deleted', [
        'product_id' => $product_id,
        'product_name' => $product['name'],
        'seller_id' => $user_id
    ]);
    
    $pdo->commit();
    
    $_SESSION['flash_message'] = 'Product deleted successfully';
    $_SESSION['flash_type'] = 'success';
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Product deletion failed: " . $e->getMessage());
    $_SESSION['flash_message'] = 'Failed to delete product';
    $_SESSION['flash_type'] = 'danger';
}

header('Location: manage_products.php');
exit;
?>