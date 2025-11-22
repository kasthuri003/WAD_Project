<?php
// db_test.php: Test database connection and cart table

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
require_once 'db_connect.php';

echo "<h1>Database Connection Test</h1>";

// Test database connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
} else {
    echo "<p>✓ Database connection successful</p>";
}

// Test if cart table exists
$sql = "SHOW TABLES LIKE 'cart'";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    echo "<p>✓ Cart table exists</p>";
    
    // Show cart table structure
    $sql = "DESCRIBE cart";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        echo "<h2>Cart Table Structure:</h2>";
        echo "<table border='1' cellpadding='5' cellspacing='0'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['Field'] . "</td>";
            echo "<td>" . $row['Type'] . "</td>";
            echo "<td>" . $row['Null'] . "</td>";
            echo "<td>" . $row['Key'] . "</td>";
            echo "<td>" . ($row['Default'] ?? 'NULL') . "</td>";
            echo "<td>" . $row['Extra'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} else {
    echo "<p>✗ Cart table does not exist</p>";
    echo "<p>You need to create the cart table with the following structure:</p>";
    echo "<pre>
CREATE TABLE cart (
    loginid INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (loginid, product_id),
    FOREIGN KEY (loginid) REFERENCES logindetails(loginid) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES productdetails(product_id) ON DELETE CASCADE
);
</pre>";
}

// Test session
echo "<h2>Session Test</h2>";
echo "<p>Session ID: " . session_id() . "</p>";
echo "<p>Session data: " . print_r($_SESSION, true) . "</p>";

$conn->close();
?>