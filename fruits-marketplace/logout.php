<?php
require_once 'includes/init.php';

// Log the logout event
if (isset($_SESSION['user_id'])) {
    Auth::logAuditEvent('logout', [], $_SESSION['user_id']);
}

// Destroy all session data
$_SESSION = [];
session_destroy();

// Delete session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Redirect to login page
header('Location: login.php?logout=1');
exit;
?>