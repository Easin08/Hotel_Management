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

// Handle form submission for adding a new user
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['edit_id'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    if (!$username || !$email || !$password || !$role) {
        $error = 'All fields are required.';
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssss', $username, $email, $hashed_password, $role);
        if ($stmt->execute()) {
            $success = 'User added successfully!';
        } else {
            $error = 'Failed to add user. Email might already be registered.';
        }
        $stmt->close();
    }
}

// Handle delete user request
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare('DELETE FROM users WHERE id = ?');
    $stmt->bind_param('i', $delete_id);
    $stmt->execute();
    $stmt->close();
    header('Location: manage-users.php');
    exit();
}

// Handle edit user request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $edit_id = intval($_POST['edit_id']);
    $username = trim($_POST['edit_username']);
    $email = trim($_POST['edit_email']);
    $role = $_POST['edit_role'];

    if ($username && $email && $role) {
        $stmt = $conn->prepare('UPDATE users SET username = ?, email = ?, role = ? WHERE id = ?');
        $stmt->bind_param('sssi', $username, $email, $role, $edit_id);
        $stmt->execute();
        $stmt->close();
        header('Location: manage-users.php');
        exit();
    }
}

// Fetch all users
$users = $conn->query('SELECT id, username, email, role FROM users');
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users</title>
    <link rel="stylesheet" href="admin-dashboard.css">
</head>
<body>
    <div class="dashboard-container">
        <header>
            <h1>Manage Users</h1>
            <nav>
                <a href="admin-dashboard.php">Dashboard</a>
                <a href="manage-rooms.php">Manage Rooms</a>
                <a href="manage-bookings.php">Manage Bookings</a>
                <a href="admin-logout.php">Logout</a>
            </nav>
        </header>
        <main>
            <section class="management">
                <h2>Add New User</h2>
                <?php if ($error): ?>
                    <div style="color: #e74c3c;"> <?php echo $error; ?> </div>
                <?php elseif ($success): ?>
                    <div style="color: #27ae60;"> <?php echo $success; ?> </div>
                <?php endif; ?>
                <form action="manage-users.php" method="POST">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>

                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>

                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>

                    <label for="role">Role</label>
                    <select id="role" name="role" required>
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>

                    <button type="submit">Add User</button>
                </form>
            </section>

            <section class="management">
                <h2>Edit User</h2>
                <form id="edit-user-form" action="manage-users.php" method="POST" style="display: none;">
                    <input type="hidden" id="edit_id" name="edit_id">

                    <label for="edit_username">Username</label>
                    <input type="text" id="edit_username" name="edit_username" required>

                    <label for="edit_email">Email</label>
                    <input type="email" id="edit_email" name="edit_email" required>

                    <label for="edit_role">Role</label>
                    <select id="edit_role" name="edit_role" required>
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>

                    <button type="submit">Update User</button>
                </form>
            </section>

            <section class="stats">
                <h2>All Users</h2>
                <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; text-align: left;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = $users->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['role']); ?></td>
                                <td>
                                    <a href="manage-users.php?delete_id=<?php echo $user['id']; ?>" style="color: red;">Delete</a>
                                    <a href="#" onclick="openEditForm(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>', '<?php echo htmlspecialchars($user['email']); ?>', '<?php echo htmlspecialchars($user['role']); ?>')" style="color: blue;">Edit</a>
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
        function openEditForm(id, username, email, role) {
            document.getElementById('edit-user-form').style.display = 'block';
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_role').value = role;

            // Scroll to the edit form section
            document.querySelector('.management').scrollIntoView({ behavior: 'smooth' });
        }
    </script>
</body>
</html>
