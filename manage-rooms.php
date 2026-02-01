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

// Handle form submission for adding a new room
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['edit_id'])) {
    $room_type = trim($_POST['room_type']);
    $price_per_night = $_POST['price_per_night'];
    $description = trim($_POST['description']);
    $room_number = trim($_POST['room_number']);

    if (!$room_type || !$price_per_night || !$description || !$room_number) {
        $error = 'All fields are required.';
    } else {
        // Check if the room number already exists
        $stmt = $conn->prepare('SELECT id FROM rooms WHERE room_number = ?');
        $stmt->bind_param('s', $room_number);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = 'Room number already exists. Please use a different room number.';
        } else {
            $stmt->close();

            // Insert the new room
            $stmt = $conn->prepare('INSERT INTO rooms (room_type, price_per_night, description, room_number) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('sdss', $room_type, $price_per_night, $description, $room_number);
            if ($stmt->execute()) {
                $success = 'Room added successfully!';
            } else {
                $error = 'Failed to add room.';
            }
        }
        $stmt->close();
    }
}

// Handle delete room request
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare('DELETE FROM rooms WHERE id = ?');
    $stmt->bind_param('i', $delete_id);
    $stmt->execute();
    $stmt->close();
    header('Location: manage-rooms.php');
    exit();
}

// Handle edit room request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $edit_id = intval($_POST['edit_id']);
    $room_type = trim($_POST['edit_room_type']);
    $price_per_night = $_POST['edit_price_per_night'];
    $description = trim($_POST['edit_description']);
    $room_number = trim($_POST['edit_room_number']);

    if ($room_type && $price_per_night && $description && $room_number) {
        $stmt = $conn->prepare('UPDATE rooms SET room_type = ?, price_per_night = ?, description = ?, room_number = ? WHERE id = ?');
        $stmt->bind_param('sdssi', $room_type, $price_per_night, $description, $room_number, $edit_id);
        $stmt->execute();
        $stmt->close();
        header('Location: manage-rooms.php');
        exit();
    }
}

// Fetch all rooms
$rooms = $conn->query('SELECT id, room_type, price_per_night, description, room_number FROM rooms');
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rooms</title>
    <link rel="stylesheet" href="admin-dashboard.css">
</head>
<body>
    <div class="dashboard-container">
        <header>
            <h1>Manage Rooms</h1>
            <nav>
                <a href="admin-dashboard.php">Dashboard</a>
                <a href="manage-users.php">Manage Users</a>
                <a href="manage-bookings.php">Manage Bookings</a>
                <a href="admin-logout.php">Logout</a>
            </nav>
        </header>
        <main>
            <section class="management">
                <h2>Add New Room</h2>
                <?php if ($error): ?>
                    <div style="color: #e74c3c;"> <?php echo $error; ?> </div>
                <?php elseif ($success): ?>
                    <div style="color: #27ae60;"> <?php echo $success; ?> </div>
                <?php endif; ?>
                <form action="manage-rooms.php" method="POST">
                    <label for="room_type">Room Type</label>
                    <input type="text" id="room_type" name="room_type" required>

                    <label for="price_per_night">Price Per Night</label>
                    <input type="number" id="price_per_night" name="price_per_night" step="0.01" required>

                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4" required></textarea>

                    <label for="room_number">Room Number</label>
                    <input type="text" id="room_number" name="room_number" required>

                    <button type="submit">Add Room</button>
                </form>
            </section>

            <section class="management">
                <h2>Edit Room</h2>
                <form id="edit-room-form" action="manage-rooms.php" method="POST" style="display: none;">
                    <input type="hidden" id="edit_id" name="edit_id">

                    <label for="edit_room_type">Room Type</label>
                    <input type="text" id="edit_room_type" name="edit_room_type" required>

                    <label for="edit_price_per_night">Price Per Night</label>
                    <input type="number" id="edit_price_per_night" name="edit_price_per_night" step="0.01" required>

                    <label for="edit_description">Description</label>
                    <textarea id="edit_description" name="edit_description" rows="4" required></textarea>

                    <label for="edit_room_number">Room Number</label>
                    <input type="text" id="edit_room_number" name="edit_room_number" required>

                    <button type="submit">Update Room</button>
                </form>
            </section>

            <section class="stats">
                <h2>All Rooms</h2>
                <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; text-align: left;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Room Type</th>
                            <th>Price Per Night</th>
                            <th>Description</th>
                            <th>Room Number</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($room = $rooms->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $room['id']; ?></td>
                                <td><?php echo htmlspecialchars($room['room_type']); ?></td>
                                <td><?php echo htmlspecialchars($room['price_per_night']); ?></td>
                                <td><?php echo htmlspecialchars($room['description']); ?></td>
                                <td><?php echo htmlspecialchars($room['room_number']); ?></td>
                                <td>
                                    <a href="manage-rooms.php?delete_id=<?php echo $room['id']; ?>" style="color: red;">Delete</a>
                                    <a href="#" onclick="openEditForm(<?php echo $room['id']; ?>, '<?php echo htmlspecialchars($room['room_type']); ?>', '<?php echo htmlspecialchars($room['price_per_night']); ?>', '<?php echo htmlspecialchars($room['description']); ?>', '<?php echo htmlspecialchars($room['room_number']); ?>')" style="color: blue;">Edit</a>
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
        function openEditForm(id, roomType, pricePerNight, description, roomNumber) {
            document.getElementById('edit-room-form').style.display = 'block';
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_room_type').value = roomType;
            document.getElementById('edit_price_per_night').value = pricePerNight;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_room_number').value = roomNumber;
        }
    </script>
</body>
</html>
