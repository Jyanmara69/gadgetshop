<?php
session_start();
include('db_connection.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Note: In production, use prepared statements and password hashing for admin as well.
    // For simplicity, we are using MD5 in the example database. You should use password_hash and password_verify.
    $query = "SELECT * FROM admins WHERE username = ? AND password = MD5(?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $_SESSION['admin_id'] = $result->fetch_assoc()['id'];
        $_SESSION['admin_username'] = $username;
        echo 'success';
    } else {
        echo 'failure';
    }
    $stmt->close();
    $conn->close();
}
?>