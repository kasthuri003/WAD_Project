<?php
// product.php: Display products for public viewing

// Start session and enable error reporting
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Comprehensive URL parameter validation and cleanup
function validateAndCleanURL() {
    $redirectNeeded = false;
    $cleanParams = [];
    
    // Check and validate category parameter
    if (isset($_GET['category'])) {
        $category = $_GET['category'];
        if ($category === 'null' || $category === '' || $category === 'undefined' || !is_numeric($category) || $category <= 0) {
            $redirectNeeded = true;
        } else {
            $cleanParams['category'] = (int)$category;
        }
    }
    
    // Check and validate subcategory parameter
    if (isset($_GET['subcategory'])) {
        $subcategory = $_GET['subcategory'];
        if ($subcategory === 'null' || $subcategory === '' || $subcategory === 'undefined' || !is_numeric($subcategory) || $subcategory <= 0) {
            $redirectNeeded = true;
        } else {
            $cleanParams['subcategory'] = (int)$subcategory;
        }
    }
    
    // Check and validate search parameter
    if (isset($_GET['search'])) {
        $search = trim($_GET['search']);
        if ($search !== '' && $search !== 'null' && $search !== 'undefined') {
            $cleanParams['search'] = $search;
        }
    }
    
    // Redirect with clean parameters if needed
    if ($redirectNeeded) {
        $queryString = http_build_query($cleanParams);
        $redirectURL = 'product.php' . ($queryString ? '?' . $queryString : '');
        header('Location: ' . $redirectURL);
        exit();
    }
}

// Validate URL parameters
validateAndCleanURL();


include 'db_connect.php';
include 'nav_helper.php';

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
    error_log("Error getting cart count in product.php: " . $e->getMessage());
    $cart_count = 0;
}

$products = [];
$categories = [];
$subcategories = [];
$selected_category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$selected_subcategory = isset($_GET['subcategory']) ? (int)$_GET['subcategory'] : 0;
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    // Fetch all categories for filter
    $category_sql = "SELECT category_id, name FROM categorydetails ORDER BY name";
    $category_result = $conn->query($category_sql);
    if ($category_result && $category_result->num_rows > 0) {
        while ($row = $category_result->fetch_assoc()) {
            $categories[] = $row;
        }
    }
    
    // Fetch all subcategories for dynamic filtering
    $subcategory_sql = "SELECT s.subcategory_id, s.name, s.category_id, c.name as category_name 
                        FROM subcategorydetails s 
                        LEFT JOIN categorydetails c ON s.category_id = c.category_id 
                        ORDER BY c.name, s.name";
    $subcategory_result = $conn->query($subcategory_sql);
    if ($subcategory_result && $subcategory_result->num_rows > 0) {
        while ($row = $subcategory_result->fetch_assoc()) {
            $subcategories[] = $row;
        }
    }

    // Build the products query with filtering
    $products_sql = "SELECT p.product_id, p.name, p.description, p.price, p.image, p.sizes,
                            s.name as subcategory_name, c.name as category_name,
                            c.category_id, s.subcategory_id
                     FROM productdetails p 
                     LEFT JOIN subcategorydetails s ON p.subcategory_id = s.subcategory_id
                     LEFT JOIN categorydetails c ON s.category_id = c.category_id
                     WHERE 1=1";
    
    $params = [];
    $types = "";
    
    // Add category filter
    if ($selected_category > 0) {
        $products_sql .= " AND c.category_id = ?";
        $params[] = $selected_category;
        $types .= "i";
    }
    
    // Add subcategory filter
    if ($selected_subcategory > 0) {
        $products_sql .= " AND s.subcategory_id = ?";
        $params[] = $selected_subcategory;
        $types .= "i";
    }
    
    // Add search filter
    if (!empty($search_query)) {
        $products_sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
        $search_param = "%{$search_query}%";
        $params[] = $search_param;
        $params[] = $search_param;
        $types .= "ss";
    }
    
    $products_sql .= " ORDER BY p.name";
    
    // Prepare and execute the query
    if (!empty($params)) {
        $stmt = $conn->prepare($products_sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $products_result = $stmt->get_result();
    } else {
        $products_result = $conn->query($products_sql);
    }
    
    if ($products_result && $products_result->num_rows > 0) {
        while ($row = $products_result->fetch_assoc()) {
            $products[] = $row;
        }
    }
    
    if (isset($stmt)) {
        $stmt->close();
    }
    
} catch (mysqli_sql_exception $e) {
    error_log("Database error in product.php: " . $e->getMessage());
    $error_message = "Unable to load products. Please try again later.";
} catch (Exception $e) {
    error_log("Error in product.php: " . $e->getMessage());
    $error_message = "An error occurred while loading products.";
}

