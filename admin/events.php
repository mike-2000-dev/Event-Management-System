<?php
require_once '../config/config.php';

// Check if user is admin
if (!isAdmin()) {
    setFlashMessage('error', 'Unauthorized access');
    redirect(APP_URL . '/auth/login.php');
}

// Handle event deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $event_id = (int)$_GET['delete'];
    
    $conn = connectDB();
    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare("DELETE FROM event_registrations WHERE event_id = ?");
        $stmt->bind_param("i", $event_id);
        $stmt->execute();

        $stmt = $conn->prepare("DELETE FROM event_categories WHERE event_id = ?");
        $stmt->bind_param("i", $event_id);
        $stmt->execute();

        $stmt = $conn->prepare("DELETE FROM notifications WHERE event_id = ?");
        $stmt->bind_param("i", $event_id);
        $stmt->execute();

        $stmt = $conn->prepare("DELETE FROM events WHERE event_id = ?");
        $stmt->bind_param("i", $event_id);
        $stmt->execute();

        $conn->commit();
        setFlashMessage('success', 'Event deleted successfully');
    } catch (Exception $e) {
        $conn->rollback();
        setFlashMessage('error', 'Error deleting event: ' . $e->getMessage());
    }

    closeDB($conn);
    redirect(APP_URL . '/admin/events.php');
}

$conn = connectDB();

$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$date_filter = isset($_GET['date_filter']) ? sanitize($_GET['date_filter']) : '';
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'upcoming';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$query = "
    SELECT e.*, 
           COUNT(DISTINCT er.registration_id) as registrations_count,
           GROUP_CONCAT(DISTINCT c.name SEPARATOR ', ') as categories
    FROM events e
    LEFT JOIN event_registrations er ON e.event_id = er.event_id
    LEFT JOIN event_categories ec ON e.event_id = ec.event_id
    LEFT JOIN categories c ON ec.category_id = c.category_id
";

$count_query = "
    SELECT COUNT(DISTINCT e.event_id) as total
    FROM events e
    LEFT JOIN event_categories ec ON e.event_id = ec.event_id
    LEFT JOIN categories c ON ec.category_id = c.category_id
";

$where_clauses = [];
$params = [];
$types = "";

if (!empty($search)) {
    $where_clauses[] = "(e.title LIKE ? OR e.description LIKE ? OR e.location LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if ($category > 0) {
    $where_clauses[] = "ec.category_id = ?";
    $params[] = $category;
    $types .= "i";
}

if ($date_filter === 'past') {
    $where_clauses[] = "e.event_date < CURDATE()";
} elseif ($date_filter === 'today') {
    $where_clauses[] = "e.event_date = CURDATE()";
} elseif ($date_filter === 'upcoming') {
    $where_clauses[] = "e.event_date >= CURDATE()";
} elseif ($date_filter === 'week') {
    $where_clauses[] = "e.event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
} elseif ($date_filter === 'month') {
    $where_clauses[] = "e.event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 1 MONTH)";
}

if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
    $count_query .= " WHERE " . implode(" AND ", $where_clauses);
}

$query .= " GROUP BY e.event_id";

if ($sort === 'upcoming') {
    $query .= " ORDER BY e.event_date ASC, e.start_time ASC";
} elseif ($sort === 'past') {
    $query .= " ORDER BY e.event_date DESC, e.start_time DESC";
} elseif ($sort === 'popular') {
    $query .= " ORDER BY registrations_count DESC, e.event_date ASC";
} elseif ($sort === 'recent') {
    $query .= " ORDER BY e.created_at DESC";
} else {
    $query .= " ORDER BY e.event_date ASC, e.start_time ASC";
}

