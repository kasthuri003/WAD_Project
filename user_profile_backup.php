<?php
// user_profile.php: User profile management page
session_start();
if (!isset($_SESSION['loginid']) || $_SESSION['role'] !== 'User') {
    header('Location: signin.php');
    exit();
}

include 'db_connect.php';

$message = '';
$user = null;
$login_data = null;

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $username = trim($_POST['username']);
        $gender = $_POST['gender'];
        $language = trim($_POST['language']);
        $country = trim($_POST['country']);
        $address = trim($_POST['address']);
        $contact_no = trim($_POST['contact_no']);
        $date_of_birth = $_POST['date_of_birth'];

        // Validation
        if (empty($name) || empty($email) || empty($username)) {
            throw new Exception("Name, email, and username are required.");
        } elseif (!empty($contact_no) && !preg_match('/^[0-9+\-\s]+$/', $contact_no)) {
            throw new Exception("Invalid contact number format. Only numbers, spaces, + and - are allowed.");
        }

        // Handle image upload
        $image = '';
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/users/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
            $new_filename = 'user_' . $_SESSION['loginid'] . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                $image = $upload_path;
            }
        }

        // Update login details
        $stmt = $conn->prepare("UPDATE logindetails SET username = ?, email = ? WHERE loginid = ?");
        $stmt->bind_param("ssi", $username, $email, $_SESSION['loginid']);
        $stmt->execute();
        $stmt->close();
        
        // Check if user details exist
        $stmt = $conn->prepare("SELECT * FROM userdetails WHERE loginid = ?");
        $stmt->bind_param("i", $_SESSION['loginid']);
        $stmt->execute();
        $result = $stmt->get_result();
        $existing_user = $result->fetch_assoc();
        $stmt->close();
        
        // Update or insert user details
        if ($existing_user) {
            // If image was uploaded, use the new image, otherwise keep the existing one
            if (!empty($image)) {
                $stmt2 = $conn->prepare("UPDATE userdetails SET name = ?, gender = ?, image = ?, language = ?, country = ?, address = ?, contact_no = ?, date_of_birth = ? WHERE loginid = ?");
                $stmt2->bind_param("ssssssssi", $name, $gender, $image, $language, $country, $address, $contact_no, $date_of_birth, $_SESSION['loginid']);
            } else {
                // Get existing image if not uploading a new one
                $existing_image = $existing_user['image'] ?? '';
                $stmt2 = $conn->prepare("UPDATE userdetails SET name = ?, gender = ?, image = ?, language = ?, country = ?, address = ?, contact_no = ?, date_of_birth = ? WHERE loginid = ?");
                $stmt2->bind_param("ssssssssi", $name, $gender, $existing_image, $language, $country, $address, $contact_no, $date_of_birth, $_SESSION['loginid']);
            }
        } else {
            $stmt2 = $conn->prepare("INSERT INTO userdetails (loginid, name, gender, image, language, country, address, contact_no, date_of_birth) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt2->bind_param("issssssss", $_SESSION['loginid'], $name, $gender, $image, $language, $country, $address, $contact_no, $date_of_birth);
        }
        $stmt2->execute();
        $stmt2->close();
        
        $message = "Profile updated successfully!";
        $_SESSION['username'] = $username;
        
    } catch (Exception $e) {
        $message = $e->getMessage();
    }
}

