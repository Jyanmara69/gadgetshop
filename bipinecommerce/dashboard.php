<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Database connection
require_once 'config/database.php';

// Get user data
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get cart count
$cart_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
$cart_stmt->execute([$user_id]);
$cart_count = $cart_stmt->fetch()['count'];

// Get order count
$order_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE user_id = ?");
$order_stmt->execute([$user_id]);
$order_count = $order_stmt->fetch()['count'];

// Get recent orders
$recent_orders = $pdo->prepare("
    SELECT o.*, COUNT(oi.id) as items 
    FROM orders o 
    LEFT JOIN order_items oi ON o.id = oi.order_id 
    WHERE o.user_id = ? 
    GROUP BY o.id 
    ORDER BY o.order_date DESC 
    LIMIT 5
");
$recent_orders->execute([$user_id]);

// Get popular categories from products
$categories = $pdo->query("
    SELECT category, COUNT(*) as count 
    FROM products 
    WHERE category IS NOT NULL 
    GROUP BY category 
    ORDER BY count DESC 
    LIMIT 6
")->fetchAll();

// Get product count
$product_stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
$product_count = $product_stmt->fetch()['count'];

// Get total spent
$total_stmt = $pdo->prepare("
    SELECT SUM(total_amount) as total 
    FROM orders 
    WHERE user_id = ? AND payment_status = 'Completed'
");
$total_stmt->execute([$user_id]);
$total_spent = $total_stmt->fetch()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GadgetShop - Dashboard</title>
    <style>
        /* Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }

        /* Dashboard Container */
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .dashboard-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 25px 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo h1 {
            font-size: 32px;
            background: linear-gradient(45deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 700;
        }

        .logo p {
            color: #666;
            font-size: 14px;
            margin-top: 5px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            background: #f8f9fa;
            padding: 12px 20px;
            border-radius: 50px;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(45deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }

        .user-details h3 {
            font-size: 16px;
            color: #333;
            margin-bottom: 3px;
        }

        .user-details p {
            font-size: 13px;
            color: #666;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(45deg, #667eea, #764ba2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            color: white;
            font-size: 24px;
        }

        .stat-content h3 {
            font-size: 32px;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-content p {
            color: #7f8c8d;
            font-size: 14px;
            font-weight: 500;
        }

        /* Main Content */
        .main-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        @media (max-width: 1024px) {
            .main-content {
                grid-template-columns: 1fr;
            }
        }

        /* Recent Orders */
        .recent-orders {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f8f9fa;
        }

        .section-header h2 {
            font-size: 22px;
            color: #2c3e50;
        }

        .view-all {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            padding: 8px 16px;
            border-radius: 8px;
            background: #f0f4ff;
            transition: all 0.3s;
        }

        .view-all:hover {
            background: #667eea;
            color: white;
        }

        /* Orders Table */
        .orders-table {
            width: 100%;
            border-collapse: collapse;
        }

        .orders-table th {
            text-align: left;
            padding: 15px;
            background: #f8f9fa;
            color: #7f8c8d;
            font-weight: 600;
            border-bottom: 2px solid #e0e6ed;
        }

        .orders-table td {
            padding: 15px;
            border-bottom: 1px solid #e0e6ed;
        }

        .status {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }

        .status.completed {
            background: #d4edda;
            color: #155724;
        }

        .status.pending {
            background: #fff3cd;
            color: #856404;
        }

        .status.failed {
            background: #f8d7da;
            color: #721c24;
        }

        /* Sidebar */
        .sidebar {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }

        .action-btn {
            background: #f8f9fa;
            border: none;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none;
            color: inherit;
        }

        .action-btn:hover {
            background: #667eea;
            color: white;
            transform: translateY(-5px);
        }

        .action-btn i {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .action-btn span {
            font-size: 14px;
            font-weight: 500;
        }

        /* Categories */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .category-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            text-decoration: none;
            color: inherit;
            transition: all 0.3s;
        }

        .category-item:hover {
            background: #667eea;
            color: white;
            transform: translateY(-5px);
        }

        .category-icon {
            font-size: 28px;
            margin-bottom: 10px;
            display: block;
        }

        /* Navigation */
        .dashboard-nav {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-top: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }

        .nav-links {
            display: flex;
            justify-content: center;
            gap: 20px;
            list-style: none;
        }

        .nav-links a {
            padding: 12px 25px;
            background: #f8f9fa;
            color: #333;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .nav-links a:hover,
        .nav-links a.active {
            background: #667eea;
            color: white;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .dashboard-header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .quick-actions,
            .categories-grid {
                grid-template-columns: 1fr;
            }

            .nav-links {
                flex-direction: column;
                gap: 10px;
            }

            .orders-table {
                display: block;
                overflow-x: auto;
            }
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }
    </style>
</head>

<body>
    <div class="dashboard-container">
        <!-- Header -->
        <header class="dashboard-header fade-in">
            <div class="logo">
                <h1>GadgetShop</h1>
                <p>Welcome to your dashboard</p>
            </div>
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                </div>
                <div class="user-details">
                    <h3><?php echo htmlspecialchars($user['username']); ?></h3>
                    <p><?php echo htmlspecialchars($user['email']); ?></p>
                </div>
            </div>
        </header>

        <!-- Stats Cards -->
        <div class="stats-grid fade-in">
            <div class="stat-card">
                <div class="stat-icon">🛒</div>
                <div class="stat-content">
                    <h3><?php echo $cart_count; ?></h3>
                    <p>Items in Cart</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-content">
                    <h3><?php echo $order_count; ?></h3>
                    <p>Total Orders</p>
                </div>
            </div>




            <div class="stat-card">
                <div class="stat-icon">⭐</div>
                <div class="stat-content">
                    <h3><?php echo $product_count; ?></h3>
                    <p>Products Available</p>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Recent Orders -->
            <div class="recent-orders fade-in">
                <div class="section-header">
                    <h2>Recent Orders</h2>
                    <a href="orders.php" class="view-all">View All Orders</a>
                </div>

                <?php if ($recent_orders->rowCount() > 0): ?>
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($order = $recent_orders->fetch()): ?>
                                <tr>
                                    <td>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                                    <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td>
                                        <span class="status <?php echo strtolower($order['payment_status']); ?>">
                                            <?php echo htmlspecialchars($order['payment_status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px;">
                        <div style="font-size: 48px; color: #ddd; margin-bottom: 20px;">📦</div>
                        <h3 style="color: #666; margin-bottom: 10px;">No Orders Yet</h3>
                        <p style="color: #999;">Start shopping to see your orders here!</p>
                        <a href="products.php" style="display: inline-block; margin-top: 20px; padding: 12px 24px; background: #667eea; color: white; text-decoration: none; border-radius: 8px;">Browse Products</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="sidebar fade-in">
                <!-- Quick Actions -->
                <div class="quick-actions">
                    <a href="products.php" class="action-btn">
                        <span>🛍️</span>
                        <span>Shop Now</span>
                    </a>
                    <a href="cart.php" class="action-btn">
                        <span>🛒</span>
                        <span>View Cart</span>
                    </a>
                    <a href="profile.php" class="action-btn">
                        <span>👤</span>
                        <span>Profile</span>
                    </a>


                </div>

                <!-- Categories -->
                <div class="section-header">
                    <h2>Categories</h2>
                    <a href="products.php" class="view-all">All</a>
                </div>
                <div class="categories-grid">
                    <?php foreach ($categories as $category): ?>
                        <a href="products.php?category=<?php echo urlencode($category['category']); ?>" class="category-item">
                            <span class="category-icon">
                                <?php
                                $icons = [
                                    'Smartphones' => '📱',
                                    'Laptops' => '💻',
                                    'Tablets' => '📱',
                                    'Smart Watches' => '⌚',
                                    'Headphones' => '🎧',
                                    'Cameras' => '📷',
                                    'Gaming' => '🎮'
                                ];
                                echo $icons[$category['category']] ?? '📦';
                                ?>
                            </span>
                            <div style="font-weight: 500;"><?php echo htmlspecialchars($category['category']); ?></div>
                            <div style="font-size: 12px; color: #666;"><?php echo $category['count']; ?> items</div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="dashboard-nav fade-in">
            <ul class="nav-links">
                <li><a href="dashboard.php" class="active">Dashboard</a></li>
                <li><a href="products.php">Products</a></li>
                <li><a href="cart.php">Cart (<?php echo $cart_count; ?>)</a></li>
                <li><a href="orders.php">Orders</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </div>

    <script>
        // Simple hover effects
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover animation to all cards
            const cards = document.querySelectorAll('.stat-card, .action-btn, .category-item');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Update cart count badge
            const cartLink = document.querySelector('a[href="cart.php"]');
            const cartCount = <?php echo $cart_count; ?>;

            if (cartCount > 0) {
                cartLink.innerHTML = `Cart <span style="background: #e74c3c; color: white; border-radius: 50%; padding: 2px 8px; font-size: 12px; margin-left: 5px;">${cartCount}</span>`;
            }
        });
    </script>
</body>

</html>