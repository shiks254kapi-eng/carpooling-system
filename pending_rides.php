<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_name = $_SESSION['user_name'] ?? 'User';
$user_id = $_SESSION['user_id'];

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['accept_booking'])) {
        $booking_id = $_POST['booking_id'];
        foreach ($_SESSION['bookings'] as &$booking) {
            if ($booking['id'] == $booking_id) {
                $booking['status'] = 'confirmed';
                break;
            }
        }
    } elseif (isset($_POST['decline_booking'])) {
        $booking_id = $_POST['booking_id'];
        foreach ($_SESSION['bookings'] as &$booking) {
            if ($booking['id'] == $booking_id) {
                $booking['status'] = 'declined';
                // Return seat to available rides
                foreach ($_SESSION['available_rides'] as &$ride) {
                    if ($ride['id'] == $booking['ride_id']) {
                        $ride['seats']++;
                        break;
                    }
                }
                break;
            }
        }
    } elseif (isset($_POST['cancel_booking'])) {
        $booking_id = $_POST['booking_id'];
        foreach ($_SESSION['bookings'] as &$booking) {
            if ($booking['id'] == $booking_id) {
                $booking['status'] = 'cancelled';
                // Return seat to available rides
                foreach ($_SESSION['available_rides'] as &$ride) {
                    if ($ride['id'] == $booking['ride_id']) {
                        $ride['seats']++;
                        break;
                    }
                }
                break;
            }
        }
    }
}

