<?php
require_once '../includes/init.php';
requireRole('buyer');
checkPasswordExpiry();

// This page is essentially the same as checkout.php
// In a real application, you might have different flows
// For simplicity, we'll redirect to checkout.php
header('Location: checkout.php');
exit;
?>