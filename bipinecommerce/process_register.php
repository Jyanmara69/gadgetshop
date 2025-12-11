

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gadget Shop - Register</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <header>
        <div class="container">
            <div id="branding">
                <h1>Gadget Shop</h1>
            </div>
            <nav>
                <ul>
                    <li><a href="index.html">Home</a></li>
                    <li><a href="register.html">Register</a></li>
                    <li><a href="admin_login.html">Admin Login</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <h2>User Registration</h2>
        <div id="message"></div>
        <form id="registerForm">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <button type="submit" class="button">Register</button>
            </div>
            <p>Already have an account? <a href="index.html">Login here</a>.</p>
        </form>
    </div>

    <script>
        document.getElementById('registerForm').addEventListener('submit', function(event) {
            event.preventDefault();
            var username = document.getElementById('username').value;
            var email = document.getElementById('email').value;
            var password = document.getElementById('password').value;

            if (username === '' || email === '' || password === '') {
                showMessage('Please fill in all fields.', 'error');
                return;
            }

            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'process_register.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    var response = xhr.responseText;
                    if (response === 'success') {
                        showMessage('Registration successful. Please wait for admin verification.', 'success');
                    } else {
                        showMessage('Registration failed. ' + response, 'error');
                    }
                }
            };
            xhr.send('username=' + encodeURIComponent(username) + '&email=' + encodeURIComponent(email) + '&password=' + encodeURIComponent(password));
        });

        function showMessage(message, type) {
            var messageDiv = document.getElementById('message');
            messageDiv.innerHTML = '<div class="' + (type === 'error' ? 'alert' : 'success') + '">' + message + '</div>';
        }
    </script>
</body>
</html>


<?php
include('db_connection.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Check if username or email already exists
    $checkQuery = "SELECT * FROM users WHERE username = ? OR email = ?";
    $stmt = $conn->prepare($checkQuery);
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo 'Username or email already exists.';
    } else {
        // Hash the password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Insert the user with is_verified = 0 (false)
        $insertQuery = "INSERT INTO users (username, email, password, is_verified) VALUES (?, ?, ?, 0)";
        $stmt2 = $conn->prepare($insertQuery);
        $stmt2->bind_param("sss", $username, $email, $hashedPassword);

        if ($stmt2->execute()) {
            // Here you would typically send an email to the admin for verification.
            // For simplicity, we'll just output a message.
            // In a real application, use PHP's mail() function or a library to send an email.
            // Example: mail('admin@example.com', 'New User Registration', 'A new user has registered. Please verify.');

            echo 'success';
        } else {
            echo 'Error in registration.';
        }
        $stmt2->close();
    }
    $stmt->close();
    $conn->close();
}
?>