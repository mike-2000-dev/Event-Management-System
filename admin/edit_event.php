<?php
require_once '../config/config.php';

// Check if user is admin
if (!isAdmin()) {
    setFlashMessage('error', 'Unauthorized access');
    redirect(APP_URL . '/auth/login.php');
}

// Check if event ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    setFlashMessage('error', 'Invalid event ID');
    redirect(APP_URL . '/admin/events.php');
}

$event_id = (int)$_GET['id'];
$errors = [];
$event = null;
$event_categories = [];

// Get event data
$conn = connectDB();
$stmt = $conn->prepare("SELECT * FROM events WHERE event_id = ?");
$stmt->bind_param("i", $event_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $event = $result->fetch_assoc();
    
    // Get event categories
    $stmt = $conn->prepare("SELECT category_id FROM event_categories WHERE event_id = ?");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $event_categories[] = $row['category_id'];
    }
} else {
    setFlashMessage('error', 'Event not found');
    redirect(APP_URL . '/admin/events.php');
}

// Process event update form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $location = sanitize($_POST['location']);
    $event_date = sanitize($_POST['event_date']);
    $start_time = sanitize($_POST['start_time']);
    $end_time = sanitize($_POST['end_time']);
    $max_participants = sanitize($_POST['max_participants']);
    $registration_deadline = sanitize($_POST['registration_deadline']);
    $categories = isset($_POST['categories']) ? $_POST['categories'] : [];
    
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
    
    // If no errors, update event
    if (empty($errors)) {
        // Begin transaction
        $conn->begin_transaction();
        
        try {
            // Update event
            $stmt = $conn->prepare("UPDATE events SET title = ?, description = ?, location = ?, event_date = ?, start_time = ?, end_time = ?, max_participants = ?, registration_deadline = ? WHERE event_id = ?");
            $stmt->bind_param("ssssssssi", $title, $description, $location, $event_date, $start_time, $end_time, $max_participants, $registration_deadline, $event_id);
            $stmt->execute();
            
            // Delete existing categories
            $stmt = $conn->prepare("DELETE FROM event_categories WHERE event_id = ?");
            $stmt->bind_param("i", $event_id);
            $stmt->execute();
            
            // Add new categories
            if (!empty($categories)) {
                $stmt = $conn->prepare("INSERT INTO event_categories (event_id, category_id) VALUES (?, ?)");
                
                $stmt->bind_param("ii", $event_id, $categories);
                $stmt->execute();
            }
            
            // Commit transaction
            $conn->commit();
            
            // setFlashMessage('success', 'Event updated successfully');
            redirect(APP_URL . '/admin/events.php');
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $errors[] = "Error updating event: " . $e->getMessage();
        }
    }
}

// Get categories for dropdown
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
        <a href="users.php" class="nav-link">Manage Users</a>
        <a href="send_notification.php" class="nav-link">Send Notifications</a>
        <a href="../auth/logout.php" class="nav-link">Logout</a>
    </div>

    <h1 class="page-title">Edit Event</h1>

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

    <!-- Edit Event Form -->
    <form method="post" action="">
        <div class="form-group">
            <label for="title">Title:</label>
            <input type="text" id="title" name="title" value="<?php echo htmlspecialchars_decode($event['title']); ?>" required>
        </div>

        <div class="form-group">
            <label for="description">Description:</label>
            <textarea id="description" name="description"><?php echo htmlspecialchars_decode($event['description']); ?></textarea>
        </div>

        <div class="form-group">
            <label for="location">Location:</label>
            <input type="text" id="location" name="location" value="<?php echo htmlspecialchars_decode($event['location']); ?>" required>
        </div>

        <div class="form-group">
            <label for="event_date">Event Date:</label>
            <input type="date" id="event_date" name="event_date" value="<?php echo htmlspecialchars_decode($event['event_date']); ?>" required>
        </div>

        <div class="form-group">
            <label for="start_time">Start Time:</label>
            <input type="time" id="start_time" name="start_time" value="<?php echo htmlspecialchars_decode($event['start_time']); ?>" required>
        </div>

        <div class="form-group">
            <label for="end_time">End Time:</label>
            <input type="time" id="end_time" name="end_time" value="<?php echo htmlspecialchars_decode($event['end_time']); ?>" required>
        </div>

        <div class="form-group">
            <label for="max_participants">Max Participants:</label>
            <input type="number" id="max_participants" name="max_participants" value="<?php echo htmlspecialchars_decode($event['max_participants']); ?>">
        </div>

        <div class="form-group">
            <label for="registration_deadline">Registration Deadline:</label>
            <input type="date" id="registration_deadline" name="registration_deadline" value="<?php echo htmlspecialchars_decode($event['registration_deadline']); ?>">
        </div>

        <div class="form-group">
            <label for="categories">Categories:</label>
            <select name="categories" id="categories" multiple>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['category_id']; ?>" <?php echo in_array($category['category_id'], $event_categories) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars_decode($category['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-submit">Update Event</button>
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