// Get pending bookings
$pending_bookings = array_filter($_SESSION['bookings'] ?? [], function($booking) use ($user_id, $user_name) {
    // Bookings where user is passenger (they booked)
    $is_passenger = $booking['passenger_id'] == $user_id && $booking['status'] == 'pending';
    
    // Bookings where user is driver (someone booked their ride)
    $is_driver = $booking['driver'] == $user_name && $booking['status'] == 'pending';
    
    return $is_passenger || $is_driver;
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Rides - Carpool Connect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        :root { --primary: #1a2a6c; --secondary: #b21f1f; --accent: #fdbb2d; --light: #f8f9fa; --dark: #343a40; }
        body { background: linear-gradient(135deg, #f8f9fa, #e9ecef); color: var(--dark); min-height: 100vh; }
        .navbar { background: linear-gradient(45deg, var(--primary), var(--secondary)); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; }
        .logo { display: flex; align-items: center; gap: 10px; font-size: 1.5rem; font-weight: 700; }
        .logo i { color: var(--accent); }
        .nav-links { display: flex; gap: 2rem; align-items: center; }
        .nav-links a { color: white; text-decoration: none; transition: color 0.3s ease; display: flex; align-items: center; gap: 5px; }
        .nav-links a:hover { color: var(--accent); }
        .user-menu { display: flex; align-items: center; gap: 1rem; }
        .user-info { display: flex; align-items: center; gap: 10px; }
        .avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; font-weight: bold; color: var(--primary); }
        .logout-btn { background: rgba(255, 255, 255, 0.2); color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center; gap: 5px; text-decoration: none; }
        .logout-btn:hover { background: rgba(255, 255, 255, 0.3); }
        .container { max-width: 1000px; margin: 2rem auto; padding: 0 2rem; }
        .card { background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05); margin-bottom: 1.5rem; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid #eee; }
        .card-header h2 { color: var(--primary); font-size: 1.5rem; display: flex; align-items: center; gap: 10px; }
        .ride-item { display: flex; justify-content: space-between; align-items: center; padding: 1rem 0; border-bottom: 1px solid #f0f0f0; }
        .ride-item:last-child { border-bottom: none; }
        .ride-info h4 { color: var(--dark); margin-bottom: 0.3rem; }
        .ride-info p { color: #666; font-size: 0.9rem; margin-bottom: 0.2rem; }
        .ride-actions { display: flex; gap: 0.5rem; }
        .btn { padding: 8px 15px; border-radius: 5px; border: none; cursor: pointer; font-weight: 500; transition: all 0.3s ease; display: flex; align-items: center; gap: 5px; text-decoration: none; font-size: 0.9rem; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: #152258; }
        .btn-success { background: #28a745; color: white; }
        .btn-success:hover { background: #218838; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-danger:hover { background: #c82333; }
        .status-badge { padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .status-pending { background: #fff3cd; color: #856404; }
        .type-badge { background: var(--accent); color: var(--primary); padding: 0.2rem 0.5rem; border-radius: 15px; font-size: 0.7rem; font-weight: bold; margin-left: 0.5rem; }
        .empty-state { text-align: center; padding: 3rem; color: #666; }
        .empty-state i { font-size: 4rem; margin-bottom: 1rem; color: #ddd; }
        @media (max-width: 768px) { .navbar { flex-direction: column; gap: 1rem; padding: 1rem; } .nav-links { gap: 1rem; } .ride-item { flex-direction: column; align-items: flex-start; gap: 1rem; } .ride-actions { width: 100%; justify-content: flex-end; } }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo"><i class="fas fa-car"></i><span>Carpool Connect</span></div>
        <div class="nav-links">
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="add_ride.php"><i class="fas fa-car-side"></i> Add Ride</a>
            <a href="book_ride.php"><i class="fas fa-search"></i> Book Ride</a>
            <a href="pending_rides.php" class="active"><i class="fas fa-clock"></i> Pending Rides</a>
            <a href="my_rides.php"><i class="fas fa-route"></i> My Rides</a>
        </div>
        <div class="user-menu">
            <div class="user-info">
                <div class="avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                <span>Hello, <?php echo htmlspecialchars($user_name); ?>!</span>
            </div>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-clock"></i> Pending Rides</h2>
                <span class="status-badge status-pending"><?php echo count($pending_bookings); ?> Pending</span>
            </div>
            
            <?php if (empty($pending_bookings)): ?>
                <div class="empty-state">
                    <i class="fas fa-clock"></i>
                    <h3>No Pending Rides</h3>
                    <p>You don't have any pending ride requests or bookings.</p>
                    <a href="book_ride.php" class="btn btn-primary" style="margin-top: 1rem;"><i class="fas fa-search"></i> Find Rides</a>
                </div>
            <?php else: ?>
                <?php foreach ($pending_bookings as $booking): ?>
                    <div class="ride-item">
                        <div class="ride-info">
                            <h4>
                                <?php echo $booking['from']; ?> to <?php echo $booking['to']; ?>
                                <span class="type-badge">
                                    <?php echo $booking['passenger_id'] == $user_id ? 'booked' : 'offered'; ?>
                                </span>
                            </h4>
                            <p><i class="far fa-calendar"></i> <?php echo date('M j, Y', strtotime($booking['date'])); ?> at <?php echo date('g:i A', strtotime($booking['time'])); ?></p>
                            <p>
                                <i class="fas fa-user"></i> 
                                <?php if ($booking['passenger_id'] == $user_id): ?>
                                    Driver: <?php echo $booking['driver']; ?>
                                <?php else: ?>
                                    Passenger: <?php echo $booking['passenger']; ?>
                                <?php endif; ?>
                            </p>
                            <p><i class="fas fa-users"></i> <?php echo $booking['seats']; ?> seats • $<?php echo $booking['price']; ?></p>
                        </div>
                        <div class="ride-actions">
                            <span class="status-badge status-pending">Pending</span>
                            <?php if ($booking['passenger_id'] == $user_id): ?>
                                <!-- Passenger actions -->
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                    <button type="submit" name="cancel_booking" class="btn btn-danger"><i class="fas fa-times"></i> Cancel</button>
                                </form>
                            <?php else: ?>
                                <!-- Driver actions -->
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                    <button type="submit" name="accept_booking" class="btn btn-success"><i class="fas fa-check"></i> Accept</button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                    <button type="submit" name="decline_booking" class="btn btn-danger"><i class="fas fa-times"></i> Decline</button>
                                </form>
                            <?php endif; ?>
                            <button class="btn btn-primary"><i class="fas fa-comment"></i> Message</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>