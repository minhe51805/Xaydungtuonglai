<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Perform logout
$result = $auth->logout();

// Redirect to home page with message
$redirectUrl = $_GET['redirect'] ?? BASE_URL;
header('Location: ' . $redirectUrl . '?logout=success');
exit;
?>
