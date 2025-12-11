<?php
// File: gadgetshop_notification.php
session_start();
require_once 'db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Fetch user notifications
$stmt = $pdo->prepare("
    SELECT n.*, 
           COALESCE(p.name, 'System') as source_name,
           COALESCE(p.image, 'default_product.jpg') as product_image
    FROM notifications n
    LEFT JOIN products p ON n.source_id = p.id AND n.type IN ('price_drop', 'stock_alert', 'new_arrival')
    WHERE n.user_id = ? 
    ORDER BY n.created_at DESC
    LIMIT 50
");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count unread notifications
$stmt = $pdo->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$user_id]);
$unread_count = $stmt->fetch(PDO::FETCH_ASSOC)['unread_count'];

// Mark all as read if requested
if (isset($_GET['mark_all_read'])) {
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        $success = "All notifications marked as read!";
        
        // Refresh notifications
        $stmt = $pdo->prepare("
            SELECT n.*, 
                   COALESCE(p.name, 'System') as source_name,
                   COALESCE(p.image, 'default_product.jpg') as product_image
            FROM notifications n
            LEFT JOIN products p ON n.source_id = p.id AND n.type IN ('price_drop', 'stock_alert', 'new_arrival')
            WHERE n.user_id = ? 
            ORDER BY n.created_at DESC
            LIMIT 50
        ");
        $stmt->execute([$user_id]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $unread_count = 0;
    } catch (PDOException $e) {
        $error = "Error updating notifications: " . $e->getMessage();
    }
}

// Delete notification
if (isset($_GET['delete_notification'])) {
    $notification_id = $_GET['delete_notification'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
        $stmt->execute([$notification_id, $user_id]);
        $success = "Notification deleted!";
        
        // Refresh notifications
        $stmt = $pdo->prepare("
            SELECT n.*, 
                   COALESCE(p.name, 'System') as source_name,
                   COALESCE(p.image, 'default_product.jpg') as product_image
            FROM notifications n
            LEFT JOIN products p ON n.source_id = p.id AND n.type IN ('price_drop', 'stock_alert', 'new_arrival')
            WHERE n.user_id = ? 
            ORDER BY n.created_at DESC
            LIMIT 50
        ");
        $stmt->execute([$user_id]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error deleting notification: " . $e->getMessage();
    }
}

// Mark single notification as read
if (isset($_GET['mark_read'])) {
    $notification_id = $_GET['mark_read'];
    
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$notification_id, $user_id]);
        
        // Redirect back to avoid resubmission
        header('Location: gadgetshop_notification.php');
        exit;
    } catch (PDOException $e) {
        $error = "Error marking notification as read: " . $e->getMessage();
    }
}

// Clear all notifications
if (isset($_POST['clear_all'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $success = "All notifications cleared!";
        $notifications = [];
        $unread_count = 0;
    } catch (PDOException $e) {
        $error = "Error clearing notifications: " . $e->getMessage();
    }
}

// Notification settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
    $price_alerts = isset($_POST['price_alerts']) ? 1 : 0;
    $stock_alerts = isset($_POST['stock_alerts']) ? 1 : 0;
    $order_updates = isset($_POST['order_updates']) ? 1 : 0;
    $promotional_emails = isset($_POST['promotional_emails']) ? 1 : 0;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notification_settings 
            (user_id, email_notifications, price_alerts, stock_alerts, order_updates, promotional_emails) 
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            email_notifications = VALUES(email_notifications),
            price_alerts = VALUES(price_alerts),
            stock_alerts = VALUES(stock_alerts),
            order_updates = VALUES(order_updates),
            promotional_emails = VALUES(promotional_emails)
        ");
        $stmt->execute([$user_id, $email_notifications, $price_alerts, $stock_alerts, $order_updates, $promotional_emails]);
        $success = "Notification settings saved!";
    } catch (PDOException $e) {
        $error = "Error saving settings: " . $e->getMessage();
    }
}

