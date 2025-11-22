<?php
// cart.php: Shopping cart management page with database persistence

// Start session and enable error reporting
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connect.php';
require_once 'cart_manager.php';
require_once 'nav_helper.php';

// Check if user is logged in
$loginid = isset($_SESSION['loginid']) ? (int)$_SESSION['loginid'] : null;

// Create cart manager instance (ensure $conn is available)
$cart_manager = null;
$message = '';
try {
    $cart_manager = new CartManager($conn, $loginid);
} catch (Exception $e) {
    error_log("CartManager error in cart.php: " . $e->getMessage());
    $cart_manager = null;
}

$message = '';

if ($cart_manager) {
    // Handle cart actions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'add':
                $product_id = (int)($_POST['product_id'] ?? 0);
                $quantity = (int)($_POST['quantity'] ?? 1);
                $result = $cart_manager->addToCart($product_id, $quantity);
                $message = $result['message'];
                break;

            case 'update':
                $cart_key = $_POST['cart_key'] ?? '';
                $quantity = (int)($_POST['quantity'] ?? 0);
                $result = $cart_manager->updateCart($cart_key, $quantity);
                $message = $result['message'];
                break;

            case 'remove':
                $cart_key = $_POST['cart_key'] ?? '';
                $result = $cart_manager->removeFromCart($cart_key);
                $message = $result['message'];
                break;

            case 'clear':
                $result = $cart_manager->clearCart();
                $message = $result['message'];
                break;
        }
    }

    // Get cart items and totals
    $cart_data = $cart_manager->getCartItems();
} else {
    $cart_data = ['items' => [], 'total_price' => 0, 'total_items' => 0];
}

$cart_items = $cart_data['items'];
$total_price = $cart_data['total_price'];
$total_items = $cart_data['total_items'];

// CLEANUP: Remove duplicate cart entries (run once then comment out)
if (isset($_SESSION['cart']) && isset($_SESSION['cart_details'])) {
    foreach ($_SESSION['cart'] as $key => $qty) {
        // If key is just a number (product_id without size), check if sized version exists
        if (is_numeric($key)) {
            foreach ($_SESSION['cart_details'] as $cart_key => $details) {
                if ($details['product_id'] == $key && strpos($cart_key, '_') !== false) {
                    // Sized version exists, remove the non-sized duplicate
                    unset($_SESSION['cart'][$key]);
                    break;
                }
            }
        }
    }
}

// DEBUG: Uncomment to see cart session data
echo "<pre>SESSION CART: "; print_r($_SESSION['cart'] ?? []); echo "</pre>";
echo "<pre>Count: " . count($_SESSION['cart'] ?? []) . " | Sum: " . array_sum($_SESSION['cart'] ?? []) . "</pre>";

