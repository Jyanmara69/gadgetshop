<?php
require_once 'config/database.php';

if (isset($_GET['email'])) {
    $email = $_GET['email'];
    $stmt = $pdo->prepare("UPDATE users SET is_verified = TRUE WHERE email = ?");
    if ($stmt->execute([$email])) {
        echo "User verified successfully!";
    } else {
        echo "Verification failed.";
    }
} else {
    echo "Invalid request.";
}
?>