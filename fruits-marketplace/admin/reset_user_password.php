<?php
require_once '../includes/init.php';
requireRole('admin');
checkPasswordExpiry();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: manage_users.php');
    exit;
}

verifyCSRF();

$user_id = (int)($_POST['user_id'] ?? 0);
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

if ($user_id <= 0) {
    $_SESSION['flash_message'] = 'Invalid user selected.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: manage_users.php');
    exit;
}

if ($new_password !== $confirm_password) {
    $_SESSION['flash_message'] = 'Passwords do not match.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: manage_users.php');
    exit;
}

// Fetch user
$stmt = db_prepare("SELECT id, username, password_hash, role FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['flash_message'] = 'User not found.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: manage_users.php');
    exit;
}

// Validate password policy
$validation_errors = Auth::validatePassword($new_password);
if (!empty($validation_errors)) {
    $_SESSION['flash_message'] = implode(' ', $validation_errors);
    $_SESSION['flash_type'] = 'danger';
    header('Location: manage_users.php');
    exit;
}

// Prevent re-using current password
if (Auth::verifyPassword($new_password, $user['password_hash'])) {
    $_SESSION['flash_message'] = 'New password cannot be the same as the current password.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: manage_users.php');
    exit;
}

// Prevent re-using previous passwords (history)
if (Auth::isPasswordReused($user_id, $new_password)) {
    $_SESSION['flash_message'] = 'New password cannot be one of the last used passwords.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: manage_users.php');
    exit;
}

try {
    $new_hash = Auth::hashPassword($new_password);

    $stmt = db_prepare("
        UPDATE users
        SET password_hash = ?, password_changed_at = NOW(), failed_attempts = 0, lockout_until = NULL, status = 'active'
        WHERE id = ?
    ");
    $stmt->execute([$new_hash, $user_id]);

    Auth::logAuditEvent('admin_password_reset', [
        'target_user_id' => $user_id,
        'target_username' => $user['username'],
        'target_role' => $user['role'],
        'admin_id' => $_SESSION['user_id'] ?? null
    ]);

    $_SESSION['flash_message'] = 'Password reset successfully for ' . $user['username'] . '.';
    $_SESSION['flash_type'] = 'success';
} catch (Exception $e) {
    error_log("Admin password reset failed: " . $e->getMessage());
    $_SESSION['flash_message'] = 'Failed to reset password. Please try again.';
    $_SESSION['flash_type'] = 'danger';
}

header('Location: manage_users.php');
exit;