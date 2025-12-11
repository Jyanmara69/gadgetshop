<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

require_once 'config/database.php';

// Handle order status update
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'] ?? '';
    $new_status = $_POST['status'] ?? '';
    
    if (empty($order_id) || empty($new_status)) {
        $error = "Invalid request";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE orders SET payment_status = ? WHERE id = ?");
            $stmt->execute([$new_status, $order_id]);
            $success = "Order status updated successfully!";
        } catch (PDOException $e) {
            $error = "Error updating order: " . $e->getMessage();
        }
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query for orders
$query = "
    SELECT o.*, u.username, u.email, 
           COUNT(oi.id) as item_count,
           SUM(oi.quantity) as total_items
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE 1=1
";

$params = [];

if ($status_filter !== 'all') {
    $query .= " AND o.payment_status = ?";
    $params[] = $status_filter;
}

if (!empty($date_from)) {
    $query .= " AND DATE(o.order_date) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $query .= " AND DATE(o.order_date) <= ?";
    $params[] = $date_to;
}

$query .= " GROUP BY o.id ORDER BY o.order_date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Get order details for modal
$order_details = null;
if (isset($_GET['view'])) {
    $order_id = $_GET['view'];
    $detail_query = $pdo->prepare("
        SELECT o.*, u.username, u.email, u.phone, u.address,
               oi.product_id, oi.quantity, oi.price,
               p.name as product_name, p.category, p.image_url
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE o.id = ?
    ");
    $detail_query->execute([$order_id]);
    $order_details = $detail_query->fetchAll();
}

// Get statistics
$total_orders = $pdo->query("SELECT COUNT(*) as count FROM orders")->fetch()['count'];
$pending_orders = $pdo->query("SELECT COUNT(*) as count FROM orders WHERE payment_status = 'Pending'")->fetch()['count'];
$completed_orders = $pdo->query("SELECT COUNT(*) as count FROM orders WHERE payment_status = 'Completed'")->fetch()['count'];
$revenue = $pdo->query("SELECT SUM(total_amount) as total FROM orders WHERE payment_status = 'Completed'")->fetch()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Orders</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            color: #333;
        }

        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .admin-header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .admin-header h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .admin-header p {
            opacity: 0.9;
        }

        .header-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        /* Navigation */
        .admin-nav {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .admin-nav-links {
            display: flex;
            gap: 10px;
            list-style: none;
            justify-content: center;
            flex-wrap: wrap;
        }

        .admin-nav-links a {
            color: #2c3e50;
            text-decoration: none;
            padding: 12px 25px;
            border-radius: 8px;
            background: #f8f9fa;
            transition: all 0.3s;
            font-weight: 500;
            min-width: 120px;
            text-align: center;
        }

        .admin-nav-links a:hover {
            background: #3498db;
            color: white;
        }

        .admin-nav-links a.active {
            background: #3498db;
            color: white;
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }

        /* Alerts */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .alert.success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            text-align: center;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 24px;
            color: white;
        }

        .stat-icon.orders {
            background: linear-gradient(45deg, #3498db, #2980b9);
        }

        .stat-icon.pending {
            background: linear-gradient(45deg, #f39c12, #d35400);
        }

        .stat-icon.completed {
            background: linear-gradient(45deg, #2ecc71, #27ae60);
        }

        .stat-icon.revenue {
            background: linear-gradient(45deg, #9b59b6, #8e44ad);
        }

        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 14px;
            font-weight: 500;
        }

        /* Filters */
        .filters-container {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .filters-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            align-items: end;
        }

        .filter-group {
            margin-bottom: 0;
        }

        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #2c3e50;
        }

        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e6ed;
            border-radius: 8px;
            font-size: 16px;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #545b62;
        }

        /* Orders Table */
        .orders-container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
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

        .orders-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .orders-table th {
            text-align: left;
            padding: 15px;
            background: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            border-bottom: 2px solid #e0e6ed;
        }

        .orders-table td {
            padding: 15px;
            border-bottom: 1px solid #e0e6ed;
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

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-failed {
            background: #f8d7da;
            color: #721c24;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .btn-sm {
            padding: 8px 15px;
            font-size: 14px;
        }

        /* Order Details Modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            padding: 20px;
        }

        .modal {
            background: white;
            border-radius: 15px;
            max-width: 800px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 25px 30px;
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            border-radius: 15px 15px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            font-size: 24px;
            margin: 0;
        }

        .close-btn {
            background: none;
            border: none;
            color: white;
            font-size: 28px;
            cursor: pointer;
            padding: 0;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: background 0.3s;
        }

        .close-btn:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .modal-content {
            padding: 30px;
        }

        /* Order Info */
        .order-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #3498db;
        }

        .info-label {
            font-size: 14px;
            color: #7f8c8d;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
        }

        /* Order Items */
        .order-items-list {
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

        /* Status Update Form */
        .status-form {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 12px;
            margin-top: 30px;
        }

        .status-form h3 {
            margin-bottom: 20px;
            color: #2c3e50;
        }

        .form-row {
            display: flex;
            gap: 15px;
            align-items: end;
        }

        .form-group {
            flex: 1;
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #2c3e50;
        }

        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e6ed;
            border-radius: 8px;
            font-size: 16px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }

        .empty-state i {
            font-size: 60px;
            margin-bottom: 20px;
            color: #ddd;
            display: block;
        }

        .empty-state p {
            font-size: 18px;
            margin-bottom: 20px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-header {
                flex-direction: column;
                text-align: center;
                gap: 20px;
            }
            
            .admin-nav-links {
                flex-direction: column;
                gap: 8px;
            }
            
            .admin-nav-links a {
                width: 100%;
                min-width: auto;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .orders-table {
                display: block;
                overflow-x: auto;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 5px;
            }
            
            .form-row {
                flex-direction: column;
            }
            
            .modal {
                margin: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Header -->
        <div class="admin-header">
            <div>
                <h1>Admin Panel</h1>
                <p>Manage Orders</p>
            </div>
            <div class="header-actions">
                <span>Welcome, <?php echo $_SESSION['admin_username']; ?></span>
                <a href="admin_logout.php" class="btn btn-secondary btn-sm">Logout</a>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="admin-nav">
            <ul class="admin-nav-links">
                <li><a href="admin_dashboard.php">Dashboard</a></li>
                <li><a href="admin_products.php">Products</a></li>
                <li><a href="admin_orders.php" class="active">Orders</a></li>
                
            </ul>
        </nav>

        <?php if($error): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert success"><?php echo $success; ?></div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon orders">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <div class="stat-number"><?php echo $total_orders; ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon pending">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number"><?php echo $pending_orders; ?></div>
                <div class="stat-label">Pending Orders</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon completed">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number"><?php echo $completed_orders; ?></div>
                <div class="stat-label">Completed Orders</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon revenue">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-number">Rs.<?php echo number_format($revenue, 2); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-container">
            <form method="GET" class="filters-form">
                <div class="filter-group">
                    <label for="status">Order Status</label>
                    <select id="status" name="status">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Orders</option>
                        <option value="Pending" <?php echo $status_filter == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Completed" <?php echo $status_filter == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="Failed" <?php echo $status_filter == 'Failed' ? 'selected' : ''; ?>>Failed</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="date_from">From Date</label>
                    <input type="date" id="date_from" name="date_from" value="<?php echo $date_from; ?>">
                </div>
                
                <div class="filter-group">
                    <label for="date_to">To Date</label>
                    <input type="date" id="date_to" name="date_to" value="<?php echo $date_to; ?>">
                </div>
                
                <div class="filter-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Filter Orders
                    </button>
                    <a href="admin_orders.php" class="btn btn-secondary">Clear Filters</a>
                </div>
            </form>
        </div>

        <!-- Orders Table -->
        <div class="orders-container">
            <div class="section-header">
                <h2>All Orders (<?php echo count($orders); ?>)</h2>
            </div>
            
            <?php if(empty($orders)): ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <p>No orders found</p>
                    <p>Try changing your filters</p>
                </div>
            <?php else: ?>
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Items</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($orders as $order): ?>
                        <tr>
                            <td>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                            <td>
                                <div style="font-weight: 500;"><?php echo htmlspecialchars($order['username']); ?></div>
                                <div style="font-size: 12px; color: #7f8c8d;"><?php echo htmlspecialchars($order['email']); ?></div>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                            <td><strong>Rs.<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                            <td><?php echo $order['total_items'] ?? 0; ?> items</td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower($order['payment_status']); ?>">
                                    <?php echo htmlspecialchars($order['payment_status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="admin_orders.php?view=<?php echo $order['id']; ?>" 
                                       class="btn btn-primary btn-sm">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <a href="admin_orders.php?edit=<?php echo $order['id']; ?>" 
                                       class="btn btn-secondary btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Order Details Modal -->
    <?php if(isset($_GET['view']) && !empty($order_details)): ?>
    <?php 
    $order = $order_details[0];
    $total_items = 0;
    $total_amount = 0;
    foreach($order_details as $item) {
        $total_items += $item['quantity'];
        $total_amount += $item['price'] * $item['quantity'];
    }
    ?>
    <div class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h2>Order Details - #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></h2>
                <button class="close-btn" onclick="window.location.href='admin_orders.php'">&times;</button>
            </div>
            
            <div class="modal-content">
                <!-- Order Information -->
                <div class="order-info-grid">
                    <div class="info-card">
                        <div class="info-label">Customer Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['username']); ?></div>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-label">Customer Email</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['email']); ?></div>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-label">Order Date</div>
                        <div class="info-value"><?php echo date('F d, Y H:i', strtotime($order['order_date'])); ?></div>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-label">Current Status</div>
                        <div class="info-value">
                            <span class="status-badge status-<?php echo strtolower($order['payment_status']); ?>">
                                <?php echo htmlspecialchars($order['payment_status']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-label">Payment Method</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['payment_method']); ?></div>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-label">Total Amount</div>
                        <div class="info-value">Rs.<?php echo number_format($order['total_amount'], 2); ?></div>
                    </div>
                </div>

                <!-- Order Items -->
                <h3 style="margin-top: 30px; color: #2c3e50;">Order Items (<?php echo $total_items; ?> items)</h3>
                <div class="order-items-list">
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
                            $<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Status Update Form -->
                <div class="status-form">
                    <h3>Update Order Status</h3>
                    <form method="POST" action="">
                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="status">New Status</label>
                                <select id="status" name="status" required>
                                    <option value="Pending" <?php echo $order['payment_status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="Completed" <?php echo $order['payment_status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="Failed" <?php echo $order['payment_status'] == 'Failed' ? 'selected' : ''; ?>>Failed</option>
                                </select>
                            </div>
                            <button type="submit" name="update_status" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Status
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
        // Status badge colors
        document.addEventListener('DOMContentLoaded', function() {
            const badges = document.querySelectorAll('.status-badge');
            badges.forEach(badge => {
                const status = badge.textContent.toLowerCase().trim();
                if(status.includes('completed')) {
                    badge.classList.add('status-completed');
                } else if(status.includes('pending')) {
                    badge.classList.add('status-pending');
                } else if(status.includes('failed')) {
                    badge.classList.add('status-failed');
                }
            });
            
            // Close modal on ESC key
            document.addEventListener('keydown', function(e) {
                if(e.key === 'Escape' && window.location.search.includes('view=')) {
                    window.location.href = 'admin_orders.php';
                }
            });
            
            // Close modal on overlay click
            const overlay = document.querySelector('.modal-overlay');
            if(overlay) {
                overlay.addEventListener('click', function(e) {
                    if(e.target === this) {
                        window.location.href = 'admin_orders.php';
                    }
                });
            }
        });
    </script>
</body>
</html>