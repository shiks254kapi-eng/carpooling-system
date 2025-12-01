<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';

// Get user's pending bookings
$user_bookings = [];
if (isset($_SESSION['bookings'])) {
    foreach ($_SESSION['bookings'] as $booking) {
        if ($booking['passenger_id'] == $user_id) {
            $user_bookings[] = $booking;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Rides - Carpool Connect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Reuse the same styles from book_ride.php */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        :root { --primary: #1a2a6c; --secondary: #b21f1f; --accent: #fdbb2d; --light: #f8f9fa; --dark: #343a40; }
        body { background: linear-gradient(135deg, #f8f9fa, #e9ecef); color: var(--dark); min-height: 100vh; }
        .navbar { background: linear-gradient(45deg, var(--primary), var(--secondary)); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; }
        .logo { display: flex; align-items: center; gap: 10px; font-size: 1.5rem; font-weight: 700; }
        .logo i { color: var(--accent); }
        .nav-links { display: flex; gap: 2rem; align-items: center; }
        .nav-links a { color: white; text-decoration: none; transition: color 0.3s ease; display: flex; align-items: center; gap: 5px; }
        .nav-links a:hover { color: var(--accent); }
        .nav-links a.active { color: var(--accent); font-weight: 600; }
        .user-menu { display: flex; align-items: center; gap: 1rem; }
        .user-info { display: flex; align-items: center; gap: 10px; }
        .avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; font-weight: bold; color: var(--primary); }
        .logout-btn { background: rgba(255, 255, 255, 0.2); color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center; gap: 5px; text-decoration: none; }
        .logout-btn:hover { background: rgba(255, 255, 255, 0.3); }
        .container { max-width: 1000px; margin: 2rem auto; padding: 0 2rem; }
        .booking-card { background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05); margin-bottom: 1.5rem; border-left: 4px solid var(--primary); }
        .booking-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem; }
        .route h3 { color: var(--primary); margin-bottom: 0.5rem; }
        .status-badge { padding: 0.5rem 1rem; border-radius: 20px; font-weight: 600; font-size: 0.9rem; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d1ecf1; color: #0c5460; }
        .status-paid { background: #d4edda; color: #155724; }
        .booking-details { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .detail { display: flex; align-items: center; gap: 0.5rem; }
        .detail i { color: var(--primary); width: 20px; }
        .empty-state { text-align: center; padding: 3rem; color: #666; }
        .empty-state i { font-size: 4rem; margin-bottom: 1rem; color: #ddd; }
        .btn { padding: 8px 15px; border-radius: 5px; border: none; cursor: pointer; font-weight: 500; transition: all 0.3s ease; display: flex; align-items: center; gap: 5px; text-decoration: none; font-size: 0.9rem; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: #152258; }
        .btn-mpesa { background: #00A650; color: white; }
        .btn-mpesa:hover { background: #008F43; }
        @media (max-width: 968px) { .navbar { flex-direction: column; gap: 1rem; padding: 1rem; } .nav-links { gap: 1rem; } }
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
        <h1 style="margin-bottom: 2rem; color: var(--primary);"><i class="fas fa-clock"></i> My Pending Rides</h1>
        
        <?php if (empty($user_bookings)): ?>
            <div class="empty-state">
                <i class="fas fa-clock"></i>
                <h3>No Pending Rides</h3>
                <p>You don't have any pending ride bookings.</p>
                <a href="book_ride.php" class="btn btn-primary" style="margin-top: 1rem;"><i class="fas fa-search"></i> Find a Ride</a>
            </div>
        <?php else: ?>
            <?php foreach ($user_bookings as $booking): ?>
                <div class="booking-card">
                    <div class="booking-header">
                        <div class="route">
                            <h3><?php echo $booking['from']; ?> to <?php echo $booking['to']; ?></h3>
                            <div class="route-path">
                                <i class="fas fa-map-marker-alt"></i><span><?php echo $booking['from']; ?></span>
                                <i class="fas fa-arrow-right"></i>
                                <i class="fas fa-map-marker-alt"></i><span><?php echo $booking['to']; ?></span>
                            </div>
                        </div>
                        <div class="status-badge 
                            <?php echo $booking['status'] === 'confirmed' ? 'status-confirmed' : 'status-pending'; ?>
                            <?php echo $booking['payment_status'] === 'paid' ? 'status-paid' : ''; ?>">
                            <?php 
                                if ($booking['payment_status'] === 'paid') {
                                    echo 'Paid & Confirmed';
                                } else if ($booking['status'] === 'confirmed') {
                                    echo 'Confirmed';
                                } else {
                                    echo 'Pending';
                                }
                            ?>
                        </div>
                    </div>
                    
                    <div class="booking-details">
                        <div class="detail"><i class="far fa-calendar"></i><span><?php echo date('M j, Y', strtotime($booking['date'])); ?> at <?php echo date('g:i A', strtotime($booking['time'])); ?></span></div>
                        <div class="detail"><i class="fas fa-user"></i><span>Driver: <?php echo $booking['driver']; ?></span></div>
                        <div class="detail"><i class="fas fa-car"></i><span><?php echo $booking['car']; ?> (<?php echo $booking['car_plate']; ?>)</span></div>
                        <div class="detail"><i class="fas fa-dollar-sign"></i><span>KSh <?php echo $booking['price']; ?></span></div>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                        <?php if ($booking['payment_status'] !== 'paid'): ?>
                            <a href="mpesa_payment.php?booking_id=<?php echo $booking['id']; ?>&amount=<?php echo $booking['price']; ?>" class="btn btn-mpesa">
                                <i class="fas fa-mobile-alt"></i> Pay Now
                            </a>
                        <?php endif; ?>
                        <button class="btn btn-primary">
                            <i class="fas fa-info-circle"></i> View Details
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>