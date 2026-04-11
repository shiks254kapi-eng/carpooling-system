<?php
session_start();
session_destroy();

// Clear session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

echo "Session cleared! <a href='index.php'>Go to Home</a>";
?>