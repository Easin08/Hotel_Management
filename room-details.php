<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Connect to the database
$conn = new mysqli('localhost', 'root', '', 'hotel_management');
if ($conn->connect_error) {
    die('Connection Failed: ' . $conn->connect_error);
}

// Fetch all rooms
$rooms = $conn->query('SELECT room_type, price_per_night, description, room_number FROM rooms');
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Details</title>
    <link rel="stylesheet" href="user-dashboard.css">
</head>
<body>
    <div class="dashboard-container">
        <header>
            <h1>Room Details</h1>
            <nav>
                <a href="user-dashboard.php">Dashboard</a>
                <a href="logout.php">Logout</a>
            </nav>
        </header>
        <main>
            <section class="room-details">
                <h2>Available Rooms</h2>
                <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; text-align: left;">
                    <thead>
                        <tr>
                            <th>Room Type</th>
                            <th>Price Per Night</th>
                            <th>Description</th>
                            <th>Room Number</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($room = $rooms->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($room['room_type']); ?></td>
                                <td><?php echo htmlspecialchars($room['price_per_night']); ?></td>
                                <td><?php echo htmlspecialchars($room['description']); ?></td>
                                <td><?php echo htmlspecialchars($room['room_number']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </section>
        </main>
        <footer>
            <p>&copy; <?php echo date('Y'); ?> Hotel Management System</p>
        </footer>
    </div>
</body>
</html>
