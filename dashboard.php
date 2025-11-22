<?php
// dashboard.php: Admin dashboard with navigation
session_start();
if (!isset($_SESSION['loginid']) || $_SESSION['role'] !== 'Admin') {
    header('Location: signin.php');
    exit();
}

// Get admin profile image and dashboard statistics
include 'db_connect.php';
$admin_image = '';
$admin_name = $_SESSION['username'];

// Initialize statistics
$total_products = 0;
$pending_orders = 0;
$total_categories = 0;
$total_subcategories = 0;
$total_customers = 0;
$recent_orders = [];
$total_revenue = 0;
$contact_messages = 0;  // New variable for contact messages count

try {
    $id = $_SESSION['loginid'];
    $sql = "SELECT image, name FROM admindetails WHERE loginid = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        error_log("Failed to prepare statement for admin profile: " . $conn->error . " -- SQL: " . $sql);
        $result = null;
    } else {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows === 1) {
            $admin_data = $result->fetch_assoc();
            $admin_image = $admin_data['image'] ?? '';
            $admin_name = $admin_data['name'] ?? $_SESSION['username'];
        }
        $stmt->close();
    }
    // Only check num_rows if $result is set and not null
    // (Removed duplicate fetch_assoc block)
    // Get total products count
    $result = $conn->query("SELECT COUNT(*) as count FROM productdetails");
    if ($result) {
        $row = $result->fetch_assoc();
        $total_products = (int)$row['count'];
    } else {
        error_log("Products query failed: " . $conn->error);
    }
    
    // Get contact messages count
    $result = $conn->query("SELECT COUNT(*) as count FROM contactus");
    if ($result) {
        $row = $result->fetch_assoc();
        $contact_messages = (int)$row['count'];
    } else {
        error_log("Contact messages query failed: " . $conn->error);
    }
    
    // Get total categories count - use same approach as view_categories.php
    $result = $conn->query("SELECT COUNT(*) as count FROM categorydetails");
    if ($result) {
        $row = $result->fetch_assoc();
        $total_categories = (int)$row['count'];
        // Double-check with direct query like other files use
        if ($total_categories == 0) {
            $check_result = $conn->query("SELECT category_id, name FROM categorydetails");
            if ($check_result) {
                $total_categories = $check_result->num_rows;
            }
        }
    } else {
        error_log("Categories query failed: " . $conn->error);
    }
    
    // Get total subcategories count
    $result = $conn->query("SELECT COUNT(*) as count FROM subcategorydetails");
    if ($result) {
        $row = $result->fetch_assoc();
        $total_subcategories = (int)$row['count'];
        // Double-check with direct query like other files use
        if ($total_subcategories == 0) {
            $check_result = $conn->query("SELECT subcategory_id, name FROM subcategorydetails");
            if ($check_result) {
                $total_subcategories = $check_result->num_rows;
            }
        }
    } else {
        error_log("Subcategories query failed: " . $conn->error);
    }
    
    // Get pending orders count - make it more flexible
    $orders_count = 0;
    // First try to check if orders table exists
    $check_orders = $conn->query("SHOW TABLES LIKE 'orders'");
    if ($check_orders && $check_orders->num_rows > 0) {
        // Table exists, now check what columns it has
        $columns_result = $conn->query("SHOW COLUMNS FROM orders LIKE '%status%'");
        $status_columns = [];
        while ($col = $columns_result->fetch_assoc()) {
            $status_columns[] = $col['Field'];
        }
        
        if (!empty($status_columns)) {
            // Build a flexible query based on available status columns
            $status_conditions = [];
            foreach ($status_columns as $col) {
                $status_conditions[] = "($col = 'pending' OR $col IS NULL)";
            }
            $status_query = "SELECT COUNT(*) as count FROM orders WHERE " . implode(' OR ', $status_conditions);
            $result = $conn->query($status_query);
            if ($result) {
                $row = $result->fetch_assoc();
                $pending_orders = (int)$row['count'];
            }
        } else {
            // No status columns, just count all orders
            $result = $conn->query("SELECT COUNT(*) as count FROM orders");
            if ($result) {
                $row = $result->fetch_assoc();
                $pending_orders = (int)$row['count'];
            }
        }
    }
    
    // Get total customers count
    $result = $conn->query("SELECT COUNT(*) as count FROM logindetails WHERE role != 'Admin' OR role IS NULL");
    if ($result) {
        $row = $result->fetch_assoc();
        $total_customers = (int)$row['count'];
    } else {
        error_log("Customers query failed: " . $conn->error);
    }
    
    // Get total revenue from orders (only if orders table exists)
    if ($check_orders && $check_orders->num_rows > 0) {
        $revenue_columns = $conn->query("SHOW COLUMNS FROM orders WHERE Field IN ('total_amount', 'total_price')");
        $revenue_col = null;
        while ($col = $revenue_columns->fetch_assoc()) {
            $revenue_col = $col['Field'];
            break; // Use first available revenue column
        }
        
        if ($revenue_col) {
            $result = $conn->query("SELECT COALESCE(SUM($revenue_col), 0) as revenue FROM orders WHERE $revenue_col IS NOT NULL");
            if ($result) {
                $row = $result->fetch_assoc();
                $total_revenue = (float)$row['revenue'];
            }
        }
    }
    
    // Get recent orders (only if orders table exists)
    if ($check_orders && $check_orders->num_rows > 0) {
        // Build flexible query for recent orders
        $order_cols = $conn->query("SHOW COLUMNS FROM orders");
        $available_cols = [];
        while ($col = $order_cols->fetch_assoc()) {
            $available_cols[] = $col['Field'];
        }
        
        $select_parts = ['o.*'];
        $order_by_col = 'id';
        
        // Find best date column for ordering
        foreach (['created_at', 'order_date', 'date_created'] as $date_col) {
            if (in_array($date_col, $available_cols)) {
                $order_by_col = $date_col;
                break;
            }
        }
        
        $recent_query = "SELECT o.* FROM orders o ORDER BY o.$order_by_col DESC LIMIT 5";
        $result = $conn->query($recent_query);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $recent_orders[] = $row;
            }
        }
    }
    
} catch (mysqli_sql_exception $e) {
    // Silently handle error, use default values
    error_log("Dashboard statistics error: " . $e->getMessage());
}
// Keep connection open until after HTML is generated
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Velvet Vogue</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* dashboard.css: Styles for admin dashboard */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #f8e7d3, #fff6ea) !important;
            background-attachment: fixed !important;
            color: #333;
            min-height: 100vh !important;
        }

        /* Ensure background stays consistent during popups */
        body.popup-active {
            background: linear-gradient(135deg, #f8e7d3, #fff6ea) !important;
            background-attachment: fixed !important;
        }

        .dashboard {
            display: flex;
            min-height: 100vh;
        }

        .header {
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            position: fixed;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.3);
        }

        .header h1 {
            margin: 0;
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 1.8rem;
        }

        .user-info {
            font-size: 0.95rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-info a {
            color: #f8e7d3;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .user-info a:hover {
            color: white;
        }

        .profile-picture {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #f8e7d3;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .profile-picture:hover {
            border-color: white;
            transform: scale(1.1);
        }

        .profile-placeholder {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #f8e7d3;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #2c4c75;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .profile-placeholder:hover {
            background: white;
            transform: scale(1.1);
        }

        .sidebar {
            width: 280px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 1.5rem;
            position: fixed;
            top: 85px;
            height: calc(100vh - 85px);
            overflow-y: auto;
            border-right: 1px solid rgba(44, 76, 117, 0.1);
            box-shadow: 2px 0 10px rgba(44, 76, 117, 0.1);
        }

        .sidebar ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar li {
            margin: 0.8rem 0;
        }

        .sidebar a {
            text-decoration: none;
            color: #2c4c75;
            display: block;
            padding: 0.8rem 1rem;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-weight: 500;
            border-left: 4px solid transparent;
        }

        .sidebar a:hover {
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
            border-left-color: #4a90e2;
            transform: translateX(5px);
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.15);
        }

        .sidebar a.active {
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            border-left-color: #f8e7d3;
        }

        .main-content {
            margin-left: 280px;
            margin-top: 85px;
            padding: 2.5rem;
            flex: 1;
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            min-height: calc(100vh - 85px);
            border-radius: 20px 0 0 0;
            box-shadow: -2px 0 10px rgba(44, 76, 117, 0.1);
        }

        h2 {
            color: #2c4c75;
            margin-bottom: 1.5rem;
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 2rem;
            border-bottom: 3px solid #4a90e2;
            padding-bottom: 10px;
            display: inline-block;
        }

        .dashboard-welcome {
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.1);
            border: 1px solid rgba(44, 76, 117, 0.1);
        }

        .dashboard-welcome p {
            color: #2c4c75;
            font-size: 1.1rem;
            line-height: 1.6;
            margin: 0;
        }

        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
        
        /* Specific layout: 4 cards on top row, 3 cards on bottom row */
        @media (min-width: 1200px) {
            .dashboard-stats {
                grid-template-columns: repeat(4, 1fr);
            }
        }
        
        @media (min-width: 768px) and (max-width: 1199px) {
            .dashboard-stats {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        @media (max-width: 767px) {
            .dashboard-stats {
                grid-template-columns: 1fr;
            }
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.9);
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.1);
            border: 1px solid rgba(44, 76, 117, 0.1);
            text-align: center;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card h3 {
            color: #2c4c75;
            font-family: 'Playfair Display', serif;
            margin-bottom: 0.5rem;
            font-size: 1.2rem;
        }

        .stat-card .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #4a90e2;
            display: block;
            margin-bottom: 0.5rem;
        }

        .stat-card .stat-label {
            color: #666;
            font-size: 0.9rem;
        }

        .quick-actions {
            margin-top: 2rem;
        }

        .quick-actions h3 {
            color: #2c4c75;
            font-family: 'Playfair Display', serif;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        .action-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .action-btn {
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            padding: 1rem 1.5rem;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.3);
            text-decoration: none;
            display: block;
            text-align: center;
        }

        .action-btn:hover {
            background: linear-gradient(135deg, #1e3a5f, #357abd);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(44, 76, 117, 0.4);
        }

        /* Recent Orders Styles */
        .recent-orders {
            margin-top: 2rem;
        }

        .recent-orders h3 {
            color: #2c4c75;
            font-family: 'Playfair Display', serif;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        .orders-table-container {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.1);
            border: 1px solid rgba(44, 76, 117, 0.1);
            overflow-x: auto;
        }

        .recent-orders-table {
            width: 100%;
            border-collapse: collapse;
            font-family: 'Poppins', sans-serif;
        }

        .recent-orders-table th,
        .recent-orders-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid rgba(44, 76, 117, 0.1);
        }

        .recent-orders-table th {
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
            border-radius: 8px 8px 0 0;
        }

        .recent-orders-table tr:nth-child(even) {
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
        }

        .recent-orders-table tr:hover {
            background: rgba(74, 144, 226, 0.1);
            transition: background 0.3s ease;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        .status-completed,
        .status-complete {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .status-processing {
            background: #cce5ff;
            color: #004085;
            border: 1px solid #b3d7ff;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .dashboard {
                flex-direction: column;
            }

            .header {
                position: static;
                flex-direction: column;
                text-align: center;
                padding: 1rem;
            }

            .sidebar {
                position: static;
                width: 100%;
                height: auto;
                padding: 1rem;
            }

            .main-content {
                margin-left: 0;
                margin-top: 0;
                padding: 1.5rem;
                border-radius: 0;
            }

            .dashboard-stats {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                grid-template-columns: 1fr;
            }

            .orders-table-container {
                padding: 1rem;
            }

            .recent-orders-table {
                font-size: 0.85rem;
            }

            .recent-orders-table th,
            .recent-orders-table td {
                padding: 8px 10px;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <header class="header">
            <h1>Velvet Vogue Admin Dashboard</h1>
            <div class="user-info">
                <?php if (!empty($admin_image) && file_exists($admin_image)): ?>
                    <img src="<?php echo htmlspecialchars($admin_image); ?>" alt="Profile" class="profile-picture" onclick="window.location.href='admin_profile.php'" title="Go to Profile">
                <?php else: ?>
                    <div class="profile-placeholder" onclick="window.location.href='admin_profile.php'" title="Go to Profile">
                        <?php echo strtoupper(substr($admin_name, 0, 1)); ?>
                    </div>
                <?php endif; ?>
                <span>Welcome, <?php echo htmlspecialchars($admin_name); ?></span>
            </div>
        </header>
        <nav class="sidebar">
            <ul>
                <li><a href="dashboard.php" class="active">Dashboard</a></li>
                <li><a href="add_product.php">Add Product</a></li>
                <li><a href="view_products.php">Manage Products</a></li>
                <li><a href="view_categories.php">Manage Categories</a></li>
                <li><a href="view_orders.php">Manage Orders</a></li>
                <li><a href="view_customers.php">Manage Customers</a></li>
                <li><a href="view_contactus.php">Contact Us Messages</a></li>
                <li><a href="admin_profile.php">Admin Profile</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="main-content">
            <h2>Dashboard Overview</h2>
            
            <div class="dashboard-welcome">
                <p>Welcome to the Velvet Vogue Admin Dashboard. Here you can manage all aspects of your fashion boutique - from adding new products to tracking orders and managing your profile. Use the navigation menu to access different sections of the admin panel.</p>
            </div>

            <!-- Dashboard Statistics (4 cards on top row, 3 cards on bottom row) -->
            <div class="dashboard-stats">
                <div class="stat-card">
                    <span class="stat-number"><?php echo number_format($total_products); ?></span>
                    <h3>Total Products</h3>
                    <p class="stat-label">Active inventory items</p>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><?php echo number_format($pending_orders); ?></span>
                    <h3>Pending Orders</h3>
                    <p class="stat-label">Orders awaiting processing</p>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><?php echo number_format($total_categories); ?></span>
                    <h3>Categories</h3>
                    <p class="stat-label">Product categories available</p>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><?php echo number_format($total_subcategories); ?></span>
                    <h3>Subcategories</h3>
                    <p class="stat-label">Product subcategories available</p>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><?php echo number_format($total_customers); ?></span>
                    <h3>Total Customers</h3>
                    <p class="stat-label">Registered users</p>
                </div>
                <div class="stat-card">
                    <span class="stat-number">$<?php echo number_format($total_revenue, 2); ?></span>
                    <h3>Total Revenue</h3>
                    <p class="stat-label">From completed orders</p>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><?php echo number_format($contact_messages); ?></span>
                    <h3>Contact Messages</h3>
                    <p class="stat-label">Customer inquiries</p>
                </div>
            </div>

            <!-- Recent Orders Section -->
            <?php if (!empty($recent_orders)): ?>
            <div class="recent-orders">
                <h3>Recent Orders</h3>
                <div class="orders-table-container">
                    <table class="recent-orders-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_orders as $order): ?>
                            <tr>
                                <td>#<?php echo htmlspecialchars($order['id'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($order['customer_name'] ?? $order['customer'] ?? 'N/A'); ?></td>
                                <td>$<?php echo number_format($order['total_amount'] ?? $order['total_price'] ?? 0, 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower($order['order_status'] ?? $order['status'] ?? 'pending'); ?>">
                                        <?php echo ucfirst($order['order_status'] ?? $order['status'] ?? 'pending'); ?>
                                    </span>
                                </td>
                                <td><?php echo isset($order['created_at']) ? date('M d, Y', strtotime($order['created_at'])) : (isset($order['order_date']) ? date('M d, Y', strtotime($order['order_date'])) : 'N/A'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h3>Quick Actions</h3>
                <div class="action-buttons">
                    <a href="add_product.php" class="action-btn">Add New Product</a>
                    <a href="view_orders.php" class="action-btn">View Recent Orders</a>
                    <a href="view_products.php" class="action-btn">Manage Inventory</a>
                    <a href="admin_profile.php" class="action-btn">Update Profile</a>
                </div>
            </div>
        </main>
    </div>
</body>
<script>
// Ensure consistent background during popups
document.addEventListener('DOMContentLoaded', function() {
    // Override default alert behavior to maintain background
    const originalAlert = window.alert;
    window.alert = function(message) {
        document.body.classList.add('popup-active');
        originalAlert.call(window, message);
        document.body.classList.remove('popup-active');
    };
    
    // Override default confirm behavior to maintain background
    const originalConfirm = window.confirm;
    window.confirm = function(message) {
        document.body.classList.add('popup-active');
        const result = originalConfirm.call(window, message);
        document.body.classList.remove('popup-active');
        return result;
    };
    
    // Ensure background is always applied
    document.body.style.background = 'linear-gradient(135deg, #f8e7d3, #fff6ea)';
    document.body.style.backgroundAttachment = 'fixed';
});
</script>
<?php
// Close database connection at the very end
if (isset($conn)) {
    $conn->close();
}
?>
</html>