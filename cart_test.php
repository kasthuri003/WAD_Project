<?php
// cart_test.php: Test cart functionality

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
require_once 'db_connect.php';
require_once 'cart_manager.php';

echo "<h1>Cart Functionality Test</h1>";

// Create cart manager instance
$loginid = $_SESSION['loginid'] ?? null;
$cart_manager = new CartManager($conn, $loginid);

echo "<h2>Initial Cart State</h2>";
$cart_data = $cart_manager->getCartItems();
echo "<pre>" . print_r($cart_data, true) . "</pre>";

echo "<h2>Adding Product to Cart</h2>";
// Try to add an existing product to cart (product ID 4 with quantity 2)
$result = $cart_manager->addToCart(4, 2);
echo "<pre>" . print_r($result, true) . "</pre>";

echo "<h2>Cart State After Adding Product</h2>";
$cart_data = $cart_manager->getCartItems();
echo "<pre>" . print_r($cart_data, true) . "</pre>";

echo "<h2>Cart Count</h2>";
$cart_count = $cart_manager->getCartCount();
echo "<p>Cart count: " . $cart_count . "</p>";

$conn->close();
?>