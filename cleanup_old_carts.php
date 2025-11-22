<?php
// cleanup_old_carts.php: Cleanup script for old guest cart entries
// Run this script periodically (e.g., via cron job) to clean up old guest carts

require_once 'db_connect.php';
require_once 'cart_manager.php';

// Clean up old carts older than 30 days
CartManager::cleanupOldCarts($conn, 30);

echo "Cart cleanup completed successfully!\n";

$conn->close();
?>