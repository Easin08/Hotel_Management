<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
// Connect to database
$conn = new mysqli('localhost', 'root', '', 'hotel_management');
if ($conn->connect_error) {
    die('Connection Failed: ' . $conn->connect_error);
}
$user_id = $_SESSION['user_id'];
$user = null;
$stmt = $conn->prepare('SELECT username, email FROM users WHERE id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$stmt->bind_result($username, $email);
if ($stmt->fetch()) {
    $user = ['username' => $username, 'email' => $email];
}
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile</title>
    <link rel="stylesheet" href="user-dashboard.css">
</head>
<body>
    <div class="dashboard-container">
        <header>
            <h1>My Profile</h1>
            <nav>
                <a href="user-dashboard.php">&larr; Back to Dashboard</a>
            </nav>
        </header>
        <main>
            <section id="profile-details">
                <h3>Profile Details</h3>
                <?php if ($user): ?>
                    <p><strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                <?php else: ?>
                    <p>Unable to fetch profile details.</p>
                <?php endif; ?>
            </section>
        </main>
        <footer>
            <p>&copy; <?php echo date('Y'); ?> Hotel Management System</p>
        </footer>
    </div>
</body>
</html>
