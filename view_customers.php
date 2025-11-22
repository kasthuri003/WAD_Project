<?php
// view_customers.php: List and manage customers
session_start();
if (!isset($_SESSION['loginid']) || $_SESSION['role'] !== 'Admin') {
    header('Location: signin.php');
    exit();
}
include 'db_connect.php';

// Get admin profile image
$admin_image = '';
$admin_name = $_SESSION['username'];
try {
    $id = $_SESSION['loginid'];
    $sql = "SELECT image, name FROM admindetails WHERE loginid = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        error_log("Failed to prepare admin profile statement in view_customers.php: " . $conn->error . " -- SQL: " . $sql);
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
} catch (mysqli_sql_exception $e) {
    // Silently handle error, use default values
}

$message = '';
// Check for message in session
if (isset($_SESSION['customer_message'])) {
    $message = $_SESSION['customer_message'];
    unset($_SESSION['customer_message']); // Clear the message after displaying
}
$search_query = '';
$search_filter = 'all';

// Handle search functionality
if (isset($_GET['search']) || isset($_GET['filter'])) {
    $search_query = trim($_GET['search'] ?? '');
    $search_filter = $_GET['filter'] ?? 'all';
}

// Handle customer status update (block/unblock)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['customer_id']) && isset($_POST['action'])) {
    $customer_id = $_POST['customer_id'];
    $action = $_POST['action'];
    
    if ($action === 'delete') {
        // Check if customer has any related records in child tables before deletion
        $hasReferences = false;
        $errorMessage = "";
        
        // Check cart table for references
        $check_sql = "SELECT COUNT(*) as count FROM cart WHERE loginid = ?";
        $stmt_check = $conn->prepare($check_sql);
        if ($stmt_check === false) {
            error_log("Failed to prepare cart COUNT check in view_customers.php: " . $conn->error . " -- SQL: " . $check_sql);
        } else {
            $stmt_check->bind_param("i", $customer_id);
            $stmt_check->execute();
            $result_check = $stmt_check->get_result();
            $row_check = $result_check->fetch_assoc();
            if ($row_check['count'] > 0) {
                $hasReferences = true;
                $errorMessage .= "Customer has items in their cart. ";
            }
            $stmt_check->close();
        }
        
        // Check userdetails table for references
        $check2_sql = "SELECT COUNT(*) as count FROM userdetails WHERE loginid = ?";
        $stmt_check2 = $conn->prepare($check2_sql);
        if ($stmt_check2 === false) {
            error_log("Failed to prepare userdetails COUNT check in view_customers.php: " . $conn->error . " -- SQL: " . $check2_sql);
        } else {
            $stmt_check2->bind_param("i", $customer_id);
            $stmt_check2->execute();
            $result_check2 = $stmt_check2->get_result();
            $row_check2 = $result_check2->fetch_assoc();
            if ($row_check2['count'] > 0) {
                $hasReferences = true;
                $errorMessage .= "Customer has user details. ";
            }
            $stmt_check2->close();
        }
        
        // Check orders table for references
        $check3_sql = "SELECT COUNT(*) as count FROM orders WHERE loginid = ?";
        $stmt_check3 = $conn->prepare($check3_sql);
        if ($stmt_check3 === false) {
            error_log("Failed to prepare orders COUNT check in view_customers.php: " . $conn->error . " -- SQL: " . $check3_sql);
        } else {
            $stmt_check3->bind_param("i", $customer_id);
            $stmt_check3->execute();
            $result_check3 = $stmt_check3->get_result();
            $row_check3 = $result_check3->fetch_assoc();
            if ($row_check3['count'] > 0) {
                $hasReferences = true;
                $errorMessage .= "Customer has orders. ";
            }
            $stmt_check3->close();
        }
        
        if ($hasReferences) {
            $_SESSION['customer_message'] = "Cannot delete customer: " . $errorMessage . "Please remove these references first.";
        } else {
            // Safe to delete - no foreign key references
            $delete_sql = "DELETE FROM logindetails WHERE loginid = ? AND role != 'Admin'";
            $stmt3 = $conn->prepare($delete_sql);
            if ($stmt3 === false) {
                error_log("Failed to prepare DELETE logindetails in view_customers.php: " . $conn->error . " -- SQL: " . $delete_sql);
                $_SESSION['customer_message'] = "Unexpected database error (see server logs).";
            } else {
                $stmt3->bind_param("i", $customer_id);
                if ($stmt3->execute()) {
                    $_SESSION['customer_message'] = "Customer deleted successfully!";
                } else {
                    $_SESSION['customer_message'] = "Error deleting customer: " . $stmt3->error;
                }
                $stmt3->close();
            }
        }
        
        // Redirect back with search parameters preserved
        $redirect_params = [];
        if (!empty($_POST['search'])) {
            $redirect_params[] = 'search=' . urlencode($_POST['search']);
        }
        if (!empty($_POST['filter']) && $_POST['filter'] !== 'all') {
            $redirect_params[] = 'filter=' . urlencode($_POST['filter']);
        }
        if (!empty($redirect_params)) {
            header('Location: view_customers.php?' . implode('&', $redirect_params));
        } else {
            header('Location: view_customers.php');
        }
        exit();
    }
}

