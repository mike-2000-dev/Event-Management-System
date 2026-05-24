<?php
require_once '../config/config.php';

if (!isLoggedIn()) {
    setFlashMessage('error', 'Please log in to view events');
    redirect(APP_URL . '/auth/login.php');
}

$conn = connectDB();
$events = [];
$user_id = $_SESSION['user_id'];

// Fetch all upcoming events
$stmt = $conn->prepare("
     SELECT e.*, 
            (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id = e.event_id) as registered_count 
     FROM events e 
     WHERE event_date >= CURDATE() 
     ORDER BY event_date ASC
");
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $events[] = $row;
}

// Fetch registered event IDs for the current user
$registered_event_ids = [];
$stmt = $conn->prepare("SELECT event_id FROM event_registrations WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $registered_event_ids[] = $row['event_id'];
}

closeDB($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADBU Events - Events</title>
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
            <a href="events.php" class="nav-link active">Events</a>
            <a href="my_events.php" class="nav-link">My Events</a>
            <a href="notifications.php" class="nav-link">Notifications</a>
            <a href="../auth/logout.php" class="nav-link">Logout</a>
        </div>
        
        <h1 class="page-title">Upcoming Events</h1>
        
        <!-- Flash Message Example -->
        <?php if (hasFlashMessage()): ?>
            <?php $flash = getFlashMessage(); ?>
            <div class="flash-message flash-<?php echo $flash['type']; ?>">
                <?php echo $flash['message']; ?>
            </div>
        <?php endif; ?>
        
        <!-- Events List -->
        <?php if (empty($events)): ?>
            <div class="empty-state">
                <p class="empty-state-message">No upcoming events found.</p>
            </div>
        <?php else: ?>

        <ul class="event-list">
        <?php foreach ($events as $event): 
            $event_full = $event['max_participants'] > 0 && $event['registered_count'] >= $event['max_participants'];
            $deadline_passed = new DateTime() > new DateTime($event['registration_deadline']);
            $already_registered = in_array($event['event_id'], $registered_event_ids);
        ?>
            <!-- Event Item Example -->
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
                        <span><?php echo htmlspecialchars_decode($event['location']); ?></span>
                    </div>
                    <div class="event-detail">
                        <span class="event-label">Registered:</span>
                        <span><?php echo $event['registered_count']; ?> / 
                        <?php echo $event['max_participants'] > 0 ? $event['max_participants'] : 'No limit'; ?></span>
                    </div>
                </div>
                <?php if ($already_registered): ?>
                    <div class="event-actions">
                        <em>You are already registered.</em>
                    </div>
                <?php elseif ($deadline_passed): ?>
                    <div class="event-actions">
                        <em>Registration closed.</em>
                    </div>
                <?php elseif ($event_full): ?>
                    <div class="event-actions">
                        <em>Event is full.</em>
                    </div>
                <?php else: ?>
                    <div class="event-actions">
                        <a href="<?php echo APP_URL; ?>/student/register_event.php?id=<?php echo $event['event_id']; ?>" onclick="return confirm('Confirm registration for this event?');" class="btn btn-primary">Register Now</a>
                    </div>
                <?php endif; ?>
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
