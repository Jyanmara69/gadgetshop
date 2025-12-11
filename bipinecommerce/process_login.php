

<?php
session_start();
include('db_connection.php'); // This file should contain the database connection

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Check if the user exists and is verified
    $query = "SELECT * FROM users WHERE username = ? AND is_verified = 1";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            echo 'success';
        } else {
            echo 'failure';
        }
    } else {
        echo 'failure';
    }
    $stmt->close();
    $conn->close();
}
?>