// Get user data (moved after form processing to ensure fresh data)
try {
    $id = $_SESSION['loginid'];
    
    // Fetch login data
    $stmt = $conn->prepare("SELECT * FROM logindetails WHERE loginid = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $login_data = $result->fetch_assoc();
    }
    $stmt->close();

    // Fetch user profile data
    $stmt = $conn->prepare("SELECT * FROM userdetails WHERE loginid = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
    }
    $stmt->close();
} catch (Exception $e) {
    $message = "Error loading profile.";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Velvet Vogue</title>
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


        .navbar {
            width: 100%;
            background: rgba(255,255,255,0.7);
            box-shadow: 0 8px 32px rgba(44,76,117,0.10);
            padding: 0.7rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(12px);
            border-bottom: 1.5px solid rgba(44,76,117,0.08);
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            padding: 0 0.5rem 0 0.5rem;
            gap: 0.5rem;
        }

        .nav-logo {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .nav-logo img {
            width: 64px;
            height: 64px;
            object-fit: contain;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(44,76,117,0.10);
        }

        .logo-text {
            font-family: 'Playfair Display', serif;
            font-size: 2.1rem;
            font-weight: 900;
            color: #2c4c75;
            letter-spacing: 1px;
            text-shadow: 0 2px 8px rgba(44,76,117,0.08);
        }

        .nav-links {
            display: flex;
            gap: 1.5rem;
            align-items: center;
            background: rgba(255,255,255,0.5);
            border-radius: 18px;
            padding: 0.3rem 1.2rem;
            box-shadow: 0 2px 8px rgba(44,76,117,0.06);
        }

        .nav-links a {
            text-decoration: none;
            color: #2c4c75;
            font-weight: 600;
            padding: 0.5rem 1.1rem;
            border-radius: 18px;
            font-size: 1.05rem;
            letter-spacing: 0.2px;
            transition: all 0.25s cubic-bezier(.4,2,.3,1);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-links a:hover, .nav-links a.active {
            color: #fff;
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            box-shadow: 0 4px 16px rgba(44,76,117,0.13);
            transform: translateY(-2px) scale(1.04);
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            color: white;
            padding: 0.5rem 1.2rem;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(.4,2,.3,1);
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.13);
            font-size: 1.05rem;
        }

        .user-profile:hover {
            transform: translateY(-2px) scale(1.04);
            box-shadow: 0 8px 24px rgba(44, 76, 117, 0.18);
        }

        .user-profile-image {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            object-fit: cover;
            border: 2.5px solid #fff;
            box-shadow: 0 2px 8px rgba(44,76,117,0.10);
        }

        .user-profile-placeholder {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #fff;
            color: #2c4c75;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.1rem;
            box-shadow: 0 2px 8px rgba(44,76,117,0.10);
        }

        .logout-btn {
            background: #e74c3c;
            color: white !important;
            padding: 0.5rem 1rem !important;
            border-radius: 25px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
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

        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
            text-align: center;
        }

        .message.success {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
        }

        .message.error {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
        }

        .profile-container {
            display: grid;
            grid-template-columns: 500px 1fr;
            gap: 3rem;
        }

        .profile-display, .profile-edit {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(44, 76, 117, 0.1);
            border: 1px solid rgba(44, 76, 117, 0.1);
        }

        .profile-display h3, .profile-edit h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            color: #2c4c75;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            position: relative;
        }

        .profile-display h3::after, .profile-edit h3::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background: linear-gradient(135deg, #2c4c75, #4a90e2);
            border-radius: 3px;
        }

        .profile-info {
            display: flex;
            gap: 2rem;
            align-items: flex-start;
            padding: 1rem 0;
        }

        .profile-image {
            flex-shrink: 0;
        }

        .current-image {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #4a90e2;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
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
            font-size: 0.9rem;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .profile-details {
            flex: 1;
            word-wrap: break-word;
            word-break: break-word;
            min-width: 0; /* Allow flex item to shrink below content size */
        }

        .profile-details p {
            margin: 0.5rem 0;
            padding: 0.5rem 0;
            display: flex;
            align-items: flex-start;
            border-bottom: 1px solid #eee;
            word-wrap: break-word;
            word-break: break-word;
        }

        .profile-details p:last-child {
            border-bottom: none;
        }

        .profile-details strong {
            color: #2c4c75;
            min-width: 120px;
            margin-right: 1rem;
            font-weight: 600;
        }

        .profile-details span {
            flex: 1;
            word-wrap: break-word;
            word-break: break-word;
            white-space: normal;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2c4c75;
            font-weight: 600;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #4a90e2;
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
        }

        .btn {
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            margin-top: 1rem;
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

        @media (max-width: 1024px) {
            .profile-container {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
            
            .profile-info {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
            
            .profile-details p {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .profile-details strong {
                min-width: auto;
                margin-right: 0;
                margin-bottom: 0.25rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container" style="justify-content:flex-start;gap:0.5rem;">
            <div style="display:flex;align-items:center;gap:0.5rem;width:auto;">
                <div class="nav-logo" style="white-space:nowrap;display:flex;align-items:center;gap:10px;">
                    <img src="pictures/V-removebg-preview.png" alt="Velvet Vogue Logo">
                    <span class="logo-text" style="white-space:nowrap;">Velvet Vogue</span>
                </div>
                <div class="nav-links" style="gap:0.7rem;padding:0.3rem 0.7rem;">
                    <a href="home.php">Home</a>
                    <a href="about.php">About</a>
                    <a href="product.php">Products</a>
                    <a href="contact.php">Contact</a>
                    <?php if (isset($_SESSION['loginid']) && isset($_SESSION['role'])): ?>
                    <a href="cart.php">
                        <i class="fas fa-shopping-cart"></i>
                    </a>
                    <a href="my_orders.php" style="white-space:nowrap;display:inline-flex;align-items:center;gap:0.5rem;">
                        <i class="fas fa-box"></i> My Orders
                    </a>
                    <?php endif; ?>
                    <div class="user-profile">
                        <?php if (!empty($user['image']) && file_exists($user['image'])): ?>
                            <img src="<?php echo htmlspecialchars($user['image']); ?>" alt="Profile" class="user-profile-image">
                        <?php else: ?>
                            <div class="user-profile-placeholder">
                                <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                        <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    </div>
                    <a href="logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>My Profile</h1>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo strpos($message, 'successfully') !== false ? 'success' : 'error'; ?>">
                <i class="fas <?php echo strpos($message, 'successfully') !== false ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="profile-container">
            <!-- Profile Display Section -->
            <div class="profile-display">
                <h3>Current Profile Information</h3>
                <div class="profile-info">
                    <div class="profile-image">
                        <?php if (!empty($user['image']) && file_exists($user['image'])): ?>
                            <img src="<?php echo htmlspecialchars($user['image']); ?>" alt="Profile Image" class="current-image">
                        <?php else: ?>
                            <div class="no-image">No Profile Image</div>
                        <?php endif; ?>
                    </div>
                    <div class="profile-details">
                        <p><strong>Name:</strong> <span><?php echo htmlspecialchars($user['name'] ?? 'Not set'); ?></span></p>
                        <p><strong>Username:</strong> <span><?php echo htmlspecialchars($login_data['username'] ?? 'Not set'); ?></span></p>
                        <p><strong>Email:</strong> <span><?php echo htmlspecialchars($login_data['email'] ?? 'Not set'); ?></span></p>
                        <p><strong>Gender:</strong> <span><?php echo htmlspecialchars($user['gender'] ?? 'Not set'); ?></span></p>
                        <p><strong>Date of Birth:</strong> <span><?php echo htmlspecialchars($user['date_of_birth'] ?? 'Not set'); ?></span></p>
                        <p><strong>Contact:</strong> <span><?php echo htmlspecialchars($user['contact_no'] ?? 'Not set'); ?></span></p>
                        <p><strong>Country:</strong> <span><?php echo htmlspecialchars($user['country'] ?? 'Not set'); ?></span></p>
                    </div>
                </div>
            </div>

            <!-- Profile Edit Section -->
            <div class="profile-edit">
                <h3>Edit Profile</h3>
                <form method="POST" action="user_profile.php" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Full Name:</label>
                            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required>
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
                            <input type="text" id="contact_no" name="contact_no" value="<?php echo htmlspecialchars($user['contact_no'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="gender">Gender:</label>
                            <select id="gender" name="gender">
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo ($user['gender'] ?? '') === 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo ($user['gender'] ?? '') === 'Female' ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo ($user['gender'] ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="date_of_birth">Date of Birth:</label>
                            <input type="date" id="date_of_birth" name="date_of_birth" value="<?php echo htmlspecialchars($user['date_of_birth'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="language">Language:</label>
                            <input type="text" id="language" name="language" value="<?php echo htmlspecialchars($user['language'] ?? ''); ?>" placeholder="e.g., English">
                        </div>
                        <div class="form-group">
                            <label for="country">Country:</label>
                            <input type="text" id="country" name="country" value="<?php echo htmlspecialchars($user['country'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="address">Address:</label>
                        <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="profile_image">Profile Image:</label>
                        <input type="file" id="profile_image" name="profile_image" accept="image/*">
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Update Profile
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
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
        });
    </script>
</body>
</html>