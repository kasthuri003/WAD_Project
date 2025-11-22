<?php
// checkout.php: Checkout page with order processing
session_start();

// Check if cart has items
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit();
}

// Enable mysqli error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
include 'db_connect.php';

$cart_items = [];
$total_price = 0;
$message = '';

// Fetch cart items details from database
try {
    // Extract unique product IDs from cart (handle both sized and non-sized items)
    $product_ids = [];
    foreach ($_SESSION['cart'] as $cart_key => $qty) {
        // Extract product_id from cart_key (e.g., "123" or "123_M")
        if (strpos($cart_key, '_') !== false) {
            $parts = explode('_', $cart_key);
            $product_id = (int)$parts[0];
        } else {
            $product_id = (int)$cart_key;
        }
        if (!in_array($product_id, $product_ids)) {
            $product_ids[] = $product_id;
        }
    }
    
    if (empty($product_ids)) {
        throw new Exception("Cart is empty.");
    }
    
    $placeholders = str_repeat('?,', count($product_ids) - 1) . '?';
    
    $sql = "SELECT p.product_id, p.name, p.description, p.price, p.image, p.sizes,
                   c.name as category_name, s.name as subcategory_name
            FROM productdetails p 
            LEFT JOIN subcategorydetails s ON p.subcategory_id = s.subcategory_id
            LEFT JOIN categorydetails c ON s.category_id = c.category_id
            WHERE p.product_id IN ($placeholders)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($product_ids)), ...$product_ids);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $product_id = $row['product_id'];
        
        // Find all cart entries for this product (may have multiple sizes)
        foreach ($_SESSION['cart'] as $cart_key => $quantity) {
            $key_product_id = (int)$cart_key;
            $size = '';
            
            if (strpos($cart_key, '_') !== false) {
                $parts = explode('_', $cart_key);
                $key_product_id = (int)$parts[0];
                $size = $parts[1] ?? '';
            }
            
            if ($key_product_id == $product_id) {
                $subtotal = $row['price'] * $quantity;
                
                $cart_items[] = [
                    'product' => $row,
                    'quantity' => $quantity,
                    'size' => $size,
                    'cart_key' => $cart_key,
                    'subtotal' => $subtotal
                ];
                
                $total_price += $subtotal;
            }
        }
    }
    
    $stmt->close();
    
} catch (mysqli_sql_exception $e) {
    error_log("Database error in checkout.php: " . $e->getMessage());
    $message = "Error loading cart items.";
} catch (Exception $e) {
    error_log("Error in checkout.php: " . $e->getMessage());
    $message = $e->getMessage();
}

// Note: Tables 'orders' and 'order_items' must be created manually in the database

