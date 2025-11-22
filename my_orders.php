<?php
// my_orders.php: User's order history page
session_start();
if (!isset($_SESSION['loginid']) || $_SESSION['role'] !== 'User') {
    header('Location: signin.php');
    exit();
}
include 'db_connect.php';

$customer_name = $_SESSION['username'];
$loginid = $_SESSION['loginid'];
$orders = [];
$order_items_map = [];

// Fetch orders using loginid foreign key (simpler and more reliable)
$stmt = $conn->prepare("SELECT order_id, total_amount, order_status, order_date FROM orders WHERE loginid = ? ORDER BY order_date DESC");
$stmt->bind_param("i", $loginid);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}
$stmt->close();

// Fetch order items for all orders with product images
if (!empty($orders)) {
    $order_ids = array_column($orders, 'order_id');
    $order_ids_str = implode(',', array_map('intval', $order_ids));
    // Join with productdetails to get product images
    $items_result = $conn->query("SELECT oi.*, pd.image as product_image FROM order_items oi LEFT JOIN productdetails pd ON oi.product_id = pd.product_id WHERE oi.order_id IN ($order_ids_str) ORDER BY oi.order_id");
    while ($item = $items_result->fetch_assoc()) {
        $order_items_map[$item['order_id']][] = $item;
    }
}

