<?php
require_once '../config/config.php';
require_once '../includes/notifications.php';

// Check if user is logged in
if (!isLoggedIn()) {
    setFlashMessage('error', 'Please log in to view events');
    redirect(APP_URL . '/auth/login.php');
}

$user_id = $_SESSION['user_id'];

// Mark notification as read if requested
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    $notification_id = (int)$_GET['mark_read'];
    markNotificationAsRead($notification_id);
    setFlashMessage('success', 'Notification marked as read');
    redirect(APP_URL . '/student/notifications.php');
}

// Mark all notifications as read if requested
if (isset($_GET['mark_all_read'])) {
    markAllNotificationsAsRead($user_id);
    setFlashMessage('success', 'All notifications marked as read');
    redirect(APP_URL . '/student/notifications.php');
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 5;
$offset = ($page - 1) * $limit;

// Get notifications
$notifications = getUserNotifications($user_id, $limit, $offset);

// Get total notifications count for pagination
$conn = connectDB();
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$total_notifications = $row['count'];
$total_pages = ceil($total_notifications / $limit);

closeDB($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADBU Events - Notifications</title>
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
            <a href="my_events.php" class="nav-link">My Events</a>
            <a href="notifications.php" class="nav-link active">Notifications</a>
            <a href="../auth/logout.php" class="nav-link">Logout</a>
        </div>
        
        <h1 class="page-title">Notifications</h1>
        
        <!-- Flash Message Example -->
        <?php if (hasFlashMessage()): ?>
            <?php $flash = getFlashMessage(); ?>
            <div class="flash-message flash-<?php echo $flash['type']; ?>">
                <?php echo $flash['message']; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($notifications)): ?>
            <div class="empty-state">
                <p class="empty-state-message">No notifications found.</p>
            </div>
        <?php else: ?>

        <!-- Mark All as Read Button -->
        <div style="text-align: right; margin-bottom: 1.5rem;">
            <a href="<?php echo APP_URL; ?>/student/notifications.php?mark_all_read=true" class="btn btn-secondary">Mark all as read</a>
        </div>
        
        <!-- Notifications List -->
        <ul class="notification-list">

            <!-- Unread Notification Example -->
            <?php foreach ($notifications as $notification): ?>
            <li class="notification-item notification-unread">
                <div class="notification-message">
                <?php echo htmlspecialchars_decode($notification['message']); ?>
                </div>
                <div class="notification-date">
                    Date: <?php echo $notification['created_at']; ?>
                </div>
                <div class="notification-actions">
                <?php if ($notification['is_read'] == 0): ?>
                    <a href="<?php echo APP_URL; ?>/student/notifications.php?mark_read=<?php echo $notification['notification_id']; ?>" class="btn btn-primary">Mark as Read</a>
                <?php else: ?>
                    <em>(Read)</em>
                <?php endif; ?>
                </div>
            </li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <div class="pagination-info">
                <strong>Page <?php echo $page; ?> of <?php echo $total_pages; ?></strong>
            </div>
            <div>
            <?php if ($page > 1): ?>
                <a href="<?php echo APP_URL; ?>/student/notifications.php?page=<?php echo $page - 1; ?>" class="pagination-link active">Previous</a>
            <?php endif; ?>
            <?php if ($page < $total_pages): ?>
                <a href="<?php echo APP_URL; ?>/student/notifications.php?page=<?php echo $page + 1; ?>" class="pagination-link">Next</a>
            <?php endif; ?>
            </div>
        </div>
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
