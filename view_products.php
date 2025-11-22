<?php
// view_products.php: List and manage products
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
        error_log("Failed to prepare admin profile statement in view_products.php: " . $conn->error . " -- SQL: " . $sql);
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

// Fetch products with category and subcategory information
$products = [];
$result = $conn->query("SELECT p.product_id, p.name, p.price, p.image, c.name as category, s.name as subcategory FROM productdetails p LEFT JOIN subcategorydetails s ON p.subcategory_id = s.subcategory_id LEFT JOIN categorydetails c ON s.category_id = c.category_id");
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Velvet Vogue</title>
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

        /* Custom Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(44, 76, 117, 0.8);
            backdrop-filter: blur(5px);
            z-index: 10000;
            display: none;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(44, 76, 117, 0.3);
            text-align: center;
            max-width: 400px;
            width: 90%;
            border: 2px solid #4a90e2;
        }

        .modal-content h3 {
            color: #2c4c75;
            font-family: 'Playfair Display', serif;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        .modal-content p {
            color: #2c4c75;
            margin-bottom: 1.5rem;
            font-size: 1rem;
            line-height: 1.5;
        }

        .modal-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }

        .modal-btn {
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.3);
        }

        .modal-btn:hover {
            background: linear-gradient(135deg, #1e3a5f, #357abd);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(44, 76, 117, 0.4);
        }

        .modal-btn.cancel {
            background: transparent;
            color: #2c4c75;
            border: 2px solid #2c4c75;
        }

        .modal-btn.cancel:hover {
            background: #2c4c75;
            color: white;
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

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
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

        .btn {
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.3);
            text-decoration: none;
            display: inline-block;
            margin-bottom: 1.5rem;
        }

        .btn:hover {
            background: linear-gradient(135deg, #1e3a5f, #357abd);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(44, 76, 117, 0.4);
        }

        .btn-edit {
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
            color: #2c4c75;
            border: 2px solid #4a90e2;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            margin-right: 0.5rem;
        }

        .btn-edit:hover {
            background: linear-gradient(135deg, #4a90e2, #2c4c75);
            color: white;
            transform: translateY(-2px);
        }

        .btn-delete {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
        }

        .btn-delete:hover {
            background: linear-gradient(135deg, #c0392b, #a93226);
            transform: translateY(-2px);
        }

        .product-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1.5rem;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.1);
        }

        .product-table th,
        .product-table td {
            border: 1px solid rgba(44, 76, 117, 0.1);
            padding: 1rem;
            text-align: left;
        }

        .product-table th {
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            font-weight: 600;
            font-family: 'Playfair Display', serif;
        }

        .product-table tr:nth-child(even) {
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
        }

        .product-table tr:hover {
            background: rgba(74, 144, 226, 0.1);
            transition: background 0.3s ease;
        }

        .product-table img {
            max-width: 60px;
            height: auto;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(44, 76, 117, 0.2);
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

            .product-table {
                font-size: 0.9rem;
            }

            .product-table th,
            .product-table td {
                padding: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <header class="header">
            <h1>Manage Products</h1>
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
                <li><a href="view_products.php" class="active">Manage Products</a></li>
                <li><a href="view_categories.php">Manage Categories</a></li>
                <li><a href="view_orders.php">Manage Orders</a></li>
                <li><a href="view_customers.php">Manage Customers</a></li>
                <li><a href="view_contactus.php">Contact Us Messages</a></li>
                <li><a href="admin_profile.php">Admin Profile</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="main-content">
            <div class="page-header">
                <h2>Product List</h2>
                <a href="add_product.php" class="btn">Add New Product</a>
            </div>
            <?php if (isset($_GET['message'])): ?>
                <p class="message"><?php echo htmlspecialchars($_GET['message']); ?></p>
            <?php endif; ?>
            <table class="product-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Category</th>
                        <th>Subcategory</th>
                        <th>Image</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                            <td>$<?php echo number_format($product['price'], 2); ?></td>
                            <td><?php echo htmlspecialchars($product['category'] ?? 'None'); ?></td>
                            <td><?php echo htmlspecialchars($product['subcategory'] ?? 'None'); ?></td>
                            <td><?php if ($product['image']): ?><img src="<?php echo $product['image']; ?>" alt="Product Image" width="50"><?php endif; ?></td>
                            <td>
                                <a href="edit_product.php?id=<?php echo $product['product_id']; ?>" class="btn-edit">Edit</a>
                                <a href="#" class="btn-delete" data-url="delete_product.php?id=<?php echo $product['product_id']; ?>" data-type="product">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </main>
    </div>

    <!-- Custom Modal -->
    <div id="customModal" class="modal-overlay">
        <div class="modal-content">
            <h3 id="modalTitle">Confirm Action</h3>
            <p id="modalMessage">Are you sure you want to perform this action?</p>
            <div class="modal-buttons">
                <button class="modal-btn" id="modalConfirm">Yes</button>
                <button class="modal-btn cancel" id="modalCancel">Cancel</button>
            </div>
        </div>
    </div>
</body>
<script>
// Custom Modal System
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('customModal');
    const modalTitle = document.getElementById('modalTitle');
    const modalMessage = document.getElementById('modalMessage');
    const modalConfirm = document.getElementById('modalConfirm');
    const modalCancel = document.getElementById('modalCancel');
    
    let currentDeleteUrl = '';
    
    // Handle delete button clicks
    document.querySelectorAll('.btn-delete').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const deleteUrl = this.getAttribute('data-url');
            const itemType = this.getAttribute('data-type');
            
            currentDeleteUrl = deleteUrl;
            modalTitle.textContent = 'Confirm Deletion';
            modalMessage.textContent = `Are you sure you want to delete this ${itemType}?`;
            
            modal.style.display = 'flex';
        });
    });
    
    // Handle confirm button
    modalConfirm.addEventListener('click', function() {
        modal.style.display = 'none';
        
        // Show loading message
        showCustomAlert('Processing...', 'Please wait');
        
        // Redirect to delete URL
        window.location.href = currentDeleteUrl;
    });
    
    // Handle cancel button
    modalCancel.addEventListener('click', function() {
        modal.style.display = 'none';
        currentDeleteUrl = '';
    });
    
    // Close modal when clicking outside
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.style.display = 'none';
            currentDeleteUrl = '';
        }
    });
    
    // Custom alert function
    window.showCustomAlert = function(title, message) {
        modalTitle.textContent = title;
        modalMessage.textContent = message;
        modalConfirm.style.display = 'none';
        modalCancel.textContent = 'OK';
        modal.style.display = 'flex';
        
        // Reset for next use
        modalCancel.onclick = function() {
            modal.style.display = 'none';
            modalConfirm.style.display = 'inline-block';
            modalCancel.textContent = 'Cancel';
            modalCancel.onclick = null;
        };
    };
    
    // Check for success/error messages from URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    const message = urlParams.get('message');
    if (message) {
        showCustomAlert('Success', decodeURIComponent(message));
        
        // Clean URL
        const newUrl = window.location.pathname;
        window.history.replaceState({}, document.title, newUrl);
    }
    
    // Ensure background is always applied
    document.body.style.background = 'linear-gradient(135deg, #f8e7d3, #fff6ea)';
    document.body.style.backgroundAttachment = 'fixed';
});
</script>
</html>