<?php
require_once '../config/config.php';

// Check if already logged in
if (isLoggedIn()) {
    if (isAdmin()) {
        setFlashMessage('error', 'You are already logged in!');
        redirect(APP_URL . '/admin/events.php');
    }
    setFlashMessage('error', 'You are already logged in!');
    redirect(APP_URL . '/student/events.php');
}

$errors = [];

// Process registration form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = sanitize($_POST['full_name']);
    $department = sanitize($_POST['department']);
    $student_id = sanitize($_POST['student_id']);
    
    // Validate input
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
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }
    
    if (empty($student_id)) {
        $errors[] = "Student ID is required";
    }
    
    // If no errors, register user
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
            $stmt = $conn->prepare("INSERT INTO users (password, email, full_name, department, student_id, role) VALUES (?, ?, ?, ?, ?, 'student')");
            $stmt->bind_param("sssss", $hashed_password, $email, $full_name, $department, $student_id);
            
            if ($stmt->execute()) {
                setFlashMessage('success', 'Registration successful! You can now log in.');
                redirect(APP_URL . '/auth/login.php');
            } else {
                $errors[] = "Registration failed: " . $conn->error;
            }
        }
        
        $stmt->close();
        closeDB($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADBU Events - Register</title>
    <link rel="shortcut icon" href="../assets/media/icons/adbu_icon.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/register.css">
</head>
<body>
<div class="header">
  <h1 class="university-name">Assam Don Bosco University</h1>
  <h2 class="system-name">Welcome to Student Event Registration System</h2>
</div>
<div class="container">
<h2 class="form-title">Student Registration</h2>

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

<!-- Flash Messages -->
<?php if (hasFlashMessage()): ?>
    <?php $flash = getFlashMessage(); ?>
    <div class="flash-message flash-<?php echo $flash['type']; ?>">
        <?php echo $flash['message']; ?>
    </div>
<?php endif; ?>

<!-- Registration Form -->
        <form method="post" action="" class="registration-form">
            <div class="form-group">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars_decode($_POST['email'] ?? ''); ?>" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="full_name" class="form-label">Full Name</label>
                <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars_decode($_POST['full_name'] ?? ''); ?>" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="student_id" class="form-label">Student ID</label>
                <input type="text" id="student_id" name="student_id" value="<?php echo htmlspecialchars_decode($_POST['student_id'] ?? ''); ?>" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="department" class="form-label">Department</label>
                <input type="text" id="department" name="department" value="<?php echo htmlspecialchars_decode($_POST['department'] ?? ''); ?>" class="form-control">
            </div>

            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                        <div class="password-requirements">
                            Password must be at least 6 characters long
                        </div>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                    </div>
                </div>
            </div>

            <div class="terms-checkbox">
                <input type="checkbox" id="terms" name="terms" required>
                <label for="terms">I agree to the Terms and Conditions and Privacy Policy</label>
            </div>

            <button type="submit" class="btn">Create Account</button>

            <div class="registration-footer">
                Already have an account? <a href="login.php" class="auth-link">Login here</a>
            </div>
        </form>
    </div>
</body>
</html>
