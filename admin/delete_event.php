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

// Delete event
$conn = connectDB();

// Begin transaction
$conn->begin_transaction();

try {
    // Delete event registrations
    $stmt = $conn->prepare("DELETE FROM event_registrations WHERE event_id = ?");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    
    // Delete event categories
    $stmt = $conn->prepare("DELETE FROM event_categories WHERE event_id = ?");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    
    // Delete notifications related to this event
    $stmt = $conn->prepare("DELETE FROM notifications WHERE event_id = ?");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    
    // Delete event
    $stmt = $conn->prepare("DELETE FROM events WHERE event_id = ?");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    
    // Commit transaction
    $conn->commit();
    
    setFlashMessage('success', 'Event deleted successfully');
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    setFlashMessage('error', 'Error deleting event: ' . $e->getMessage());
}

closeDB($conn);
redirect(APP_URL . '/admin/events.php');
?>