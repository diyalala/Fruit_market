<?php
require_once '../includes/init.php';
requireRole('admin');
checkPasswordExpiry();

// Verify CSRF token
if (!isset($_GET['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_GET['csrf_token'])) {
    $_SESSION['flash_message'] = 'Invalid security token';
    $_SESSION['flash_type'] = 'danger';
    header('Location: manage_users.php');
    exit;
}

$user_id = $_GET['id'] ?? 0;

// Check if user exists
$stmt = db_prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['flash_message'] = 'User not found';
    $_SESSION['flash_type'] = 'danger';
    header('Location: manage_users.php');
    exit;
}

// Prevent deleting own account
if ($user_id == $_SESSION['user_id']) {
    $_SESSION['flash_message'] = 'You cannot delete your own account';
    $_SESSION['flash_type'] = 'danger';
    header('Location: manage_users.php');
    exit;
}

// Check if user has any related data that would cause issues
$has_products = false;
$has_orders = false;
$order_count = 0;
$product_count = 0;

// Check for products (if seller)
if ($user['role'] === 'seller') {
    $stmt = db_prepare("SELECT COUNT(*) as count FROM products WHERE seller_id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    $product_count = $result['count'];
    $has_products = $product_count > 0;
}

// Check for orders (if buyer)
if ($user['role'] === 'buyer') {
    $stmt = db_prepare("SELECT COUNT(*) as count FROM orders WHERE buyer_id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    $order_count = $result['count'];
    $has_orders = $order_count > 0;
}

// If user has significant data, show warning instead of deleting
if ($has_products || $has_orders) {
    $_SESSION['flash_message'] = "Cannot delete user with existing records. User has $product_count products and $order_count orders. Consider deactivating instead.";
    $_SESSION['flash_type'] = 'warning';
    header('Location: manage_users.php');
    exit;
}

// Delete user (with cascading foreign keys)
try {
    $pdo = Database::getConnection();
    $pdo->beginTransaction();
    
    // Delete user (cascading will handle related data)
    $stmt = db_prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    
    // Log the event
    Auth::logAuditEvent('user_deleted_by_admin', [
        'deleted_user_id' => $user_id,
        'deleted_username' => $user['username'],
        'deleted_email' => $user['email'],
        'admin_id' => $_SESSION['user_id']
    ], $_SESSION['user_id']);
    
    $pdo->commit();
    
    $_SESSION['flash_message'] = 'User deleted successfully';
    $_SESSION['flash_type'] = 'success';
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("User deletion failed: " . $e->getMessage());
    
    // If deletion fails due to foreign key constraints, deactivate instead
    try {
        $stmt = db_prepare("UPDATE users SET status = 'inactive', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$user_id]);
        
        Auth::logAuditEvent('user_deactivated_instead', [
            'user_id' => $user_id,
            'reason' => 'Deletion failed, deactivated instead',
            'error' => $e->getMessage()
        ], $_SESSION['user_id']);
        
        $_SESSION['flash_message'] = 'User deactivated instead of deleted (has related records)';
        $_SESSION['flash_type'] = 'warning';
        
    } catch (Exception $deactivate_error) {
        error_log("Deactivation also failed: " . $deactivate_error->getMessage());
        $_SESSION['flash_message'] = 'Failed to delete user. Please try again.';
        $_SESSION['flash_type'] = 'danger';
    }
}

header('Location: manage_users.php');
exit;
?>