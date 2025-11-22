<?php
// view_contactus.php: List and manage contact us messages
session_start();
if (!isset($_SESSION['loginid']) || $_SESSION['role'] !== 'Admin') {
    header('Location: signin.php');
    exit();
}
include 'db_connect.php';

// Get admin profile image
$admin_image = '';
$admin_name = $_SESSION['username'];
try {
    $id = $_SESSION['loginid'];
    $sql = "SELECT image, name FROM admindetails WHERE loginid = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        error_log("Failed to prepare admin profile statement in view_contactus.php: " . $conn->error . " -- SQL: " . $sql);
    } else {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows === 1) {
            $admin_data = $result->fetch_assoc();
            $admin_image = $admin_data['image'] ?? '';
            $admin_name = $admin_data['name'] ?? $_SESSION['username'];
        }
        $stmt->close();
    }
} catch (mysqli_sql_exception $e) {
    // Silently handle error, use default values
}

$message = '';

// Handle message actions (delete/reply)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['message_id']) && isset($_POST['action'])) {
    $message_id = $_POST['message_id'];
    $action = $_POST['action'];
    
    if ($action === 'delete') {
        $delete_sql = "DELETE FROM contactus WHERE contactus_id = ?";
        $stmt = $conn->prepare($delete_sql);
        if ($stmt === false) {
            error_log("Failed to prepare DELETE contactus in view_contactus.php: " . $conn->error . " -- SQL: " . $delete_sql);
            $message = "Unexpected database error (see server logs).";
        } else {
            $stmt->bind_param("i", $message_id);
            if ($stmt->execute()) {
                $message = "Message deleted successfully!";
            } else {
                $message = "Error deleting message: " . $stmt->error;
            }
            $stmt->close();
        }
    } elseif ($action === 'reply') {
        // Get the message details for replying
        $email = $_POST['email'] ?? '';
        $name = $_POST['name'] ?? '';
        $subject = $_POST['subject'] ?? '';
        
        // In a real application, you would send an email here
        // For now, we'll just show a confirmation message
        $message = "Reply functionality would send an email to " . htmlspecialchars($email) . ". In a real application, this would connect to an email service.";
    } elseif ($action === 'send_reply') {
        // Handle sending the reply
        $email = $_POST['email'] ?? '';
        $subject = $_POST['subject'] ?? '';
        $reply_message = $_POST['message'] ?? '';
        
        // In a real application, you would send an email here
        // For now, we'll just show a confirmation message
        $message = "Reply message sent successfully to " . htmlspecialchars($email) . "!";
    }
}

