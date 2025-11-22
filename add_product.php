<?php
// add_product.php: Add new product with image upload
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
        error_log("Failed to prepare admin profile statement in add_product.php: " . $conn->error . " -- SQL: " . $sql);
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

// Fetch categories
$categories = [];
$result = $conn->query("SELECT category_id, name FROM categorydetails");
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

// Fetch subcategories
$subcategories = [];
$result = $conn->query("SELECT subcategory_id, category_id, name FROM subcategorydetails");
while ($row = $result->fetch_assoc()) {
    $subcategories[] = $row;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $category_id = $_POST['category_id'];
    $subcategory_id = $_POST['subcategory_id'];
    $sizes = isset($_POST['sizes']) ? $_POST['sizes'] : [];
    // Map full names to short codes if needed
    $size_map = [
        'Small' => 'S', 'Medium' => 'M', 'Large' => 'L',
        'XL' => 'XL', '2XL' => '2XL', '3XL' => '3XL',
        'S' => 'S', 'M' => 'M', 'L' => 'L'
    ];
    $sizes = array_map(function($s) use ($size_map) {
        return isset($size_map[$s]) ? $size_map[$s] : $s;
    }, $sizes);
    $sizes = array_unique(array_filter($sizes));
    $sizes_csv = count($sizes) > 0 ? implode(',', $sizes) : '';

    // Validation
    if (empty($name) || empty($price) || empty($category_id) || empty($subcategory_id)) {
        $message = "Name, price, category, and subcategory are required.";
    } elseif (!is_numeric($price) || $price <= 0) {
        $message = "Price must be a positive number.";
    } else {
        $image_path = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $target_dir = "uploads/";
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0755, true);
            }
            $target_file = $target_dir . basename($_FILES["image"]["name"]);
            $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
            if (in_array($imageFileType, ['jpg', 'png', 'jpeg', 'gif'])) {
                if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                    $image_path = $target_file;
                } else {
                    $message = "Error uploading image.";
                }
            } else {
                $message = "Only JPG, JPEG, PNG & GIF files are allowed.";
            }
        }

        if (!$message) {
            $insert_sql = "INSERT INTO productdetails (name, description, price, image, subcategory_id, sizes) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($insert_sql);
            if ($stmt === false) {
                error_log("Failed to prepare product INSERT in add_product.php: " . $conn->error . " -- SQL: " . $insert_sql);
                $message = "Unexpected database error (see server logs).";
            } else {
                $stmt->bind_param("ssdsis", $name, $description, $price, $image_path, $subcategory_id, $sizes_csv);
                if ($stmt->execute()) {
                    $message = "Product added successfully!";
                } else {
                    $message = "Error: " . $stmt->error;
                }
                $stmt->close();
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
    <title>Add Product - Velvet Vogue</title>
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

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.8rem;
            font-weight: 600;
            color: #2c4c75;
            font-size: 1rem;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #4a90e2;
            box-shadow: 0 0 10px rgba(74, 144, 226, 0.3);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        button[type="submit"] {
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.3);
            margin-top: 1rem;
        }

        button[type="submit"]:hover {
            background: linear-gradient(135deg, #1e3a5f, #357abd);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(44, 76, 117, 0.4);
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
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <header class="header">
            <h1>Add Product</h1>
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
                <li><a href="add_product.php" class="active">Add Product</a></li>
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
            <h2>Add New Product</h2>
            <?php if ($message): ?>
                <p class="message"><?php echo $message; ?></p>
            <?php endif; ?>
            <form method="POST" action="add_product.php" enctype="multipart/form-data" id="addProductForm">
                <div class="form-group">
                    <label for="name">Product Name:</label>
                    <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="description">Description:</label>
                    <textarea id="description" name="description"></textarea>
                </div>
                <div class="form-group">
                    <label for="price">Price:</label>
                    <input type="number" id="price" name="price" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="image">Image:</label>
                    <input type="file" id="image" name="image" accept="image/*">
                </div>
                <div class="form-group">
                    <label for="category_id">Category:</label>
                    <select id="category_id" name="category_id" onchange="filterSubcategories()" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="subcategory_id">Subcategory:</label>
                    <select id="subcategory_id" name="subcategory_id" required>
                        <option value="">Select Subcategory</option>
                        <?php foreach ($subcategories as $sub): ?>
                            <option value="<?php echo $sub['subcategory_id']; ?>" data-category="<?php echo $sub['category_id']; ?>"><?php echo htmlspecialchars($sub['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <div id="sizes-group">
                        <label>Available Sizes:</label>
                        <div style="display: flex; flex-wrap: wrap; gap: 12px; margin-top: 8px;">
                            <?php $all_sizes = ['S','M','L','XL','2XL','3XL']; foreach ($all_sizes as $size): ?>
                            <label style="display: flex; align-items: center; gap: 4px;">
                                <input type="checkbox" name="sizes[]" value="<?php echo $size; ?>">
                                <?php echo $size; ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div id="free-size-label" style="display:none; color:#2c4c75; font-weight:600; margin-top:8px;">Free Size – Fits All.</div>
                </div>
                <button type="submit">Add Product</button>
            </form>
        </main>
    </div>
    <script>
        // Show/hide sizes or free-size label based on subcategory
        function updateSizeVisibility() {
            const subcategorySelect = document.getElementById('subcategory_id');
            const sizesGroup = document.getElementById('sizes-group');
            const freeSizeLabel = document.getElementById('free-size-label');
            const noSizeKeywords = ['saree','dupatta','shawl','scarf','tie','belt','cap','hat','free size'];
            let subcatText = subcategorySelect.options[subcategorySelect.selectedIndex]?.text?.toLowerCase() || '';
            let isFreeSize = noSizeKeywords.some(kw => subcatText.includes(kw));
            if (isFreeSize) {
                sizesGroup.style.display = 'none';
                freeSizeLabel.style.display = 'block';
            } else {
                sizesGroup.style.display = 'block';
                freeSizeLabel.style.display = 'none';
            }
        }
        document.getElementById('subcategory_id').addEventListener('change', updateSizeVisibility);
        document.addEventListener('DOMContentLoaded', updateSizeVisibility);
        function filterSubcategories() {
            const categorySelect = document.getElementById('category_id');
            const subcategorySelect = document.getElementById('subcategory_id');
            const selectedCategory = categorySelect.value;

            // Clear subcategory selection
            subcategorySelect.innerHTML = '<option value="">Select Subcategory</option>';

            if (selectedCategory) {
                // Get all subcategory options and filter by category
                const subcategoryOptions = <?php echo json_encode($subcategories); ?>;
                subcategoryOptions.forEach(function(sub) {
                    if (sub.category_id == selectedCategory) {
                        const option = document.createElement('option');
                        option.value = sub.subcategory_id;
                        option.textContent = sub.name;
                        subcategorySelect.appendChild(option);
                    }
                });
            }
        }
    </script>
</body>
</html>