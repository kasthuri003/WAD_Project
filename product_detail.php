<?php
// product_detail.php: Display detailed product information
session_start();
// Enable mysqli error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

include 'db_connect.php';
include 'nav_helper.php';

$product = null;
$related_products = [];
$error_message = '';

// Get product ID from URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id <= 0) {
    $error_message = "Invalid product ID.";
} else {
    try {
        // Fetch product details with category and subcategory information
        $product_sql = "SELECT p.product_id, p.name, p.description, p.price, p.image, p.sizes,
                               s.name as subcategory_name, s.subcategory_id,
                               c.name as category_name, c.category_id
                        FROM productdetails p 
                        LEFT JOIN subcategorydetails s ON p.subcategory_id = s.subcategory_id
                        LEFT JOIN categorydetails c ON s.category_id = c.category_id
                        WHERE p.product_id = ?";
        
        $stmt = $conn->prepare($product_sql);
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows === 1) {
            $product = $result->fetch_assoc();
        } else {
            $error_message = "Product not found.";
        }
        $stmt->close();
        
        // Fetch related products from the same subcategory (if product exists)
        if ($product && !empty($product['subcategory_id'])) {
            $related_sql = "SELECT p.product_id, p.name, p.price, p.image
                           FROM productdetails p 
                           WHERE p.subcategory_id = ? AND p.product_id != ?
                           LIMIT 4";
            
            $stmt2 = $conn->prepare($related_sql);
            $stmt2->bind_param("ii", $product['subcategory_id'], $product_id);
            $stmt2->execute();
            $related_result = $stmt2->get_result();
            
            if ($related_result && $related_result->num_rows > 0) {
                while ($row = $related_result->fetch_assoc()) {
                    $related_products[] = $row;
                }
            }
            $stmt2->close();
        }
        
    } catch (mysqli_sql_exception $e) {
        error_log("Database error in product_detail.php: " . $e->getMessage());
        $error_message = "Unable to load product details. Please try again later.";
    } catch (Exception $e) {
        error_log("Error in product_detail.php: " . $e->getMessage());
        $error_message = "An error occurred while loading product details.";
    }
}

