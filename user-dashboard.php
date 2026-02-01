<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
// Fetch user info from database if needed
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
// Fetch number of bookings
$stmt = $conn->prepare('SELECT COUNT(*) FROM bookings WHERE user_id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$stmt->bind_result($booking_count);
$stmt->fetch();
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard</title>
    <link rel="stylesheet" href="user-dashboard.css">
</head>
<body>
    <div class="dashboard-container">
        <header>
            <h1>User Dashboard</h1>
            <nav>
                <a href="my-bookings.php">My Bookings</a>
                <a href="book-room.php">Book a Room</a>
                <a href="profile.php">Profile</a>
                <a href="room-details.php">Room Details</a>
                <a href="logout.php">Logout</a>
            </nav>
        </header>
        <main>
            <section class="welcome">
                <h2>Welcome, <?php echo htmlspecialchars($user ? $user['username'] : 'Guest'); ?>!</h2>
            </section>
            <section class="dashboard-summary">
                <h3>Dashboard Summary</h3>
                <p>Email: <?php echo htmlspecialchars($user ? $user['email'] : 'N/A'); ?></p>
                <p>Number of bookings: <?php echo $booking_count; ?></p>
                <p>Upcoming reservations: (coming soon)</p>
            </section>
        </main>
        <footer>
            <p>&copy; <?php echo date('Y'); ?> Hotel Management System</p>
        </footer>
    </div>
</body>
</html>