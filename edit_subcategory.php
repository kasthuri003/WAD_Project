<?php
// edit_subcategory.php: Edit existing subcategory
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
    $id_temp = $_SESSION['loginid'];
    $sql_temp = "SELECT image, name FROM admindetails WHERE loginid = ?";
    $stmt_temp = $conn->prepare($sql_temp);
    if ($stmt_temp === false) {
        error_log("Failed to prepare admin profile statement in edit_subcategory.php: " . $conn->error . " -- SQL: " . $sql_temp);
    } else {
        $stmt_temp->bind_param("i", $id_temp);
        $stmt_temp->execute();
        $result_temp = $stmt_temp->get_result();
        if ($result_temp && $result_temp->num_rows === 1) {
            $admin_data = $result_temp->fetch_assoc();
            $admin_image = $admin_data['image'] ?? '';
            $admin_name = $admin_data['name'] ?? $_SESSION['username'];
        }
        $stmt_temp->close();
    }
} catch (mysqli_sql_exception $e) {
    // Silently handle error, use default values
}

// Fetch categories for dropdown
$categories = [];
$result = $conn->query("SELECT category_id, name FROM categorydetails ORDER BY name");
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

$message = '';
$subcategory = null;

    if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $select_sql = "SELECT * FROM subcategorydetails WHERE subcategory_id = ?";
    $stmt = $conn->prepare($select_sql);
    if ($stmt === false) {
        error_log("Failed to prepare subcategory SELECT in edit_subcategory.php: " . $conn->error . " -- SQL: " . $select_sql);
        $message = "Unexpected database error (see server logs).";
    } else {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 1) {
            $subcategory = $result->fetch_assoc();
        } else {
            $message = "Subcategory not found.";
        }
        $stmt->close();
    }
} else {
    $message = "No subcategory ID provided.";
}

if (!$subcategory) {
    echo $message;
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $category_id = $_POST['category_id'];

    // Validation
    if (empty($name) || empty($category_id)) {
        $message = "Subcategory name and category are required.";
    } else {
        // Check if subcategory name already exists in this category (excluding current subcategory)
        $check_sql = "SELECT subcategory_id FROM subcategorydetails WHERE name = ? AND category_id = ? AND subcategory_id != ?";
        $check_stmt = $conn->prepare($check_sql);
        if ($check_stmt === false) {
            error_log("Failed to prepare subcategory name-check in edit_subcategory.php: " . $conn->error . " -- SQL: " . $check_sql);
            $message = "Unexpected database error (see server logs).";
        } else {
            $check_stmt->bind_param("sii", $name, $category_id, $id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            if ($check_result->num_rows > 0) {
                $message = "Subcategory with this name already exists in the selected category.";
                $check_stmt->close();
            } else {
                $check_stmt->close();
                
                // Update subcategory
                $update_sql = "UPDATE subcategorydetails SET name = ?, category_id = ? WHERE subcategory_id = ?";
                $update_stmt = $conn->prepare($update_sql);
                if ($update_stmt === false) {
                    error_log("Failed to prepare subcategory UPDATE in edit_subcategory.php: " . $conn->error . " -- SQL: " . $update_sql);
                    $message = "Unexpected database error (see server logs).";
                } else {
                    $update_stmt->bind_param("sii", $name, $category_id, $id);
                    if ($update_stmt->execute()) {
                        $message = "Subcategory updated successfully!";
                        $update_stmt->close();
                        
                        // Redirect to manage categories page after successful update
                        header('Location: view_categories.php?message=' . urlencode($message));
                        exit();
                    } else {
                        $message = "Error: " . $update_stmt->error;
                        $update_stmt->close();
                    }
                }
            }
        }
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Subcategory - Velvet Vogue</title>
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
            font-weight: 500;
        }

        .message.success {
            color: #2c4c75;
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
            border: 1px solid #4a90e2;
        }

        .message.error {
            color: #c2185b;
            background: #fce4ec;
            border: 1px solid #f8bbd9;
        }

        .form-container {
            background: rgba(255, 255, 255, 0.9);
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.1);
            max-width: 600px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
            box-sizing: border-box;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #4a90e2;
            box-shadow: 0 0 10px rgba(74, 144, 226, 0.3);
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
            margin-right: 1rem;
        }

        .btn:hover {
            background: linear-gradient(135deg, #1e3a5f, #357abd);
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
    </style>
</head>
<body>
    <div class="dashboard">
        <header class="header">
            <h1>Edit Subcategory</h1>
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
                <li><a href="view_categories.php" class="active">Manage Categories</a></li>
                <li><a href="view_orders.php">Manage Orders</a></li>
                <li><a href="view_customers.php">Manage Customers</a></li>
                <li><a href="view_contactus.php">Contact Us Messages</a></li>
                <li><a href="admin_profile.php">Admin Profile</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="main-content">
            <h2>Edit Subcategory</h2>
            <?php if ($message): ?>
                <p class="message <?php echo strpos($message, 'successfully') !== false ? 'success' : 'error'; ?>"><?php echo $message; ?></p>
            <?php endif; ?>
            
            <div class="form-container">
                <form method="POST" action="edit_subcategory.php?id=<?php echo $subcategory['subcategory_id']; ?>">
                    <div class="form-group">
                        <label for="category_id">Category:</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['category_id']; ?>" <?php if ($cat['category_id'] == $subcategory['category_id']) echo 'selected'; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="name">Subcategory Name:</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($subcategory['name']); ?>" required>
                    </div>
                    <button type="submit" class="btn">Update Subcategory</button>
                    <a href="view_categories.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </main>
    </div>
</body>
</html>