// Note: Keep database connection open for navigation functions
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product ? htmlspecialchars($product['name']) . ' - ' : ''; ?>Velvet Vogue</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Gap between navbar and product detail card for this page only */
        .navbar + .breadcrumb,
        .navbar + .container,
        .navbar + .breadcrumb + .container {
            margin-top: 140px;
        }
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

        /* Breadcrumb */
        .breadcrumb {
            background: rgba(255, 255, 255, 0.8);
            padding: 1rem 0;
            margin-bottom: 2rem;
        }

        .breadcrumb-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        .breadcrumb-nav {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #666;
            font-size: 0.9rem;
        }

        .breadcrumb-nav a {
            color: #2c4c75;
            text-decoration: none;
            transition: color 0.3s;
        }

        .breadcrumb-nav a:hover {
            color: #4a90e2;
        }

        .breadcrumb-separator {
            color: #999;
        }

        /* Main Content */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px 40px;
        }

        /* Error Message */
        .error-container {
            text-align: center;
            padding: 4rem 2rem;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 20px;
            margin: 2rem 0;
        }

        .error-message {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            text-align: center;
            box-shadow: 0 8px 25px rgba(231, 76, 60, 0.4);
        }

        /* Product Detail Layout */
        .product-detail {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(44, 76, 117, 0.1);
            margin-bottom: 3rem;
        }

        .product-main {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            padding: 3rem;
        }

        /* Product Image */
        .product-image-section {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .main-image {
            width: 100%;
            height: 500px;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .main-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            transition: transform 0.3s ease;
            background: #f8f8f8;
        }

        .main-image:hover img {
            transform: scale(1.05);
        }

        /* Product Info */
        .product-info-section {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .product-category-badge {
            display: inline-block;
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            align-self: flex-start;
        }

        .product-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            color: #2c4c75;
            font-weight: 700;
            line-height: 1.2;
            margin: 0;
        }

        .product-price {
            font-size: 2rem;
            font-weight: 700;
            color: #2c4c75;
            margin: 1rem 0;
        }

        .product-description {
            color: #666;
            font-size: 1.1rem;
            line-height: 1.7;
            margin: 1rem 0;
        }

        .product-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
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
        }

        .btn-primary {
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.3);
            flex: 1;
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

        /* Product Features */
        .product-features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin: 2rem 0;
            padding: 2rem;
            background: rgba(248, 231, 211, 0.3);
            border-radius: 15px;
        }

        .feature {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #2c4c75;
            font-weight: 500;
        }

        .feature i {
            color: #4a90e2;
            font-size: 1.2rem;
        }

        /* Related Products */
        .related-products {
            margin-top: 4rem;
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            color: #2c4c75;
            text-align: center;
            margin-bottom: 2rem;
        }

        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .related-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.1);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .related-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(44, 76, 117, 0.15);
        }

        .related-image {
            height: 200px;
            overflow: hidden;
        }

        .related-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .related-card:hover .related-image img {
            transform: scale(1.05);
        }

        .related-info {
            padding: 1rem;
        }

        .related-name {
            font-weight: 600;
            color: #2c4c75;
            margin-bottom: 0.5rem;
            font-size: 1rem;
        }

        .related-price {
            color: #4a90e2;
            font-weight: 700;
            font-size: 1.1rem;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .nav-toggle {
                display: flex;
            }
            
            .nav-links {
                position: fixed;
                top: 80px;
                left: -100%;
                width: 100%;
                height: calc(100vh - 80px);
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
            
            .cart-icon {
                margin: 1rem 0;
            }
            
            .user-profile {
                margin: 1rem 0;
                width: auto;
            }
            
            .login-btn {
                width: 80%;
                text-align: center;
            }
        }
        
        @media (max-width: 968px) {
            .product-main {
                grid-template-columns: 1fr;
                gap: 2rem;
                padding: 2rem;
            }
            
            .main-image {
                height: 400px;
            }
            
            .product-title {
                font-size: 2rem;
            }
            
            .product-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
        }

        @media (max-width: 768px) {
            .breadcrumb-container {
                padding: 0 1rem;
            }
            
            .breadcrumb-nav {
                font-size: 0.8rem;
                flex-wrap: wrap;
            }
            
            .container {
                padding: 0 15px 40px;
            }
            
            .product-main {
                padding: 1.5rem;
            }
            
            .main-image {
                height: 300px;
            }
            
            .product-title {
                font-size: 1.8rem;
            }
            
            .product-price {
                font-size: 1.5rem;
            }
            
            .product-features {
                grid-template-columns: 1fr;
                padding: 1rem;
            }
            
            .related-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
        }
        
        @media (max-width: 480px) {
            .navbar + .breadcrumb {
                margin-top: 100px;
            }
            
            .product-main {
                padding: 1rem;
            }
            
            .main-image {
                height: 250px;
            }
            
            .product-title {
                font-size: 1.5rem;
            }
            
            .product-category-badge {
                font-size: 0.75rem;
                padding: 0.4rem 0.8rem;
            }
            
            .product-description {
                font-size: 1rem;
            }
            
            .btn {
                padding: 0.8rem 1.5rem;
                font-size: 0.9rem;
            }
        }
        
        /* Mobile Navigation */
        body {
            margin: 0;
            padding: 0;
        }
        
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
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php
        // For registered users, use CartManager for cart count
        $cart_count = 0;
        try {
            if (isset($_SESSION['loginid']) && isset($_SESSION['role'])) {
                include_once 'cart_manager.php';
                $loginid = (int)$_SESSION['loginid'];
                $cart_manager = new CartManager($conn, $loginid);
                $cart_count = $cart_manager->getCartCount();
            } else {
                $cart_count = getCartCount($conn);
            }
        } catch (Exception $e) {
            error_log("Error getting cart count in product_detail.php: " . $e->getMessage());
            $cart_count = 0;
        }
        echo generateNavigation('product', $conn, $cart_count);
    ?>

    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <div class="breadcrumb-container">
            <nav class="breadcrumb-nav">
                <a href="home.php">Home</a>
                <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
                <a href="product.php">Products</a>
                <?php if ($product): ?>
                    <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
                    <?php if (!empty($product['category_name'])): ?>
                        <span><?php echo htmlspecialchars($product['category_name']); ?></span>
                        <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
                    <?php endif; ?>
                    <span><?php echo htmlspecialchars($product['name']); ?></span>
                <?php endif; ?>
            </nav>
        </div>
    </div>

    <div class="container">
        <?php if ($error_message): ?>
            <div class="error-container">
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
                <a href="product.php" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i>
                    Back to Products
                </a>
            </div>
        <?php elseif ($product): ?>
            <!-- Product Detail -->
            <div class="product-detail">
                <div class="product-main">
                    <!-- Product Image -->
                    <div class="product-image-section">
                        <div class="main-image">
                            <?php if (!empty($product['image']) && file_exists($product['image'])): ?>
                                <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php else: ?>
                                <img src="pictures/placeholder-product.jpg" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Product Info -->
                    <div class="product-info-section">
                        <?php if (!empty($product['category_name'])): ?>
                            <div class="product-category-badge">
                                <?php echo htmlspecialchars($product['category_name']); ?>
                                <?php if (!empty($product['subcategory_name'])): ?>
                                    - <?php echo htmlspecialchars($product['subcategory_name']); ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        
                        <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                        
                        <div class="product-price">$<?php echo number_format($product['price'], 2); ?></div>
                        
                        <div class="product-description">
                            <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                        </div>
                        
                        <div class="product-features">
                            <div class="feature">
                                <i class="fas fa-truck"></i>
                                <span>Free Shipping</span>
                            </div>
                            <div class="feature">
                                <i class="fas fa-undo"></i>
                                <span>Easy Returns</span>
                            </div>
                            <div class="feature">
                                <i class="fas fa-shield-alt"></i>
                                <span>Secure Payment</span>
                            </div>
                            <div class="feature">
                                <i class="fas fa-headset"></i>
                                <span>24/7 Support</span>
                            </div>
                        </div>
                        
                        <?php
                            // List of items that should NOT have size selection
                            $no_size_keywords = ['saree','sari','dupatta','shawl','scarf','tie','belt','cap','hat'];
                            
                            // List of wearable categories/subcategories that SHOULD have size selection
                            $wearable_keywords = ['shirt','t-shirt','jean','denim','dennim','lehenga','frock','blouse','kurta','pant','trouser','skirt','top','dress','salwar','churidar','jacket','shorts'];
                            
                            $cat = strtolower(trim($product['category_name'] ?? ''));
                            $subcat = strtolower(trim($product['subcategory_name'] ?? ''));
                            $prod_name = strtolower(trim($product['name'] ?? ''));
                            
                            // First check if it's in the no-size list (items that should NOT have sizes)
                            $show_size_selection = true;
                            foreach ($no_size_keywords as $kw) {
                                if (stripos($cat, $kw) !== false || stripos($subcat, $kw) !== false || stripos($prod_name, $kw) !== false) {
                                    $show_size_selection = false;
                                    break;
                                }
                            }
                            
                            // If not excluded, check if it's in the wearable list (items that SHOULD have sizes)
                            if ($show_size_selection) {
                                $show_size_selection = false; // Reset to false - default is no sizes
                                foreach ($wearable_keywords as $kw) {
                                    if (stripos($cat, $kw) !== false || stripos($subcat, $kw) !== false || stripos($prod_name, $kw) !== false) {
                                        $show_size_selection = true;
                                        break;
                                    }
                                }
                            }
                        ?>
                        
                        <?php if ($show_size_selection): ?>
                        <?php
                            // Get available sizes for this product from database
                            $all_sizes = ['S','M','L','XL','2XL','3XL'];
                            $available_sizes = [];
                            if (!empty($product['sizes']) && $product['sizes'] !== 'NULL') {
                                $sizes_val = trim($product['sizes']);
                                if ($sizes_val !== '' && strtolower($sizes_val) !== 'null') {
                                    $available_sizes = array_map('trim', explode(',', $sizes_val));
                                    $available_sizes = array_filter($available_sizes);
                                }
                            }
                            
                            // If no sizes specified in database, show all sizes
                            if (empty($available_sizes)) {
                                $available_sizes = $all_sizes;
                            }
                        ?>
                        <?php if (!empty($available_sizes)): ?>
                        <div class="product-size-select" style="margin: 1rem 0;">
                            <label style="font-weight:600; color:#2c4c75; display: block; margin-bottom: 8px;">Select Size:</label>
                            <div class="size-checkboxes" style="display: flex; flex-wrap: wrap; gap: 8px;">
                                <?php foreach ($all_sizes as $size): ?>
                                    <?php if (in_array($size, $available_sizes)): ?>
                                    <label style="display: flex; align-items: center; gap: 4px; padding: 8px 16px; border: 1px solid #ddd; border-radius: 6px; cursor: pointer; background: #fff; transition: all 0.2s;" onclick="event.stopPropagation();">
                                        <input type="radio" name="size_<?php echo $product['product_id']; ?>" value="<?php echo $size; ?>" style="margin: 0;" onclick="event.stopPropagation();">
                                        <span style="font-size: 14px; font-weight: 500;"><?php echo $size; ?></span>
                                    </label>
                                    <?php else: ?>
                                    <label style="display: flex; align-items: center; gap: 4px; padding: 8px 16px; border: 1px solid #ccc; border-radius: 6px; cursor: not-allowed; background: #f5f5f5; opacity: 0.6;" onclick="event.stopPropagation();">
                                        <input type="radio" name="size_<?php echo $product['product_id']; ?>" value="<?php echo $size; ?>" style="margin: 0;" disabled onclick="event.stopPropagation();">
                                        <span style="font-size: 14px; font-weight: 500; color: #999;"><?php echo $size; ?></span>
                                    </label>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php endif; ?>
                        
                        <div class="product-actions">
                            <button class="btn btn-primary" onclick="addToCart(<?php echo $product['product_id']; ?>)">
                                <i class="fas fa-shopping-cart"></i>
                                Add to Cart
                            </button>
                            <a href="product.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i>
                                Back to Products
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Related Products -->
            <?php if (!empty($related_products)): ?>
                <div class="related-products">
                    <h2 class="section-title">Related Products</h2>
                    <div class="related-grid">
                        <?php foreach ($related_products as $related): ?>
                            <div class="related-card" onclick="viewProduct(<?php echo $related['product_id']; ?>)">
                                <div class="related-image">
                                    <?php if (!empty($related['image']) && file_exists($related['image'])): ?>
                                        <img src="<?php echo htmlspecialchars($related['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($related['name']); ?>">
                                    <?php else: ?>
                                        <img src="pictures/placeholder-product.jpg" 
                                             alt="<?php echo htmlspecialchars($related['name']); ?>">
                                    <?php endif; ?>
                                </div>
                                <div class="related-info">
                                    <div class="related-name"><?php echo htmlspecialchars($related['name']); ?></div>
                                    <div class="related-price">$<?php echo number_format($related['price'], 2); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script>
        // Add to cart functionality
        function addToCart(productId, quantity = 1) {
            const formData = new FormData();
            formData.append('product_id', productId);
            formData.append('quantity', quantity);
            
            // Get selected size
            const sizeRadios = document.querySelectorAll('input[name="size_' + productId + '"]:not([disabled])');
            let selectedSize = null;
            sizeRadios.forEach(radio => {
                if (radio.checked) {
                    selectedSize = radio.value;
                }
            });
            
            // Check if size selection is available and required
            if (sizeRadios.length > 0 && !selectedSize) {
                showNotification('⚠️ Please select a size before adding to cart.', 'error');
                // Highlight the size selection area for this specific product
                if (sizeRadios.length > 0) {
                    const firstRadio = sizeRadios[0];
                    const sizeSection = firstRadio.closest('.product-size-select');
                    if (sizeSection) {
                        sizeSection.style.border = '2px solid #e74c3c';
                        sizeSection.style.padding = '10px';
                        sizeSection.style.borderRadius = '8px';
                        setTimeout(() => {
                            sizeSection.style.border = '';
                            sizeSection.style.padding = '';
                        }, 2000);
                    }
                }
                return;
            }
            
            if (selectedSize) {
                formData.append('size', selectedSize);
            }
            
            fetch('add_to_cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show success message
                    showNotification(data.message, 'success');
                    
                    // Update cart count if cart icon exists
                    updateCartCount(data.cart_count);
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error adding product to cart', 'error');
            });
        }
        
        // Show size not available message
        function showSizeNotAvailable(size) {
            showNotification('This size (' + size + ') is not available for this product.', 'error');
        }
        
        // Show notification
        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 1rem 2rem;
                border-radius: 10px;
                color: white;
                font-weight: 600;
                z-index: 10000;
                box-shadow: 0 4px 15px rgba(0,0,0,0.3);
                animation: slideIn 0.3s ease;
            `;
            
            if (type === 'success') {
                notification.style.background = 'linear-gradient(135deg, #27ae60, #2ecc71)';
            } else {
                notification.style.background = 'linear-gradient(135deg, #e74c3c, #c0392b)';
            }
            
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i>
                ${message}
                <button onclick="this.parentElement.remove()" style="
                    background: none;
                    border: none;
                    color: white;
                    margin-left: 1rem;
                    cursor: pointer;
                    font-size: 1.2rem;
                ">×</button>
            `;
            
            document.body.appendChild(notification);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 5000);
        }
        
        // Update cart count
        function updateCartCount(count) {
            const cartIcon = document.querySelector('.cart-count');
            if (cartIcon) {
                cartIcon.textContent = count;
                cartIcon.style.display = count > 0 ? 'block' : 'none';
            }
        }
        
        // View product detail
        function viewProduct(productId) {
            window.location.href = `product_detail.php?id=${productId}`;
        }
        
        // Add CSS for notification animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideIn {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
        `;
        document.head.appendChild(style);
        
        // Load current cart count on page load
        fetch('get_cart_count.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateCartCount(data.cart_count);
            }
        })
        .catch(error => console.error('Error loading cart count:', error));
        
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

<?php
// Close database connection after all navigation functions are completed
try {
    $conn->close();
} catch (mysqli_sql_exception $e) {
    error_log("Error closing database connection: " . $e->getMessage());
}
?>