// Note: Keep database connection open for navigation functions
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Velvet Vogue</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
            color: #333;
            min-height: 100vh;
        }

        /* Cart Icon Styling */
        .cart-icon {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
        }

        .cart-icon i {
            font-size: 1.2rem;
        }

        .cart-text {
            font-weight: 500;
            font-size: 1rem;
        }

        .cart-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(231, 76, 60, 0.3);
        }

        /* Main Content */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
            margin-top: 100px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .page-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3rem;
            color: #2c4c75;
            margin-bottom: 1rem;
        }

        /* Message */
        .message {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            text-align: center;
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
        }

        /* Cart Content */
        .cart-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 3rem;
        }

        .cart-items {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 8px 32px rgba(44, 76, 117, 0.1);
        }

        .cart-summary {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 8px 32px rgba(44, 76, 117, 0.1);
            height: fit-content;
            position: sticky;
            top: 120px;
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            color: #2c4c75;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid #4a90e2;
            padding-bottom: 0.5rem;
        }

        .cart-item {
            display: grid;
            grid-template-columns: 100px 1fr auto auto;
            gap: 1rem;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid #eee;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .item-image {
            width: 100px;
            height: 100px;
            border-radius: 10px;
            overflow: hidden;
        }

        .item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .item-details h3 {
            color: #2c4c75;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }

        .item-category {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .item-price {
            color: #4a90e2;
            font-weight: 700;
            font-size: 1.1rem;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .quantity-btn {
            background: #4a90e2;
            color: white;
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s;
        }

        .quantity-btn:hover {
            background: #2c4c75;
        }

        .quantity-input {
            width: 60px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 0.5rem;
        }

        .remove-btn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .remove-btn:hover {
            background: #c0392b;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            padding: 0.5rem 0;
        }

        .summary-row.total {
            border-top: 2px solid #4a90e2;
            padding-top: 1rem;
            font-size: 1.2rem;
            font-weight: 700;
            color: #2c4c75;
        }

        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            justify-content: center;
            width: 100%;
            margin-bottom: 1rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(44, 76, 117, 0.4);
        }

        .btn-secondary {
            background: transparent;
            color: #2c4c75;
            border: 2px solid #2c4c75;
        }

        .btn-secondary:hover {
            background: #2c4c75;
            color: white;
            transform: translateY(-2px);
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .empty-cart {
            text-align: center;
            padding: 3rem;
            color: #666;
        }

        .empty-cart i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 1rem;
        }

        .empty-cart h3 {
            color: #2c4c75;
            margin-bottom: 1rem;
        }

        /* Mobile Navigation Toggle */
        .nav-toggle {
            display: none;
            flex-direction: column;
            cursor: pointer;
            padding: 0.5rem;
            z-index: 1001;
        }

        .nav-toggle span {
            width: 25px;
            height: 3px;
            background: #2c4c75;
            margin: 3px 0;
            transition: all 0.3s ease;
            border-radius: 3px;
        }

        .nav-toggle.active span:nth-child(1) {
            transform: rotate(45deg) translate(5px, 5px);
        }

        .nav-toggle.active span:nth-child(2) {
            opacity: 0;
        }

        .nav-toggle.active span:nth-child(3) {
            transform: rotate(-45deg) translate(7px, -6px);
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .nav-toggle {
                display: flex;
            }
            
            .nav-links {
                position: fixed;
                top: 70px;
                left: -100%;
                width: 100%;
                height: calc(100vh - 70px);
                background: linear-gradient(135deg, #f3e6fa 0%, #ecd2f1 100%);
                flex-direction: column;
                align-items: center;
                justify-content: flex-start;
                padding: 2rem 1rem;
                transition: left 0.3s ease;
                overflow-y: auto;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
                z-index: 999;
            }
            
            .nav-links.active {
                left: 0;
            }
            
            .nav-links a {
                width: 100%;
                text-align: center;
                padding: 1rem;
                margin: 0.5rem 0;
                font-size: 1.1rem;
            }
            
            .user-profile {
                width: 80%;
                justify-content: center;
            }
        }
        
        @media (max-width: 968px) {
            .cart-content {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .cart-summary {
                position: static;
            }
            
            .page-header h1 {
                font-size: 2.5rem;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 20px 15px;
                margin-top: 90px;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .cart-items, .cart-summary {
                padding: 1.5rem;
            }
            
            .cart-item {
                grid-template-columns: 80px 1fr;
                gap: 1rem;
                padding-bottom: 0.5rem;
            }
            
            .item-image {
                width: 80px;
                height: 80px;
            }
            
            .item-details h3 {
                font-size: 1rem;
            }
            
            .cart-item .quantity-controls {
                grid-column: 1 / 2;
                display: flex;
                justify-content: flex-start;
                align-items: center;
                margin-top: 1rem;
                gap: 0.5rem;
            }
            
            .cart-item .quantity-controls form {
                display: flex;
                gap: 0.5rem;
                align-items: center;
            }
            
            .cart-item .item-actions:last-child {
                grid-column: 2 / 3;
                display: flex;
                justify-content: flex-end;
                align-items: center;
                margin-top: 1rem;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                margin-top: 80px;
            }
            
            .page-header h1 {
                font-size: 1.75rem;
            }
            
            .cart-items, .cart-summary {
                padding: 1rem;
                border-radius: 15px;
            }
            
            .cart-item {
                grid-template-columns: 60px 1fr;
                gap: 0.75rem;
                padding-bottom: 1rem;
            }
            
            .item-image {
                width: 60px;
                height: 60px;
            }
            
            .item-details h3 {
                font-size: 0.9rem;
            }
            
            .item-price {
                font-size: 1rem;
            }
            
            .cart-item .quantity-controls {
                justify-content: space-between;
                gap: 0.5rem;
                margin-top: 0.75rem;
            }
            
            .cart-item .quantity-controls form {
                gap: 0.3rem;
            }
            
            .quantity-btn {
                width: 32px;
                height: 32px;
                font-size: 0.85rem;
                flex-shrink: 0;
            }
            
            .quantity-input {
                width: 50px;
                padding: 0.4rem 0.2rem;
                font-size: 0.9rem;
                text-align: center;
            }
            
            .remove-btn {
                padding: 0.5rem 0.75rem;
                font-size: 0.85rem;
                flex-shrink: 0;
            }
            
            .btn {
                padding: 0.875rem 1.5rem;
                font-size: 0.95rem;
            }
            
            .section-title {
                font-size: 1.3rem;
            }
            
            .summary-row {
                font-size: 0.9rem;
            }
            
            .summary-row.total {
                font-size: 1.1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php
        // Get cart count for navbar
        $cart_count = 0;
        if ($cart_manager) {
            $cart_count = $cart_manager->getCartCount();
        }
        echo generateNavigation('cart', $conn, $cart_count);
    ?>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1>Shopping Cart</h1>
        </div>

        <!-- Message -->
        <?php if ($message): ?>
            <div class="message">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($cart_items)): ?>
            <!-- Empty Cart -->
            <div class="cart-items">
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>Your cart is empty</h3>
                    <p>Add some products to get started!</p>
                    <a href="product.php" class="btn btn-primary" style="margin-top: 2rem; width: auto;">
                        <i class="fas fa-shopping-bag"></i>
                        Continue Shopping
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- Cart Content -->
            <div class="cart-content">
                <!-- Cart Items -->
                <div class="cart-items">
                    <h2 class="section-title">Cart Items</h2>
                    
                    <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item">
                            <div class="item-image">
                                <?php if (!empty($item['product']['image']) && file_exists($item['product']['image'])): ?>
                                    <img src="<?php echo htmlspecialchars($item['product']['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($item['product']['name']); ?>">
                                <?php else: ?>
                                    <img src="pictures/placeholder-product.jpg" 
                                         alt="<?php echo htmlspecialchars($item['product']['name']); ?>">
                                <?php endif; ?>
                            </div>
                            
                            <div class="item-details">
                                <h3><?php echo htmlspecialchars($item['product']['name']); ?></h3>
                                <div class="item-category">
                                    <?php echo htmlspecialchars($item['product']['category_name'] ?? 'Uncategorized'); ?>
                                    <?php if (!empty($item['product']['subcategory_name'])): ?>
                                        - <?php echo htmlspecialchars($item['product']['subcategory_name']); ?>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($item['size'])): ?>
                                <div class="item-size" style="color: #2c4c75; font-weight: 500; margin: 0.25rem 0;">
                                    Size: <?php echo htmlspecialchars($item['size']); ?>
                                </div>
                                <?php endif; ?>
                                <div class="item-price">$<?php echo number_format($item['product']['price'], 2); ?> each</div>
                            </div>
                            
                            <div class="quantity-controls item-actions">
                                <form method="POST" style="display: flex; align-items: center; gap: 0.5rem;">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="cart_key" value="<?php echo htmlspecialchars($item['cart_key']); ?>">
                                    <button type="button" class="quantity-btn" onclick="updateQuantity('<?php echo htmlspecialchars($item['cart_key']); ?>', <?php echo $item['quantity'] - 1; ?>)">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" 
                                           min="1" max="99" class="quantity-input"
                                           onchange="updateQuantity('<?php echo htmlspecialchars($item['cart_key']); ?>', this.value)">
                                    <button type="button" class="quantity-btn" onclick="updateQuantity('<?php echo htmlspecialchars($item['cart_key']); ?>', <?php echo $item['quantity'] + 1; ?>)">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </form>
                            </div>
                            
                            <div class="item-actions">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="cart_key" value="<?php echo htmlspecialchars($item['cart_key']); ?>">
                                    <button type="submit" class="remove-btn" onclick="return confirm('Remove this item from cart?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Cart Summary -->
                <div class="cart-summary">
                    <h2 class="section-title">Order Summary</h2>
                    
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span>$<?php echo number_format($total_price, 2); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Shipping:</span>
                        <span>Free</span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Tax:</span>
                        <span>$<?php echo number_format($total_price * 0.08, 2); ?></span>
                    </div>
                    
                    <div class="summary-row total">
                        <span>Total:</span>
                        <span>$<?php echo number_format($total_price * 1.08, 2); ?></span>
                    </div>
                    
                    <button class="btn btn-primary" onclick="window.location.href='checkout.php'">
                        <i class="fas fa-credit-card"></i>
                        Proceed to Checkout
                    </button>
                    
                    <a href="product.php" class="btn btn-secondary">
                        <i class="fas fa-shopping-bag"></i>
                        Continue Shopping
                    </a>
                    
                    <form method="POST" style="margin-top: 1rem;">
                        <input type="hidden" name="action" value="clear">
                        <button type="submit" class="btn btn-danger" onclick="return confirm('Clear all items from cart?')">
                            <i class="fas fa-trash-alt"></i>
                            Clear Cart
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Mobile Navigation Toggle
        document.addEventListener('DOMContentLoaded', function() {
            const navToggle = document.querySelector('.nav-toggle');
            const navLinks = document.querySelector('.nav-links');
            
            if (navToggle && navLinks) {
                navToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    navToggle.classList.toggle('active');
                    navLinks.classList.toggle('active');
                });
                
                const links = navLinks.querySelectorAll('a');
                links.forEach(link => {
                    link.addEventListener('click', function() {
                        navToggle.classList.remove('active');
                        navLinks.classList.remove('active');
                    });
                });
                
                document.addEventListener('click', function(event) {
                    const isClickInsideNav = navLinks.contains(event.target);
                    const isClickOnToggle = navToggle.contains(event.target);
                    
                    if (!isClickInsideNav && !isClickOnToggle && navLinks.classList.contains('active')) {
                        navToggle.classList.remove('active');
                        navLinks.classList.remove('active');
                    }
                });
            }
        });
        
        function updateQuantity(cartKey, quantity) {
            if (quantity < 1) return;
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="cart_key" value="${cartKey}">
                <input type="hidden" name="quantity" value="${quantity}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    </script>
</body>
</html>

<?php
// Close database connection after all navigation functions are completed
try {
    $conn->close();
} catch (mysqli_sql_exception $e) {
    error_log("Error closing database connection: " . $e->getMessage());
}
?>