<?php
session_start();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = new mysqli('localhost', 'root', '', 'hotel_management');
    if ($conn->connect_error) {
        $error = 'Connection Failed: ' . $conn->connect_error;
    } else {
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        if (!$email || !$password) {
            $error = 'All fields are required.';
        } else {
            $stmt = $conn->prepare('SELECT id, password FROM users WHERE email = ? AND role = "admin"');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows === 1) {
                $stmt->bind_result($id, $hashed_password);
                $stmt->fetch();
                if (password_verify($password, $hashed_password)) {
                    $_SESSION['admin_id'] = $id;
                    header('Location: admin-dashboard.php'); // Redirect to admin dashboard
                    exit();
                } else {
                    $error = 'Invalid email or password.';
                }
            } else {
                $error = 'Invalid email or password.';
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
    <title>Hotel Management System - Admin Login</title>
    <link rel="stylesheet" href="admin-login.css">
</head>
<body>
    <div class="login-container">
        <h2>Admin Login</h2>
        <?php if ($error): ?>
            <div style="color: #fff; background: #e74c3c; padding: 10px; border-radius: 5px; margin-bottom: 15px;"> <?php echo $error; ?> </div>
        <?php endif; ?>
        <form action="admin-login.php" method="POST" autocomplete="off">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required placeholder="Enter your email" autocomplete="off">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required placeholder="Enter your password" autocomplete="new-password">

            <button type="submit">Login</button>
        </form>
        <div class="redirect-container">
            <p>Don't have an account? <a href="reg.php">Register here</a></p>
        </div>
    </div>
</body>
</html>
