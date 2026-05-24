<?php
require_once '../config/config.php';

// Check if user is admin
if (!isAdmin()) {
    setFlashMessage('error', 'Unauthorized access');
    redirect(APP_URL . '/auth/login.php');
}

$errors = [];

// Process user creation form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $full_name = sanitize($_POST['full_name']);
    $department = sanitize($_POST['department']);
    $student_id = sanitize($_POST['student_id']);
    $role = sanitize($_POST['role']);
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }
    
    // If no errors, create user
    if (empty($errors)) {
        $conn = connectDB();
        
        // Check if email already exists
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $errors[] = "Email already exists";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO users (password, email, full_name, department, student_id, role) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $hashed_password, $email, $full_name, $department, $student_id, $role);
            
            if ($stmt->execute()) {
                setFlashMessage('success', 'User created successfully');
                redirect(APP_URL . '/admin/users.php');
            } else {
                $errors[] = "Error creating user: " . $conn->error;
            }
        }
        
        closeDB($conn);
    }
}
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
            <a href="create_user.php" class="nav-link active">Create User</a>
            <a href="send_notification.php" class="nav-link">Send Notifications</a>
            <a href="../auth/logout.php" class="nav-link">Logout</a>
        </div>

        <h1 class="page-title">Create New User</h1>

        <!-- Flash Messages -->
        <?php if (hasFlashMessage()): ?>
            <?php $flash = getFlashMessage(); ?>
            <div class="flash-message flash-<?php $flash['type']; ?>">
                <?php echo $flash['message']; ?>
            </div>
        <?php endif; ?>

        <!-- Display Errors -->
        <?php if (!empty($errors)): ?>
            <div class="flash-message flash-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" name="email" id="email" value="<?php echo htmlspecialchars_decode($_POST['email'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" name="password" id="password">
            </div>

            <div class="form-group">
                <label for="full_name">Full Name:</label>
                <input type="text" name="full_name" id="full_name" value="<?php echo htmlspecialchars_decode($_POST['full_name'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="department">Department:</label>
                <input type="text" name="department" id="department" value="<?php echo htmlspecialchars_decode($_POST['department'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="student_id">Student ID:</label>
                <input type="text" name="student_id" id="student_id" value="<?php echo htmlspecialchars_decode($_POST['student_id'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="role">Role:</label>
                <select name="role" id="role">
                    <option value="student" <?php if (($_POST['role'] ?? '') === 'student') echo 'selected'; ?>>Student</option>
                    <option value="admin" <?php if (($_POST['role'] ?? '') === 'admin') echo 'selected'; ?>>Admin</option>
                </select>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-submit">Create User</button>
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
