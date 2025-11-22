<?php
// Start a PHP session
session_start();

// Include the database connection file
require 'db_connect.php';

// Check if the form was submitted using POST method
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize and get form data
    $username = $conn->real_escape_string($_POST['username']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $role = $conn->real_escape_string($_POST['role']);

    // Hash the password for security before storing it in the database
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // SQL query to insert new user data into the 'logindetails' table
    $sql = "INSERT INTO logindetails (username, password, email, role) VALUES (?, ?, ?, ?)";
    
    // Use prepared statements to prevent SQL injection
    $stmt = $conn->prepare($sql);

    // If prepare fails, show the exact error for debugging
    if ($stmt === false) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("ssss", $username, $hashed_password, $email, $role);
    
    // Execute the statement and check for success
    if ($stmt->execute()) {
        // Redirect to the login page with a success message
        $_SESSION['message'] = "Account created successfully! Please sign in.";
        header("Location: login.html?tab=signin");
        exit();
    } else {
        // Handle error if the query fails - output full error for debugging
        die("Execute failed: " . $stmt->error);
    }

    $stmt->close();
}

$conn->close();
?>