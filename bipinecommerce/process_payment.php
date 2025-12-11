<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $payment_method = $_POST['payment_method'] ?? '';
    $total_amount = $_POST['total_amount'] ?? 0;
    
    // Get cart items
    $cart_items = getCartItems($_SESSION['user_id']);
    
    if (empty($cart_items)) {
        die("Cart is empty");
    }
    
    // Simulate payment processing
    $payment_success = simulatePayment($payment_method);
    
    if ($payment_success) {
        // Process payment
        $order_id = processPayment($_SESSION['user_id'], $payment_method, $cart_items);
        
        if ($order_id) {
            echo "<script>
                alert('Your payment has successfully completed! Order ID: $order_id');
                window.location.href = 'dashboard.php';
            </script>";
        } else {
            echo "<script>
                alert('Something went wrong with order processing');
                window.location.href = 'checkout.php';
            </script>";
        }
    } else {
        echo "<script>
            alert('Payment failed! Something went wrong');
            window.location.href = 'checkout.php';
        </script>";
    }
    exit();
}

function simulatePayment($method) {
    // Simulate payment processing
    // In real application, integrate with payment gateway API
    sleep(2); // Simulate API call delay
    
    // Random success/failure for demonstration
    // In production, this would depend on actual payment response
    $success_rate = 0.8; // 80% success rate
    
    return (mt_rand() / mt_getrandmax()) < $success_rate;
}
?>