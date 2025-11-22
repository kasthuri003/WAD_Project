<?php
// admin_profile.php: View and edit admin profile
session_start();
if (!isset($_SESSION['loginid']) || $_SESSION['role'] !== 'Admin') {
    header('Location: signin.php');
    exit();
}

// Enable mysqli error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

include 'db_connect.php';

$message = '';
$admin = null;
$login_data = null;

try {
    
    // Fetch current user login data
    $id = $_SESSION['loginid'];
    $sql1 = "SELECT * FROM logindetails WHERE loginid = ?";
    $stmt = $conn->prepare($sql1);
    if ($stmt === false) {
        $error_detail = $conn->error;
        error_log("Failed to prepare statement for logindetails: " . $error_detail . " -- SQL: " . $sql1);
        $message = "Database error: " . $error_detail;
    } else {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows === 1) {
            $login_data = $result->fetch_assoc();
        } else {
            $message = "Admin not found in logindetails.";
        }
        $stmt->close();
    }

    // Fetch admin profile data using loginid as foreign key
    $sql2 = "SELECT * FROM admindetails WHERE loginid = ?";
    $stmt = $conn->prepare($sql2);
    if ($stmt === false) {
        $error_detail = $conn->error;
        error_log("Failed to prepare statement for admindetails: " . $error_detail . " -- SQL: " . $sql2);
        $message = "Database error: Table 'admindetails' may not exist. Error: " . $error_detail;
    } else {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows === 1) {
            $admin = $result->fetch_assoc();
        } else {
            // Admin details not found - this is OK, will be created on first save
            $admin = null;
        }
        $stmt->close();
    }
} catch (mysqli_sql_exception $e) {
    $error_detail = $e->getMessage();
    $message = "Database error: " . $error_detail;
    error_log("Profile load error: " . $error_detail);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // Start transaction for atomic operations
        $conn->autocommit(false);
        
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $username = trim($_POST['username']);
        $gender = $_POST['gender'];
        $language = trim($_POST['language']);
        $country = trim($_POST['country']);
        $address = trim($_POST['address']);
        $contact_no = trim($_POST['contact_no']);
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        // Handle file upload for profile image
        $image = $admin['image'] ?? ''; // Keep existing image by default
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            $file_type = $_FILES['profile_image']['type'];
            
            if (in_array($file_type, $allowed_types)) {
                $upload_dir = 'uploads/profiles/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
                $new_filename = 'admin_' . $id . '_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                    $image = $upload_path;
                } else {
                    throw new Exception("Error uploading profile image.");
                }
            } else {
                throw new Exception("Invalid image format. Please upload JPG, PNG, or GIF files only.");
            }
        }

        // Validation
        if (empty($name) || empty($email) || empty($username)) {
            throw new Exception("Name, email, and username are required.");
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format.");
        } elseif (!empty($contact_no) && !preg_match('/^[0-9+\-\s]+$/', $contact_no)) {
            throw new Exception("Invalid contact number format. Only numbers, spaces, + and - are allowed.");
        }

        // Check if email is taken by another admin
        $stmt = $conn->prepare("SELECT loginid FROM logindetails WHERE email = ? AND loginid != ?");
        $stmt->bind_param("si", $email, $id);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $stmt->close();
            throw new Exception("Email already in use by another admin.");
        }
        $stmt->close();
        
        // Handle password update with proper hashing
        $update_password = false;
        if (!empty($new_password)) {
            if (empty($current_password)) {
                throw new Exception("Current password is required to change password.");
            } elseif (!password_verify($current_password, $login_data['password'])) {
                throw new Exception("Current password is incorrect.");
            } elseif ($new_password !== $confirm_password) {
                throw new Exception("New passwords do not match.");
            } elseif (strlen($new_password) < 6) {
                throw new Exception("New password must be at least 6 characters.");
            } else {
                $update_password = true;
            }
        }

        // Update login details
        if ($update_password) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE logindetails SET username = ?, email = ?, password = ? WHERE loginid = ?");
            $stmt->bind_param("sssi", $username, $email, $hashed_password, $id);
        } else {
            $stmt = $conn->prepare("UPDATE logindetails SET username = ?, email = ? WHERE loginid = ?");
            $stmt->bind_param("ssi", $username, $email, $id);
        }
        
        if (!$stmt->execute()) {
            $stmt->close();
            throw new Exception("Error updating login details: " . $stmt->error);
        }
        $stmt->close();
        
        // Update or insert admin details using loginid as foreign key, no username/email
        if ($admin) {
            $stmt2 = $conn->prepare("UPDATE admindetails SET name = ?, gender = ?, image = ?, language = ?, country = ?, address = ?, contact_no = ? WHERE loginid = ?");
            if (!$stmt2) {
                throw new Exception("Database error preparing UPDATE: " . $conn->error);
            }
            $stmt2->bind_param("sssssssi", $name, $gender, $image, $language, $country, $address, $contact_no, $id);
        } else {
            $stmt2 = $conn->prepare("INSERT INTO admindetails (loginid, name, gender, image, language, country, address, contact_no) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            if (!$stmt2) {
                throw new Exception("Database error preparing INSERT: " . $conn->error);
            }
            $stmt2->bind_param("isssssss", $id, $name, $gender, $image, $language, $country, $address, $contact_no);
        }
        
        if (!$stmt2->execute()) {
            $error_msg = $stmt2->error;
            $stmt2->close();
            throw new Exception("Error updating admin details: " . $error_msg);
        }
        $stmt2->close();
        
        // Commit transaction
        $conn->commit();
        $conn->autocommit(true);
        
        $message = "Profile updated successfully!";
        $_SESSION['username'] = $username;
        
        // Refresh admin data using loginid as foreign key
        $stmt3 = $conn->prepare("SELECT * FROM admindetails WHERE loginid = ?");
        $stmt3->bind_param("i", $id);
        $stmt3->execute();
        $result = $stmt3->get_result();
        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
        }
        $stmt3->close();
        
        // Refresh login data to show updated username and email
        $stmt4 = $conn->prepare("SELECT * FROM logindetails WHERE loginid = ?");
        $stmt4->bind_param("i", $id);
        $stmt4->execute();
        $result = $stmt4->get_result();
        if ($result->num_rows === 1) {
            $login_data = $result->fetch_assoc();
        }
        $stmt4->close();
        
    } catch (mysqli_sql_exception $e) {
        // Rollback transaction on database error
        $conn->rollback();
        $conn->autocommit(true);
        
        if (strpos($e->getMessage(), 'Lock wait timeout') !== false) {
            $message = "Database is currently busy. Please wait a moment and try again.";
        } else {
            $message = "Database error: " . $e->getMessage();
        }
        error_log("Database error in admin_profile.php: " . $e->getMessage());
        
    } catch (Exception $e) {
        // Rollback transaction on any other error
        $conn->rollback();
        $conn->autocommit(true);
        
        $message = $e->getMessage();
        error_log("Error in admin_profile.php: " . $e->getMessage());
    }
}
try {
    $conn->close();
} catch (mysqli_sql_exception $e) {
    // Log error but don't show to user
    error_log("Error closing database connection: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - Velvet Vogue</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Reset and Base Styles */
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
        }

        .user-info a {
            color: #f8e7d3;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .user-info a:hover {
            color: white;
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

        /* Profile-specific styles */
        .profile-container {
            display: grid;
            grid-template-columns: 510px 2fr;
            gap: 40px;
            margin: 20px auto;
            max-width: 1800px;
            padding: 0 20px;
        }
        
        .profile-display, .profile-edit {
            background: #fff;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            min-width: 0;
            overflow: hidden;
        }
        
        .profile-display {
            width: 510px;
            flex-shrink: 0;
            overflow-wrap: break-word;
        }
        
        .profile-display h3, .profile-edit h3 {
            margin-top: 0;
            color: #2c4c75;
            border-bottom: 2px solid #4a90e2;
            padding-bottom: 10px;
            font-family: 'Playfair Display', serif;
            font-weight: 700;
        }
        
        .profile-info {
            display: flex;
            gap: 20px;
            align-items: flex-start;
        }
        
        .profile-image {
            flex-shrink: 0;
        }
        
        .current-image {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #4a90e2;
        }
        
        .no-image {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px dashed #ddd;
            color: #666;
            font-size: 12px;
            text-align: center;
        }
        
        .profile-details p {
            margin: 8px 0;
            padding: 8px 12px;
            background: #f8f9fa;
            border-radius: 5px;
            min-height: 20px;
            display: flex;
            align-items: flex-start;
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
            flex-wrap: wrap;
        }
        
        .profile-details strong {
            color: #2c4c75;
            min-width: 120px;
            display: inline-block;
            flex-shrink: 0;
            margin-right: 10px;
        }
        
        .profile-details span {
            flex: 1;
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 25px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-row .form-group {
            margin-bottom: 0;
            padding: 0 5px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
            box-sizing: border-box;
            max-width: 100%;
        }
        
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: #4a90e2;
            box-shadow: 0 0 10px rgba(74, 144, 226, 0.3);
        }
        
        .password-section {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .password-section h4 {
            color: #2c4c75;
            margin-bottom: 15px;
            font-family: 'Playfair Display', serif;
            font-weight: 600;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .btn-primary, .btn-secondary {
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.3);
        }
        
        .btn-primary:hover {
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
            transform: translateY(-2px);
        }
        
        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: bold;
        }
        
        .message.success {
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
            color: #2c4c75;
            border: 1px solid #4a90e2;
        }
        
        .message.error {
            background: #fce4ec;
            color: #c2185b;
            border: 1px solid #f8bbd9;
        }
        
        .form-group small {
            color: #666;
            font-size: 12px;
            margin-top: 5px;
            display: block;
        }
        
        @media (max-width: 768px) {
            .profile-container {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .profile-info {
                flex-direction: column;
                align-items: center;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <header class="header">
            <h1>Admin Profile</h1>
        </header>
        <nav class="sidebar">
            <ul>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="add_product.php">Add Product</a></li>
                <li><a href="view_products.php">Manage Products</a></li>
                <li><a href="view_categories.php">Manage Categories</a></li>
                <li><a href="view_orders.php">Manage Orders</a></li>
                <li><a href="view_customers.php">Manage Customers</a></li>
                <li><a href="view_contactus.php">Contact Us Messages</a></li>
                <li><a href="admin_profile.php" class="active">Admin Profile</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="main-content">
            <h2>Admin Profile Management</h2>
            <?php if ($message): ?>
                <p class="message <?php echo strpos($message, 'successfully') !== false ? 'success' : 'error'; ?>"><?php echo $message; ?></p>
            <?php endif; ?>
            
            <div class="profile-container">
                <!-- Profile Display Section -->
                <div class="profile-display">
                    <h3>Current Profile Information</h3>
                    <div class="profile-info">
                        <div class="profile-image">
                            <?php if (!empty($admin['image']) && file_exists($admin['image'])): ?>
                                <img src="<?php echo htmlspecialchars($admin['image']); ?>" alt="Profile Image" class="current-image">
                            <?php else: ?>
                                <div class="no-image">No Profile Image</div>
                            <?php endif; ?>
                        </div>
                        <div class="profile-details">
                            <p><strong>Name:</strong> <span><?php echo htmlspecialchars($admin['name'] ?? 'Not set'); ?></span></p>
                            <p><strong>Username:</strong> <span><?php echo htmlspecialchars($login_data['username'] ?? 'Not set'); ?></span></p>
                            <p><strong>Email:</strong> <span><?php echo htmlspecialchars($login_data['email'] ?? 'Not set'); ?></span></p>
                            <p><strong>Gender:</strong> <span><?php echo htmlspecialchars($admin['gender'] ?? 'Not set'); ?></span></p>
                            <p><strong>Language:</strong> <span><?php echo htmlspecialchars($admin['language'] ?? 'Not set'); ?></span></p>
                            <p><strong>Country:</strong> <span><?php echo htmlspecialchars($admin['country'] ?? 'Not set'); ?></span></p>
                            <p><strong>Contact:</strong> <span><?php echo htmlspecialchars($admin['contact_no'] ?? 'Not set'); ?></span></p>
                            <p><strong>Address:</strong> <span><?php echo htmlspecialchars($admin['address'] ?? 'Not set'); ?></span></p>
                        </div>
                    </div>
                </div>
                
                <!-- Profile Edit Section -->
                <div class="profile-edit">
                    <h3>Edit Profile</h3>
                    <form method="POST" action="admin_profile.php" id="profileForm" enctype="multipart/form-data">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name">Full Name:</label>
                                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($admin['name'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="username">Username:</label>
                                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($login_data['username'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="email">Email:</label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($login_data['email'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="contact_no">Contact Number:</label>
                                <input type="text" id="contact_no" name="contact_no" value="<?php echo htmlspecialchars($admin['contact_no'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="gender">Gender:</label>
                                <select id="gender" name="gender">
                                    <option value="">Select Gender</option>
                                    <option value="Male" <?php echo ($admin['gender'] ?? '') === 'Male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?php echo ($admin['gender'] ?? '') === 'Female' ? 'selected' : ''; ?>>Female</option>
                                    <option value="Other" <?php echo ($admin['gender'] ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="language">Language:</label>
                                <input type="text" id="language" name="language" value="<?php echo htmlspecialchars($admin['language'] ?? ''); ?>" placeholder="e.g., English, Spanish">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="country">Country:</label>
                            <input type="text" id="country" name="country" value="<?php echo htmlspecialchars($admin['country'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="address">Address:</label>
                            <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($admin['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="profile_image">Profile Image:</label>
                            <input type="file" id="profile_image" name="profile_image" accept="image/*">
                            <small>Supported formats: JPG, PNG, GIF (Max size: 5MB)</small>
                        </div>
                        
                        <div class="password-section">
                            <h4>Change Password (Optional)</h4>
                            <div class="form-group">
                                <label for="current_password">Current Password:</label>
                                <input type="password" id="current_password" name="current_password">
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="new_password">New Password:</label>
                                    <input type="password" id="new_password" name="new_password">
                                </div>
                                <div class="form-group">
                                    <label for="confirm_password">Confirm New Password:</label>
                                    <input type="password" id="confirm_password" name="confirm_password">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn-primary">Update Profile</button>
                            <button type="reset" class="btn-secondary">Reset Form</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <script src="validation.js"></script>
    <script>
        // Store original form values for reset functionality
        const originalValues = {
            name: "<?php echo htmlspecialchars($admin['name'] ?? ''); ?>",
            username: "<?php echo htmlspecialchars($login_data['username'] ?? ''); ?>",
            email: "<?php echo htmlspecialchars($login_data['email'] ?? ''); ?>",
            contact_no: "<?php echo htmlspecialchars($admin['contact_no'] ?? ''); ?>",
            gender: "<?php echo htmlspecialchars($admin['gender'] ?? ''); ?>",
            language: "<?php echo htmlspecialchars($admin['language'] ?? ''); ?>",
            country: "<?php echo htmlspecialchars($admin['country'] ?? ''); ?>",
            address: "<?php echo htmlspecialchars($admin['address'] ?? ''); ?>"
        };
        
        // Add contact number validation to allow only numbers and +, -, space
        document.addEventListener('DOMContentLoaded', function() {
            const contactInput = document.getElementById('contact_no');
            
            if (contactInput) {
                contactInput.addEventListener('input', function(e) {
                    // Remove any character that is not a digit, +, -, or space
                    this.value = this.value.replace(/[^0-9+\-\s]/g, '');
                });
                
                contactInput.addEventListener('keypress', function(e) {
                    // Allow: backspace, delete, tab, escape, enter
                    if ([46, 8, 9, 27, 13].indexOf(e.keyCode) !== -1 ||
                        // Allow: Ctrl+A, Ctrl+C, Ctrl+V, Ctrl+X
                        (e.keyCode === 65 && e.ctrlKey === true) ||
                        (e.keyCode === 67 && e.ctrlKey === true) ||
                        (e.keyCode === 86 && e.ctrlKey === true) ||
                        (e.keyCode === 88 && e.ctrlKey === true) ||
                        // Allow: home, end, left, right
                        (e.keyCode >= 35 && e.keyCode <= 39)) {
                        return; // let it happen, don't do anything
                    }
                    
                    // Ensure that it is a number or +, -, space
                    if ((e.shiftKey || (e.keyCode < 48 || e.keyCode > 57)) && 
                        (e.keyCode < 96 || e.keyCode > 105) && 
                        e.keyCode !== 43 && // +
                        e.keyCode !== 45 && // -
                        e.keyCode !== 32) { // space
                        e.preventDefault();
                    }
                });
            }
            
            // Reset form to original values
            function resetFormToOriginal() {
                document.getElementById('name').value = originalValues.name;
                document.getElementById('username').value = originalValues.username;
                document.getElementById('email').value = originalValues.email;
                document.getElementById('contact_no').value = originalValues.contact_no;
                document.getElementById('gender').value = originalValues.gender;
                document.getElementById('language').value = originalValues.language;
                document.getElementById('country').value = originalValues.country;
                document.getElementById('address').value = originalValues.address;
                
                // Clear password fields
                document.getElementById('current_password').value = '';
                document.getElementById('new_password').value = '';
                document.getElementById('confirm_password').value = '';
                
                // Clear file input
                document.getElementById('profile_image').value = '';
            }
            
            // Add event listener to reset button
            const resetBtn = document.querySelector('button[type="reset"]');
            if (resetBtn) {
                resetBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    resetFormToOriginal();
                });
            }
        });
    </script>
</body>
</html>