<?php
session_start();
require_once 'db_connect.php';

// Initialize session data
initializeSession();

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in'])) {
    header("Location: login.php");
    exit();
}

// Get current user
$current_user = getUserById($_SESSION['user_id']);

// If user not found, logout and redirect
if (!$current_user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Determine user role
$user_role = $current_user['role'] ?? ROLE_PASSENGER;

// Route based on role
if ($user_role === ROLE_DRIVER) {
    header("Location: driver_dashboard.php");
} else {
    header("Location: passenger_dashboard.php");
}
exit();
?>