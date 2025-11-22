<?php
// cart_manager.php: Enhanced cart management with database persistence

// Only start session if not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once 'db_connect.php';

class CartManager {
    private $conn;
    private $loginid;
    private $session_id;
    
    public function __construct($conn, $loginid = null) {
        $this->conn = $conn;
        $this->loginid = $loginid;
        $this->session_id = session_id();
        
        // Initialize session cart if not exists
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        // Clean up invalid cart entries (remove items with quantity 0 or negative)
        if (isset($_SESSION['cart'])) {
            $_SESSION['cart'] = array_filter($_SESSION['cart'], function($qty) {
                return $qty > 0;
            });
        }
        
        // Sync database cart with session cart on initialization
        $this->syncCartFromDatabase();
    }
    
    /**
     * Add item to cart (both session and database)
     */
    public function addToCart($product_id, $quantity = 1, $size = '') {
        try {
            $product_id = (int)$product_id;
            $quantity = (int)$quantity;
            $size = trim($size);
            
            if ($product_id <= 0 || $quantity <= 0) {
                return ['success' => false, 'message' => 'Invalid product or quantity.'];
            }
            
            // Check if product exists
            $check_product = $this->conn->prepare("SELECT product_id FROM productdetails WHERE product_id = ?");
            $check_product->bind_param("i", $product_id);
            $check_product->execute();
            if ($check_product->get_result()->num_rows === 0) {
                return ['success' => false, 'message' => 'Product not found.'];
            }
            $check_product->close();
            
            // Create unique cart key with size
            $cart_key = $product_id . ($size ? '_' . $size : '');
            
            // Initialize cart details if not exists
            if (!isset($_SESSION['cart_details'])) {
                $_SESSION['cart_details'] = [];
            }
            
            // Add to session cart
            if (isset($_SESSION['cart'][$cart_key])) {
                $_SESSION['cart'][$cart_key] += $quantity;
            } else {
                $_SESSION['cart'][$cart_key] = $quantity;
            }
            
            // Store cart details with size information
            $_SESSION['cart_details'][$cart_key] = [
                'product_id' => $product_id,
                'quantity' => $_SESSION['cart'][$cart_key],
                'size' => $size
            ];
            
            // Add to database cart (without size for compatibility)
            $this->saveCartToDatabase($product_id, $_SESSION['cart'][$cart_key]);
            
            return [
                'success' => true, 
                'message' => 'Product added to cart successfully!' . ($size ? ' (Size: ' . $size . ')' : ''),
                'cart_count' => $this->getCartCount()
            ];
            
        } catch (Exception $e) {
            error_log("Cart add error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to add product to cart.'];
        }
    }
    
    /**
     * Update item quantity in cart
     */
    public function updateCart($cart_key, $quantity) {
        try {
            $quantity = (int)$quantity;
            
            if ($quantity <= 0) {
                return $this->removeFromCart($cart_key);
            }
            
            // Update session cart
            $_SESSION['cart'][$cart_key] = $quantity;
            
            // Update cart_details if exists
            if (isset($_SESSION['cart_details'][$cart_key])) {
                $_SESSION['cart_details'][$cart_key]['quantity'] = $quantity;
            }
            
            // Extract product_id from cart_key for database update
            $product_id = (int)$cart_key;
            if (strpos($cart_key, '_') !== false) {
                $parts = explode('_', $cart_key);
                $product_id = (int)$parts[0];
            }
            
            if ($product_id <= 0) {
                return ['success' => false, 'message' => 'Invalid product.'];
            }
            
            // Update database cart
            $this->saveCartToDatabase($product_id, $quantity);
            
            return [
                'success' => true, 
                'message' => 'Cart updated successfully!',
                'cart_count' => $this->getCartCount()
            ];
            
        } catch (Exception $e) {
            error_log("Cart update error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to update cart.'];
        }
    }
    
    /**
     * Remove item from cart
     */
    public function removeFromCart($cart_key) {
        try {
            // Remove from session cart using cart_key
            unset($_SESSION['cart'][$cart_key]);
            
            // Remove from cart_details if exists
            if (isset($_SESSION['cart_details'][$cart_key])) {
                unset($_SESSION['cart_details'][$cart_key]);
            }
            
            // Extract product_id from cart_key for database removal
            $product_id = (int)$cart_key;
            if (strpos($cart_key, '_') !== false) {
                $parts = explode('_', $cart_key);
                $product_id = (int)$parts[0];
            }
            
            // Remove from database cart
            if ($this->loginid && $product_id > 0) {
                $stmt = $this->conn->prepare("DELETE FROM cart WHERE loginid = ? AND product_id = ?");
                $stmt->bind_param("ii", $this->loginid, $product_id);
                $stmt->execute();
                $stmt->close();
            }
            
            return [
                'success' => true, 
                'message' => 'Product removed from cart!',
                'cart_count' => $this->getCartCount()
            ];
            
        } catch (Exception $e) {
            error_log("Cart remove error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to remove product from cart.'];
        }
    }
    
    /**
     * Clear entire cart
     */
    public function clearCart() {
        try {
            // Clear session cart
            $_SESSION['cart'] = [];
            
            // Clear cart details
            if (isset($_SESSION['cart_details'])) {
                $_SESSION['cart_details'] = [];
            }
            
            // Clear database cart
            if ($this->loginid) {
                $stmt = $this->conn->prepare("DELETE FROM cart WHERE loginid = ?");
                $stmt->bind_param("i", $this->loginid);
                $stmt->execute();
                $stmt->close();
            }
            
            return [
                'success' => true, 
                'message' => 'Cart cleared successfully!',
                'cart_count' => 0
            ];
            
        } catch (Exception $e) {
            error_log("Cart clear error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to clear cart.'];
        }
    }
    
    /**
     * Get cart count
     */
    public function getCartCount() {
        // Count unique items in cart, not total quantity
        return count($_SESSION['cart']);
    }
    
    /**
     * Get cart items with product details
     */
    public function getCartItems() {
        try {
            if (empty($_SESSION['cart'])) {
                return ['items' => [], 'total_price' => 0, 'total_items' => 0];
            }
            
            // Get unique product IDs from cart details
            $product_ids = [];
            if (isset($_SESSION['cart_details'])) {
                foreach ($_SESSION['cart_details'] as $cart_key => $details) {
                    if (!in_array($details['product_id'], $product_ids)) {
                        $product_ids[] = $details['product_id'];
                    }
                }
            } else {
                // Fallback to old method if cart_details doesn't exist
                $product_ids = array_keys($_SESSION['cart']);
            }
            
            if (empty($product_ids)) {
                return ['items' => [], 'total_price' => 0, 'total_items' => 0];
            }
            
            $placeholders = str_repeat('?,', count($product_ids) - 1) . '?';
            
            $sql = "SELECT p.product_id, p.name, p.description, p.price, p.image,
                           c.name as category_name, s.name as subcategory_name
                    FROM productdetails p 
                    LEFT JOIN subcategorydetails s ON p.subcategory_id = s.subcategory_id
                    LEFT JOIN categorydetails c ON s.category_id = c.category_id
                    WHERE p.product_id IN ($placeholders)";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param(str_repeat('i', count($product_ids)), ...$product_ids);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $cart_items = [];
            $total_price = 0;
            
            while ($row = $result->fetch_assoc()) {
                $product_id = $row['product_id'];
                
                // Find all cart entries for this product
                if (isset($_SESSION['cart_details'])) {
                    foreach ($_SESSION['cart_details'] as $cart_key => $details) {
                        if ($details['product_id'] == $product_id) {
                            $quantity = $details['quantity'];
                            $size = $details['size'];
                            $subtotal = $row['price'] * $quantity;
                            
                            $cart_items[] = [
                                'product' => $row,
                                'quantity' => $quantity,
                                'size' => $size,
                                'cart_key' => $cart_key,
                                'subtotal' => $subtotal
                            ];
                            
                            $total_price += $subtotal;
                        }
                    }
                } else {
                    // Fallback to old method
                    $quantity = $_SESSION['cart'][$product_id];
                    $subtotal = $row['price'] * $quantity;
                    
                    $cart_items[] = [
                        'product' => $row,
                        'quantity' => $quantity,
                        'size' => '',
                        'cart_key' => $product_id,
                        'subtotal' => $subtotal
                    ];
                    
                    $total_price += $subtotal;
                }
            }
            
            $stmt->close();
            
            return [
                'items' => $cart_items,
                'total_price' => $total_price,
                'total_items' => $this->getCartCount()
            ];
            
        } catch (Exception $e) {
            error_log("Get cart items error: " . $e->getMessage());
            return ['items' => [], 'total_price' => 0, 'total_items' => 0];
        }
    }
    
    /**
     * Save cart item to database
     */
    private function saveCartToDatabase($product_id, $quantity) {
        try {
            if ($this->loginid) {
                // For logged-in users
                $stmt = $this->conn->prepare("
                    INSERT INTO cart (loginid, product_id, quantity) 
                    VALUES (?, ?, ?) 
                    ON DUPLICATE KEY UPDATE quantity = ?, updated_at = CURRENT_TIMESTAMP
                ");
                $stmt->bind_param("iiii", $this->loginid, $product_id, $quantity, $quantity);
            } else {
                // For guest users - store in session only since your table doesn't have session_id
                // Cart will persist in session until login
                return;
            }
            
            $stmt->execute();
            $stmt->close();
            
        } catch (Exception $e) {
            error_log("Save cart to database error: " . $e->getMessage());
        }
    }
    
    /**
     * Load cart from database and sync with session
     */
    private function syncCartFromDatabase() {
        try {
            if ($this->loginid) {
                // For logged-in users only
                $stmt = $this->conn->prepare("SELECT product_id, quantity FROM cart WHERE loginid = ?");
                $stmt->bind_param("i", $this->loginid);
            } else {
                // For guest users, skip database sync (no session_id column)
                return;
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            // Merge database cart with session cart
            while ($row = $result->fetch_assoc()) {
                $product_id = $row['product_id'];
                $db_quantity = $row['quantity'];
                
                // Check if this product already exists in cart with a size
                $has_sized_variant = false;
                if (isset($_SESSION['cart_details'])) {
                    foreach ($_SESSION['cart_details'] as $cart_key => $details) {
                        if ($details['product_id'] == $product_id) {
                            $has_sized_variant = true;
                            break;
                        }
                    }
                }
                
                // Only add if no sized variant exists
                if (!$has_sized_variant) {
                    // If item exists in session, keep the higher quantity
                    if (isset($_SESSION['cart'][$product_id])) {
                        $_SESSION['cart'][$product_id] = max($_SESSION['cart'][$product_id], $db_quantity);
                    } else {
                        $_SESSION['cart'][$product_id] = $db_quantity;
                    }
                }
            }
            
            $stmt->close();
            
        } catch (Exception $e) {
            error_log("Sync cart from database error: " . $e->getMessage());
        }
    }
    
    /**
     * Transfer guest cart to user account when logging in
     */
    public function transferGuestCartToUser($new_loginid) {
        try {
            // Transfer session cart to database for logged-in user
            $this->loginid = $new_loginid;
            
            // Save all session cart items to database
            foreach ($_SESSION['cart'] as $product_id => $quantity) {
                // Add to user's cart (merge if exists)
                $merge_stmt = $this->conn->prepare("
                    INSERT INTO cart (loginid, product_id, quantity) 
                    VALUES (?, ?, ?) 
                    ON DUPLICATE KEY UPDATE quantity = quantity + ?
                ");
                $merge_stmt->bind_param("iiii", $new_loginid, $product_id, $quantity, $quantity);
                $merge_stmt->execute();
                $merge_stmt->close();
            }
            
            // Resync session cart from database
            $this->syncCartFromDatabase();
            
        } catch (Exception $e) {
            error_log("Transfer guest cart error: " . $e->getMessage());
        }
    }
    
    /**
     * Clean up old guest carts (run periodically)
     */
    public static function cleanupOldCarts($conn, $days = 30) {
        try {
            $cleanup_date = date('Y-m-d H:i:s', strtotime("-{$days} days"));
            // Clean up old cart entries (you can modify this logic as needed)
            $stmt = $conn->prepare("DELETE FROM cart WHERE updated_at < ?");
            $stmt->bind_param("s", $cleanup_date);
            $stmt->execute();
            $affected_rows = $stmt->affected_rows;
            $stmt->close();
            
            error_log("Cleaned up $affected_rows old cart entries");
            
        } catch (Exception $e) {
            error_log("Cleanup old carts error: " . $e->getMessage());
        }
    }
}
?>