// Fetch current notification settings
$stmt = $pdo->prepare("SELECT * FROM notification_settings WHERE user_id = ?");
$stmt->execute([$user_id]);
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$settings) {
    $settings = [
        'email_notifications' => 1,
        'price_alerts' => 1,
        'stock_alerts' => 1,
        'order_updates' => 1,
        'promotional_emails' => 0
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - GadgetShop</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #ff3b3f;
            --secondary: #2c3e50;
            --light: #f8f9fa;
            --dark: #343a40;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --info: #17a2b8;
            --notification: #667eea;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .notification-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideDown 0.5s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .header h1 {
            color: var(--secondary);
            font-size: 32px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .header h1 i {
            color: var(--notification);
        }
        
        .notification-badge {
            background: var(--primary);
            color: white;
            border-radius: 50%;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: bold;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
        }
        
        .btn {
            padding: 12px 25px;
            background: linear-gradient(135deg, var(--primary), #ff6163);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(255, 59, 63, 0.3);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #6c757d, #868e96);
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success), #34ce57);
        }
        
        .btn-info {
            background: linear-gradient(135deg, var(--info), #39c0d4);
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid var(--success);
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid var(--danger);
        }
        
        .content-wrapper {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
        }
        
        .sidebar {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            height: fit-content;
        }
        
        .sidebar-section {
            margin-bottom: 30px;
        }
        
        .sidebar-section h3 {
            color: var(--secondary);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .notification-types {
            list-style: none;
        }
        
        .notification-types li {
            margin-bottom: 12px;
        }
        
        .notification-types a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            background: var(--light);
            border-radius: 8px;
            color: #555;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .notification-types a:hover,
        .notification-types a.active {
            background: linear-gradient(135deg, var(--primary), #ff6163);
            color: white;
            transform: translateX(5px);
        }
        
        .notification-types .count {
            margin-left: auto;
            background: rgba(255,255,255,0.2);
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 12px;
        }
        
        /* Notification List */
        .notifications-list {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            min-height: 600px;
        }
        
        .notification-item {
            display: flex;
            gap: 20px;
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.3s;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .notification-item:hover {
            background: #f8f9fa;
            transform: translateX(5px);
        }
        
        .notification-item.unread {
            background: linear-gradient(90deg, rgba(102, 126, 234, 0.1) 0%, rgba(255, 255, 255, 1) 100%);
            border-left: 4px solid var(--notification);
        }
        
        .notification-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        
        .icon-order {
            background: linear-gradient(135deg, var(--success), #34ce57);
            color: white;
        }
        
        .icon-price {
            background: linear-gradient(135deg, var(--danger), #e4606d);
            color: white;
        }
        
        .icon-stock {
            background: linear-gradient(135deg, var(--warning), #ffd861);
            color: white;
        }
        
        .icon-promo {
            background: linear-gradient(135deg, var(--primary), #ff6163);
            color: white;
        }
        
        .icon-system {
            background: linear-gradient(135deg, var(--info), #39c0d4);
            color: white;
        }
        
        .icon-new {
            background: linear-gradient(135deg, #8a2be2, #9370db);
            color: white;
        }
        
        .notification-content {
            flex: 1;
        }
        
        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
        }
        
        .notification-title {
            font-weight: 600;
            color: var(--secondary);
            font-size: 16px;
        }
        
        .notification-time {
            font-size: 12px;
            color: #999;
        }
        
        .notification-message {
            color: #666;
            line-height: 1.5;
            margin-bottom: 10px;
        }
        
        .notification-actions {
            display: flex;
            gap: 10px;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .notification-item:hover .notification-actions {
            opacity: 1;
        }
        
        .action-btn {
            padding: 5px 12px;
            background: var(--light);
            border: none;
            border-radius: 6px;
            color: #666;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .action-btn:hover {
            background: var(--primary);
            color: white;
        }
        
        .notification-product {
            margin-top: 10px;
            padding: 10px;
            background: var(--light);
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .product-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
        }
        
        .product-info h4 {
            color: var(--secondary);
            margin-bottom: 5px;
        }
        
        .product-info p {
            color: #666;
            font-size: 14px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 64px;
            color: #ddd;
            margin-bottom: 20px;
        }
        
        /* Settings Form */
        .settings-form {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 20px;
            padding: 15px;
            background: var(--light);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .form-group label {
            font-weight: 600;
            color: var(--secondary);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 30px;
        }
        
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 22px;
            width: 22px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background: linear-gradient(135deg, var(--primary), #ff6163);
        }
        
        input:checked + .slider:before {
            transform: translateX(30px);
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .content-wrapper {
                grid-template-columns: 1fr;
            }
            
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
        }
        
        @media (max-width: 768px) {
            .notification-item {
                flex-direction: column;
                gap: 15px;
            }
            
            .notification-header {
                flex-direction: column;
                gap: 5px;
            }
            
            .btn-group {
                flex-direction: column;
                width: 100%;
            }
            
            .btn {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="notification-container">
        <div class="header">
            <h1>
                <i class="fas fa-bell"></i>
                Notifications
                <?php if ($unread_count > 0): ?>
                <span class="notification-badge"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </h1>
            
            <div class="btn-group">
                <a href="profile.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Profile
                </a>
                <a href="gadgetshop_notification.php?mark_all_read=1" class="btn btn-success">
                    <i class="fas fa-check-double"></i> Mark All Read
                </a>
                <a href="#" onclick="showSettings()" class="btn btn-info">
                    <i class="fas fa-cog"></i> Settings
                </a>
            </div>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <div class="content-wrapper">
            <!-- Sidebar -->
            <div class="sidebar">
                <div class="sidebar-section">
                    <h3><i class="fas fa-filter"></i> Filter By</h3>
                    <ul class="notification-types">
                        <li>
                            <a href="gadgetshop_notification.php" class="<?php echo !isset($_GET['type']) ? 'active' : ''; ?>">
                                <i class="fas fa-inbox"></i> All Notifications
                                <span class="count"><?php echo count($notifications); ?></span>
                            </a>
                        </li>
                        <li>
                            <a href="gadgetshop_notification.php?type=unread" class="<?php echo isset($_GET['type']) && $_GET['type'] == 'unread' ? 'active' : ''; ?>">
                                <i class="fas fa-envelope"></i> Unread
                                <span class="count"><?php echo $unread_count; ?></span>
                            </a>
                        </li>
                        <li>
                            <a href="gadgetshop_notification.php?type=order" class="<?php echo isset($_GET['type']) && $_GET['type'] == 'order' ? 'active' : ''; ?>">
                                <i class="fas fa-shopping-bag"></i> Order Updates
                            </a>
                        </li>
                        <li>
                            <a href="gadgetshop_notification.php?type=price" class="<?php echo isset($_GET['type']) && $_GET['type'] == 'price' ? 'active' : ''; ?>">
                                <i class="fas fa-tag"></i> Price Alerts
                            </a>
                        </li>
                        <li>
                            <a href="gadgetshop_notification.php?type=stock" class="<?php echo isset($_GET['type']) && $_GET['type'] == 'stock' ? 'active' : ''; ?>">
                                <i class="fas fa-box"></i> Stock Alerts
                            </a>
                        </li>
                        <li>
                            <a href="gadgetshop_notification.php?type=promo" class="<?php echo isset($_GET['type']) && $_GET['type'] == 'promo' ? 'active' : ''; ?>">
                                <i class="fas fa-gift"></i> Promotions
                            </a>
                        </li>
                    </ul>
                </div>
                
                <div class="sidebar-section">
                    <h3><i class="fas fa-chart-line"></i> Stats</h3>
                    <div style="padding: 15px; background: var(--light); border-radius: 10px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <span>Total:</span>
                            <strong><?php echo count($notifications); ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <span>Unread:</span>
                            <strong style="color: var(--primary);"><?php echo $unread_count; ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span>Today:</span>
                            <strong>
                                <?php 
                                $today = date('Y-m-d');
                                $today_count = 0;
                                foreach ($notifications as $notif) {
                                    if (date('Y-m-d', strtotime($notif['created_at'])) == $today) {
                                        $today_count++;
                                    }
                                }
                                echo $today_count;
                                ?>
                            </strong>
                        </div>
                    </div>
                </div>
                
                <form method="POST" action="" onsubmit="return confirm('Are you sure you want to clear all notifications?')">
                    <button type="submit" name="clear_all" class="btn" style="width: 100%; background: var(--danger);">
                        <i class="fas fa-trash"></i> Clear All Notifications
                    </button>
                </form>
            </div>
            
            <!-- Main Content -->
            <div class="notifications-list">
                <?php if (count($notifications) > 0): ?>
                    <?php 
                    // Filter notifications based on type
                    $filtered_notifications = $notifications;
                    if (isset($_GET['type'])) {
                        switch ($_GET['type']) {
                            case 'unread':
                                $filtered_notifications = array_filter($notifications, function($n) {
                                    return $n['is_read'] == 0;
                                });
                                break;
                            case 'order':
                                $filtered_notifications = array_filter($notifications, function($n) {
                                    return in_array($n['type'], ['order_placed', 'order_shipped', 'order_delivered']);
                                });
                                break;
                            case 'price':
                                $filtered_notifications = array_filter($notifications, function($n) {
                                    return $n['type'] == 'price_drop';
                                });
                                break;
                            case 'stock':
                                $filtered_notifications = array_filter($notifications, function($n) {
                                    return $n['type'] == 'stock_alert';
                                });
                                break;
                            case 'promo':
                                $filtered_notifications = array_filter($notifications, function($n) {
                                    return in_array($n['type'], ['promotion', 'special_offer']);
                                });
                                break;
                        }
                    }
                    
                    if (count($filtered_notifications) > 0):
                    ?>
                        <?php foreach ($filtered_notifications as $notification): 
                            // Determine icon and class based on notification type
                            $icon_class = '';
                            $icon = '';
                            switch ($notification['type']) {
                                case 'order_placed':
                                case 'order_shipped':
                                case 'order_delivered':
                                    $icon_class = 'icon-order';
                                    $icon = 'fas fa-shopping-bag';
                                    break;
                                case 'price_drop':
                                    $icon_class = 'icon-price';
                                    $icon = 'fas fa-tag';
                                    break;
                                case 'stock_alert':
                                case 'back_in_stock':
                                    $icon_class = 'icon-stock';
                                    $icon = 'fas fa-box';
                                    break;
                                case 'promotion':
                                case 'special_offer':
                                    $icon_class = 'icon-promo';
                                    $icon = 'fas fa-gift';
                                    break;
                                case 'system':
                                    $icon_class = 'icon-system';
                                    $icon = 'fas fa-cog';
                                    break;
                                case 'new_arrival':
                                    $icon_class = 'icon-new';
                                    $icon = 'fas fa-star';
                                    break;
                                default:
                                    $icon_class = 'icon-system';
                                    $icon = 'fas fa-bell';
                            }
                        ?>
                        <div class="notification-item <?php echo $notification['is_read'] == 0 ? 'unread' : ''; ?>">
                            <div class="notification-icon <?php echo $icon_class; ?>">
                                <i class="<?php echo $icon; ?>"></i>
                            </div>
                            
                            <div class="notification-content">
                                <div class="notification-header">
                                    <div class="notification-title">
                                        <?php 
                                        switch ($notification['type']) {
                                            case 'order_placed': echo 'Order Placed'; break;
                                            case 'order_shipped': echo 'Order Shipped'; break;
                                            case 'order_delivered': echo 'Order Delivered'; break;
                                            case 'price_drop': echo 'Price Drop Alert'; break;
                                            case 'stock_alert': echo 'Stock Alert'; break;
                                            case 'back_in_stock': echo 'Back in Stock'; break;
                                            case 'promotion': echo 'Special Promotion'; break;
                                            case 'special_offer': echo 'Special Offer'; break;
                                            case 'system': echo 'System Notification'; break;
                                            case 'new_arrival': echo 'New Arrival'; break;
                                            default: echo 'Notification';
                                        }
                                        ?>
                                    </div>
                                    <div class="notification-time">
                                        <?php 
                                        echo date('M d, Y - h:i A', strtotime($notification['created_at']));
                                        ?>
                                    </div>
                                </div>
                                
                                <div class="notification-message">
                                    <?php echo htmlspecialchars($notification['message']); ?>
                                </div>
                                
                                <?php if ($notification['source_name'] && $notification['source_name'] != 'System'): ?>
                                <div class="notification-product">
                                    <img src="images/products/<?php echo htmlspecialchars($notification['product_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($notification['source_name']); ?>" 
                                         class="product-image">
                                    <div class="product-info">
                                        <h4><?php echo htmlspecialchars($notification['source_name']); ?></h4>
                                        <p>Click to view product details</p>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <div class="notification-actions">
                                    <?php if ($notification['is_read'] == 0): ?>
                                    <a href="gadgetshop_notification.php?mark_read=<?php echo $notification['id']; ?>" 
                                       class="action-btn">
                                        <i class="fas fa-check"></i> Mark as Read
                                    </a>
                                    <?php endif; ?>
                                    
                                    <?php if ($notification['source_id'] && $notification['type'] != 'system'): ?>
                                    <a href="product.php?id=<?php echo $notification['source_id']; ?>" 
                                       class="action-btn">
                                        <i class="fas fa-eye"></i> View Details
                                    </a>
                                    <?php endif; ?>
                                    
                                    <a href="gadgetshop_notification.php?delete_notification=<?php echo $notification['id']; ?>" 
                                       class="action-btn"
                                       onclick="return confirm('Delete this notification?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-bell-slash"></i>
                            <h3>No notifications found</h3>
                            <p>You're all caught up!</p>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-bell-slash"></i>
                        <h3>No notifications yet</h3>
                        <p>Notifications about your orders and promotions will appear here</p>
                        <a href="shop.php" class="btn" style="margin-top: 20px;">
                            <i class="fas fa-shopping-bag"></i> Start Shopping
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Settings Modal -->
    <div class="modal" id="settingsModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="settings-form" style="width: 90%; max-width: 500px; max-height: 90vh; overflow-y: auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                <h2 style="color: var(--secondary);"><i class="fas fa-cog"></i> Notification Settings</h2>
                <button onclick="hideSettings()" style="background: none; border: none; font-size: 24px; color: #999; cursor: pointer;">&times;</button>
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email Notifications</label>
                    <label class="switch">
                        <input type="checkbox" name="email_notifications" <?php echo $settings['email_notifications'] ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Price Drop Alerts</label>
                    <label class="switch">
                        <input type="checkbox" name="price_alerts" <?php echo $settings['price_alerts'] ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-box"></i> Stock Alerts</label>
                    <label class="switch">
                        <input type="checkbox" name="stock_alerts" <?php echo $settings['stock_alerts'] ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-shipping-fast"></i> Order Updates</label>
                    <label class="switch">
                        <input type="checkbox" name="order_updates" <?php echo $settings['order_updates'] ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-gift"></i> Promotional Emails</label>
                    <label class="switch">
                        <input type="checkbox" name="promotional_emails" <?php echo $settings['promotional_emails'] ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                </div>
                
                <button type="submit" name="save_settings" class="btn" style="width: 100%;">
                    <i class="fas fa-save"></i> Save Settings
                </button>
            </form>
        </div>
    </div>
    
    <script>
        function showSettings() {
            document.getElementById('settingsModal').style.display = 'flex';
        }
        
        function hideSettings() {
            document.getElementById('settingsModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        document.getElementById('settingsModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideSettings();
            }
        });
        
        // Auto-hide alerts
        setTimeout(function() {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
        
        // Mark notification as read on click
        document.querySelectorAll('.notification-item.unread').forEach(item => {
            item.addEventListener('click', function(e) {
                if (!e.target.closest('.notification-actions') && !e.target.closest('a')) {
                    const notificationId = this.querySelector('.notification-actions a')?.href?.match(/mark_read=(\d+)/)?.[1];
                    if (notificationId) {
                        window.location.href = `gadgetshop_notification.php?mark_read=${notificationId}`;
                    }
                }
            });
        });
    </script>
</body>
</html>