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
$success = '';
$error = '';
// Fetch available rooms
$rooms = $conn->query('SELECT id, room_number FROM rooms');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $room_id = $_POST['room_id'];
    $checkin = $_POST['checkin'];
    $checkout = $_POST['checkout'];
    if (!$room_id || !$checkin || !$checkout) {
        $error = 'All fields are required.';
    } else {
        // Validate date inputs using DateTime to avoid string-comparison issues
        $checkin_dt = DateTime::createFromFormat('Y-m-d', $checkin);
        $checkout_dt = DateTime::createFromFormat('Y-m-d', $checkout);
        if (!$checkin_dt || !$checkout_dt) {
            $error = 'Invalid date format.';
        } elseif ($checkin_dt >= $checkout_dt) {
            $error = 'Check-out date must be after check-in date.';
        } else {
            // Check if the room is already booked for the selected dates
            $stmt = $conn->prepare('SELECT * FROM bookings WHERE room_id = ? AND (checkin < ? AND checkout > ?)');
            $stmt->bind_param('iss', $room_id, $checkout, $checkin);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $error = 'The selected room is already booked for the chosen dates.';
            } else {
                // Proceed with booking
                $stmt = $conn->prepare('INSERT INTO bookings (user_id, room_id, checkin, checkout) VALUES (?, ?, ?, ?)');
                $stmt->bind_param('iiss', $user_id, $room_id, $checkin, $checkout);
                if ($stmt->execute()) {
                    $success = 'Room booked successfully!';
                } else {
                    $error = 'Booking failed: ' . $stmt->error;
                }
            }
            $stmt->close();
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book a Room</title>
    <link rel="stylesheet" href="login.css">
    <style>
        body { background: linear-gradient(120deg, #2980b9, #6dd5fa, #ffffff); min-height: 100vh; margin: 0; font-family: 'Segoe UI', Arial, sans-serif; }
        .login-container { background: #fff; box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.2); border-radius: 18px; padding: 40px 36px 32px 36px; max-width: 420px; margin: 60px auto 0 auto; text-align: center; }
        h2 { color: #2980b9; margin-bottom: 18px; letter-spacing: 1px; }
        form { margin-top: 18px; }
        label { display: block; text-align: left; margin-bottom: 6px; color: #2980b9; font-weight: 500; }
        input, select { width: 100%; padding: 10px; margin-bottom: 18px; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; }
        button { background: #2980b9; color: #fff; border: none; padding: 12px 0; width: 100%; border-radius: 6px; font-size: 1.1em; font-weight: 600; cursor: pointer; transition: background 0.2s; }
        button:hover { background: #6dd5fa; color: #222; }
        .msg { padding: 10px; border-radius: 5px; margin-bottom: 15px; }
        .success { background: #27ae60; color: #fff; }
        .error { background: #e74c3c; color: #fff; }
        a { color: #2980b9; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Book a Room</h2>
        <?php if ($success): ?>
            <div class="msg success"><?php echo $success; ?></div>
        <?php elseif ($error): ?>
            <div class="msg error"><?php echo $error; ?></div>
        <?php endif; ?>
        <form action="book-room.php" method="POST">
            <label for="room_id">Room Number</label>
            <select id="room_id" name="room_id" required>
                <option value="">Select room number</option>
                <?php while ($room = $rooms->fetch_assoc()): ?>
                    <option value="<?php echo htmlspecialchars($room['id']); ?>">
                        <?php echo htmlspecialchars($room['room_number']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <label for="checkin">Check-in Date</label>
            <input type="date" id="checkin" name="checkin" required>
            <label for="checkout">Check-out Date</label>
            <input type="date" id="checkout" name="checkout" required>
            <button type="submit">Book Now</button>
        </form>
        <p style="margin-top: 18px;"><a href="user-dashboard.php">&larr; Back to Dashboard</a></p>
    </div>
</body>
</html>
