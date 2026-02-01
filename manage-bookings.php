<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit();
}

// Connect to the database
$conn = new mysqli('localhost', 'root', '', 'hotel_management');
if ($conn->connect_error) {
    die('Connection Failed: ' . $conn->connect_error);
}

// Handle form submission for adding a new booking
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : null;
    $room_id = isset($_POST['room_id']) ? intval($_POST['room_id']) : null;
    $checkin = isset($_POST['checkin']) ? $_POST['checkin'] : '';
    $checkout = isset($_POST['checkout']) ? $_POST['checkout'] : '';

    if (!$user_id || !$room_id || !$checkin || !$checkout) {
        $error = 'All fields are required.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkin) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkout)) {
        $error = 'Invalid date format. Use YYYY-MM-DD.';
    } elseif ($checkin === $checkout) {
        $error = 'Check-in and check-out dates cannot be the same.';
    } elseif (strtotime($checkout) <= strtotime($checkin)) {
        $error = 'Check-out date must be later than the check-in date.';
    } else {
        // Check if the room is available
        $stmt = $conn->prepare('SELECT id FROM bookings WHERE room_id = ? AND (checkin < ? AND checkout > ?)');
        $stmt->bind_param('iss', $room_id, $checkout, $checkin);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = 'Room is not available for the selected dates.';
        } else {
            $stmt->close();

            // Insert the new booking
            $stmt = $conn->prepare('INSERT INTO bookings (user_id, room_id, checkin, checkout) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('iiss', $user_id, $room_id, $checkin, $checkout);
            if ($stmt->execute()) {
                $success = 'Booking added successfully!';
            } else {
                $error = 'Failed to add booking.';
            }
        }
        $stmt->close();
    }
}

// Handle delete booking request
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare('DELETE FROM bookings WHERE id = ?');
    $stmt->bind_param('i', $delete_id);
    $stmt->execute();
    $stmt->close();
    header('Location: manage-bookings.php');
    exit();
}

// Handle edit booking request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $edit_id = intval($_POST['edit_id']);
    $user_id = intval($_POST['edit_user_id']);
    $room_id = intval($_POST['edit_room_id']);
    $checkin = $_POST['edit_checkin'];
    $checkout = $_POST['edit_checkout'];

    if ($user_id && $room_id && $checkin && $checkout) {
        $stmt = $conn->prepare('UPDATE bookings SET user_id = ?, room_id = ?, checkin = ?, checkout = ? WHERE id = ?');
        $stmt->bind_param('iissi', $user_id, $room_id, $checkin, $checkout, $edit_id);
        $stmt->execute();
        $stmt->close();
        header('Location: manage-bookings.php');
        exit();
    }
}

// Update the SELECT query for bookings to include room_number
$bookings = $conn->query('SELECT b.id, b.user_id, b.room_id, u.username AS user, r.room_number, b.checkin, b.checkout FROM bookings b JOIN users u ON b.user_id = u.id JOIN rooms r ON b.room_id = r.id');

// Fetch users and rooms once at the beginning
$users = $conn->query('SELECT id, username FROM users');
if (!$users) {
    die('Error fetching users: ' . $conn->error);
}

$rooms = $conn->query('SELECT id, room_number FROM rooms');
if (!$rooms) {
    die('Error fetching rooms: ' . $conn->error);
}

// Remove the connection closure here to keep it open for later use
// $conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings</title>
    <link rel="stylesheet" href="admin-dashboard.css">
</head>
<body>
    <div class="dashboard-container">
        <header>
            <h1>Manage Bookings</h1>
            <nav>
                <a href="admin-dashboard.php">Dashboard</a>
                <a href="manage-users.php">Manage Users</a>
                <a href="manage-rooms.php">Manage Rooms</a>
                <a href="admin-logout.php">Logout</a>
            </nav>
        </header>
        <main>
            <section class="management">
                <h2>Add New Booking</h2>
                <?php if ($error): ?>
                    <div style="color: #e74c3c;"> <?php echo $error; ?> </div>
                <?php elseif ($success): ?>
                    <div style="color: #27ae60;"> <?php echo $success; ?> </div>
                <?php endif; ?>
                <form action="manage-bookings.php" method="POST">
                    <label for="user_id">User</label>
                    <select id="user_id" name="user_id" required>
                        <?php while ($user = $users->fetch_assoc()): ?>
                            <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['username']); ?></option>
                        <?php endwhile; ?>
                    </select>

                    <label for="room_id">Room Number</label>
                    <select id="room_id" name="room_id" required>
                        <?php while ($room = $rooms->fetch_assoc()): ?>
                            <option value="<?php echo $room['id']; ?>">
                                <?php echo htmlspecialchars($room['room_number']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>

                    <label for="checkin">Check-in Date</label>
                    <input type="date" id="checkin" name="checkin" required>

                    <label for="checkout">Check-out Date</label>
                    <input type="date" id="checkout" name="checkout" required>

                    <button type="submit">Add Booking</button>
                </form>
            </section>

            <section class="management">
                <h2>Edit Booking</h2>
                <form id="edit-booking-form" action="manage-bookings.php" method="POST" style="display: none;">
                    <input type="hidden" id="edit_id" name="edit_id">

                    <label for="edit_user_id">User</label>
                    <select id="edit_user_id" name="edit_user_id" required>
                        <?php
                        $users->data_seek(0); // Reset the pointer to reuse the result set
                        while ($user = $users->fetch_assoc()): ?>
                            <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['username']); ?></option>
                        <?php endwhile; ?>
                    </select>

                    <label for="edit_room_id">Room Number</label>
                    <select id="edit_room_id" name="edit_room_id" required>
                        <?php
                        $rooms->data_seek(0); // Reset the pointer to reuse the result set
                        while ($room = $rooms->fetch_assoc()): ?>
                            <option value="<?php echo $room['id']; ?>">
                                <?php echo htmlspecialchars($room['room_number']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>

                    <label for="edit_checkin">Check-in Date</label>
                    <input type="date" id="edit_checkin" name="edit_checkin" required>

                    <label for="edit_checkout">Check-out Date</label>
                    <input type="date" id="edit_checkout" name="edit_checkout" required>

                    <button type="submit">Update Booking</button>
                </form>
            </section>

            <section class="stats">
                <h2>All Bookings</h2>
                <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; text-align: left;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Room Number</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($booking = $bookings->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $booking['id']; ?></td>
                                <td><?php echo htmlspecialchars($booking['user']); ?></td>
                                <td><?php echo htmlspecialchars($booking['room_number']); ?></td>
                                <td><?php echo htmlspecialchars($booking['checkin']); ?></td>
                                <td><?php echo htmlspecialchars($booking['checkout']); ?></td>
                                <td>
                                    <a href="manage-bookings.php?delete_id=<?php echo $booking['id']; ?>" style="color: red;">Delete</a>
                                    <a href="#" onclick="openEditForm(<?php echo $booking['id']; ?>, <?php echo $booking['user_id']; ?>, <?php echo $booking['room_id']; ?>, '<?php echo htmlspecialchars($booking['checkin']); ?>', '<?php echo htmlspecialchars($booking['checkout']); ?>')" style="color: blue;">Edit</a>
                                </td>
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

    <script>
        function openEditForm(id, userId, roomId, checkin, checkout) {
            document.getElementById('edit-booking-form').style.display = 'block';
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_user_id').value = userId;
            document.getElementById('edit_room_id').value = roomId;
            document.getElementById('edit_checkin').value = checkin;
            document.getElementById('edit_checkout').value = checkout;
        }
    </script>
</body>
</html>
