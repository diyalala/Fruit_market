<?php
require_once '../includes/init.php';
requireRole('admin');
checkPasswordExpiry();

header('Location: dashboard.php');
exit;