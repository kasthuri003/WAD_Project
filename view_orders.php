<?php
// view_orders.php: List and manage orders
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
        error_log("Failed to prepare admin profile statement in view_orders.php: " . $conn->error . " -- SQL: " . $sql);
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

// Handle status update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['order_id']) && isset($_POST['status'])) {
        $order_id = $_POST['order_id'];
        $status = $_POST['status'];
        $update_sql = "UPDATE orders SET order_status = ? WHERE order_id = ?";
        $stmt = $conn->prepare($update_sql);
        if ($stmt === false) {
            error_log("Failed to prepare order UPDATE in view_orders.php: " . $conn->error . " -- SQL: " . $update_sql);
            $message = "Unexpected database error (see server logs).";
        } else {
            $stmt->bind_param("si", $status, $order_id);
            if ($stmt->execute()) {
                $message = "Order status updated successfully!";
            } else {
                $message = "Error updating status: " . $stmt->error;
            }
            $stmt->close();
        }
    }
    // Handle order deletion
    if (isset($_POST['delete_order_id'])) {
        $delete_order_id = intval($_POST['delete_order_id']);
        // Delete order items first
        $items_sql = "DELETE FROM order_items WHERE order_id = ?";
        $stmt_items = $conn->prepare($items_sql);
        if ($stmt_items === false) {
            error_log("Failed to prepare DELETE order_items in view_orders.php: " . $conn->error . " -- SQL: " . $items_sql);
            $success_items = false;
        } else {
            $stmt_items->bind_param("i", $delete_order_id);
            $success_items = $stmt_items->execute();
            $stmt_items->close();
        }
        // Delete order
        $order_sql = "DELETE FROM orders WHERE order_id = ?";
        $stmt_order = $conn->prepare($order_sql);
        if ($stmt_order === false) {
            error_log("Failed to prepare DELETE orders in view_orders.php: " . $conn->error . " -- SQL: " . $order_sql);
            $success_order = false;
        } else {
            $stmt_order->bind_param("i", $delete_order_id);
            $success_order = $stmt_order->execute();
            $stmt_order->close();
        }
        if ($success_order) {
            $message = "Order deleted successfully!";
        } else {
            $message = "Error deleting order.";
        }
    }
}

