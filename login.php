<?php
session_start();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = new mysqli('localhost', 'root', '', 'hotel_management');
    if ($conn->connect_error) {
        $error = 'Connection Failed: ' . $conn->connect_error;
    } else {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        if (!$username || !$password) {
            $error = 'All fields are required.';
        } else {
            $stmt = $conn->prepare('SELECT id, password FROM users WHERE username = ? AND role = "user"');
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows === 1) {
                $stmt->bind_result($id, $hashed_password);
                $stmt->fetch();
                if (password_verify($password, $hashed_password)) {
                    $_SESSION['user_id'] = $id;
                    header('Location: user-dashboard.php'); // Redirect to PHP dashboard after login
                    exit();
                } else {
                    $error = 'Invalid username or password.';
                }
            } else {
                $error = 'Invalid username or password.';
            }
            $stmt->close();
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel Management System - Login</title>
    <link rel="stylesheet" href="login.css">
</head>
<body>
    <div class="login-container">
        <h2>Login</h2>
        <?php if ($error): ?>
            <div style="color: #fff; background: #e74c3c; padding: 10px; border-radius: 5px; margin-bottom: 15px;"> <?php echo $error; ?> </div>
        <?php endif; ?>
        <form action="login.php" method="POST" autocomplete="off">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required autocomplete="off">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="new-password">

            <button type="submit">Login</button>
        </form>
        <p>Don't have an account? <a href="reg.php">Register here</a></p>
    </div>
</body>
</html>
