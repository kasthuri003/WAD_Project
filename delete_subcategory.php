<?php
// delete_subcategory.php: Delete subcategory
session_start();
if (!isset($_SESSION['loginid']) || $_SESSION['role'] !== 'Admin') {
    header('Location: signin.php');
    exit();
}
include 'db_connect.php';

$message = '';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Check if subcategory has products
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM productdetails WHERE subcategory_id = ?");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $count = $check_result->fetch_assoc()['count'];
    $check_stmt->close();
    
    if ($count > 0) {
        // Get the subcategory name for a more descriptive message
        $sub_stmt = $conn->prepare("SELECT name FROM subcategorydetails WHERE subcategory_id = ?");
        $sub_stmt->bind_param("i", $id);
        $sub_stmt->execute();
        $sub_result = $sub_stmt->get_result();
        $subcategory_name = $sub_result->fetch_assoc()['name'];
        $sub_stmt->close();
        
        // Get product names for detailed message
        $product_stmt = $conn->prepare("SELECT name FROM productdetails WHERE subcategory_id = ?");
        $product_stmt->bind_param("i", $id);
        $product_stmt->execute();
        $product_result = $product_stmt->get_result();
        $product_names = [];
        while ($row = $product_result->fetch_assoc()) {
            $product_names[] = $row['name'];
        }
        $product_stmt->close();
        
        $product_list = implode(', ', $product_names);
        $message = "Cannot delete subcategory '{$subcategory_name}' because it contains {$count} product(s): {$product_list}. Please delete these products first before deleting the subcategory.";
    } else {
        $delete_stmt = $conn->prepare("DELETE FROM subcategorydetails WHERE subcategory_id = ?");
        $delete_stmt->bind_param("i", $id);
        if ($delete_stmt->execute()) {
            $message = "Subcategory deleted successfully!";
        } else {
            $message = "Error deleting subcategory: " . $delete_stmt->error;
        }
        $delete_stmt->close();
    }
} else {
    $message = "No subcategory ID provided.";
}

$conn->close();

if ($message) {
    // Show error/success message in popup and redirect
    echo "<script>
        alert('" . addslashes($message) . "');
        window.location.href = 'view_categories.php';
    </script>";
} else {
    header('Location: view_categories.php');
}
exit();
?>