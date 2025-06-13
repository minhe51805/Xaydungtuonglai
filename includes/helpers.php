<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/auth.php';

// Helper functions are already defined in config.php

// Get current user
$currentUser = $auth->getCurrentUser();
$isLoggedIn = $auth->isLoggedIn();
$isAdmin = $auth->isAdmin();

// Check for logout message
if (isset($_GET['logout']) && $_GET['logout'] === 'success') {
    $logout_message = 'Đăng xuất thành công!';
}
?>
