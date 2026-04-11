<?php
session_start();
require_once 'db_connect.php';

// Initialize session data
initializeSession();

echo "<h2>Session Debug Information</h2>";
echo "<pre>";
echo "Session ID: " . session_id() . "\n";
echo "Session Status: " . session_status() . "\n\n";

echo "Session Variables:\n";
print_r($_SESSION);

echo "\n\nAll Users in System:\n";
if (isset($_SESSION['users']) && is_array($_SESSION['users'])) {
    print_r($_SESSION['users']);
} else {
    echo "No users found";
}

echo "</pre>";

// Test user lookup
if (isset($_SESSION['user_id'])) {
    $user = getUserById($_SESSION['user_id']);
    echo "<h3>Current User (from getUserById):</h3>";
    echo "<pre>";
    if ($user) {
        print_r($user);
    } else {
        echo "User not found in users array!";
        echo "\nLooking for user_id: " . $_SESSION['user_id'];
    }
    echo "</pre>";
}

echo "<br><br>";
echo '<a href="login.php">Go to Login</a> | ';
echo '<a href="register.php">Go to Register</a> | ';
echo '<a href="dashboard.php">Go to Dashboard</a> | ';
echo '<a href="logout.php">Logout</a>';
?>