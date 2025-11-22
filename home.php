<?php
// home.php: Home page with dynamic category links
session_start();

// Enable mysqli error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

include 'db_connect.php';
include 'nav_helper.php';

$categories = [];

try {
    // Fetch all categories for navigation
    $category_sql = "SELECT category_id, name FROM categorydetails ORDER BY name";
    $category_result = $conn->query($category_sql);
    if ($category_result && $category_result->num_rows > 0) {
        while ($row = $category_result->fetch_assoc()) {
            $categories[] = $row;
        }
    }
} catch (mysqli_sql_exception $e) {
    error_log("Database error in home.php: " . $e->getMessage());
}

// Note: Keep database connection open for navigation functions

// Map category names to home page categories
function getCategoryLink($displayName, $categories) {
    // Map display names to possible database category names (case-insensitive)
    $mappings = [
        "Women's Fashion" => ['women', "women's fashion", 'woman', 'ladies', 'female'],
        "Men's Fashion" => ['men', "men's fashion", 'man', 'mens', 'male'], 
        "Kids Collection" => ['kids', 'children', 'child', 'kids collection', 'kid'],
        "Accessories" => ['accessories', 'accessory'],
        "New Arrivals" => ['new arrivals', 'new', 'latest'],
        "Festival Collection" => ['festival', 'festival collection', 'festive']
    ];
    
    if (isset($mappings[$displayName])) {
        foreach ($categories as $category) {
            $categoryNameLower = strtolower(trim($category['name']));
            // Check if category name matches any of the mapped names
            foreach ($mappings[$displayName] as $mappedName) {
                if ($categoryNameLower === $mappedName || stripos($categoryNameLower, $mappedName) !== false) {
                    return "product.php?category=" . $category['category_id'];
                }
            }
        }
    }
    
    // Fallback to search
    $searchName = str_replace("'s Fashion", "", $displayName);
    $searchName = str_replace(" Collection", "", $searchName);
    return "product.php?search=" . urlencode($searchName);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Velvet Vogue - Premium Fashion Boutique</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Mobile Responsive Styles */
        body {
            margin: 0;
            padding: 0;
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Hero Section Mobile Optimization */
        .hero {
            margin: 0;
            padding: 0;
        }
        
        .hero-image {
            height: 100vh;
            min-height: 400px;
            margin: 0;
            padding: 0;
        }
        
        .hero-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        
        /* Fix navbar overlap */
        .navbar {
            position: fixed;
            top: 0;
            z-index: 1000;
        }
        
        /* Categories Grid */
        .categories {
            padding: 3rem 0;
        }
        
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
            padding: 0 1rem;
        }
        
        .category-card {
            min-width: 0;
            overflow: hidden;
        }
        
        .category-image {
            height: 250px;
            overflow: hidden;
        }
        
        .category-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        /* Features Grid */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
        }
        
        /* Footer Grid */
        .footer-content {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
        }
        
        /* Newsletter Form */
        .newsletter-form {
            display: flex;
            gap: 1rem;
            max-width: 600px;
            margin: 0 auto;
            flex-wrap: wrap;
        }
        
        .newsletter-form input[type="email"] {
            flex: 1;
            min-width: 250px;
        }
        
        /* Tablet Responsive (max-width: 1024px) */
        @media (max-width: 1024px) {
            .container {
                padding: 0 16px;
            }
            
            .categories-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1.5rem;
            }
            
            .features-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1.5rem;
            }
            
            .footer-content {
                grid-template-columns: repeat(2, 1fr);
                gap: 1.5rem;
            }
            
            .hero-image {
                height: 70vh;
                min-height: 350px;
            }
        }
        
        /* Mobile Landscape (max-width: 768px) */
        @media (max-width: 768px) {
            .hero {
                margin: 0;
                padding: 0;
            }
            
            .hero-image {
                height: 50vh;
                min-height: 300px;
                margin: 0;
                padding: 0;
            }
            
            .categories {
                padding: 2rem 0;
            }
            
            .categories-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
                padding: 0 0.5rem;
            }
            
            .category-image {
                height: 220px;
            }
            
            .section-header {
                margin-bottom: 2rem;
            }
            
            .section-header h2 {
                font-size: 2rem;
            }
            
            .section-header p {
                font-size: 1rem;
                padding: 0 1rem;
            }
            
            .features-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .feature {
                padding: 1.5rem;
            }
            
            .newsletter-form {
                flex-direction: column;
                padding: 0 1rem;
            }
            
            .newsletter-form input[type="email"] {
                width: 100%;
                min-width: 100%;
            }
            
            .newsletter-form button {
                width: 100%;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
                gap: 2rem;
                text-align: center;
            }
            
            .social-links {
                justify-content: center;
            }
            
            .contact-info p {
                justify-content: center;
            }
        }
        
        /* Mobile Portrait (max-width: 480px) */
        @media (max-width: 480px) {
            .container {
                padding: 0 12px;
            }
            
            .hero {
                margin: 0;
                padding: 0;
            }
            
            .hero-image {
                height: 40vh;
                min-height: 250px;
                margin: 0;
                padding: 0;
            }
            
            .categories {
                padding: 1.5rem 0;
            }
            
            .categories-grid {
                gap: 1rem;
                padding: 0;
            }
            
            .category-card {
                margin: 0 0.5rem;
            }
            
            .category-image {
                height: 180px;
            }
            
            .category-content {
                padding: 1rem;
            }
            
            .category-content h3 {
                font-size: 1.2rem;
                margin-bottom: 0.3rem;
            }
            
            .category-content p {
                font-size: 0.9rem;
                margin-bottom: 0.5rem;
            }
            
            .section-header h2 {
                font-size: 1.5rem;
                margin-bottom: 0.5rem;
            }
            
            .section-header p {
                font-size: 0.9rem;
            }
            
            .feature {
                padding: 1.25rem;
            }
            
            .feature-icon {
                width: 60px;
                height: 60px;
                margin-bottom: 1rem;
            }
            
            .feature-icon i {
                font-size: 1.5rem;
            }
            
            .feature h3 {
                font-size: 1rem;
                margin-bottom: 0.3rem;
            }
            
            .feature p {
                font-size: 0.85rem;
            }
            
            .newsletter {
                padding: 3rem 0;
            }
            
            .newsletter-content h2 {
                font-size: 1.5rem;
                margin-bottom: 0.5rem;
            }
            
            .newsletter-content p {
                font-size: 0.9rem;
                margin-bottom: 1.5rem;
            }
            
            .newsletter-form {
                padding: 0 0.5rem;
            }
            
            .newsletter-form input[type="email"] {
                padding: 0.875rem 1.25rem;
                font-size: 0.9rem;
            }
            
            .newsletter-form button {
                padding: 0.875rem 1.5rem;
                font-size: 0.9rem;
            }
            
            .footer {
                padding: 2rem 0 1rem;
            }
            
            .footer-section h3, .footer-section h4 {
                font-size: 1.1rem;
                margin-bottom: 0.75rem;
            }
            
            .footer-section p, .footer-section ul li {
                font-size: 0.85rem;
            }
            
            .footer-section ul li {
                margin-bottom: 0.4rem;
            }
            
            .footer-bottom {
                padding-top: 1.5rem;
                font-size: 0.8rem;
            }
            
            .discount, .new-badge {
                padding: 0.4rem 0.8rem;
                font-size: 0.8rem;
            }
        }
        
        /* Extra Small Devices (max-width: 360px) */
        @media (max-width: 360px) {
            .hero-image {
                height: 35vh;
                min-height: 220px;
            }
            
            .section-header h2 {
                font-size: 1.3rem;
            }
            
            .category-image {
                height: 160px;
            }
            
            .category-content h3 {
                font-size: 1.1rem;
            }
            
            .category-content p {
                font-size: 0.85rem;
            }
        }
        
        /* Mobile Navigation Styles */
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
        
        /* Ensure touch-friendly interactions on mobile */
        @media (hover: none) and (pointer: coarse) {
            .category-card {
                -webkit-tap-highlight-color: rgba(44, 76, 117, 0.1);
            }
            
            .category-card:active {
                transform: scale(0.98);
            }
            
            .btn:active {
                transform: scale(0.97);
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php echo generateNavigation('home', $conn, $cart_count); ?>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-image">
            <img src="pictures/Gray Minimalist New Collection Banner.png" alt="Fashion Collection">
        </div>
    </section>

    <!-- Categories Section -->
    <section class="categories">
        <div class="container">
            <div class="section-header">
                <h2>Shop by Category</h2>
                <p>Explore our curated collections designed for every occasion</p>
            </div>
            <div class="categories-grid">
                <div class="category-card" onclick="window.location.href='<?php echo getCategoryLink("Women's Fashion", $categories); ?>'">
                    <div class="category-image">
                        <img src="pictures/1.png" alt="Women's Fashion">
                        <div class="category-overlay">
                            <i class="fas fa-venus"></i>
                        </div>
                    </div>
                    <div class="category-content">
                        <h3>Women's Fashion</h3>
                        <p>Elegant dresses, chic tops, and stunning sarees</p>
                        <span class="discount">40% OFF</span>
                    </div>
                </div>

                <div class="category-card" onclick="window.location.href='<?php echo getCategoryLink("Accessories", $categories); ?>'">
                    <div class="category-image">
                        <img src="pictures/2.png" alt="Accessories">
                        <div class="category-overlay">
                            <i class="fas fa-gem"></i>
                        </div>
                    </div>
                    <div class="category-content">
                        <h3>Accessories</h3>
                        <p>Classy watches, stylish handbags, trendy sunglasses</p>
                        <span class="discount">40% OFF</span>
                    </div>
                </div>

                <div class="category-card" onclick="window.location.href='<?php echo getCategoryLink("Kids Collection", $categories); ?>'">
                    <div class="category-image">
                        <img src="pictures/3.png" alt="Kids Fashion">
                        <div class="category-overlay">
                            <i class="fas fa-child"></i>
                        </div>
                    </div>
                    <div class="category-content">
                        <h3>Kids Collection</h3>
                        <p>Colorful frocks, cool t-shirts, comfortable wear</p>
                        <span class="discount">70% OFF</span>
                    </div>
                </div>

                <div class="category-card" onclick="window.location.href='<?php echo getCategoryLink("Men's Fashion", $categories); ?>'">
                    <div class="category-image">
                        <img src="pictures/4.png" alt="Men's Fashion">
                        <div class="category-overlay">
                            <i class="fas fa-mars"></i>
                        </div>
                    </div>
                    <div class="category-content">
                        <h3>Men's Fashion</h3>
                        <p>Sharp formal shirts, comfy casuals, trendy streetwear</p>
                        <span class="discount">50% OFF</span>
                    </div>
                </div>

                <div class="category-card" onclick="window.location.href='<?php echo getCategoryLink("New Arrivals", $categories); ?>'">
                    <div class="category-image">
                        <img src="pictures/5.png" alt="New Arrivals">
                        <div class="category-overlay">
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                    <div class="category-content">
                        <h3>New Arrivals</h3>
                        <p>Fresh styles, bold colors, must-have pieces</p>
                        <span class="new-badge">NEW</span>
                    </div>
                </div>

                <div class="category-card" onclick="window.location.href='<?php echo getCategoryLink("Festival Collection", $categories); ?>'">
                    <div class="category-image">
                        <img src="pictures/6.png" alt="Festival Collection">
                        <div class="category-overlay">
                            <i class="fas fa-heart"></i>
                        </div>
                    </div>
                    <div class="category-content">
                        <h3>Festival Collection</h3>
                        <p>Vibrant ethnic outfits, cozy winter layers</p>
                        <span class="discount">60% OFF</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <div class="features-grid">
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-shipping-fast"></i>
                    </div>
                    <h3>Free Shipping</h3>
                    <p>On orders above ₹999</p>
                </div>
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-undo"></i>
                    </div>
                    <h3>Easy Returns</h3>
                    <p>30-day return policy</p>
                </div>
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Secure Payment</h3>
                    <p>100% secure checkout</p>
                </div>
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h3>24/7 Support</h3>
                    <p>Always here to help</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Newsletter Section -->
    <section class="newsletter">
        <div class="container">
            <div class="newsletter-content">
                <h2>Stay Updated</h2>
                <p>Subscribe to get the latest fashion trends and exclusive offers</p>
                <form class="newsletter-form">
                    <input type="email" placeholder="Enter your email address" required>
                    <button type="submit" class="btn btn-primary">Subscribe</button>
                </form>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Velvet Vogue</h3>
                    <p>Your premier destination for elegant fashion and timeless style.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="product.php">Products</a></li>
                        <li><a href="contact.php">Contact</a></li>
                        <li><a href="login.html">Login</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Customer Service</h4>
                    <ul>
                        <li><a href="#">Shipping Info</a></li>
                        <li><a href="#">Returns</a></li>
                        <li><a href="#">Size Guide</a></li>
                        <li><a href="#">FAQ</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Contact Info</h4>
                    <div class="contact-info">
                        <p><i class="fas fa-phone"></i> +91 98765 43210</p>
                        <p><i class="fas fa-envelope"></i> info@velvetvogue.com</p>
                        <p><i class="fas fa-map-marker-alt"></i> Mumbai, Maharashtra</p>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 Velvet Vogue. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="home.js"></script>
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