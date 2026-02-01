<?php
session_start();
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = new mysqli('localhost', 'root', '', 'hotel_management');
    if ($conn->connect_error) {
        $error = 'Connection Failed: ' . $conn->connect_error;
    } else {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm-password'];
        $role = $_POST['role'];
        if (!$username || !$email || !$password || !$confirm_password || !$role) {
            $error = 'All fields are required.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            $stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $error = 'Email is already registered.';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt->close();
                $stmt = $conn->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)');
                $stmt->bind_param('ssss', $username, $email, $hashed_password, $role);
                if ($stmt->execute()) {
                    if ($role === 'user') {
                        header('Location: login.php?registered=1');
                        exit();
                    } else if ($role === 'admin') {
                        header('Location: admin-login.php?registered=1');
                        exit();
                    }
                    $success = 'Registration successful!';
                } else {
                    $error = 'Registration failed: ' . $stmt->error;
                }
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
    <title>Hotel Management System - Register</title>
    <link rel="stylesheet" href="login.css">
</head>
<body>
    <div class="login-container">
        <h2>Register</h2>
        <?php if ($error): ?>
            <div style="color: #fff; background: #e74c3c; padding: 10px; border-radius: 5px; margin-bottom: 15px;"> <?php echo htmlspecialchars($error); ?> </div>
        <?php elseif ($success): ?>
            <div style="color: #fff; background: #27ae60; padding: 10px; border-radius: 5px; margin-bottom: 15px;"> <?php echo htmlspecialchars($success); ?> </div>
        <?php endif; ?>
        <form action="reg.php" method="POST">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" required pattern="^[a-zA-Z0-9._%+-]+@gmail\.com$" title="Email must end with @gmail.com" style="width:100%;padding:10px;margin-bottom:18px;border:1px solid #ccc;border-radius:5px;box-sizing:border-box;">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <label for="confirm-password">Confirm Password</label>
            <input type="password" id="confirm-password" name="confirm-password" required>

            <label for="role">Select Role</label>
            <select id="role" name="role" required style="width:100%;padding:10px;margin-bottom:18px;border:1px solid #ccc;border-radius:5px;box-sizing:border-box;">
                <option value="" disabled selected>Select your role</option>
                <option value="user">User</option>
                <option value="admin">Admin</option>
            </select>

            <button type="submit">Register</button>
        </form>
        <p>Already have an account? 
            <a href="#" id="login-link">Login here</a>
            <span id="login-select-container" style="display:none;">
                <select id="login-select" style="margin-left:10px;">
                    <option value="">Select role</option>
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
                <button id="go-login" style="margin-left:5px;">Go</button>
            </span>
        </p>
        <script>
        document.getElementById('login-link').addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('login-select-container').style.display = 'inline';
        });
        document.getElementById('go-login').addEventListener('click', function() {
            var role = document.getElementById('login-select').value;
            if (role === 'user') {
                window.location.href = 'login.php';
            } else if (role === 'admin') {
                // Warn user: admin logins are restricted
                window.location.href = 'admin-login.php';
            }
        });
        </script>
    </div>
</body>
</html>
