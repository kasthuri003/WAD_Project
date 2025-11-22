<?php
// get_cart_count.php: Get current cart count with database persistence

// Start session and enable error reporting
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connect.php';
require_once 'cart_manager.php';

header('Content-Type: application/json');

// Check if user is logged in (you'll need to implement user session check)
$loginid = isset($_SESSION['loginid']) ? (int)$_SESSION['loginid'] : null;

// Create cart manager instance
$cart_manager = new CartManager($conn, $loginid);

// Get cart count
$cart_count = $cart_manager->getCartCount();

echo json_encode([
    'success' => true,
    'cart_count' => $cart_count
]);
?>