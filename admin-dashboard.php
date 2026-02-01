<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit();
}

// Fetch statistics from the database
$conn = new mysqli('localhost', 'root', '', 'hotel_management');
if ($conn->connect_error) {
    die('Connection Failed: ' . $conn->connect_error);
}

$total_users = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
$total_bookings = $conn->query("SELECT COUNT(*) FROM bookings")->fetch_row()[0];
$available_rooms = $conn->query("SELECT COUNT(*) FROM rooms")->fetch_row()[0];
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="admin-dashboard.css">
</head>
<body>
    <div class="dashboard-container">
        <header>
            <h1>Welcome, Admin</h1>
            <nav>
                <a href="manage-users.php">Manage Users</a>
                <a href="manage-rooms.php">Manage Rooms</a>
                <a href="manage-bookings.php">Manage Bookings</a>
                <a href="admin-logout.php">Logout</a>
            </nav>
        </header>
        <main>
            <section class="stats">
                <h2>Dashboard Statistics</h2>
                <p>Total Users: <?php echo $total_users; ?></p>
                <p>Total Bookings: <?php echo $total_bookings; ?></p>
                <p>Available Rooms: <?php echo $available_rooms; ?></p>
            </section>
            <section class="management">
                <h2>Management Panels</h2>
                <div>
                    <a href="manage-users.php">Add User</a>
                    <a href="manage-rooms.php">Add Room</a>
                    <a href="manage-bookings.php">View Bookings</a>
                </div>
            </section>
        </main>
        <footer>
            <p>&copy; <?php echo date('Y'); ?> Hotel Management System</p>
        </footer>
    </div>
</body>
</html>