// Process checkout form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    try {
        // Validate form data
        $customer_name = trim($_POST['customer_name'] ?? '');
        $customer_email = trim($_POST['customer_email'] ?? '');
        $customer_phone = trim($_POST['customer_phone'] ?? '');
        $shipping_address = trim($_POST['shipping_address'] ?? '');
        $billing_address = trim($_POST['billing_address'] ?? $shipping_address);
        $payment_method = $_POST['payment_method'] ?? '';
        
        // Validation
        if (empty($customer_name) || empty($customer_email) || empty($shipping_address) || empty($payment_method)) {
            throw new Exception("Please fill in all required fields.");
        }
        
        if (!filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Please enter a valid email address.");
        }
        
        if (empty($cart_items)) {
            throw new Exception("Your cart is empty.");
        }
        
        // Calculate totals
        $subtotal = $total_price;
        $tax_rate = 0.08; // 8% tax
        $tax_amount = $subtotal * $tax_rate;
        $total_amount = $subtotal + $tax_amount;
        
        // Start transaction
        $conn->autocommit(false);
        
        // Insert order with loginid foreign key
        $order_sql = "INSERT INTO orders (loginid, customer_name, customer_email, customer_phone, 
                                        shipping_address, billing_address, payment_method, 
                                        subtotal, tax_amount, total_amount, order_status) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        
        $order_stmt = $conn->prepare($order_sql);
        $order_stmt->bind_param("isssssssdd", $_SESSION['loginid'], $customer_name, $customer_email, $customer_phone,
                               $shipping_address, $billing_address, $payment_method,
                               $subtotal, $tax_amount, $total_amount);
        
        if (!$order_stmt->execute()) {
            throw new Exception("Error creating order: " . $order_stmt->error);
        }
        
        $order_id = $conn->insert_id;
        $order_stmt->close();
        
        // Insert order items
        $item_sql = "INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, subtotal) 
                     VALUES (?, ?, ?, ?, ?, ?)";
        $item_stmt = $conn->prepare($item_sql);
        
        foreach ($cart_items as $item) {
            $product_id = $item['product']['product_id'];
            $product_name = $item['product']['name'];
            $quantity = $item['quantity'];
            $unit_price = $item['product']['price'];
            $item_subtotal = $item['subtotal'];
            
            $item_stmt->bind_param("iisidd", $order_id, $product_id, $product_name, 
                                  $quantity, $unit_price, $item_subtotal);
            
            if (!$item_stmt->execute()) {
                throw new Exception("Error adding order items: " . $item_stmt->error);
            }
        }
        
        $item_stmt->close();
        
        // Commit transaction
        $conn->commit();
        $conn->autocommit(true);
        
        // Clear cart
        $_SESSION['cart'] = [];
        // Also clear cart in database for logged-in users
        if (isset($_SESSION['loginid']) && $_SESSION['loginid']) {
            require_once 'cart_manager.php';
            $cart_manager = new CartManager($conn, $_SESSION['loginid']);
            $cart_manager->clearCart();
        }
        
        // Set success flag
        $_SESSION['last_order_id'] = $order_id;
        $_SESSION['order_success'] = true;
        
        // Redirect to order confirmation
        header("Location: order_confirmation.php?order_id=" . $order_id);
        exit();
        
    } catch (Exception $e) {
        // Rollback transaction
        $conn->rollback();
        $conn->autocommit(true);
        $message = $e->getMessage();
    }
}


// Get user image for navbar (before closing connection)
$user_image = '';
$user_name = $_SESSION['username'] ?? '';
if (isset($_SESSION['loginid'])) {
    $id = (int)$_SESSION['loginid'];
    $stmt = $conn->prepare("SELECT image FROM userdetails WHERE loginid = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows === 1) {
        $user_data = $result->fetch_assoc();
        $user_image = $user_data['image'] ?? '';
    }
    $stmt->close();
}
try {
    $conn->close();
} catch (mysqli_sql_exception $e) {
    error_log("Error closing database connection: " . $e->getMessage());
}

