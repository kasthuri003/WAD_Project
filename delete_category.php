<?php
// delete_category.php: Delete category
session_start();
if (!isset($_SESSION['loginid']) || $_SESSION['role'] !== 'Admin') {
    header('Location: signin.php');
    exit();
}
include 'db_connect.php';

$message = '';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Check if category has subcategories
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM subcategorydetails WHERE category_id = ?");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $count = $check_result->fetch_assoc()['count'];
    $check_stmt->close();
    
    if ($count > 0) {
        // Get the category name for a more descriptive message
        $category_stmt = $conn->prepare("SELECT name FROM categorydetails WHERE category_id = ?");
        $category_stmt->bind_param("i", $id);
        $category_stmt->execute();
        $category_result = $category_stmt->get_result();
        $category_name = $category_result->fetch_assoc()['name'];
        $category_stmt->close();
        
        // Get subcategory names for detailed message
        $sub_stmt = $conn->prepare("SELECT name FROM subcategorydetails WHERE category_id = ?");
        $sub_stmt->bind_param("i", $id);
        $sub_stmt->execute();
        $sub_result = $sub_stmt->get_result();
        $subcategory_names = [];
        while ($row = $sub_result->fetch_assoc()) {
            $subcategory_names[] = $row['name'];
        }
        $sub_stmt->close();
        
        $subcategory_list = implode(', ', $subcategory_names);
        $message = "Cannot delete category '{$category_name}' because it contains {$count} subcategory(ies): {$subcategory_list}. Please delete these subcategories first before deleting the category.";
    } else {
        $delete_stmt = $conn->prepare("DELETE FROM categorydetails WHERE category_id = ?");
        $delete_stmt->bind_param("i", $id);
        if ($delete_stmt->execute()) {
            $message = "Category deleted successfully!";
        } else {
            $message = "Error deleting category: " . $delete_stmt->error;
        }
        $delete_stmt->close();
    }
} else {
    $message = "No category ID provided.";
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