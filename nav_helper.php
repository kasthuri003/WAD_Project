<?php
// nav_helper.php: Navigation helper functions

function getUserNavigation($conn = null) {
    $nav_content = '';

    // Check if user is logged in
    if (isset($_SESSION['loginid'])) {
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'User') {
            // Get user profile image
            $user_image = '';
            $user_name = $_SESSION['username'];

            if ($conn) {
                try {
                    $id = (int)$_SESSION['loginid'];
                    $stmt = $conn->prepare("SELECT image, name FROM userdetails WHERE loginid = ?");
                    if ($stmt) {
                        $stmt->bind_param("i", $id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        if ($result->num_rows === 1) {
                            $user_data = $result->fetch_assoc();
                            $user_image = $user_data['image'] ?? '';
                            $user_name = $user_data['name'] ?? $_SESSION['username'];
                        }
                        $stmt->close();
                    }
                } catch (Exception $e) {
                    // Silently handle error, use default values
                }
            }
            
            $nav_content = '<a href="user_profile.php" class="user-profile">';
            if (!empty($user_image)) {
                $nav_content .= '<img src="' . htmlspecialchars($user_image) . '" alt="Profile" class="user-profile-image">';
            } else {
                $nav_content .= '<div class="user-profile-placeholder">' . strtoupper(substr($user_name, 0, 1)) . '</div>';
            }
            $nav_content .= '<span>' . htmlspecialchars($user_name) . '</span></a>';
        } else if (isset($_SESSION['role']) && $_SESSION['role'] === 'Admin') {
            // Admin user - show admin profile navigation
            $admin_image = '';
            $admin_name = $_SESSION['username'];

            if ($conn) {
                try {
                    $id = (int)$_SESSION['loginid'];
                    $stmt = $conn->prepare("SELECT image, name FROM admindetails WHERE loginid = ?");
                    if ($stmt) {
                        $stmt->bind_param("i", $id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        if ($result->num_rows === 1) {
                            $admin_data = $result->fetch_assoc();
                            $admin_image = $admin_data['image'] ?? '';
                            $admin_name = $admin_data['name'] ?? $_SESSION['username'];
                        }
                        $stmt->close();
                    }
                } catch (Exception $e) {
                    // Silently handle error, use default values
                }
            }
            
            $nav_content = '
                <a href="admin_profile.php" class="user-profile">';
            $admin_image_path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $_SERVER['DOCUMENT_ROOT'] . '/velvet vogue system/' . $admin_image);
            if (!empty($admin_image) && file_exists($admin_image_path)) {
                $nav_content .= '<img src="' . htmlspecialchars($admin_image) . '" alt="Profile" class="user-profile-image">';
            } else {
                $nav_content .= '<div class="user-profile-placeholder">' . strtoupper(substr($admin_name, 0, 1)) . '</div>';
            }
            $nav_content .= '<span>' . htmlspecialchars($admin_name) . '</span></a>';
        }
    } else {
        // Not logged in - show login button
        $nav_content = '<a href="login.html" class="login-btn">Login</a>';
    }
    
    return $nav_content;
}

function getCartCount($conn = null) {
    if (!$conn) return 0;
    
    $count = 0;
    if (isset($_SESSION['cart'])) {
        // Count unique items in cart, not total quantity
        $count = count($_SESSION['cart']);
    }
    return $count;
}

/**
 * Generate complete navigation bar HTML
 * 
 * @param string $active_page The current active page (home, about, product, contact)
 * @param mysqli $conn Database connection
 * @param int $cart_count Current cart item count
 * @return string HTML for the navigation bar
 */
function generateNavigation($active_page = 'home', $conn = null, $cart_count = 0) {
    $nav_links = [
        'home' => ['url' => 'home.php', 'label' => 'Home'],
        'about' => ['url' => 'about.php', 'label' => 'About'],
        'product' => ['url' => 'product.php', 'label' => 'Products'],
        'contact' => ['url' => 'contact.php', 'label' => 'Contact']
    ];
    
    $nav_html = '
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <img src="pictures/V-removebg-preview.png" alt="Velvet Vogue Logo">
                <span class="logo-text">Velvet Vogue</span>
            </div>
            <div class="nav-links">';
    
    // Generate navigation links
    foreach ($nav_links as $page => $link) {
        $active_class = ($page === $active_page) ? ' class="active"' : '';
        $nav_html .= '
                <a href="' . $link['url'] . '"' . $active_class . '>' . $link['label'] . '</a>';
    }
    
    // Add cart icon for logged in users
    if (isset($_SESSION['loginid'])) {
        $nav_html .= '
                <a href="cart.php" class="cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-text">Cart</span>
                    <span class="cart-count">' . $cart_count . '</span>
                </a>';
    }
    
    // Add user navigation
    $nav_html .= '
                ' . getUserNavigation($conn) . '
            </div>
            <div class="nav-toggle">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>';
    return $nav_html;
}