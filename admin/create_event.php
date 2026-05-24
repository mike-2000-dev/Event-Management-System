<?php
require_once '../config/config.php';

// Check if user is admin
if (!isAdmin()) {
    setFlashMessage('error', 'Unauthorized access');
    redirect(APP_URL . '/auth/login.php');
}

$errors = [];

// Process event creation form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $location = sanitize($_POST['location']);
    $event_date = sanitize($_POST['event_date']);
    $start_time = sanitize($_POST['start_time']);
    $end_time = sanitize($_POST['end_time']);
    $max_participants = sanitize($_POST['max_participants']);
    $registration_deadline = sanitize($_POST['registration_deadline']);
    $categories = isset($_POST['categories']);
    
    // Validate input
    if (empty($title)) {
        $errors[] = "Title is required";
    }
    
    if (empty($location)) {
        $errors[] = "Location is required";
    }
    
    if (empty($event_date)) {
        $errors[] = "Event date is required";
    }
    
    if (empty($start_time)) {
        $errors[] = "Start time is required";
    }
    
    if (empty($end_time)) {
        $errors[] = "End time is required";
    }

    if (empty($max_participants)) {
        $errors[] = "Max participants is required";
    }

    if (empty($registration_deadline)) {
        $errors[] = "Registration deadline is required";
    }

    if (empty($categories)) {
        $errors[] = "Category is required";
    }
    
    // If no errors, create event
    if (empty($errors)) {
        $conn = connectDB();
        
        // Begin transaction
        $conn->begin_transaction();
        
        try {
            // Insert event
            $stmt = $conn->prepare("INSERT INTO events (title, description, location, event_date, start_time, end_time, max_participants, registration_deadline, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssssi", $title, $description, $location, $event_date, $start_time, $end_time, $max_participants, $registration_deadline, $_SESSION['user_id']);
            $stmt->execute();

            $stmt = $conn->prepare("SELECT event_id FROM events ORDER BY created_at DESC LIMIT 1");
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();

            $event_id = $row['event_id'];
            
            // Add categories
            if (!empty($categories)) {
                $stmt = $conn->prepare("INSERT INTO event_categories (event_id, category_id) VALUES (?, ?)");
                
                $stmt->bind_param("ii", $event_id, $categories);
                $stmt->execute();
            }
            
            // Commit transaction
            $conn->commit();
            
            setFlashMessage('success', 'Event created successfully');
            redirect(APP_URL . '/admin/events.php');
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $errors[] = "Error creating event: " . $e->getMessage();
        }
        
        closeDB($conn);
    }
}

// Get categories for dropdown
$conn = connectDB();
$categories = [];
$result = $conn->query("SELECT category_id, name FROM categories ORDER BY name");

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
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
            <a href="create_event.php" class="nav-link active">Create Event</a>
            <a href="users.php" class="nav-link">Manage Users</a>
            <a href="send_notification.php" class="nav-link">Send Notifications</a>
            <a href="../auth/logout.php" class="nav-link">Logout</a>
        </div>
        <h1 class="page-title">Create New Event</h1>

        <?php if (hasFlashMessage()): ?>
            <?php $flash = getFlashMessage(); ?>
            <div class="flash-message flash-<?php $flash['type']; ?>">
                <?php echo $flash['message']; ?>
            </div>
        <?php endif; ?>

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
                <label for="title">Title:</label>
                <input type="text" id="title" name="title" required>
            </div>

            <div class="form-group">
                <label for="description">Description:</label>
                <textarea id="description" name="description"></textarea>
            </div>

            <div class="form-group">
                <label for="location">Location:</label>
                <input type="text" id="location" name="location" required>
            </div>

            <div class="form-group">
                <label for="event_date">Event Date:</label>
                <input type="date" id="event_date" name="event_date" required>
            </div>

            <div class="form-group">
                <label for="start_time">Start Time:</label>
                <input type="time" id="start_time" name="start_time" required>
            </div>

            <div class="form-group">
                <label for="end_time">End Time:</label>
                <input type="time" id="end_time" name="end_time" required>
            </div>

            <div class="form-group">
                <label for="max_participants">Max Participants:</label>
                <input type="number" id="max_participants" name="max_participants">
            </div>

            <div class="form-group">
                <label for="registration_deadline">Registration Deadline:</label>
                <input type="date" id="registration_deadline" name="registration_deadline">
            </div>

            <div class="form-group">
                <label>Categories:</label>
                <?php foreach ($categories as $category): ?>
                    <div class="checkbox-group">
                        <label>
                            <input type="radio" name="categories" value="<?php echo $category['category_id']; ?>">
                            <?php echo htmlspecialchars_decode($category['name']); ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-submit">Create Event</button>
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