// Get user image for navbar (before closing connection)
$user_image = '';
$user_name = $_SESSION['username'];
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
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Velvet Vogue</title>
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
            background: linear-gradient(135deg, #f9f7f0, #fffaf5); 
            color: #3a3a3a; 
            min-height: 100vh;
            padding-bottom: 2rem;
        }
        
        .navbar {
            width: 100%;
            background: rgba(255,255,255,0.7);
            box-shadow: 0 8px 32px rgba(44,76,117,0.10);
            padding: 0.7rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(12px);
            border-bottom: 1.5px solid rgba(44,76,117,0.08);
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1rem;
            gap: 0.5rem;
            flex-wrap: nowrap;
        }

        .nav-logo {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .nav-logo img {
            width: 64px;
            height: 64px;
            object-fit: contain;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(44,76,117,0.10);
        }

        .logo-text {
            font-family: 'Playfair Display', serif;
            font-size: 2.1rem;
            font-weight: 900;
            color: #2c4c75;
            letter-spacing: 1px;
            text-shadow: 0 2px 8px rgba(44,76,117,0.08);
            white-space: nowrap;
        }

        .nav-links {
            display: flex;
            gap: 0.8rem;
            align-items: center;
            background: rgba(255,255,255,0.5);
            border-radius: 18px;
            padding: 0.3rem 0.8rem;
            box-shadow: 0 2px 8px rgba(44,76,117,0.06);
            flex-wrap: nowrap;
        }

        .nav-links a {
            text-decoration: none;
            color: #2c4c75;
            font-weight: 600;
            padding: 0.5rem 0.8rem;
            border-radius: 18px;
            font-size: 1rem;
            letter-spacing: 0.2px;
            transition: all 0.25s cubic-bezier(.4,2,.3,1);
            display: flex;
            align-items: center;
            gap: 0.4rem;
            white-space: nowrap;
        }

        .nav-links a:hover, .nav-links a.active {
            color: #fff;
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            box-shadow: 0 4px 16px rgba(44,76,117,0.13);
            transform: translateY(-2px) scale(1.04);
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            padding: 0.5rem 0.9rem;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(.4,2,.3,1);
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.13);
            font-size: 1rem;
            text-decoration: none;
            white-space: nowrap;
        }

        .user-profile:hover {
            transform: translateY(-2px) scale(1.04);
            box-shadow: 0 8px 24px rgba(44, 76, 117, 0.18);
        }

        .user-profile-image {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            object-fit: cover;
            border: 2.5px solid #fff;
            box-shadow: 0 2px 8px rgba(44,76,117,0.10);
        }

        .user-profile-placeholder {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #fff;
            color: #2c4c75;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.1rem;
            box-shadow: 0 2px 8px rgba(44,76,117,0.10);
        }

        .logout-btn {
            background: #e74c3c;
            color: white !important;
            padding: 0.5rem 1rem !important;
            border-radius: 25px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        /* Hamburger Menu */
        .hamburger {
            display: none;
            flex-direction: column;
            cursor: pointer;
            padding: 0.5rem;
            background: rgba(255,255,255,0.5);
            border-radius: 8px;
            gap: 5px;
            transition: all 0.3s ease;
        }

        .hamburger span {
            width: 25px;
            height: 3px;
            background: #2c4c75;
            border-radius: 3px;
            transition: all 0.3s ease;
        }

        .hamburger.active span:nth-child(1) {
            transform: rotate(45deg) translate(8px, 8px);
        }

        .hamburger.active span:nth-child(2) {
            opacity: 0;
        }

        .hamburger.active span:nth-child(3) {
            transform: rotate(-45deg) translate(7px, -7px);
        }

        .nav-text {
            display: inline;
        }
        
        .container {
            max-width: 1300px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(0,0,0,0.08);
        }
        
        h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            color: #2c4c75;
            font-weight: 700;
        }
        
        .orders-container {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .order-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.06);
            padding: 1.8rem;
            transition: all 0.3s ease;
            border: 1px solid rgba(0,0,0,0.05);
        }
        
        .order-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            margin-bottom: 1.2rem;
        }
        
        .order-id {
            font-size: 1.2rem;
            font-weight: 600;
            color: #2c4c75;
        }
        
        .order-date {
            font-size: 0.95rem;
            color: #7f8c8d;
        }
        
        .order-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
        }
        
        .detail-label {
            font-size: 0.85rem;
            color: #7f8c8d;
            margin-bottom: 0.3rem;
        }
        
        .detail-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2c4c75;
        }
        
        .order-status {
            display: inline-block;
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .order-status.pending {
            background: rgba(230, 126, 34, 0.15);
            color: #e67e22;
        }
        
        .order-status.completed {
            background: rgba(39, 174, 96, 0.15);
            color: #27ae60;
        }
        
        .order-status.cancelled {
            background: rgba(192, 57, 43, 0.15);
            color: #c0392b;
        }
        
        .products-section h3 {
            font-size: 1.2rem;
            margin-bottom: 1rem;
            color: #2c4c75;
            font-weight: 600;
        }
        
        .products-list {
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
        }
        
        .product-item {
            display: flex;
            justify-content: space-between;
            padding: 0.8rem 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        
        .product-item:last-child {
            border-bottom: none;
        }
        
        .product-info {
            display: flex;
            flex-direction: column;
        }
        
        .product-name {
            font-weight: 500;
            color: #2c4c75;
        }
        
        .product-quantity {
            font-size: 0.9rem;
            color: #7f8c8d;
        }
        
        .product-price {
            font-weight: 600;
            color: #2c4c75;
        }
        
        /* Product Image Styles */
        .product-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid rgba(44, 76, 117, 0.2);
            margin-right: 15px;
            vertical-align: middle;
        }
        
        .product-info-container {
            display: flex;
            align-items: center;
        }
        
        .no-orders {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 16px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.06);
        }
        
        .no-orders i {
            font-size: 3rem;
            color: #8e6c88;
            margin-bottom: 1rem;
        }
        
        .no-orders p {
            font-size: 1.2rem;
            color: #7f8c8d;
        }
        
        /* Mobile Menu Toggle */
        .mobile-menu-toggle {
            display: none;
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            border: none;
            padding: 0.6rem 1rem;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1.2rem;
            transition: all 0.3s ease;
        }

        .mobile-menu-toggle:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(44, 76, 117, 0.3);
        }

        @media (max-width: 1200px) and (min-width: 769px) {
            .nav-container {
                max-width: 100%;
                padding: 0 1rem;
                gap: 0.3rem;
                justify-content: space-between;
            }

            .nav-links {
                gap: 0.4rem;
                padding: 0.3rem 0.5rem;
                flex: 1;
                justify-content: flex-end;
            }

            .nav-links a {
                padding: 0.5rem 0.5rem;
                font-size: 0.9rem;
            }

            .user-profile {
                padding: 0.5rem 0.6rem;
                font-size: 0.9rem;
                gap: 0.4rem;
            }

            .logout-btn {
                padding: 0.5rem 0.6rem !important;
            }

            .logo-text {
                font-size: 1.8rem;
            }
        }

        @media (max-width: 900px) and (min-width: 769px) {
            .nav-text {
                display: none;
            }
        }

        @media (max-width: 768px) {
            .hamburger {
                display: flex;
            }

            .nav-container {
                flex-wrap: nowrap;
                padding: 0.8rem;
            }

            .nav-logo img {
                width: 50px;
                height: 50px;
            }

            .logo-text {
                font-size: 1.5rem;
            }

            .nav-links {
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                flex-direction: column;
                width: 100%;
                gap: 0;
                padding: 0;
                background: rgba(255,255,255,0.98);
                backdrop-filter: blur(12px);
                box-shadow: 0 8px 32px rgba(44,76,117,0.15);
                border-radius: 0;
                max-height: 0;
                overflow: hidden;
                transition: max-height 0.3s ease-in-out;
            }

            .nav-links.active {
                max-height: 500px;
                padding: 1rem 0;
            }

            .nav-links a {
                width: 100%;
                padding: 1rem 1.5rem;
                font-size: 1rem;
                border-radius: 0;
                justify-content: flex-start;
                border-bottom: 1px solid rgba(44,76,117,0.08);
            }

            .nav-links a:hover {
                transform: none;
                background: rgba(44,76,117,0.1);
            }

            .user-profile {
                width: 100%;
                padding: 1rem 1.5rem;
                font-size: 1rem;
                border-radius: 0;
                justify-content: flex-start;
                border-bottom: 1px solid rgba(44,76,117,0.08);
            }

            .logout-btn {
                width: 100%;
                padding: 1rem 1.5rem !important;
                border-radius: 0 !important;
                text-align: left;
                justify-content: flex-start;
                display: flex !important;
            }

            .nav-text {
                display: inline;
            }
            
            .container {
                padding: 0 1rem;
                margin: 1.5rem auto;
            }

            h1 {
                font-size: 1.8rem;
            }

            .page-header {
                margin-bottom: 1.5rem;
            }
            
            .order-card {
                padding: 1.2rem;
            }
            
            .order-details {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .order-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }

            .order-id {
                font-size: 1.1rem;
            }

            .product-image {
                width: 50px;
                height: 50px;
                margin-right: 10px;
            }

            .product-item {
                flex-direction: column;
                gap: 0.8rem;
                align-items: flex-start;
            }

            .product-price {
                align-self: flex-end;
            }
        }

        @media (max-width: 480px) {
            .navbar {
                padding: 0.5rem 0;
            }

            .nav-container {
                padding: 0.5rem 1rem;
            }

            .nav-logo img {
                width: 40px;
                height: 40px;
            }

            .logo-text {
                font-size: 1.3rem;
            }

            .hamburger {
                padding: 0.4rem;
            }

            .hamburger span {
                width: 22px;
                height: 2.5px;
            }

            .container {
                padding: 0 0.8rem;
                margin: 1rem auto;
            }

            h1 {
                font-size: 1.5rem;
            }

            .order-card {
                padding: 1rem;
                border-radius: 12px;
            }

            .order-id {
                font-size: 1rem;
            }

            .order-date {
                font-size: 0.85rem;
            }

            .detail-label {
                font-size: 0.8rem;
            }

            .detail-value {
                font-size: 1rem;
            }

            .products-section h3 {
                font-size: 1.1rem;
            }

            .product-image {
                width: 45px;
                height: 45px;
            }

            .product-name {
                font-size: 0.9rem;
            }

            .product-quantity {
                font-size: 0.8rem;
            }

            .product-price {
                font-size: 0.95rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <img src="pictures/V-removebg-preview.png" alt="Velvet Vogue Logo">
                <span class="logo-text">Velvet Vogue</span>
            </div>
            <div class="hamburger" id="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
            <div class="nav-links" id="navLinks">
                <a href="home.php">Home</a>
                <a href="about.php">About</a>
                <a href="product.php">Products</a>
                <a href="contact.php">Contact</a>
                <?php if (isset($_SESSION['loginid']) && isset($_SESSION['role'])): ?>
                <a href="cart.php">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="nav-text">Cart</span>
                </a>
                <a href="my_orders.php" class="active">
                    <i class="fas fa-box"></i>
                    <span class="nav-text">My Orders</span>
                </a>
                <?php endif; ?>
                <a href="user_profile.php" class="user-profile">
                    <?php if (!empty($user_image) && file_exists($user_image)): ?>
                        <img src="<?php echo htmlspecialchars($user_image); ?>" alt="Profile" class="user-profile-image">
                    <?php else: ?>
                        <div class="user-profile-placeholder">
                            <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    <span><?php echo htmlspecialchars($user_name); ?></span>
                </a>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="page-header">
            <h1>My Orders</h1>
        </div>
        
        <div class="orders-container">
            <?php if (empty($orders)): ?>
                <div class="no-orders">
                    <i class="fas fa-box-open"></i>
                    <p>You haven't placed any orders yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div class="order-id">Order #<?php echo $order['order_id']; ?></div>
                            <div class="order-date"><?php echo date('M j, Y', strtotime($order['order_date'])); ?></div>
                        </div>
                        <div class="order-details">
                            <div class="detail-item">
                                <span class="detail-label">Total Amount</span>
                                <span class="detail-value">$<?php echo number_format($order['total_amount'], 2); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Status</span>
                                <span class="order-status <?php echo strtolower($order['order_status']); ?>">
                                    <?php echo ucfirst($order['order_status']); ?>
                                </span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Order Date</span>
                                <span class="detail-value"><?php echo date('M j, Y', strtotime($order['order_date'])); ?></span>
                            </div>
                        </div>
                        <div class="products-section">
                            <h3>Products</h3>
                            <div class="products-list">
                                <?php if (!empty($order_items_map[$order['order_id']])): ?>
                                    <?php foreach ($order_items_map[$order['order_id']] as $item): ?>
                                        <div class="product-item">
                                            <div class="product-info-container">
                                                <?php if (!empty($item['product_image']) && file_exists($item['product_image'])): ?>
                                                    <img src="<?php echo htmlspecialchars($item['product_image']); ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>" class="product-image">
                                                <?php else: ?>
                                                    <div class="product-image" style="background-color: #f0f0f0; display: flex; align-items: center; justify-content: center; color: #666; font-size: 12px;">
                                                        No Image
                                                    </div>
                                                <?php endif; ?>
                                                <div class="product-info">
                                                    <span class="product-name"><?php echo htmlspecialchars($item['product_name']); ?></span>
                                                    <span class="product-quantity">Quantity: <?php echo $item['quantity']; ?></span>
                                                </div>
                                            </div>
                                            <div class="product-price">
                                                <?php 
                                                // Check if unit_price is available and not null
                                                if (isset($item['unit_price']) && $item['unit_price'] !== null && $item['unit_price'] !== '') {
                                                    echo '$' . number_format($item['unit_price'], 2);
                                                } else {
                                                    echo 'Price not available';
                                                }
                                                ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="product-item">
                                        <div class="product-info">
                                            <span class="product-name">No products found</span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Hamburger menu toggle
            const hamburger = document.getElementById('hamburger');
            const navLinks = document.getElementById('navLinks');
            
            if (hamburger && navLinks) {
                hamburger.addEventListener('click', function() {
                    hamburger.classList.toggle('active');
                    navLinks.classList.toggle('active');
                });

                // Close menu when clicking on a link
                const links = navLinks.querySelectorAll('a');
                links.forEach(link => {
                    link.addEventListener('click', function() {
                        hamburger.classList.remove('active');
                        navLinks.classList.remove('active');
                    });
                });

                // Close menu when clicking outside
                document.addEventListener('click', function(event) {
                    const isClickInsideNav = navLinks.contains(event.target);
                    const isClickOnHamburger = hamburger.contains(event.target);
                    
                    if (!isClickInsideNav && !isClickOnHamburger && navLinks.classList.contains('active')) {
                        hamburger.classList.remove('active');
                        navLinks.classList.remove('active');
                    }
                });
            }
        });
    </script>
</body>
</html>