// Calculate totals for display
$subtotal = $total_price;
$tax_amount = $subtotal * 0.08;
$total_amount = $subtotal + $tax_amount;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Velvet Vogue</title>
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

        .navbar {
            width: 100%;
            background: linear-gradient(135deg, #f3e6fa 0%, #e8d6f7 100%);
            box-shadow: 0 2px 12px rgba(44,76,117,0.07);
            padding: 0.2rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            font-family: 'Poppins', 'Playfair Display', serif;
            height: 100px;
            /* font-size for .navbar is inherited by .nav-links a below */
        }

        .nav-container {
            max-width: 1300px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.5rem;
            height: 100px;
        }

        .nav-logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-logo img {
            width: 90px;
            height: 90px;
            object-fit: contain;
        }

        .logo-text {
            font-family: 'Playfair Display', serif;
            font-size: 2.3rem;
            font-weight: 900;
            color: #2c4c75;
        }

        .nav-links {
            display: flex;
            gap: 1.2rem;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: #333;
            font-weight: 600;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            font-size: 1.08rem;
            letter-spacing: 0.2px;
            margin-right: 0.2rem;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: #2c4c75;
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            padding: 0.3rem 1rem;
            border-radius: 20px;
            cursor: pointer;
            font-size: 1rem;
            margin-left: 0.7rem;
            box-shadow: 0 2px 8px rgba(44,76,117,0.10);
        }

        .user-profile-image {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #fff;
            box-shadow: 0 2px 8px rgba(44,76,117,0.10);
        }

        .user-profile-placeholder {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #fff;
            color: #2c4c75;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1rem;
            box-shadow: 0 2px 8px rgba(44,76,117,0.10);
        }

        .logout-btn {
            background: #e74c3c;
            color: white !important;
            padding: 0.3rem 1rem !important;
            border-radius: 20px;
            text-decoration: none;
            margin-left: 0.7rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
        }

        .logout-btn:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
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

        .error-message {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            text-align: center;
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
        }

        .checkout-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 40px;
        }

        .checkout-form, .order-summary {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 8px 32px rgba(44, 76, 117, 0.1);
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            color: #2c4c75;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid #4a90e2;
            padding-bottom: 0.5rem;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c4c75;
        }

        .required {
            color: #e74c3c;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #4a90e2;
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
        }

        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
        }

        .payment-option {
            position: relative;
        }

        .payment-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }

        .payment-option label {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            border: 2px solid #ddd;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            background: #f9f9f9;
        }

        .payment-option input[type="radio"]:checked + label {
            border-color: #4a90e2;
            background: rgba(74, 144, 226, 0.1);
        }

        .summary-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #eee;
        }

        .summary-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            overflow: hidden;
        }

        .summary-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .summary-details {
            flex: 1;
        }

        .summary-name {
            font-weight: 600;
            color: #2c4c75;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        .summary-quantity {
            color: #666;
            font-size: 0.8rem;
        }

        .summary-price {
            font-weight: 700;
            color: #4a90e2;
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
            margin-bottom: 1rem;
        }

        .btn-secondary:hover {
            background: #2c4c75;
            color: white;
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
                top: 100px;
                left: -100%;
                width: 100%;
                height: calc(100vh - 100px);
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
            .checkout-content {
                grid-template-columns: 1fr;
            }
            
            .page-header h1 {
                font-size: 2.5rem;
            }
        }
        
        @media (max-width: 768px) {
            .navbar {
                height: 80px;
            }
            
            .nav-container {
                height: 80px;
                padding: 0 1rem;
            }
            
            .nav-logo img {
                width: 60px;
                height: 60px;
            }
            
            .logo-text {
                font-size: 1.8rem;
            }
            
            .nav-links {
                top: 80px;
                height: calc(100vh - 80px);
            }
            
            .container {
                padding: 20px 15px;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .checkout-form, .order-summary {
                padding: 1.5rem;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
            
            .payment-methods {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .navbar {
                height: 70px;
            }
            
            .nav-container {
                height: 70px;
            }
            
            .nav-logo img {
                width: 50px;
                height: 50px;
            }
            
            .logo-text {
                font-size: 1.5rem;
            }
            
            .nav-links {
                top: 70px;
                height: calc(100vh - 70px);
            }
            
            .page-header h1 {
                font-size: 1.75rem;
            }
            
            .checkout-form, .order-summary {
                padding: 1rem;
                border-radius: 15px;
            }
            
            .section-title {
                font-size: 1.3rem;
            }
            
            .form-group input,
            .form-group select,
            .form-group textarea {
                padding: 10px 12px;
                font-size: 0.95rem;
            }
            
            .btn {
                padding: 0.875rem 1.5rem;
                font-size: 0.95rem;
            }
            
            .summary-item {
                gap: 0.75rem;
            }
            
            .summary-image {
                width: 50px;
                height: 50px;
            }
            
            .summary-name {
                font-size: 0.85rem;
            }
            
            .summary-quantity {
                font-size: 0.75rem;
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
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <img src="pictures/V-removebg-preview.png" alt="Velvet Vogue Logo">
                <span class="logo-text">Velvet Vogue</span>
            </div>
            <div class="nav-links">
                <a href="home.php">Home</a>
                <a href="about.php">About</a>
                <a href="product.php">Products</a>
                <a href="contact.php">Contact</a>
                <a href="cart.php" class="cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-text">Cart</span>
                </a>
                <?php if (isset($_SESSION['loginid']) && isset($_SESSION['role'])): ?>
                    <a href="user_profile.php" class="user-profile" style="text-decoration: none;">
                        <?php if (!empty($user_image) && file_exists($user_image)): ?>
                            <img src="<?php echo htmlspecialchars($user_image); ?>" alt="Profile" class="user-profile-image">
                        <?php else: ?>
                            <div class="user-profile-placeholder">
                                <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                        <span><?php echo htmlspecialchars($user_name); ?></span>
                    </a>
                <?php else: ?>
                    <a href="login.html" class="login-btn">Login</a>
                <?php endif; ?>
            </div>
            <div class="nav-toggle">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>Secure Checkout</h1>
        </div>

        <?php if ($message): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="checkout-content">
            <div class="checkout-form">
                <h2 class="section-title">Billing & Shipping Information</h2>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="customer_name">Full Name <span class="required">*</span></label>
                        <input type="text" id="customer_name" name="customer_name" required 
                               value="<?php echo htmlspecialchars($_POST['customer_name'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="customer_email">Email Address <span class="required">*</span></label>
                        <input type="email" id="customer_email" name="customer_email" required
                               value="<?php echo htmlspecialchars($_POST['customer_email'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="customer_phone">Phone Number</label>
                        <input type="tel" id="customer_phone" name="customer_phone"
                               value="<?php echo htmlspecialchars($_POST['customer_phone'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="shipping_address">Shipping Address <span class="required">*</span></label>
                        <textarea id="shipping_address" name="shipping_address" required 
                                  placeholder="Street address, city, state, zip code"><?php echo htmlspecialchars($_POST['shipping_address'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="billing_address">Billing Address (Optional)</label>
                        <textarea id="billing_address" name="billing_address" 
                                  placeholder="Leave empty to use shipping address"><?php echo htmlspecialchars($_POST['billing_address'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Payment Method <span class="required">*</span></label>
                        <div class="payment-methods">
                            <div class="payment-option">
                                <input type="radio" id="card" name="payment_method" value="Credit Card" required>
                                <label for="card">
                                    <i class="fas fa-credit-card"></i>
                                    Credit Card
                                </label>
                            </div>
                            <div class="payment-option">
                                <input type="radio" id="paypal" name="payment_method" value="PayPal">
                                <label for="paypal">
                                    <i class="fab fa-paypal"></i>
                                    PayPal
                                </label>
                            </div>
                            <div class="payment-option">
                                <input type="radio" id="cod" name="payment_method" value="Cash on Delivery">
                                <label for="cod">
                                    <i class="fas fa-money-bill-wave"></i>
                                    Cash on Delivery
                                </label>
                            </div>
                        </div>
                    </div>

                    <button type="submit" name="place_order" class="btn btn-primary">
                        <i class="fas fa-lock"></i>
                        Place Order Securely
                    </button>
                </form>
            </div>

            <div class="order-summary">
                <h2 class="section-title">Order Summary</h2>
                
                <div class="order-items">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="summary-item">
                            <div class="summary-image">
                                <?php if (!empty($item['product']['image']) && file_exists($item['product']['image'])): ?>
                                    <img src="<?php echo htmlspecialchars($item['product']['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($item['product']['name']); ?>">
                                <?php else: ?>
                                    <img src="pictures/placeholder-product.jpg" 
                                         alt="<?php echo htmlspecialchars($item['product']['name']); ?>">
                                <?php endif; ?>
                            </div>
                            <div class="summary-details">
                                <div class="summary-name"><?php echo htmlspecialchars($item['product']['name']); ?></div>
                                <div class="summary-quantity">Qty: <?php echo $item['quantity']; ?></div>
                            </div>
                            <div class="summary-price">$<?php echo number_format($item['subtotal'], 2); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="summary-totals">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span>$<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Shipping:</span>
                        <span>Free</span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Tax (8%):</span>
                        <span>$<?php echo number_format($tax_amount, 2); ?></span>
                    </div>
                    
                    <div class="summary-row total">
                        <span>Total:</span>
                        <span>$<?php echo number_format($total_amount, 2); ?></span>
                    </div>
                </div>
                
                <a href="cart.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Back to Cart
                </a>
            </div>
        </div>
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
    </script>
</body>
</html>