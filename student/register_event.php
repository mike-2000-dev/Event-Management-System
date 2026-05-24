<?php
require_once '../config/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    setFlashMessage('error', 'Please log in to register for events');
    redirect(APP_URL . '/auth/login.php');
}

// Check if event ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    setFlashMessage('error', 'Invalid event ID');
    redirect(APP_URL . '/student/events.php');
}

$event_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

$conn = connectDB();

// Check if event exists and registration is still open
$stmt = $conn->prepare("
    SELECT e.*, COUNT(er.registration_id) as registered_count 
    FROM events e 
    LEFT JOIN event_registrations er ON e.event_id = er.event_id 
    WHERE e.event_id = ? 
    GROUP BY e.event_id
");
$stmt->bind_param("i", $event_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    setFlashMessage('error', 'Event not found');
    redirect(APP_URL . '/student/events.php');
}

$event = $result->fetch_assoc();

// Check if registration deadline has passed
$now = new DateTime();
$deadline = new DateTime($event['registration_deadline']);

if ($now > $deadline) {
    setFlashMessage('error', 'Registration deadline has passed');
    redirect(APP_URL . '/student/events.php');
}

// Check if event is full
if ($event['max_participants'] > 0 && $event['registered_count'] >= $event['max_participants']) {
    setFlashMessage('error', 'Event is full');
    redirect(APP_URL . '/student/events.php');
}

// Check if user is already registered
$stmt = $conn->prepare("SELECT registration_id FROM event_registrations WHERE event_id = ? AND user_id = ?");
$stmt->bind_param("ii", $event_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    setFlashMessage('error', 'You are already registered for this event');
    redirect(APP_URL . '/student/events.php');
}

// Register user for event
$stmt = $conn->prepare("INSERT INTO event_registrations (event_id, user_id) VALUES (?, ?)");
$stmt->bind_param("ii", $event_id, $user_id);

if ($stmt->execute()) {
    // Create notification
    $message = "You have successfully registered for the event: " . $event['title'];
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, event_id, message) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $user_id, $event_id, $message);
    $stmt->execute();
    
    setFlashMessage('success', 'Successfully registered for the event');
} else {
    setFlashMessage('error', 'Error registering for event');
}

closeDB($conn);
redirect(APP_URL . '/student/events.php');
?>