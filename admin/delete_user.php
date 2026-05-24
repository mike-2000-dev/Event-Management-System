<?php
require_once '../config/config.php';

// Check if user is admin
if (!isAdmin()) {
    setFlashMessage('error', 'Unauthorized access');
    redirect(APP_URL . '/auth/login.php');
}

// Check if user ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    setFlashMessage('error', 'Invalid user ID');
    redirect(APP_URL . '/admin/users.php');
}

$user_id = (int)$_GET['id'];

// Prevent deleting yourself
if ($user_id === (int)$_SESSION['user_id']) {
    setFlashMessage('error', 'You cannot delete your own account');
    redirect(APP_URL . '/admin/users.php');
}

// Delete user
$conn = connectDB();

// Begin transaction
$conn->begin_transaction();

try {
    // Delete user's event registrations
    $stmt = $conn->prepare("DELETE FROM event_registrations WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    
    // Delete user's notifications
    $stmt = $conn->prepare("DELETE FROM notifications WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    
    // Delete user
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    
    // Commit transaction
    $conn->commit();
    
    setFlashMessage('success', 'User deleted successfully');
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    setFlashMessage('error', 'Error deleting user: ' . $e->getMessage());
}

closeDB($conn);
redirect(APP_URL . '/admin/users.php');
?>