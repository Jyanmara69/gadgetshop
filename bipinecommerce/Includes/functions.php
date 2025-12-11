<?php
require_once 'config/database.php';

function sendAdminEmail($username, $email) {
    $to = "admin@gadgetshop.com";
    $subject = "New User Registration - GadgetShop";
    $message = "A new user has registered:\n\n";
    $message .= "Username: " . $username . "\n";
    $message .= "Email: " . $email . "\n";
    $message .= "Please verify this user at: http://localhost/gadgetshop/verify_user.php?email=" . urlencode($email);
    $headers = "From: noreply@gadgetshop.com";
    
  
}

function verifyUser($email) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE users SET is_verified = TRUE WHERE email = ?");
    return $stmt->execute([$email]);
}

function getProducts($category = null, $min_price = null, $max_price = null, $brand = null) {
    global $pdo;
    $sql = "SELECT * FROM products WHERE 1=1";
    $params = [];
    
    if ($category) {
        $sql .= " AND category = ?";
        $params[] = $category;
    }
    if ($min_price !== null) {
        $sql .= " AND price >= ?";
        $params[] = $min_price;
    }
    if ($max_price !== null) {
        $sql .= " AND price <= ?";
        $params[] = $max_price;
    }
    if ($brand) {
        $sql .= " AND brand = ?";
        $params[] = $brand;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function addToCart($user_id, $product_id, $quantity = 1) {
    global $pdo;
    
    // Check if item already in cart
    $stmt = $pdo->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + ? WHERE id = ?");
        return $stmt->execute([$quantity, $existing['id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        return $stmt->execute([$user_id, $product_id, $quantity]);
    }
}

function getCartItems($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT c.*, p.name, p.price, p.discount_price, p.image_url 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = ?
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCartTotal($user_id) {
    $items = getCartItems($user_id);
    $total = 0;
    foreach ($items as $item) {
        $price = $item['discount_price'] ?: $item['price'];
        $total += $price * $item['quantity'];
    }
    return $total;
}

function processPayment($user_id, $payment_method, $cart_items) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        // Calculate total
        $total = getCartTotal($user_id);
        
        // Create order
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, payment_method) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $total, $payment_method]);
        $order_id = $pdo->lastInsertId();
        
        // Add order items
        foreach ($cart_items as $item) {
            $price = $item['discount_price'] ?: $item['price'];
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $price]);
            
            // Update stock
            $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            $stmt->execute([$item['quantity'], $item['product_id']]);
        }
        
        // Clear cart
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        $pdo->commit();
        return $order_id;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}
?>