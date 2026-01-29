<?php
// Require login middleware
function requireLogin() {
    if (!Auth::isLoggedIn()) {
        $_SESSION['redirect_to'] = $_SERVER['REQUEST_URI'];
        header('Location: /fruits-marketplace/login.php');
        exit();
    }
}

function requireRole($allowed_roles) {
    requireLogin();
    
    if (!in_array($_SESSION['role'], (array)$allowed_roles)) {
        http_response_code(403);
        die('Access denied. You do not have permission to access this page.');
    }
}

// Require password change if expired
function checkPasswordExpiry() {
    if (isset($_SESSION['require_password_change']) && $_SESSION['require_password_change']) {
        if (!strpos($_SERVER['REQUEST_URI'], 'change_password.php')) {
            header('Location: change_password.php?expired=1');
            exit();
        }
    }
}

// CSRF protection middleware
function verifyCSRF($token_name = 'csrf_token') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST[$token_name]) || $_POST[$token_name] !== $_SESSION['csrf_token']) {
            http_response_code(403);
            die('Invalid CSRF token');
        }
    }
}
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}