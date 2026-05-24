<?php
require_once '../config/config.php';
require_once '../includes/notifications.php';

// Check if user is admin
if (!isAdmin()) {
    setFlashMessage('error', 'Unauthorized access');
    redirect(APP_URL . '/auth/login.php');
}

$errors = [];
$success = false;

// Process notification form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $notification_type = sanitize($_POST['notification_type']);
    $message = sanitize($_POST['message']);
    
    // Validate input
    if (empty($message)) {
        $errors[] = "Message is required";
    }
    
    // If no errors, send notification
    if (empty($errors)) {
        $conn = connectDB();
        
        if ($notification_type === 'all') {
            // Send to all users
            $result = $conn->query("SELECT user_id FROM users WHERE role = 'student'");
            
            while ($row = $result->fetch_assoc()) {
                createNotification($row['user_id'], null, $message);
            }
            
            $success = true;
        } elseif ($notification_type === 'event' && isset($_POST['event_id'])) {
            // Send to event participants
            $event_id = (int)$_POST['event_id'];
            $success = notifyEventParticipants($event_id, $message);
        } elseif ($notification_type === 'user' && isset($_POST['user_id'])) {
            // Send to specific user
            $user_id = (int)$_POST['user_id'];
            $success = createNotification($user_id, null, $message);
        }
        
        closeDB($conn);
        
        if ($success) {
            setFlashMessage('success', 'Notification sent successfully');
            redirect(APP_URL . '/admin/send_notification.php');
        } else {
            $errors[] = "Error sending notification";
        }
    }
}

// Get events for dropdown
$conn = connectDB();
$events = [];
$result = $conn->query("SELECT event_id, title FROM events ORDER BY event_date DESC");

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
}

// Get users for dropdown
$users = [];
$result = $conn->query("SELECT user_id, full_name FROM users WHERE role = 'student' ORDER BY full_name");

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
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
    <script>
        function toggleFields() {
            const type = document.querySelector('input[name="notification_type"]:checked').value;
            document.getElementById('event_select').style.display = type === 'event' ? 'block' : 'none';
            document.getElementById('user_select').style.display = type === 'user' ? 'block' : 'none';
        }
    </script>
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
        <a href="send_notification.php" class="nav-link active">Send Notifications</a>
        <a href="../auth/logout.php" class="nav-link">Logout</a>
    </div>

    <h1 class="page-title">Send Notification</h1>

    <!-- Flash Messages -->
    <?php if (hasFlashMessage()): ?>
        <?php $flash = getFlashMessage(); ?>
        <div class="flash-message flash-<?php echo $flash['type']; ?>">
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

    <!-- Notification Form -->
    <form method="post" action="">
        <div class="form-group">
            <label><strong>Send To:</strong></label><br>
            <label><input type="radio" name="notification_type" value="all" onclick="toggleFields()" checked> All Students</label><br>
            <label><input type="radio" name="notification_type" value="event" onclick="toggleFields()"> Event Participants</label><br>
            <label><input type="radio" name="notification_type" value="user" onclick="toggleFields()"> Specific User</label>
        </div>

        <div id="event_select" class="form-group" style="display: none;">
            <label>Select Event:</label>
            <select name="event_id">
                <option value="">-- Select Event --</option>
                <?php foreach ($events as $event): ?>
                    <option value="<?php echo $event['event_id']; ?>">
                        <?php echo htmlspecialchars_decode($event['title']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="user_select" class="form-group" style="display: none;">
            <label>Select User:</label>
            <select name="user_id">
                <option value="">-- Select User --</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?php echo $user['user_id']; ?>">
                        <?php echo htmlspecialchars_decode($user['full_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Message:</label>
            <textarea name="message"></textarea>
        </div>

        <button type="submit" class="btn btn-submit">Send Notification</button>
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

<script>
    // Set initial state of dynamic fields
    toggleFields();
</script>

</body>
</html>

