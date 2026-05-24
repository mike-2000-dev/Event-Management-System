<?php
require_once '../config/config.php';

// Check if user is admin
if (!isAdmin()) {
    setFlashMessage('error', 'Unauthorized access');
    redirect(APP_URL . '/auth/login.php');
}

$conn = connectDB();

// Filters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$role_filter = isset($_GET['role']) ? sanitize($_GET['role']) : '';
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'created_desc';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$where_clauses = [];
$params = [];
$types = "";

if (!empty($search)) {
    $where_clauses[] = "(email LIKE ? OR full_name LIKE ? OR student_id LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if (!empty($role_filter)) {
    $where_clauses[] = "role = ?";
    $params[] = $role_filter;
    $types .= "s";
}

$where_sql = "";
if (!empty($where_clauses)) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

// Sort logic
$sort_sql = "ORDER BY created_at DESC"; // default
switch ($sort) {
    case 'created_asc':
        $sort_sql = "ORDER BY created_at ASC";
        break;
    case 'full_name_asc':
        $sort_sql = "ORDER BY full_name ASC";
        break;
    case 'full_name_desc':
        $sort_sql = "ORDER BY full_name DESC";
        break;
    case 'role_asc':
        $sort_sql = "ORDER BY role ASC";
        break;
    case 'role_desc':
        $sort_sql = "ORDER BY role DESC";
        break;
}

// Count total users
$count_query = "SELECT COUNT(*) AS total FROM users $where_sql";
$count_stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_users = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_users / $limit);

// Main query
$query = "SELECT * FROM users $where_sql $sort_sql LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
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
        <a href="users.php" class="nav-link active">Manage Users</a>
        <a href="create_user.php" class="nav-link">Create User</a>
        <a href="send_notification.php" class="nav-link">Send Notifications</a>
        <a href="../auth/logout.php" class="nav-link">Logout</a>
    </div>
    
    <h1 class="page-title">Manage Users</h1>

    <!-- Flash Messages -->
    <?php if (hasFlashMessage()): ?>
        <?php $flash = getFlashMessage(); ?>
        <div class="flash-message flash-<?php echo $flash['type']; ?>">
            <?php echo $flash['message']; ?>
        </div>
    <?php endif; ?>

    <!-- Filters -->
    <form method="get" action="" class="filter-form">
        <input type="text" name="search" placeholder="Search users..." value="<?php echo htmlspecialchars_decode($search ?? ''); ?>">

        <select name="role">
            <option value="">All Roles</option>
            <option value="admin" <?php if ($role_filter === 'admin') echo 'selected'; ?>>Admin</option>
            <option value="student" <?php if ($role_filter === 'student') echo 'selected'; ?>>Student</option>
        </select>

        <select name="sort">
            <option value="created_desc" <?php if ($sort === 'created_desc') echo 'selected'; ?>>Newest First</option>
            <option value="created_asc" <?php if ($sort === 'created_asc') echo 'selected'; ?>>Oldest First</option>
            <option value="full_name_asc" <?php if ($sort === 'full_name_asc') echo 'selected'; ?>>Name A-Z</option>
            <option value="full_name_desc" <?php if ($sort === 'full_name_desc') echo 'selected'; ?>>Name Z-A</option>
            <option value="role_asc" <?php if ($sort === 'role_asc') echo 'selected'; ?>>Role A-Z</option>
            <option value="role_desc" <?php if ($sort === 'role_desc') echo 'selected'; ?>>Role Z-A</option>
        </select>

        <button type="submit" class="btn">Filter</button>
    </form>

    <?php if (empty($users)): ?>
        <div class="empty-state">
            <p class="empty-state-message">No users found.</p>
        </div>
    <?php else: ?>

    <!-- User List -->
    <table class="table">
        <thead>
        <tr>
            <th>Full Name</th>
            <th>Email</th>
            <th>Student ID</th>
            <th>Role</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?php echo htmlspecialchars_decode($user['full_name'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars_decode($user['email'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars_decode($user['student_id'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars_decode($user['role'] ?? ''); ?></td>
                    <td>
                        <a href="edit_user.php?id=<?php echo urlencode($user['user_id']); ?>" class="btn btn-small">Edit</a>
                        <a href="delete_user.php?id=<?php echo urlencode($user['user_id']); ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this user?');">Delete</a>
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