$query .= " LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$count_stmt = $conn->prepare($count_query);
if (!empty($params) && count($params) > 2) {
    $count_params = array_slice($params, 0, -2);
    $count_types = substr($types, 0, -2);
    
    if (!empty($count_params)) {
        $count_stmt->bind_param($count_types, ...$count_params);
    }
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$count_row = $count_result->fetch_assoc();
$total_events = $count_row['total'];
$total_pages = ceil($total_events / $limit);

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$events = [];
while ($row = $result->fetch_assoc()) {
    $events[] = $row;
}

$categories = [];
$cat_result = $conn->query("SELECT category_id, name FROM categories ORDER BY name");
while ($cat_row = $cat_result->fetch_assoc()) {
    $categories[] = $cat_row;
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
        <a href="events.php" class="nav-link active">Manage Events</a>
        <a href="create_event.php" class="nav-link">Create Event</a>
        <a href="users.php" class="nav-link">Manage Users</a>
        <a href="send_notification.php" class="nav-link">Send Notifications</a>
        <a href="../auth/logout.php" class="nav-link">Logout</a>
    </div>

    <h1 class="page-title">Manage Events</h1>

    <!-- Flash Message -->
    <?php if (hasFlashMessage()): ?>
        <?php $flash = getFlashMessage(); ?>
        <div class="flash-message flash-<?php echo $flash['type']; ?>">
            <?php echo $flash['message']; ?>
        </div>
    <?php endif; ?>

    <!-- Filter Form -->
    <form method="get" action="" class="filter-form">
        <input type="text" name="search" placeholder="Search events..." value="<?php echo htmlspecialchars_decode($search ?? ''); ?>">

        <select name="category">
            <option value="0">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat['category_id']; ?>" <?php if ($category == $cat['category_id']) echo 'selected'; ?>>
                    <?php echo htmlspecialchars_decode($cat['name'] ?? ''); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="date_filter">
            <option value="">All Dates</option>
            <option value="today" <?php if ($date_filter === 'today') echo 'selected'; ?>>Today</option>
            <option value="past" <?php if ($date_filter === 'past') echo 'selected'; ?>>Past</option>
            <option value="upcoming" <?php if ($date_filter === 'upcoming') echo 'selected'; ?>>Upcoming</option>
            <option value="week" <?php if ($date_filter === 'week') echo 'selected'; ?>>Next 7 Days</option>
            <option value="month" <?php if ($date_filter === 'month') echo 'selected'; ?>>Next Month</option>
        </select>

        <select name="sort">
            <option value="upcoming" <?php if ($sort === 'upcoming') echo 'selected'; ?>>Upcoming</option>
            <option value="past" <?php if ($sort === 'past') echo 'selected'; ?>>Past</option>
            <option value="popular" <?php if ($sort === 'popular') echo 'selected'; ?>>Most Popular</option>
            <option value="recent" <?php if ($sort === 'recent') echo 'selected'; ?>>Most Recent</option>
        </select>

        <button type="submit" class="btn">Filter</button>
    </form>
    
    <?php if (empty($events)): ?>
        <div class="empty-state">
            <p class="empty-state-message">No events found.</p>
        </div>
    <?php else: ?>

    <!-- Event Table -->
    <table class="table">
        <thead>
            <tr>
                <th>Title</th>
                <th>Date</th>
                <th>Time</th>
                <th>Location</th>
                <th>Categories</th>
                <th>Registrations</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($events as $event): ?>
                <tr>
                    <td><?php echo htmlspecialchars_decode($event['title'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars_decode($event['event_date'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars_decode($event['start_time'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars_decode($event['location'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars_decode($event['categories'] ?? ''); ?></td>
                    <td><?php echo $event['registrations_count']; ?> / <?php echo $event['max_participants']; ?></td>
                    <td>
                        <a href="edit_event.php?id=<?php echo $event['event_id']; ?>" class="btn btn-small">Edit</a>
                        <a href="?delete=<?php echo $event['event_id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this event?');">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <div class="pagination">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?<?php 
                $query_params = $_GET;
                $query_params['page'] = $i;
                echo http_build_query($query_params);
            ?>" <?php if ($i == $page) echo 'style="font-weight: bold;"'; ?>>
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>
    </div>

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

