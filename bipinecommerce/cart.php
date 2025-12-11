<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['product_id'])) {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'] ?? 1;
    addToCart($_SESSION['user_id'], $product_id, $quantity);
    header("Location: cart.php");
    exit();
}

// Handle remove from cart
if (isset($_GET['remove'])) {
    $cart_id = $_GET['remove'];
    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$cart_id, $_SESSION['user_id']]);
    header("Location: cart.php");
    exit();
}

// Handle update quantity
if (isset($_POST['update_quantity'])) {
    $cart_id = $_POST['cart_id'];
    $quantity = $_POST['quantity'];
    $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$quantity, $cart_id, $_SESSION['user_id']]);
    header("Location: cart.php");
    exit();
}

// Get cart items
$cart_items = getCartItems($_SESSION['user_id']);
$total = getCartTotal($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GadgetShop - Cart</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <div class="dashboard-container">
        <header class="dashboard-header">
            <h1>GadgetShop</h1>
            <nav>
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="products.php">Products</a></li>
                    <li><a href="cart.php" class="active">Cart</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </header>
        
        <main class="cart-main">
            <h2>Your Shopping Cart</h2>
            
            <?php if (empty($cart_items)): ?>
                <div class="empty-cart">
                    <p>Your cart is empty</p>
                    <a href="products.php" class="btn">Continue Shopping</a>
                </div>
            <?php else: ?>
                <div class="cart-content">
                    <div class="cart-items">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="cart-item">
                                <div class="item-image">
                                    <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                </div>
                                <div class="item-details">
                                    <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                                    <p class="price">
                                        Rs.<?php echo number_format(($item['discount_price'] ?: $item['price']), 2); ?>
                                    </p>
                                    
                                    <form method="POST" action="" class="quantity-form">
                                        <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                        <label>Quantity:</label>
                                        <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="10">
                                        <button type="submit" name="update_quantity" class="btn btn-sm">Update</button>
                                    </form>
                                    
                                    <a href="?remove=<?php echo $item['id']; ?>" class="remove" onclick="return confirm('Remove this item?')">Remove</a>
                                </div>
                                <div class="item-total">
                                    Rs.<?php echo number_format(($item['discount_price'] ?: $item['price']) * $item['quantity'], 2); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="cart-summary">
                        <h3>Order Summary</h3>
                        <div class="summary-row">
                            <span>Subtotal:</span>
                            <span>Rs.<?php echo number_format($total, 2); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Shipping:</span>
                            <span>Rs.1000</span>
                        </div>
                        <div class="summary-row total">
                            <span>Total:</span>
                            <span>Rs.<?php echo number_format($total + 10, 2); ?></span>
                        </div>
                        
                        <a href="checkout.php" class="btn btn-checkout">Proceed to Checkout</a>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>