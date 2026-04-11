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

$current_user = getUserById($_SESSION['user_id']);
$user_name = $current_user['name'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>How It Works - Carpool Connect</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        :root { --primary: #1a2a6c; --secondary: #b21f1f; --accent: #fdbb2d; }
        body { background: #f8f9fa; color: #333; }
        .container { max-width: 1000px; margin: 0 auto; padding: 2rem; }
        h1 { color: var(--primary); margin-bottom: 2rem; }
        .step { background: white; padding: 2rem; border-radius: 10px; margin-bottom: 2rem; box-shadow: 0 3px 10px rgba(0,0,0,0.1); }
        .back-btn { display: inline-block; margin-bottom: 2rem; color: var(--primary); text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
        <h1>How Carpool Connect Works</h1>
        
        <div class="step">
            <h2>1. Find a Ride</h2>
            <p>Search for rides going your way using our search filters.</p>
        </div>
        
        <div class="step">
            <h2>2. Book & Pay</h2>
            <p>Select your seat and pay securely via M-Pesa or cash.</p>
        </div>
        
        <div class="step">
            <h2>3. Ride & Save</h2>
            <p>Meet your driver, enjoy the ride, and save money!</p>
        </div>
    </div>
</body>
</html>