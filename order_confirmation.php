<?php
// order_confirmation.php: Order confirmation page
session_start();

// Check if order ID is provided and order was successfully placed
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$order_success = isset($_SESSION['order_success']) && $_SESSION['order_success'];


if (!$order_id || !$order_success) {
    header('Location: product.php');
    exit();
}

// Clear order success flag
unset($_SESSION['order_success']);

// Get user image for navbar (before closing connection)
$user_image = '';
$user_name = $_SESSION['username'] ?? '';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
include 'db_connect.php';

try {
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

    $order = null;
    $order_items = [];

    // Fetch order details
    $order_sql = "SELECT * FROM orders WHERE order_id = ?";
    $order_stmt = $conn->prepare($order_sql);
    $order_stmt->bind_param("i", $order_id);
    $order_stmt->execute();
    $order_result = $order_stmt->get_result();
    
    if ($order_result && $order_result->num_rows === 1) {
        $order = $order_result->fetch_assoc();
    }
    $order_stmt->close();
    
    // Fetch order items
    if ($order) {
        $items_sql = "SELECT * FROM order_items WHERE order_id = ?";
        $items_stmt = $conn->prepare($items_sql);
        $items_stmt->bind_param("i", $order_id);
        $items_stmt->execute();
        $items_result = $items_stmt->get_result();
        
        while ($row = $items_result->fetch_assoc()) {
            $order_items[] = $row;
        }
        $items_stmt->close();
    }
} catch (mysqli_sql_exception $e) {
    error_log("Database error in order_confirmation.php: " . $e->getMessage());
    $order = null;
}

try {
    // $conn->close(); moved to end of file
} catch (mysqli_sql_exception $e) {
    error_log("Error closing database connection: " . $e->getMessage());
}

