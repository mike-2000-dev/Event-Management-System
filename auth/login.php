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

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    
    // Validate input
    if (empty($email)) {
        $errors[] = "Email is required";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    }
    
    // If no errors, attempt login
    if (empty($errors)) {
        $conn = connectDB();
        
        // Prepare statement to prevent SQL injection
        $stmt = $conn->prepare("SELECT user_id, email, password, role, full_name FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                $welcome = 'Logged in successfully, Welcome ' . $user['full_name'];
                setFlashMessage('success', $welcome);
                
                // Redirect based on role
                if ($user['role'] === 'admin') {
                    redirect(APP_URL . '/admin/events.php');
                } else {
                    redirect(APP_URL . '/student/events.php');
                }
            } else {
                $errors[] = "Invalid email or password";
            }
        } else {
            $errors[] = "Invalid email or password";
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
    <title>ADBU Events - Login</title>
    <link rel="shortcut icon" href="../assets/media/icons/adbu_icon.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/login.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body>
<div class="header">
  <h1 class="university-name">Assam Don Bosco University</h1>
  <h2 class="system-name">Welcome to Student Event Registration System</h2>
</div>

<div class="container">

<h2 class="form-title">Login to Your Account</h2>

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

<!-- Login Form -->
        <form method="post" action="" class="login-container">
            <div class="form-group">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars_decode($_POST['email'] ?? ''); ?>" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>

            <div class="remember-me">
                <input type="checkbox" id="remember" name="remember">
                <label for="remember">Remember me</label>
            </div>

            <div class="forgot-password">
                <a href="#" class="auth-link">Forgot Password?</a>
            </div>

            <button type="submit" class="btn btn-login">Login</button>

            <div class="login-options">
                <span>Don't have an account?</span>
                <a href="register.php" class="auth-link">Register Now</a>
            </div>
        </form>
    </div>
</body>
</html>
