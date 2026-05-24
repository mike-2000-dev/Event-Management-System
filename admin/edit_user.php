<?php
require_once '../config/config.php';

// Check if user is admin
if (!isAdmin()) {
    setFlashMessage('error', 'Unauthorized access');
    redirect(APP_URL . '/auth/login.php');
}

// Check if user ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    setFlashMessage('error', 'Invalid user ID');
    redirect(APP_URL . '/admin/users.php');
}

$user_id = (int)$_GET['id'];
$errors = [];
$user = null;

// Get user data
$conn = connectDB();
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
} else {
    setFlashMessage('error', 'User not found');
    redirect(APP_URL . '/admin/users.php');
}

// Process user update form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $full_name = sanitize($_POST['full_name']);
    $department = sanitize($_POST['department']);
    $student_id = sanitize($_POST['student_id']);
    $role = sanitize($_POST['role']);
    $new_password = $_POST['new_password'];
    
    // Validate input
    if (empty($username)) {
        $errors[] = "Username is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }
    
    // Check if email already exists for another user
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
    $stmt->bind_param("si", $email, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $errors[] = "Email already exists for another user";
    }
    
    // If no errors, update user
    if (empty($errors)) {
        if (!empty($new_password)) {
            // Update user with new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET email = ?, full_name = ?, department = ?, student_id = ?, role = ?, password = ? WHERE user_id = ?");
            $stmt->bind_param("ssssssi", $email, $full_name, $department, $student_id, $role, $hashed_password, $user_id);
        } else {
            // Update user without changing password
            $stmt = $conn->prepare("UPDATE users SET email = ?, full_name = ?, department = ?, student_id = ?, role = ? WHERE user_id = ?");
            $stmt->bind_param("sssssi", $email, $full_name, $department, $student_id, $role, $user_id);
        }
        
        if ($stmt->execute()) {
            setFlashMessage('success', 'User updated successfully');
            redirect(APP_URL . '/admin/users.php');
        } else {
            $errors[] = "Error updating user: " . $conn->error;
        }
    }
}

closeDB($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADBU Events - Admin</title>
    <link rel="shortcut icon" href="../assets/media/icons/adbu_icon.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/admin_page_style.css">
</head>
<body>

<div class="header">
    <h1 class="university-name">Assam Don Bosco University</h1>
    <h2 class="system-name">Welcome to Student Event Registration System</h2>
</div>

<div class="container">
    <div class="nav-bar">
        <a href="events.php" class="nav-link">Manage Events</a>
        <a href="users.php" class="nav-link">Manage Users</a>
        <a href="send_notification.php" class="nav-link">Send Notifications</a>
        <a href="../auth/logout.php" class="nav-link">Logout</a>
    </div>

    <h1 class="page-title">Edit User</h1>

    <!-- Flash Message -->
    <?php if (hasFlashMessage()): ?>
        <?php $flash = getFlashMessage(); ?>
        <div class="flash-message flash-<?php $flash['type']; ?>">
            <?php echo $flash['message']; ?>
        </div>
    <?php endif; ?>

    <!-- Validation Errors -->
    <?php if (!empty($errors)): ?>
        <div class="flash-message flash-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Edit User Form -->
    <form method="post" action="">
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars_decode($user['email'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
            <label for="full_name">Full Name:</label>
            <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars_decode($user['full_name'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
            <label for="department">Department:</label>
            <input type="text" id="department" name="department" value="<?php echo htmlspecialchars_decode($user['department'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="student_id">Student ID:</label>
            <input type="text" id="student_id" name="student_id" value="<?php echo htmlspecialchars_decode($user['student_id'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="role">Role:</label>
            <select name="role" id="role" required>
                <option value="admin" <?php if ($user['role'] === 'admin') echo 'selected'; ?>>Admin</option>
                <option value="student" <?php if ($user['role'] === 'student') echo 'selected'; ?>>Student</option>
            </select>
        </div>

        <div class="form-group">
            <label for="new_password">New Password (leave blank to keep current):</label>
            <input type="password" id="new_password" name="new_password">
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-submit">Update User</button>
        </div>
    </form>

    <footer class="footer">
      <div class="footer-container">
        <div class="footer-section">
          <h3>Assam Don Bosco University</h3>
          <p>Tapesia Gardens, Kamarkuchi, Sonapur</p>
          <p>Assam, India - 782402</p>
        </div>
        
        <div class="footer-section">
          <h3>Contact Us</h3>
          <p>Phone: +91-123-456-7890</p>
          <p>Email: info@adbu.edu.in</p>
        </div>
        
        <div class="footer-section">
          <h3>Quick Links</h3>
          <ul>
            <li><a href="#">Home</a></li>
            <li><a href="#">Academic Calendar</a></li>
            <li><a href="#">Library</a></li>
            <li><a href="#">Student Portal</a></li>
          </ul>
        </div>
      </div>
      
      <div class="footer-bottom">
        <p>&copy; 2025 Assam Don Bosco University. All rights reserved.</p>
      </div>
    </footer>
</div>

</body>
</html>