// Fetch customers (non-admin users) with search functionality
$customers = [];
$where_conditions = ["(role != 'Admin' OR role IS NULL)"];
$params = [];
$param_types = "";

// Add search conditions if search query is provided
if (!empty($search_query)) {
    $search_conditions = [];
    
    if ($search_filter === 'all' || $search_filter === 'username') {
        $search_conditions[] = "username LIKE ?";
        $params[] = "%" . $search_query . "%";
        $param_types .= "s";
    }
    
    if ($search_filter === 'all' || $search_filter === 'email') {
        $search_conditions[] = "email LIKE ?";
        $params[] = "%" . $search_query . "%";
        $param_types .= "s";
    }
    
    if ($search_filter === 'role') {
        $search_conditions[] = "role LIKE ?";
        $params[] = "%" . $search_query . "%";
        $param_types .= "s";
    }
    
    if (!empty($search_conditions)) {
        $where_conditions[] = "(" . implode(" OR ", $search_conditions) . ")";
    }
}

$sql = "SELECT loginid, username, email, role FROM logindetails WHERE " . implode(" AND ", $where_conditions) . " ORDER BY loginid DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($param_types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $customers[] = $row;
    }
    $stmt->close();
} else {
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $customers[] = $row;
        }
    }
}

// Get admin count for statistics
$adminCount = 0;
$adminResult = $conn->query("SELECT COUNT(*) as count FROM logindetails WHERE role = 'Admin'");
if ($adminResult) {
    $adminRow = $adminResult->fetch_assoc();
    $adminCount = (int)$adminRow['count'];
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customers - Velvet Vogue</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Inline CSS with Velvet Vogue Theme */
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

        .message {
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            border-radius: 10px;
            color: #2c4c75;
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
            border: 1px solid #4a90e2;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.1);
            font-weight: 500;
        }

        .customer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1.5rem;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.1);
        }

        .customer-table th,
        .customer-table td {
            border: 1px solid rgba(44, 76, 117, 0.1);
            padding: 1rem;
            text-align: left;
        }

        .customer-table th {
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            font-weight: 600;
            font-family: 'Playfair Display', serif;
        }

        .customer-table tr:nth-child(even) {
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
        }

        .customer-table tr:hover {
            background: rgba(74, 144, 226, 0.1);
            transition: background 0.3s ease;
        }

        .btn-delete {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(220, 53, 69, 0.3);
            text-decoration: none;
            display: inline-block;
        }

        .btn-delete:hover {
            background: linear-gradient(135deg, #c82333, #bd2130);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
        }

        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.9);
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.1);
            border: 1px solid rgba(44, 76, 117, 0.1);
            text-align: center;
        }

        .stat-card h3 {
            color: #2c4c75;
            font-family: 'Playfair Display', serif;
            margin-bottom: 0.5rem;
        }

        .stat-card .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #4a90e2;
            display: block;
        }

        .search-section {
            background: rgba(255, 255, 255, 0.9);
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.1);
            border: 1px solid rgba(44, 76, 117, 0.1);
            margin-bottom: 2rem;
        }

        .search-section h3 {
            color: #2c4c75;
            font-family: 'Playfair Display', serif;
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }

        .search-form {
            display: flex;
            gap: 1rem;
            align-items: end;
            flex-wrap: wrap;
        }

        .search-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .search-group label {
            color: #2c4c75;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .search-input {
            padding: 0.75rem 1rem;
            border: 2px solid rgba(44, 76, 117, 0.2);
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
            min-width: 200px;
        }

        .search-input:focus {
            outline: none;
            border-color: #4a90e2;
            box-shadow: 0 0 10px rgba(74, 144, 226, 0.2);
            background: white;
        }

        .search-select {
            padding: 0.75rem 1rem;
            border: 2px solid rgba(44, 76, 117, 0.2);
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
            cursor: pointer;
            min-width: 150px;
        }

        .search-select:focus {
            outline: none;
            border-color: #4a90e2;
            box-shadow: 0 0 10px rgba(74, 144, 226, 0.2);
            background: white;
        }

        .search-btn {
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.3);
        }

        .search-btn:hover {
            background: linear-gradient(135deg, #1e3a5f, #357abd);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(44, 76, 117, 0.4);
        }

        .clear-btn {
            background: transparent;
            color: #2c4c75;
            padding: 0.75rem 1.5rem;
            border: 2px solid #2c4c75;
            border-radius: 10px;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .clear-btn:hover {
            background: #2c4c75;
            color: white;
            transform: translateY(-2px);
        }

        .search-results {
            margin-bottom: 1rem;
            padding: 1rem;
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
            border-radius: 10px;
            border: 1px solid #4a90e2;
        }

        .search-results p {
            color: #2c4c75;
            font-weight: 500;
            margin: 0;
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

            .customer-table {
                font-size: 0.9rem;
            }

            .customer-table th,
            .customer-table td {
                padding: 0.5rem;
            }

            .search-form {
                flex-direction: column;
                align-items: stretch;
            }

            .search-group {
                width: 100%;
            }

            .search-input,
            .search-select {
                min-width: 100%;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <header class="header">
            <h1>Manage Customers</h1>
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
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="add_product.php">Add Product</a></li>
                <li><a href="view_products.php">Manage Products</a></li>
                <li><a href="view_categories.php">Manage Categories</a></li>
                <li><a href="view_orders.php">Manage Orders</a></li>
                <li><a href="view_customers.php" class="active">Manage Customers</a></li>
                <li><a href="view_contactus.php">Contact Us Messages</a></li>
                <li><a href="admin_profile.php">Admin Profile</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="main-content">
            <h2>Customer Management</h2>
            
            <!-- Customer Statistics -->
            <div class="stats-overview">
                <div class="stat-card">
                    <h3><?php echo !empty($search_query) ? 'Found' : 'Total'; ?> Customers</h3>
                    <span class="stat-number"><?php echo count($customers); ?></span>
                </div>
                <div class="stat-card">
                    <h3>Admin Users</h3>
                    <span class="stat-number"><?php echo $adminCount; ?></span>
                </div>
                <div class="stat-card">
                    <h3>Complete Profiles</h3>
                    <span class="stat-number"><?php 
                        $completeProfiles = 0;
                        foreach ($customers as $customer) {
                            if (!empty($customer['email']) && !empty($customer['username'])) {
                                $completeProfiles++;
                            }
                        }
                        echo $completeProfiles;
                    ?></span>
                </div>
            </div>

            <?php if ($message): ?>
                <p class="message"><?php echo $message; ?></p>
            <?php endif; ?>
            
            <!-- Search Section -->
            <div class="search-section">
                <h3>Search Customers</h3>
                <form method="GET" action="view_customers.php" class="search-form">
                    <div class="search-group">
                        <label for="search">Search Term:</label>
                        <input type="text" id="search" name="search" class="search-input" 
                               value="<?php echo htmlspecialchars($search_query); ?>" 
                               placeholder="Enter username, email, or role...">
                    </div>
                    <div class="search-group">
                        <label for="filter">Search In:</label>
                        <select id="filter" name="filter" class="search-select">
                            <option value="all" <?php echo $search_filter === 'all' ? 'selected' : ''; ?>>All Fields</option>
                            <option value="username" <?php echo $search_filter === 'username' ? 'selected' : ''; ?>>Username Only</option>
                            <option value="email" <?php echo $search_filter === 'email' ? 'selected' : ''; ?>>Email Only</option>
                            <option value="role" <?php echo $search_filter === 'role' ? 'selected' : ''; ?>>Role Only</option>
                        </select>
                    </div>
                    <div class="search-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="search-btn">Search</button>
                    </div>
                    <?php if (!empty($search_query) || $search_filter !== 'all'): ?>
                    <div class="search-group">
                        <label>&nbsp;</label>
                        <a href="view_customers.php" class="clear-btn">Clear</a>
                    </div>
                    <?php endif; ?>
                </form>
                <?php if (!empty($search_query)): ?>
                <div class="search-results">
                    <p>Showing <?php echo count($customers); ?> customer(s) matching "<?php echo htmlspecialchars($search_query); ?>" 
                       <?php if ($search_filter !== 'all'): ?>in <?php echo htmlspecialchars($search_filter); ?><?php endif; ?></p>
                </div>
                <?php endif; ?>
            </div>
            
            <table class="customer-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 2rem; color: #666;">
                                <?php if (!empty($search_query)): ?>
                                    No customers found matching "<?php echo htmlspecialchars($search_query); ?>".
                                <?php else: ?>
                                    No customers found.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($customer['username']); ?></td>
                                <td><?php echo htmlspecialchars($customer['email']); ?></td>
                                <td><?php echo htmlspecialchars($customer['role'] ?? 'Customer'); ?></td>
                                <td>
                                    <form method="POST" action="view_customers.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this customer?');">
                                        <input type="hidden" name="customer_id" value="<?php echo $customer['loginid']; ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <?php if (!empty($search_query)): ?>
                                            <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
                                        <?php endif; ?>
                                        <?php if (!empty($search_filter) && $search_filter !== 'all'): ?>
                                            <input type="hidden" name="filter" value="<?php echo htmlspecialchars($search_filter); ?>">
                                        <?php endif; ?>
                                        <button type="submit" class="btn-delete">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </main>
    </div>
    
    <script>
    // Enhanced search functionality
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('search');
        const searchForm = document.querySelector('.search-form');
        
        // Focus search input with Ctrl+F
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                searchInput.focus();
                searchInput.select();
            }
        });
        
        // Clear search input with Escape key
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                this.value = '';
                this.blur();
            }
        });
        
        // Auto-submit on Enter
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchForm.submit();
            }
        });
        
        // Highlight search terms in results
        const searchQuery = '<?php echo addslashes($search_query); ?>';
        if (searchQuery.length > 0) {
            highlightSearchTerms(searchQuery);
        }
        
        function highlightSearchTerms(query) {
            const customerTable = document.querySelector('.customer-table tbody');
            if (!customerTable) return;
            
            const regex = new RegExp('(' + query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
            const walker = document.createTreeWalker(
                customerTable,
                NodeFilter.SHOW_TEXT,
                null,
                false
            );
            
            const textNodes = [];
            let node;
            while (node = walker.nextNode()) {
                if (node.nodeValue.trim().length > 0) {
                    textNodes.push(node);
                }
            }
            
            textNodes.forEach(function(textNode) {
                const parent = textNode.parentNode;
                if (parent.tagName !== 'BUTTON' && parent.tagName !== 'INPUT') {
                    const html = textNode.nodeValue.replace(regex, '<mark style="background-color: #fff3cd; color: #856404; padding: 1px 3px; border-radius: 3px;">$1</mark>');
                    if (html !== textNode.nodeValue) {
                        const wrapper = document.createElement('span');
                        wrapper.innerHTML = html;
                        parent.replaceChild(wrapper, textNode);
                    }
                }
            });
        }
        
        // Add search tips
        searchInput.title = "Tip: Use Ctrl+F to quickly focus search, Escape to clear";
    });
    </script>
</body>
</html>