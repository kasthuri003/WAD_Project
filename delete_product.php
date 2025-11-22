<?php
// delete_product.php: Delete product
session_start();
if (!isset($_SESSION['loginid']) || $_SESSION['role'] !== 'Admin') {
    header('Location: signin.php');
    exit();
}

// Enable mysqli error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

include 'db_connect.php';

$message = '';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    try {
        // Start transaction for atomic deletion
        $conn->begin_transaction();
        
        // Step 1: Delete from cart table (foreign key reference)
        $stmt1 = $conn->prepare("DELETE FROM cart WHERE product_id = ?");
        $stmt1->bind_param("i", $id);
        $stmt1->execute();
        $stmt1->close();
        
        // Step 2: Delete from order_items table if exists (foreign key reference)
        $stmt2 = $conn->prepare("DELETE FROM order_items WHERE product_id = ?");
        $stmt2->bind_param("i", $id);
        $stmt2->execute();
        $stmt2->close();
        
        // Step 3: Finally delete the product from productdetails
        $stmt3 = $conn->prepare("DELETE FROM productdetails WHERE product_id = ?");
        $stmt3->bind_param("i", $id);
        $stmt3->execute();
        $stmt3->close();
        
        // Commit transaction
        $conn->commit();
        $message = "Product deleted successfully!";
        
    } catch (mysqli_sql_exception $e) {
        // Rollback on error
        $conn->rollback();
        $message = "Error deleting product: " . $e->getMessage();
        error_log("Delete product error: " . $e->getMessage());
    }
} else {
    $message = "No product ID provided.";
}

$conn->close();

if ($message) {
    // Show error/success message in popup and redirect
    echo "<script>
        alert('" . addslashes($message) . "');
        window.location.href = 'view_products.php';
    </script>";
} else {
    header('Location: view_products.php');
}
exit();
?>