// If no order found, redirect
if (!$order) {
    header('Location: product.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - Velvet Vogue</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
            width: 70px;
            height: 70px;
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

        .success-header {
            text-align: center;
            margin-bottom: 3rem;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 8px 32px rgba(44, 76, 117, 0.1);
        }

        .success-icon {
            font-size: 4rem;
            color: #27ae60;
            margin-bottom: 1rem;
            animation: checkmark 0.6s ease-in-out;
        }

        @keyframes checkmark {
            0% { transform: scale(0); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }

        .success-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3rem;
            color: #2c4c75;
            margin-bottom: 1rem;
        }

        .success-header p {
            font-size: 1.2rem;
            color: #666;
            margin-bottom: 1rem;
        }

        .order-number {
            font-size: 1.1rem;
            font-weight: 700;
            color: #4a90e2;
            background: rgba(74, 144, 226, 0.1);
            padding: 0.5rem 1rem;
            border-radius: 25px;
            display: inline-block;
        }

        .order-details {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 40px;
            margin-top: 3rem;
        }

        .order-info, .order-summary {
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

        .info-section {
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid #eee;
        }

        .info-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .info-section h3 {
            color: #2c4c75;
            margin-bottom: 1rem;
            font-size: 1.2rem;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            padding: 0.25rem 0;
        }

        .info-label {
            font-weight: 600;
            color: #666;
        }

        .info-value {
            color: #333;
            text-align: right;
            flex: 1;
            margin-left: 1rem;
        }

        .order-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #eee;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .item-details {
            flex: 1;
        }

        .item-name {
            font-weight: 600;
            color: #2c4c75;
            margin-bottom: 0.25rem;
        }

        .item-quantity {
            color: #666;
            font-size: 0.9rem;
        }

        .item-price {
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

        .actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            flex-wrap: wrap;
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
            flex: 1;
            min-width: 200px;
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

        .status-badge {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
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
                width: 100%;\n                height: calc(100vh - 100px);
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
            .order-details {
                grid-template-columns: 1fr;
            }
            
            .actions {
                flex-direction: column;
            }
            
            .btn {
                flex: none;
                width: 100%;
            }
            
            .success-header h1 {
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
            
            .success-header {
                padding: 2rem 1.5rem;
            }
            
            .success-header h1 {
                font-size: 2rem;
            }
            
            .success-header p {
                font-size: 1rem;
            }
            
            .success-icon {
                font-size: 3rem;
            }
            
            .order-info, .order-summary {
                padding: 1.5rem;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
            
            .info-section h3 {
                font-size: 1.1rem;
            }
            
            .btn {
                min-width: auto;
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
            
            .success-header {
                padding: 1.5rem 1rem;
            }
            
            .success-header h1 {
                font-size: 1.75rem;
            }
            
            .success-header p {
                font-size: 0.95rem;
            }
            
            .success-icon {
                font-size: 2.5rem;
            }
            
            .order-number {
                font-size: 1rem;
                padding: 0.4rem 0.8rem;
            }
            
            .order-info, .order-summary {
                padding: 1rem;
                border-radius: 15px;
            }
            
            .section-title {
                font-size: 1.3rem;
            }
            
            .info-section h3 {
                font-size: 1rem;
            }
            
            .info-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.25rem;
            }
            
            .info-value {
                text-align: left;
                margin-left: 0;
            }
            
            .order-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .item-price {
                align-self: flex-end;
            }
            
            .btn {
                padding: 0.875rem 1.5rem;
                font-size: 0.95rem;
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
    <!-- ...existing HTML output... -->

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
        <!-- Success Header -->
        <div class="success-header">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1>Order Confirmed!</h1>
            <p>Thank you for your purchase. Your order has been successfully placed.</p>
            <div class="order-number">Order #<?php echo $order['order_id']; ?></div>
        </div>

        <!-- Order Details -->
        <div class="order-details">
            <!-- Order Information -->
            <div class="order-info">
                <h2 class="section-title">Order Information</h2>
                
                <!-- Customer Information -->
                <div class="info-section">
                    <h3>Customer Details</h3>
                    <div class="info-row">
                        <span class="info-label">Name:</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['customer_email']); ?></span>
                    </div>
                    <?php if (!empty($order['customer_phone'])): ?>
                    <div class="info-row">
                        <span class="info-label">Phone:</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['customer_phone']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Order Status -->
                <div class="info-section">
                    <h3>Order Status</h3>
                    <div class="info-row">
                        <span class="info-label">Status:</span>
                        <span class="info-value">
                            <span class="status-badge"><?php echo ucfirst($order['order_status']); ?></span>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Order Date:</span>
                        <span class="info-value"><?php echo date('F j, Y \a\t g:i A', strtotime($order['order_date'])); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Payment Method:</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['payment_method']); ?></span>
                    </div>
                </div>

                <!-- Shipping Information -->
                <div class="info-section">
                    <h3>Shipping Address</h3>
                    <div class="info-row">
                        <span class="info-value"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></span>
                    </div>
                </div>

                <?php if (!empty($order['billing_address']) && $order['billing_address'] !== $order['shipping_address']): ?>
                <!-- Billing Information -->
                <div class="info-section">
                    <h3>Billing Address</h3>
                    <div class="info-row">
                        <span class="info-value"><?php echo nl2br(htmlspecialchars($order['billing_address'])); ?></span>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Order Summary -->
            <div class="order-summary">
                <h2 class="section-title">Order Summary</h2>
                
                <!-- Order Items -->
                <div class="order-items">
                    <?php foreach ($order_items as $item): ?>
                        <div class="order-item">
                            <div class="item-details">
                                <div class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                <div class="item-quantity">Quantity: <?php echo $item['quantity']; ?> × $<?php echo number_format($item['unit_price'], 2); ?></div>
                            </div>
                            <div class="item-price">$<?php echo number_format($item['subtotal'], 2); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Totals -->
                <div class="summary-totals">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span>$<?php echo number_format($order['subtotal'], 2); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Shipping:</span>
                        <span>Free</span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Tax:</span>
                        <span>$<?php echo number_format($order['tax_amount'], 2); ?></span>
                    </div>
                    
                    <div class="summary-row total">
                        <span>Total:</span>
                        <span>$<?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="actions">
            <a href="product.php" class="btn btn-primary">
                <i class="fas fa-shopping-bag"></i>
                Continue Shopping
            </a>
            <button onclick="window.print()" class="btn btn-secondary">
                <i class="fas fa-print"></i>
                Print Order
            </button>
        </div>
    </div>

    <script>
        // Show success animation on page load
        document.addEventListener('DOMContentLoaded', function() {
            const successIcon = document.querySelector('.success-icon i');
            successIcon.style.animation = 'checkmark 0.6s ease-in-out';
            
            // Mobile Navigation Toggle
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
<?php
// Close the database connection after all output
try {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
} catch (mysqli_sql_exception $e) {
    error_log("Error closing database connection: " . $e->getMessage());
}
?>