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

// Get user orders
$orders_query = $pdo->prepare("
    SELECT o.*, 
           COUNT(oi.id) as item_count,
           SUM(oi.quantity) as total_items
    FROM orders o 
    LEFT JOIN order_items oi ON o.id = oi.order_id 
    WHERE o.user_id = ? 
    GROUP BY o.id 
    ORDER BY o.order_date DESC
");
$orders_query->execute([$user_id]);
$orders = $orders_query->fetchAll();

// Get order details for specific order
$order_id = $_GET['order_id'] ?? null;
if ($order_id) {
    $order_detail_query = $pdo->prepare("
        SELECT o.*, 
               oi.product_id, 
               oi.quantity, 
               oi.price,
               p.name as product_name,
               p.image_url,
               p.category
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE o.id = ? AND o.user_id = ?
    ");
    $order_detail_query->execute([$order_id, $user_id]);
    $order_details = $order_detail_query->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GadgetShop - My Orders</title>
    <style>
        /* Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .header h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .header p {
            opacity: 0.9;
            font-size: 16px;
        }

        /* Navigation */
        .dashboard-nav {
            background: white;
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .nav-links {
            display: flex;
            gap: 10px;
            list-style: none;
            justify-content: center;
            flex-wrap: wrap;
        }

        .nav-links a {
            color: #2c3e50;
            text-decoration: none;
            padding: 12px 25px;
            border-radius: 8px;
            background: #f8f9fa;
            transition: all 0.3s;
            font-weight: 500;
            display: inline-block;
            min-width: 120px;
            text-align: center;
        }

        .nav-links a:hover {
            background: #3498db;
            color: white;
            transform: translateY(-2px);
        }

        .nav-links a.active {
            background: #3498db;
            color: white;
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }

        /* Main Content */
        .main-content {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
        }

        /* Orders Section */
        .orders-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .section-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f8f9fa;
        }

        .section-title h2 {
            font-size: 24px;
            color: #2c3e50;
        }

        .orders-count {
            background: #3498db;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }

        /* Orders List */
        .orders-list {
            display: grid;
            gap: 20px;
        }

        /* No Orders Message */
        .no-orders {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }

        .no-orders i {
            font-size: 60px;
            margin-bottom: 20px;
            color: #ddd;
            display: block;
        }

        .no-orders p {
            font-size: 18px;
            margin-bottom: 20px;
        }

        /* Order Card */
        .order-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            border-left: 5px solid #3498db;
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .order-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            background: white;
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .order-id {
            font-weight: 600;
            color: #2c3e50;
            font-size: 18px;
        }

        .order-date {
            color: #7f8c8d;
            font-size: 14px;
        }

        .order-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .detail-item {
            background: white;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #e0e6ed;
        }

        .detail-label {
            font-size: 12px;
            color: #7f8c8d;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .detail-value {
            font-size: 16px;
            font-weight: 600;
            color: #2c3e50;
        }

        /* Status Badge */
        .status-badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-failed {
            background: #f8d7da;
            color: #721c24;
        }

        /* Order Detail View */
        .order-detail-view {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            margin-top: 20px;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #f8f9fa;
            color: #2c3e50;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            margin-bottom: 20px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .back-button:hover {
            background: #3498db;
            color: white;
        }

        /* Order Items */
        .order-items {
            margin: 25px 0;
        }

        .order-item {
            display: flex;
            align-items: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 15px;
            border: 1px solid #e0e6ed;
        }

        .item-image {
            width: 80px;
            height: 80px;
            background: linear-gradient(45deg, #e0e6ed, #f5f7fa);
            border-radius: 8px;
            margin-right: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: #7f8c8d;
        }

        .item-details {
            flex: 1;
        }

        .item-name {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
            font-size: 18px;
        }

        .item-category {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .item-price-quantity {
            display: flex;
            gap: 20px;
            color: #2c3e50;
            font-weight: 500;
        }

        /* Order Summary */
        .order-summary {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 12px;
            margin-top: 30px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e0e6ed;
        }

        .summary-row.total {
            border-bottom: none;
            border-top: 2px solid #2c3e50;
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
            padding-top: 20px;
            margin-top: 10px;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }

        .page-link {
            padding: 10px 18px;
            background: #f8f9fa;
            border-radius: 8px;
            text-decoration: none;
            color: #2c3e50;
            font-weight: 500;
            transition: all 0.3s;
        }

        .page-link:hover {
            background: #3498db;
            color: white;
        }

        .page-link.active {
            background: #3498db;
            color: white;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .header {
                padding: 20px;
                text-align: center;
            }
            
            .header h1 {
                font-size: 24px;
            }
            
            .nav-links {
                flex-direction: column;
                gap: 8px;
            }
            
            .nav-links a {
                width: 100%;
                min-width: auto;
            }
            
            .order-details {
                grid-template-columns: 1fr;
            }
            
            .order-item {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .item-image {
                margin-right: 0;
            }
            
            .item-price-quantity {
                justify-content: center;
            }
        }

        /* Animations */
        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }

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
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header fade-in">
            <h1>My Orders</h1>
            <p>Track and manage all your purchases</p>
        </div>

        <!-- Navigation -->
        <nav class="dashboard-nav fade-in">
            <ul class="nav-links">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="products.php">Products</a></li>
                <li><a href="cart.php">Cart</a></li>
                <li><a href="orders.php" class="active">Orders</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>

        <div class="main-content">
            <?php if($order_id && !empty($order_details)): ?>
                <!-- Order Detail View -->
                <div class="order-detail-view fade-in">
                    <a href="orders.php" class="back-button">
                        <i class="fas fa-arrow-left"></i> Back to Orders
                    </a>
                    
                    <?php 
                    $order = $order_details[0];
                    $total_items = 0;
                    $total_amount = 0;
                    
                    foreach($order_details as $item) {
                        $total_items += $item['quantity'];
                        $total_amount += $item['price'] * $item['quantity'];
                    }
                    ?>
                    
                    <div class="order-header">
                        <div>
                            <h2 class="order-id">Order #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></h2>
                            <p class="order-date">Placed on <?php echo date('F d, Y', strtotime($order['order_date'])); ?></p>
                        </div>
                        <span class="status-badge status-<?php echo strtolower($order['payment_status']); ?>">
                            <?php echo htmlspecialchars($order['payment_status']); ?>
                        </span>
                    </div>
                    
                    <div class="order-details">
                        <div class="detail-item">
                            <div class="detail-label">Payment Method</div>
                            <div class="detail-value"><?php echo htmlspecialchars($order['payment_method']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Total Items</div>
                            <div class="detail-value"><?php echo $total_items; ?> items</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Order Status</div>
                            <div class="detail-value">
                                <span class="status-badge status-<?php echo strtolower($order['payment_status']); ?>">
                                    <?php echo htmlspecialchars($order['payment_status']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Order Items -->
                    <div class="order-items">
                        <h3 style="margin-bottom: 20px; color: #2c3e50;">Order Items</h3>
                        <?php foreach($order_details as $item): ?>
                        <div class="order-item">
                            <div class="item-image">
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
                                echo $icons[$item['category']] ?? '📦';
                                ?>
                            </div>
                            <div class="item-details">
                                <div class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                <div class="item-category"><?php echo htmlspecialchars($item['category']); ?></div>
                                <div class="item-price-quantity">
                                    <span>Quantity: <?php echo $item['quantity']; ?></span>
                                    <span>Price: Rs.<?php echo number_format($item['price'], 2); ?> each</span>
                                </div>
                            </div>
                            <div style="font-weight: 600; font-size: 18px; color: #2c3e50;">
                                Rs.<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Order Summary -->
                    <div class="order-summary">
                        <h3 style="margin-bottom: 20px; color: #2c3e50;">Order Summary</h3>
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span>Rs.<?php echo number_format($total_amount, 2); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Shipping</span>
                            <span>Rs.100</span>
                        </div>
                        <div class="summary-row total">
                            <span>Total Amount</span>
                            <span>Rs.<?php echo number_format($total_amount + 10, 2); ?></span>
                        </div>
                    </div>
                </div>
                
            <?php else: ?>
                <!-- Orders List -->
                <div class="orders-section fade-in">
                    <div class="section-title">
                        <h2>Order History</h2>
                        <span class="orders-count"><?php echo count($orders); ?> Orders</span>
                    </div>
                    
                    <?php if(empty($orders)): ?>
                        <div class="no-orders">
                            <i class="fas fa-box-open"></i>
                            <p>No orders found</p>
                            <p style="margin-bottom: 20px;">Start shopping to see your orders here!</p>
                            <a href="products.php" style="display: inline-block; padding: 12px 30px; background: #3498db; color: white; text-decoration: none; border-radius: 8px; font-weight: 500;">
                                Browse Products
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="orders-list">
                            <?php foreach($orders as $order): ?>
                            <a href="orders.php?order_id=<?php echo $order['id']; ?>" class="order-card">
                                <div class="order-header">
                                    <div>
                                        <span class="order-id">Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></span>
                                        <span class="order-date"><?php echo date('M d, Y', strtotime($order['order_date'])); ?></span>
                                    </div>
                                    <span class="status-badge status-<?php echo strtolower($order['payment_status']); ?>">
                                        <?php echo htmlspecialchars($order['payment_status']); ?>
                                    </span>
                                </div>
                                
                                <div class="order-details">
                                    <div class="detail-item">
                                        <div class="detail-label">Items</div>
                                        <div class="detail-value"><?php echo $order['total_items'] ?? 0; ?> items</div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-label">Total Amount</div>
                                        <div class="detail-value">Rs.<?php echo number_format($order['total_amount'], 2); ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-label">Payment Method</div>
                                        <div class="detail-value"><?php echo htmlspecialchars($order['payment_method']); ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-label">Status</div>
                                        <div class="detail-value">
                                            <span class="status-badge status-<?php echo strtolower($order['payment_status']); ?>">
                                                <?php echo htmlspecialchars($order['payment_status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Pagination (if needed) -->
                        <div class="pagination">
                            <a href="#" class="page-link active">1</a>
                            <a href="#" class="page-link">2</a>
                            <a href="#" class="page-link">3</a>
                            <a href="#" class="page-link">Next</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Add hover effect to order cards
        document.addEventListener('DOMContentLoaded', function() {
            const orderCards = document.querySelectorAll('.order-card');
            orderCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
            
            // Status color mapping
            const statusBadges = document.querySelectorAll('.status-badge');
            statusBadges.forEach(badge => {
                const status = badge.textContent.toLowerCase().trim();
                if(status.includes('completed')) {
                    badge.classList.add('status-completed');
                } else if(status.includes('pending')) {
                    badge.classList.add('status-pending');
                } else if(status.includes('failed')) {
                    badge.classList.add('status-failed');
                }
            });
        });
    </script>
</body>
</html>