// Fetch orders
$orders = [];
$order_items_map = [];
$result = $conn->query("SELECT o.order_id, o.customer_name, o.total_amount, o.order_status, o.order_date FROM orders o ORDER BY o.order_date DESC");
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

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
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Velvet Vogue</title>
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
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
            color: #333;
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

        .order-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1.5rem;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.1);
        }

        .order-table th,
        .order-table td {
            border: 1px solid rgba(44, 76, 117, 0.1);
            padding: 1rem;
            text-align: left;
        }

        .order-table th {
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            font-weight: 600;
            font-family: 'Playfair Display', serif;
        }

        .order-table tr:nth-child(even) {
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
        }

        .order-table tr:hover {
            background: rgba(74, 144, 226, 0.1);
            transition: background 0.3s ease;
        }

        /* Order Card Styles */
        .order-card {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.1);
            margin-bottom: 2rem;
            padding: 1.5rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .order-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 20px rgba(44, 76, 117, 0.2);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 1rem;
            border-bottom: 2px solid rgba(44, 76, 117, 0.1);
            margin-bottom: 1.5rem;
        }

        .order-info h3 {
            color: #2c4c75;
            font-family: 'Playfair Display', serif;
            margin-bottom: 0.5rem;
        }

        .order-info p {
            margin: 0.3rem 0;
            color: #555;
        }

        .order-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .order-actions select {
            padding: 8px 12px;
            border: 2px solid #4a90e2;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.9rem;
            background: white;
            color: #2c4c75;
        }

        .order-actions button {
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(44, 76, 117, 0.3);
        }

        .order-actions button:hover {
            background: linear-gradient(135deg, #1e3a5f, #357abd);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(44, 76, 117, 0.4);
        }

        .delete-button {
            background: linear-gradient(135deg, #c0392b, #a93226) !important;
            margin-left: 4px;
        }

        .delete-button:hover {
            background: linear-gradient(135deg, #a5281b, #8b231a) !important;
        }

        .order-items {
            margin-top: 1.5rem;
        }

        .order-items h4 {
            color: #2c4c75;
            font-family: 'Playfair Display', serif;
            margin-bottom: 1rem;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
        }

        .items-table th,
        .items-table td {
            border: 1px solid rgba(44, 76, 117, 0.1);
            padding: 0.8rem;
            text-align: left;
        }

        .items-table th {
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            font-weight: 600;
        }

        .items-table tr:nth-child(even) {
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
        }
        
        /* Product Image Styles */
        .product-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid rgba(44, 76, 117, 0.2);
            margin-right: 10px;
            vertical-align: middle;
        }
        
        .product-info {
            display: flex;
            align-items: center;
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

            .order-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .order-actions {
                margin-top: 1rem;
                width: 100%;
                justify-content: space-between;
            }

            .order-table {
                font-size: 0.9rem;
            }

            .order-table th,
            .order-table td {
                padding: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <header class="header">
            <h1>Manage Orders</h1>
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
                <li><a href="view_orders.php" class="active">Manage Orders</a></li>
                <li><a href="view_customers.php">Manage Customers</a></li>
                <li><a href="view_contactus.php">Contact Us Messages</a></li>
                <li><a href="admin_profile.php">Admin Profile</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="main-content">
            <h2>Order List</h2>
            <?php if ($message): ?>
                <p class="message"><?php echo $message; ?></p>
            <?php endif; ?>
            
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div class="order-info">
                            <h3>Order #<?php echo $order['order_id']; ?></h3>
                            <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                            <p><strong>Date:</strong> <?php echo $order['order_date']; ?></p>
                            <p><strong>Total:</strong> $<?php echo number_format($order['total_amount'], 2); ?></p>
                            <p><strong>Status:</strong> 
                                <span style="padding: 4px 8px; border-radius: 4px; background: 
                                    <?php 
                                        if ($order['order_status'] == 'completed') echo '#27ae60';
                                        elseif ($order['order_status'] == 'pending') echo '#f39c12';
                                        else echo '#c0392b';
                                    ?>; 
                                    color: white; font-weight: 500;">
                                    <?php echo ucfirst(htmlspecialchars($order['order_status'])); ?>
                                </span>
                            </p>
                        </div>
                        <div class="order-actions">
                            <form method="POST" action="view_orders.php" style="display:inline; margin-right:8px;">
                                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                <select name="status">
                                    <option value="pending" <?php if ($order['order_status'] == 'pending') echo 'selected'; ?>>Pending</option>
                                    <option value="completed" <?php if ($order['order_status'] == 'completed') echo 'selected'; ?>>Completed</option>
                                    <option value="cancelled" <?php if ($order['order_status'] == 'cancelled') echo 'selected'; ?>>Cancelled</option>
                                </select>
                                <button type="submit">Update</button>
                            </form>
                            <form method="POST" action="view_orders.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this order?');">
                                <input type="hidden" name="delete_order_id" value="<?php echo $order['order_id']; ?>">
                                <button type="submit" class="delete-button">Delete</button>
                            </form>
                        </div>
                    </div>
                    
                    <?php if (!empty($order_items_map[$order['order_id']])): ?>
                        <div class="order-items">
                            <h4>Ordered Products</h4>
                            <table class="items-table">
                                <thead>
                                    <tr>
                                        <th>Product Name</th>
                                        <th>Quantity</th>
                                        <th>Unit Price</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($order_items_map[$order['order_id']] as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="product-info">
                                                <?php if (!empty($item['product_image']) && file_exists($item['product_image'])): ?>
                                                    <img src="<?php echo htmlspecialchars($item['product_image']); ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>" class="product-image">
                                                <?php else: ?>
                                                    <div class="product-image" style="background-color: #f0f0f0; display: flex; align-items: center; justify-content: center; color: #666; font-size: 12px;">
                                                        No Image
                                                    </div>
                                                <?php endif; ?>
                                                <span><?php echo htmlspecialchars($item['product_name']); ?></span>
                                            </div>
                                        </td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td>$<?php echo number_format($item['unit_price'], 2); ?></td>
                                        <td>$<?php echo number_format($item['subtotal'], 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            
            <?php if (empty($orders)): ?>
                <p>No orders found.</p>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>