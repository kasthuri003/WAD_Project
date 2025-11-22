<?php
// contact_processor.php: Handle contact form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Include database connection
    include 'db_connect.php';
    
    // Get form data
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Validate data
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Name is required.";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    
    if (empty($subject)) {
        $errors[] = "Subject is required.";
    }
    
    if (empty($message)) {
        $errors[] = "Message is required.";
    }
    
    // If no errors, save to database
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("INSERT INTO contactus (name, email, subject, message) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $subject, $message);
            
            if ($stmt->execute()) {
                $response = [
                    'success' => true,
                    'message' => 'Thank you for your message! We will get back to you soon.'
                ];
            } else {
                $response = [
                    'success' => false,
                    'message' => 'Sorry, there was an error sending your message. Please try again. Debug: ' . $stmt->error
                ];
            }
            
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            $response = [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    } else {
        $response = [
            'success' => false,
            'message' => implode('<br>', $errors)
        ];
    }
    
    $conn->close();
    
    // Return JSON response for AJAX calls
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    } else {
        // For regular form submission, redirect back with message
        $message = urlencode($response['message']);
        $status = $response['success'] ? 'success' : 'error';
        header("Location: contact.php?status=$status&message=$message");
        exit();
    }
} else {
    // If not POST request, redirect to contact page
    header('Location: contact.php');
    exit();
}
?>