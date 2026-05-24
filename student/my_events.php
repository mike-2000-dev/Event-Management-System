<?php
require_once '../config/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    setFlashMessage('error', 'Please log in to view events');
    redirect(APP_URL . '/auth/login.php');
}

$user_id = $_SESSION['user_id'];

// Get registered events for the user
$conn = connectDB();
$stmt = $conn->prepare("
    SELECT e.event_id, e.title, e.event_date, e.start_time, e.end_time, e.location
    FROM events e
    INNER JOIN event_registrations er ON e.event_id = er.event_id
    WHERE er.user_id = ?
    ORDER BY e.event_date DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

// Fetch the registered events
$events = [];
while ($row = $result->fetch_assoc()) {
    $events[] = $row;
}

closeDB($conn);

// Handle event unregistration
if (isset($_GET['unregister']) && is_numeric($_GET['unregister'])) {
    $event_id = (int)$_GET['unregister'];
    
    // Unregister the user from the event
    $conn = connectDB();
    $stmt = $conn->prepare("DELETE FROM event_registrations WHERE user_id = ? AND event_id = ?");
    $stmt->bind_param("ii", $user_id, $event_id);
    $stmt->execute();
    closeDB($conn);
    
    setFlashMessage('success', 'You have successfully unregistered from the event');
    redirect(APP_URL . '/student/my_events.php');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADBU Events - Registered Events</title>
    <link rel="shortcut icon" href="../assets/media/icons/adbu_icon.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <!-- Header Section -->
    <div class="header">
        <h1 class="university-name">Assam Don Bosco University</h1>
        <h2 class="system-name">Welcome to Student Event Registration System</h2>
    </div>
    
    <!-- Navigation -->
    <div class="container">
        <div class="nav-bar">
            <a href="events.php" class="nav-link">Events</a>
            <a href="my_events.php" class="nav-link active">My Events</a>
            <a href="notifications.php" class="nav-link">Notifications</a>
            <a href="../auth/logout.php" class="nav-link">Logout</a>
        </div>
        
        <h1 class="page-title">My Registered Events</h1>
        
        <!-- Flash Message Example -->
        <?php if (hasFlashMessage()): ?>
            <?php $flash = getFlashMessage(); ?>
            <div class="flash-message flash-<?php echo $flash['type']?>">
                <?php echo $flash['message']; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($events)): ?>
            <div class="empty-state">
                <p class="empty-state-message">You are not registered for any events.</p>
            </div>
        <?php else: ?>
        
        <!-- Events List -->
        <ul class="event-list">
            <!-- Event Item Example -->
            <?php foreach ($events as $event): ?>
            <li class="event-item">
                <div class="event-header">
                    <h3 class="event-title"><?php echo htmlspecialchars_decode($event['title']); ?></h3>
                </div>
                <div class="event-content">
                    <div class="event-detail">
                        <span class="event-label">Date:</span>
                        <span><?php echo $event['event_date']; ?></span>
                    </div>
                    <div class="event-detail">
                        <span class="event-label">Time:</span>
                        <span><?php echo $event['start_time']; ?> - <?php echo $event['end_time']; ?></span>
                    </div>
                    <div class="event-detail">
                        <span class="event-label">Location:</span>
                        <span><?php echo $event['location']; ?></span>
                    </div>
                </div>
                <div class="event-actions">
                    <a href="<?php echo APP_URL; ?>/student/my_events.php?unregister=<?php echo $event['event_id']; ?>" class="btn btn-danger">Unregister</a>
                </div>
            </li>
            <?php endforeach; ?>
            </ul>
            <?php endif; ?>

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
