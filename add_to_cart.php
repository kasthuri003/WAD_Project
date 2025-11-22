<?php
// add_to_cart.php: AJAX endpoint for adding items to cart with database persistence

// Start session and enable error reporting
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connect.php';
require_once 'cart_manager.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int)($_POST['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);
    $size = trim($_POST['size'] ?? '');

    // Check if user is logged in (you'll need to implement user session check)
    $loginid = isset($_SESSION['loginid']) ? (int)$_SESSION['loginid'] : null;
    
    // Create cart manager instance
    $cart_manager = new CartManager($conn, $loginid);
    
    // Add item to cart with size
    $result = $cart_manager->addToCart($product_id, $quantity, $size);
    
    echo json_encode($result);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
}
?>