// Note: Keep database connection open for navigation functions
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Velvet Vogue</title>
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

        /* Main Content */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
            margin-top: 120px;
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

        .page-header p {
            font-size: 1.2rem;
            color: #666;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Filters Section */
        .filters-section {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 2rem;
            border-radius: 20px;
            margin-bottom: 3rem;
            box-shadow: 0 8px 32px rgba(44, 76, 117, 0.1);
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-group label {
            font-weight: 600;
            color: #2c4c75;
        }

        .filter-group select,
        .filter-group input {
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .filter-group select:focus,
        .filter-group input:focus {
            outline: none;
            border-color: #4a90e2;
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
        }

        .filter-buttons {
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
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
        }

        /* Products Grid */
        .products-section {
            margin: 3rem 0;
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            color: #2c4c75;
            text-align: center;
            margin-bottom: 2rem;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 2rem;
        }

        .product-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(44, 76, 117, 0.1);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(44, 76, 117, 0.15);
        }

        .product-image {
            width: 100%;
            aspect-ratio: 1/1;
            background: #f8f8f8;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            aspect-ratio: 1/1;
            display: block;
            margin: 0 auto;
            transition: transform 0.3s ease;
            background: #fff;
        }

        .product-card:hover .product-image img {
            transform: scale(1.05);
        }

        .product-info {
            padding: 1.5rem;
        }

        .product-category {
            font-size: 0.9rem;
            color: #4a90e2;
            font-weight: 500;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .product-name {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            color: #2c4c75;
            margin-bottom: 0.5rem;
            font-weight: 700;
        }

        .product-description {
            color: #666;
            font-size: 0.95rem;
            line-height: 1.5;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .product-price {
            font-size: 1.4rem;
            font-weight: 700;
            color: #2c4c75;
            margin-bottom: 1rem;
        }

        .product-actions {
            display: flex;
            gap: 10px;
        }

        .btn-cart {
            flex: 1;
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-cart:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(44, 76, 117, 0.4);
        }

        /* No Products Message */
        .no-products {
            text-align: center;
            padding: 3rem 2rem;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            margin: 2rem 0;
        }

        .no-products i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 1rem;
        }

        .no-products h3 {
            font-family: 'Playfair Display', serif;
            color: #2c4c75;
            margin-bottom: 1rem;
        }

        .no-products p {
            color: #666;
        }

        /* Error Message */
        .error-message {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            text-align: center;
            box-shadow: 0 8px 25px rgba(231, 76, 60, 0.4);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .nav-container {
                padding: 0 1rem;
            }
            
            .container {
                padding: 20px 15px;
            }
            
            .page-header h1 {
                font-size: 2.5rem;
            }
            
            .filters-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-buttons {
                justify-content: center;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
                gap: 20px;
            }
        }

        /* Mobile Navigation Styles */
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
        
        @media (max-width: 1024px) {
            .nav-toggle {
                display: flex;
            }
            
            .nav-links {
                position: fixed;
                top: 120px;
                left: -100%;
                width: 100%;
                height: calc(100vh - 120px);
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
        
        @media (max-width: 768px) {
            .nav-container {
                padding: 0 1rem;
            }
            
            .container {
                padding: 140px 15px 20px 15px;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .page-header p {
                font-size: 1rem;
            }
            
            .filters-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-buttons {
                flex-direction: column;
            }
            
            .filter-buttons .btn {
                width: 100%;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .product-card {
                max-width: 100%;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 140px 10px 20px 10px;
            }
            
            .page-header h1 {
                font-size: 1.5rem;
            }
            
            .filters-section {
                padding: 1.5rem;
            }
            
            .product-image {
                height: 200px;
            }
            
            .product-name {
                font-size: 1.1rem;
            }
            
            .product-price {
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php echo generateNavigation('product', $conn, $cart_count); ?>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1>Our Products</h1>
            <p>Discover our exquisite collection of fashion items, carefully curated for the modern individual who values style and quality.</p>
        </div>

        <!-- Error Message -->
        <?php if (isset($error_message)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <!-- Filters Section -->
        <div class="filters-section">
            <form method="GET" action="product.php" id="filterForm">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label for="category">Category</label>
                        <select name="category" id="category" onchange="updateSubcategories()">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['category_id']; ?>" 
                                        <?php echo $selected_category == $category['category_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="subcategory">Subcategory</label>
                        <select name="subcategory" id="subcategory">
                            <option value="">All Subcategories</option>
                            <?php foreach ($subcategories as $subcategory): ?>
                                <option value="<?php echo $subcategory['subcategory_id']; ?>" 
                                        data-category="<?php echo $subcategory['category_id']; ?>"
                                        <?php echo $selected_subcategory == $subcategory['subcategory_id'] ? 'selected' : ''; ?>
                                        <?php echo ($selected_category > 0 && $selected_category != $subcategory['category_id']) ? 'style="display:none;"' : ''; ?>>
                                    <?php echo htmlspecialchars($subcategory['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="search">Search Products</label>
                        <input type="text" name="search" id="search" placeholder="Search by name or description..." 
                               value="<?php echo htmlspecialchars($search_query); ?>">
                    </div>
                    
                    <div class="filter-buttons">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                            Search
                        </button>
                        <a href="product.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i>
                            Clear
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Products Section -->
        <div class="products-section">
            <?php if (!empty($products)): ?>
                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card" onclick="viewProduct(<?php echo $product['product_id']; ?>)" style="cursor: pointer;">
                            <div class="product-image">
                                <?php if (!empty($product['image']) && file_exists($product['image'])): ?>
                                    <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <?php else: ?>
                                    <img src="pictures/placeholder-product.jpg" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <?php endif; ?>
                            </div>
                            <div class="product-info">
                                <div class="product-category">
                                    <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?>
                                    <?php if (!empty($product['subcategory_name'])): ?>
                                        - <?php echo htmlspecialchars($product['subcategory_name']); ?>
                                    <?php endif; ?>
                                </div>
                                <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                                <p class="product-description"><?php echo htmlspecialchars($product['description']); ?></p>
                                <div class="product-price">$<?php echo number_format($product['price'], 2); ?></div>
                                <?php
                                // List of items that should NOT have size selection
                                $no_size_keywords = ['saree','sari','dupatta','shawl','scarf','tie','belt','cap','hat'];
                                
                                // List of wearable categories/subcategories that SHOULD have size selection
                                $wearable_keywords = ['shirt','t-shirt','jean','denim','dennim','lehenga','frock','blouse','kurta','pant','trouser','skirt','top','dress','salwar','churidar','jacket','shorts'];
                                
                                $cat = strtolower(trim($product['category_name'] ?? ''));
                                $subcat = strtolower(trim($product['subcategory_name'] ?? ''));
                                $prod_name = strtolower(trim($product['name'] ?? ''));
                                
                                // First check if it's in the no-size list (items that should NOT have sizes)
                                $is_wearable = true;
                                foreach ($no_size_keywords as $kw) {
                                    if (stripos($cat, $kw) !== false || stripos($subcat, $kw) !== false || stripos($prod_name, $kw) !== false) {
                                        $is_wearable = false;
                                        break;
                                    }
                                }
                                
                                // If not excluded, check if it's in the wearable list (items that SHOULD have sizes)
                                if ($is_wearable) {
                                    $is_wearable = false; // Reset to false - default is no sizes
                                    foreach ($wearable_keywords as $kw) {
                                        if (stripos($cat, $kw) !== false || stripos($subcat, $kw) !== false || stripos($prod_name, $kw) !== false) {
                                            $is_wearable = true;
                                            break;
                                        }
                                    }
                                }
                                ?>
                                <?php if ($is_wearable): ?>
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
                                <div class="product-size-select" style="margin: 0.5rem 0 1rem 0;">
                                    <label style="font-weight:600; color:#2c4c75; display: block; margin-bottom: 8px;">Select Size:</label>
                                    <div class="size-checkboxes" style="display: flex; flex-wrap: wrap; gap: 8px;">
                                        <?php foreach ($all_sizes as $size): ?>
                                            <?php if (in_array($size, $available_sizes)): ?>
                                            <label style="display: flex; align-items: center; gap: 4px; padding: 6px 12px; border: 1px solid #ddd; border-radius: 6px; cursor: pointer; background: #fff; transition: all 0.2s;" onclick="event.stopPropagation();">
                                                <input type="radio" name="size_<?php echo $product['product_id']; ?>" value="<?php echo $size; ?>" style="margin: 0;" onclick="event.stopPropagation();">
                                                <span style="font-size: 14px; font-weight: 500;"><?php echo $size; ?></span>
                                            </label>
                                            <?php else: ?>
                                            <label style="display: flex; align-items: center; gap: 4px; padding: 6px 12px; border: 1px solid #ccc; border-radius: 6px; cursor: not-allowed; background: #f5f5f5; opacity: 0.6;" onclick="event.stopPropagation();">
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
                                    <button class="btn-cart" onclick="event.stopPropagation(); addToCart(<?php echo $product['product_id']; ?>, 1, <?php echo $is_wearable ? 'true' : 'false'; ?>)">
                                        <i class="fas fa-shopping-cart"></i>
                                        Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-products">
                    <i class="fas fa-search"></i>
                    <h3>No Products Found</h3>
                    <p>We couldn't find any products matching your criteria. Try adjusting your filters or search terms.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Add to cart functionality
        function addToCart(productId, quantity = 1, isWearable = false) {
            const formData = new FormData();
            formData.append('product_id', productId);
            formData.append('quantity', quantity);
            
            // Get selected size if wearable
            if (isWearable) {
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

        // Auto-submit form on category change and update subcategories
        function updateSubcategories() {
            const categorySelect = document.getElementById('category');
            const subcategorySelect = document.getElementById('subcategory');
            const selectedCategoryId = categorySelect.value;
            
            // Hide/show subcategories based on selected category
            const subcategoryOptions = subcategorySelect.querySelectorAll('option[data-category]');
            
            subcategoryOptions.forEach(option => {
                const optionCategoryId = option.getAttribute('data-category');
                if (selectedCategoryId === '' || optionCategoryId === selectedCategoryId) {
                    option.style.display = 'block';
                } else {
                    option.style.display = 'none';
                }
            });
            
            // Reset subcategory selection if current selection is not visible
            const currentSubcategoryOption = subcategorySelect.querySelector(`option[value="${subcategorySelect.value}"]`);
            if (currentSubcategoryOption && currentSubcategoryOption.style.display === 'none') {
                subcategorySelect.value = '';
            }
            
            // Auto-submit the form when category changes
            document.getElementById('filterForm').submit();
        }

        // Search on Enter key
        document.getElementById('search').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('filterForm').submit();
            }
        });
        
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
        
        // Handle browser back button navigation issues and URL validation
        window.addEventListener('popstate', function(event) {
            // Check if we're coming back to an invalid URL
            const currentUrl = window.location.href;
            const urlParams = new URLSearchParams(window.location.search);
            
            let hasInvalidParams = false;
            
            // Check for any invalid parameters
            if (
                urlParams.get('category') === 'null' || 
                urlParams.get('category') === 'undefined' || 
                urlParams.get('subcategory') === 'null' || 
                urlParams.get('subcategory') === 'undefined') {
                hasInvalidParams = true;
            }
            
            if (hasInvalidParams) {
                // Prevent going back to invalid state
                window.history.pushState(null, document.title, 'product.php');
                window.location.reload();
            }
        });
        
        // Prevent browser from caching invalid states
        window.addEventListener('beforeunload', function() {
            // Clear any invalid history entries
            if (window.history && window.history.replaceState) {
                window.history.replaceState(null, document.title, window.location.pathname + window.location.search);
            }
        });
        
        // Initialize subcategory filtering on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Clear invalid URL parameters on page load
            const urlParams = new URLSearchParams(window.location.search);
            let shouldRedirect = false;
            
            // Check for invalid category parameter
            if (urlParams.has('category')) {
                const categoryValue = urlParams.get('category');
                if (categoryValue === 'null' || categoryValue === '' || categoryValue === 'undefined') {
                    urlParams.delete('category');
                    shouldRedirect = true;
                }
            }
            
            // Check for invalid subcategory parameter
            if (urlParams.has('subcategory')) {
                const subcategoryValue = urlParams.get('subcategory');
                if (subcategoryValue === 'null' || subcategoryValue === '' || subcategoryValue === 'undefined') {
                    urlParams.delete('subcategory');
                    shouldRedirect = true;
                }
            }
            
            // Redirect with clean URL if needed
            if (shouldRedirect) {
                const newUrl = urlParams.toString() ? 
                    window.location.pathname + '?' + urlParams.toString() : 
                    window.location.pathname;
                window.history.replaceState({}, document.title, newUrl);
                window.location.reload();
                return;
            }
            
            // Set up initial subcategory visibility
            const categorySelect = document.getElementById('category');
            const subcategorySelect = document.getElementById('subcategory');
            const selectedCategoryId = categorySelect.value;
            
            if (selectedCategoryId) {
                const subcategoryOptions = subcategorySelect.querySelectorAll('option[data-category]');
                subcategoryOptions.forEach(option => {
                    const optionCategoryId = option.getAttribute('data-category');
                    if (optionCategoryId !== selectedCategoryId) {
                        option.style.display = 'none';
                    }
                });
            }
        });
        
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