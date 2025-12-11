<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GadgetShop - Dashboard</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <div class="dashboard-container">
        <header class="dashboard-header">
            <h1>GadgetShop</h1>
            <nav>
                <ul>
                    <li><a href="dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="products.php">Products</a></li>
                    <li><a href="cart.php">Cart</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
            <div class="user-info">
                Welcome, <?php echo htmlspecialchars($user['username']); ?>
            </div>
        </header>
        
        <main class="dashboard-main">
            <div class="welcome-section">
                <h2>Welcome to GadgetShop!</h2>
                <p>Your one-stop destination for all electronic gadgets.</p>
                
                <div class="stats">
                    <div class="stat-card">
                        <h3>Categories</h3>
                        <p>7+</p>
                    </div>
                    <div class="stat-card">
                        <h3>Products</h3>
                        <p>50+</p>
                    </div>
                    <div class="stat-card">
                        <h3>Brands</h3>
                        <p>10+</p>
                    </div>
                </div>
            </div>
            
            <div class="quick-links">
                <a href="products.php" class="quick-link">
                    <h3>Browse Products</h3>
                    <p>Shop latest gadgets</p>
                </a>
                <a href="cart.php" class="quick-link">
                    <h3>View Cart</h3>
                    <p>Check your items</p>
                </a>
            </div>
        </main>
    </div>
</body>
</html>