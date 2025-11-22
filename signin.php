<?php
// Display all errors for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start a PHP session
session_start();

// Include the database connection file
require 'db_connect.php';

// Check if the form was submitted using POST method
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize and get form data
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];

    // SQL query to find the user by their email
    $sql = "SELECT loginid, username, password, role FROM logindetails WHERE email = ?";
    
    // Use prepared statements to prevent SQL injection
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        // Handle prepare error
        die("Error preparing statement: " . $conn->error);
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    // Check if a user was found
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Verify the password using the stored hash, or fallback to plain text if needed.
        // NOTE: This is less secure and should only be used for debugging or compatibility.
        if (password_verify($password, $user['password']) || $password === $user['password']) {
            // Password is correct, create a session for the user
            $_SESSION['loginid'] = $user['loginid'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            // Transfer guest cart to user account if user is logging in
            if ($user['role'] == 'User') {
                require_once 'cart_manager.php';
                $cart_manager = new CartManager($conn);
                $cart_manager->transferGuestCartToUser($user['loginid']);
            }
            
            // Redirect based on the user's role
            if ($user['role'] == 'Admin') {
                header("Location: dashboard.php");
            } else { // 'User'
                header("Location: home.php");
            }
            exit();
        } else {
            // Password is incorrect
            $_SESSION['error'] = "Invalid email or password.";
            header("Location: login.html?error=invalid_credentials");
            exit();
        }
    } else {
        // No user found with that email
        $_SESSION['error'] = "Invalid email or password.";
        header("Location: login.html?error=invalid_credentials");
        exit();
    }

    $stmt->close();
}

$conn->close();

// Fallback message if nothing else happens (should not be reached)
echo '<h2>Something went wrong. No redirect or output was sent.</h2>';
?>