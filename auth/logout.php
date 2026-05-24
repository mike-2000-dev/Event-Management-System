<?php
require_once '../config/config.php';

// Destroy session
session_unset();
session_destroy();

// Redirect to login page
session_start();
setFlashMessage('success', 'Logged out successfully');
redirect('../auth/login.php');
?>