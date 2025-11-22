<?php
// Test script to see what categories exist in database
session_start();
include 'db_connect.php';

echo "<h2>Categories in Database:</h2>";
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Category ID</th><th>Category Name</th></tr>";

$category_sql = "SELECT category_id, name FROM categorydetails ORDER BY name";
$category_result = $conn->query($category_sql);

if ($category_result && $category_result->num_rows > 0) {
    while ($row = $category_result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['category_id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='2'>No categories found</td></tr>";
}

echo "</table>";

$conn->close();
?>
