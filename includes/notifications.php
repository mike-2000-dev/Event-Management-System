<?php
// Functions for handling notifications

/**
 * Create a notification for a user
 * 
 * @param int $user_id User ID
 * @param int $event_id Event ID (optional)
 * @param string $message Notification message
 * @return bool Success status
 */
function createNotification($user_id, $event_id, $message) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, event_id, message) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $user_id, $event_id, $message);
    $result = $stmt->execute();
    
    closeDB($conn);
    return $result;
}

/**
 * Create notifications for all users registered for an event
 * 
 * @param int $event_id Event ID
 * @param string $message Notification message
 * @return bool Success status
 */
function notifyEventParticipants($event_id, $message) {
    $conn = connectDB();
    $success = true;
    
    // Get all users registered for the event
    $stmt = $conn->prepare("SELECT user_id FROM event_registrations WHERE event_id = ?");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Create notification for each user
    while ($row = $result->fetch_assoc()) {
        $user_id = $row['user_id'];
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, event_id, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $user_id, $event_id, $message);
        
        if (!$stmt->execute()) {
            $success = false;
        }
    }
    
    closeDB($conn);
    return $success;
}

/**
 * Get unread notifications count for a user
 * 
 * @param int $user_id User ID
 * @return int Unread notifications count
 */
function getUnreadNotificationsCount($user_id) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    closeDB($conn);
    return $row['count'];
}

/**
 * Get notifications for a user
 * 
 * @param int $user_id User ID
 * @param int $limit Limit (optional)
 * @param int $offset Offset (optional)
 * @return array Notifications
 */
function getUserNotifications($user_id, $limit = 10, $offset = 0) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("
        SELECT n.*, e.title as event_title 
        FROM notifications n 
        LEFT JOIN events e ON n.event_id = e.event_id 
        WHERE n.user_id = ? 
        ORDER BY n.created_at DESC 
        LIMIT ? OFFSET ?
    ");
    $stmt->bind_param("iii", $user_id, $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
    
    closeDB($conn);
    return $notifications;
}

/**
 * Mark notification as read
 * 
 * @param int $notification_id Notification ID
 * @return bool Success status
 */
function markNotificationAsRead($notification_id) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE notification_id = ?");
    $stmt->bind_param("i", $notification_id);
    $result = $stmt->execute();
    
    closeDB($conn);
    return $result;
}

/**
 * Mark all notifications as read for a user
 * 
 * @param int $user_id User ID
 * @return bool Success status
 */
function markAllNotificationsAsRead($user_id) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $result = $stmt->execute();
    
    closeDB($conn);
    return $result;
}
?>