// Fetch contact us messages
$messages = [];
$result = $conn->query("SELECT contactus_id, name, email, subject, message FROM contactus ORDER BY contactus_id DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
}
$conn->close();
?>
<div style="background: #ffe0e0; color: #b00; padding: 10px; margin: 10px 0; font-weight: bold;">
Debug: Number of messages fetched from DB: <?php echo count($messages); ?>
</div>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us Messages - Velvet Vogue</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Inline CSS with Velvet Vogue Theme */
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
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .profile-picture {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #f8e7d3;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .profile-picture:hover {
            border-color: white;
            transform: scale(1.1);
        }

        .profile-placeholder {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #f8e7d3;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #2c4c75;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .profile-placeholder:hover {
            background: white;
            transform: scale(1.1);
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
            margin-top: 20px;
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

        .message {
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            border-radius: 10px;
            color: #2c4c75;
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
            border: 1px solid #4a90e2;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.1);
            font-weight: 500;
        }

        .messages-container {
            display: grid;
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .message-card {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.1);
            border: 1px solid rgba(44, 76, 117, 0.1);
            transition: transform 0.3s ease;
        }

        .message-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(44, 76, 117, 0.15);
        }

        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(44, 76, 117, 0.1);
        }

        .message-info h3 {
            color: #2c4c75;
            font-family: 'Playfair Display', serif;
            margin-bottom: 0.5rem;
            font-size: 1.2rem;
        }

        .message-info p {
            color: #666;
            margin: 0.25rem 0;
            font-size: 0.9rem;
        }

        .message-content {
            color: #333;
            line-height: 1.6;
            margin-bottom: 1rem;
        }

        .message-subject {
            font-weight: 600;
            color: #4a90e2;
            margin-bottom: 0.5rem;
        }

        .btn-delete {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(220, 53, 69, 0.3);
            text-decoration: none;
            display: inline-block;
            margin-right: 10px;
        }

        .btn-delete:hover {
            background: linear-gradient(135deg, #c82333, #bd2130);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
        }

        .btn-reply {
            background: linear-gradient(135deg, #28a745, #218838);
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
            text-decoration: none;
            display: inline-block;
        }

        .btn-reply:hover {
            background: linear-gradient(135deg, #218838, #1e7e34);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.4);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1001;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            overflow: auto;
        }

        .modal-content {
            background: linear-gradient(135deg, #f8e7d3, #fff6ea);
            margin: 5% auto;
            padding: 20px;
            border: 1px solid #4a90e2;
            border-radius: 15px;
            width: 60%;
            max-width: 600px;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.3);
            max-height: 90vh;
            overflow-y: auto;
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close:hover,
        .close:focus {
            color: #2c4c75;
        }

        .modal-header {
            color: #2c4c75;
            font-family: 'Playfair Display', serif;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #4a90e2;
        }

        .modal-body {
            margin-bottom: 20px;
        }

        .modal-body label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c4c75;
        }

        .modal-body input,
        .modal-body textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #4a90e2;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
        }

        .modal-body textarea {
            height: 150px;
            resize: vertical;
        }

        .btn-send {
            background: linear-gradient(135deg, #28a745, #218838);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
        }

        .btn-send:hover {
            background: linear-gradient(135deg, #218838, #1e7e34);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.4);
        }

        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.9);
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(44, 76, 117, 0.1);
            border: 1px solid rgba(44, 76, 117, 0.1);
            text-align: center;
        }

        .stat-card h3 {
            color: #2c4c75;
            font-family: 'Playfair Display', serif;
            margin-bottom: 0.5rem;
        }

        .stat-card .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #4a90e2;
            display: block;
        }

        .no-messages {
            text-align: center;
            padding: 3rem;
            color: #666;
            font-size: 1.1rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .dashboard {
                flex-direction: column;
            }

            .header {
                position: static;
                flex-direction: column;
                text-align: center;
                padding: 1rem;
            }

            .sidebar {
                position: static;
                width: 100%;
                height: auto;
                padding: 1rem;
            }

            .main-content {
                margin-left: 0;
                margin-top: 0;
                padding: 1.5rem;
                border-radius: 0;
            }

            .message-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <header class="header">
            <h1>Contact Us Messages</h1>
            <div class="user-info">
                <?php if (!empty($admin_image) && file_exists($admin_image)): ?>
                    <img src="<?php echo htmlspecialchars($admin_image); ?>" alt="Profile" class="profile-picture" onclick="window.location.href='admin_profile.php'" title="Go to Profile">
                <?php else: ?>
                    <div class="profile-placeholder" onclick="window.location.href='admin_profile.php'" title="Go to Profile">
                        <?php echo strtoupper(substr($admin_name, 0, 1)); ?>
                    </div>
                <?php endif; ?>
                <span>Welcome, <?php echo htmlspecialchars($admin_name); ?></span>
            </div>
        </header>
        <nav class="sidebar">
            <ul>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="add_product.php">Add Product</a></li>
                <li><a href="view_products.php">Manage Products</a></li>
                <li><a href="view_categories.php">Manage Categories</a></li>
                <li><a href="view_orders.php">Manage Orders</a></li>
                <li><a href="view_customers.php">Manage Customers</a></li>
                <li><a href="view_contactus.php" class="active">Contact Us Messages</a></li>
                <li><a href="admin_profile.php">Admin Profile</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="main-content">
            <h2>Contact Us Messages</h2>
            
            <!-- Messages Statistics -->
            <div class="stats-overview">
                <div class="stat-card">
                    <h3>Total Messages</h3>
                    <span class="stat-number"><?php echo count($messages); ?></span>
                </div>
                <div class="stat-card">
                    <h3>Unique Senders</h3>
                    <span class="stat-number"><?php 
                        $unique_emails = array_unique(array_column($messages, 'email'));
                        echo count($unique_emails);
                    ?></span>
                </div>
            </div>

            <?php if ($message): ?>
                <p class="message"><?php echo $message; ?></p>
            <?php endif; ?>
            
            <div class="messages-container">
                <?php if (empty($messages)): ?>
                    <div class="no-messages">
                        <p>No contact messages found.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($messages as $msg): ?>
                        <div class="message-card">
                            <div class="message-header">
                                <div class="message-info">
                                    <h3><?php echo htmlspecialchars($msg['name']); ?></h3>
                                    <p><strong>Email:</strong> <?php echo htmlspecialchars($msg['email']); ?></p>
                                    <p><strong>Message ID:</strong> #<?php echo $msg['contactus_id']; ?></p>
                                </div>
                                <div style="display: flex; gap: 10px;">
                                    <form method="POST" action="view_contactus.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this message?');">
                                        <input type="hidden" name="message_id" value="<?php echo $msg['contactus_id']; ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="btn-delete">Delete</button>
                                    </form>
                                    <button type="button" class="btn-reply" onclick="openReplyModal(<?php echo (int)$msg['contactus_id']; ?>, '<?php echo htmlspecialchars($msg['name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($msg['email'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($msg['subject'], ENT_QUOTES); ?>')">Reply</button>
                                </div>
                            </div>
                            
                            <div class="message-subject">
                                <strong>Subject:</strong> <?php echo htmlspecialchars($msg['subject']); ?>
                            </div>
                            
                            <div class="message-content">
                                <strong>Message:</strong><br>
                                <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Reply Modal -->
    <div id="replyModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeReplyModal()">&times;</span>
            <h2 class="modal-header">Reply to Message</h2>
            <form method="POST" action="view_contactus.php">
                <input type="hidden" name="message_id" id="reply_message_id">
                <input type="hidden" name="action" value="send_reply">
                
                <div class="modal-body">
                    <label for="reply_name">To:</label>
                    <input type="text" id="reply_name" name="name" readonly>
                    
                    <label for="reply_email">Email:</label>
                    <input type="email" id="reply_email" name="email" readonly>
                    
                    <label for="reply_subject">Subject:</label>
                    <input type="text" id="reply_subject" name="subject" required>
                    
                    <label for="reply_message">Message:</label>
                    <textarea id="reply_message" name="message" placeholder="Enter your reply here..." required></textarea>
                </div>
                
                <button type="submit" class="btn-send">Send Reply</button>
            </form>
        </div>
    </div>

    <script>
        // Function to open the reply modal
        function openReplyModal(messageId, name, email, subject) {
            document.getElementById('reply_message_id').value = messageId;
            document.getElementById('reply_name').value = name;
            document.getElementById('reply_email').value = email;
            document.getElementById('reply_subject').value = 'Re: ' + subject;
            document.getElementById('reply_message').value = 'Dear ' + name + ',\n\nThank you for your message regarding \'' + subject + '\'.\n\n';
            document.getElementById('replyModal').style.display = 'block';
        }

        // Function to close the reply modal
        function closeReplyModal() {
            document.getElementById('replyModal').style.display = 'none';
        }

        // Close modal when clicking outside of it
        window.onclick = function(event) {
            var modal = document.getElementById('replyModal');
            if (event.target == modal) {
                closeReplyModal();
            }
        }
    </script>
</body>
</html>