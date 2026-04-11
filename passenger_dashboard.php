<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (isDriver()) {
    header("Location: driver_dashboard.php");
    exit();
}

initializeSession();

$user_name = $_SESSION['user_name'] ?? 'User';
$user_id   = $_SESSION['user_id'];

$passenger_bookings = array_filter($_SESSION['bookings'] ?? [], function($booking) use ($user_id) {
    $bUserId = $booking['passenger_id'] ?? $booking['user_id'] ?? null;
    return $bUserId == $user_id;
});

$available_rides = array_filter($_SESSION['available_rides'] ?? [], function($ride) {
    return isset($ride['seats']) && $ride['seats'] > 0;
});

$total_bookings = count($passenger_bookings);
$total_spent = 0;
foreach ($passenger_bookings as $booking) {
    $total_spent += isset($booking['price']) ? (float)$booking['price'] : 0;
}

$payment_success = isset($_GET['payment']) && $_GET['payment'] === 'success';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passenger Dashboard - Carpool Connect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        :root { --primary: #1a2a6c; --secondary: #b21f1f; --accent: #fdbb2d; --light: #f8f9fa; --dark: #343a40; }
        body { background: linear-gradient(135deg, #f8f9fa, #e9ecef); color: var(--dark); min-height: 100vh; }
        .navbar { background: linear-gradient(45deg, var(--primary), var(--secondary)); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .logo { display: flex; align-items: center; gap: 10px; font-size: 1.5rem; font-weight: 700; }
        .logo i { color: var(--accent); }
        .nav-links { display: flex; gap: 2rem; align-items: center; }
        .nav-links a { color: white; text-decoration: none; transition: color 0.3s ease; display: flex; align-items: center; gap: 5px; }
        .nav-links a:hover, .nav-links a.active { color: var(--accent); font-weight: 600; }
        .user-menu { display: flex; align-items: center; gap: 1rem; }
        .user-info { display: flex; align-items: center; gap: 10px; }
        .avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; font-weight: bold; color: var(--primary); }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center; gap: 5px; text-decoration: none; }
        .logout-btn:hover { background: rgba(255,255,255,0.3); }
        .role-badge { background: var(--accent); color: var(--primary); padding: 0.2rem 0.5rem; border-radius: 15px; font-size: 0.7rem; font-weight: bold; margin-left: 0.5rem; }
        .container { max-width: 1200px; margin: 0 auto; padding: 2rem; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 10px; padding: 1rem 1.5rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px; font-weight: 500; }
        .welcome-section { background: white; border-radius: 15px; padding: 2rem; margin-bottom: 2rem; box-shadow: 0 5px 15px rgba(0,0,0,0.05); border-left: 5px solid var(--accent); }
        .welcome-section h1 { color: var(--primary); margin-bottom: 0.5rem; }
        .welcome-section p { color: #666; font-size: 1.1rem; }
        .stats-cards { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: white; border-radius: 10px; padding: 1.5rem; box-shadow: 0 5px 15px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 1rem; transition: transform 0.3s ease; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-icon { width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; flex-shrink: 0; }
        .rides { background: rgba(26,42,108,0.1); color: var(--primary); }
        .savings { background: rgba(178,31,31,0.1); color: var(--secondary); }
        .stat-info h3 { font-size: 1.8rem; margin-bottom: 0.2rem; }
        .stat-info p { color: #666; font-size: 0.9rem; }
        .dashboard-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; }
        .card { background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 5px 15px rgba(0,0,0,0.05); margin-bottom: 1.5rem; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid #eee; }
        .card-header h2 { color: var(--primary); font-size: 1.5rem; display: flex; align-items: center; gap: 10px; }
        .view-all { color: var(--primary); text-decoration: none; font-weight: 500; display: flex; align-items: center; gap: 5px; }
        .view-all:hover { text-decoration: underline; }
        .ride-item { display: flex; justify-content: space-between; align-items: center; padding: 1rem 0; border-bottom: 1px solid #f0f0f0; }
        .ride-item:last-child { border-bottom: none; }
        .ride-info h4 { color: var(--dark); margin-bottom: 0.3rem; }
        .ride-info p { color: #666; font-size: 0.9rem; display: flex; align-items: center; gap: 5px; margin-bottom: 0.2rem; }
        .ride-actions { display: flex; gap: 0.5rem; flex-shrink: 0; }
        .btn { padding: 8px 15px; border-radius: 5px; border: none; cursor: pointer; font-weight: 500; transition: all 0.3s ease; display: flex; align-items: center; gap: 5px; text-decoration: none; font-size: 0.9rem; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: #152258; }
        .btn-success { background: #28a745; color: white; }
        .btn-success:hover { background: #218838; }
        .btn-outline { background: transparent; border: 1px solid var(--primary); color: var(--primary); }
        .btn-outline:hover { background: var(--primary); color: white; }
        .quick-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 1.5rem; }
        .action-btn { background: white; border: 1px solid #e0e0e0; border-radius: 10px; padding: 1.5rem; text-align: center; cursor: pointer; transition: all 0.3s ease; text-decoration: none; color: var(--dark); display: block; }
        .action-btn:hover { border-color: var(--primary); transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .action-icon { font-size: 2rem; margin-bottom: 0.5rem; color: var(--primary); }
        .empty-state { text-align: center; padding: 2rem; color: #666; }
        .empty-state i { font-size: 3rem; margin-bottom: 1rem; color: #ddd; display: block; }
        .badge { padding: 0.3rem 0.6rem; border-radius: 15px; font-size: 0.8rem; font-weight: 600; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-primary { background: #d1ecf1; color: #0c5460; }
        .seats-available { background: var(--primary); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-weight: 600; font-size: 0.9rem; }
        @media (max-width: 968px) { .dashboard-grid { grid-template-columns: 1fr; } .navbar { flex-direction: column; gap: 1rem; padding: 1rem; } .nav-links { gap: 1rem; flex-wrap: wrap; } .stats-cards { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo"><i class="fas fa-car"></i><span>Carpool Connect</span></div>
        <div class="nav-links">
            <a href="passenger_dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a>
            <a href="search_rides.php"><i class="fas fa-search"></i> Book Ride</a>
            <a href="pending_rides.php"><i class="fas fa-clock"></i> My Bookings</a>
            <a href="my_rides.php"><i class="fas fa-route"></i> Ride History</a>
            <a href="notifications.php" style="position:relative"><i class="fas fa-bell"></i> Notifications</a>
            <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
        </div>
        <div class="user-menu">
            <div class="user-info">
                <div class="avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                <div>
                    <span>Hello, <?php echo htmlspecialchars($user_name); ?>!</span>
                    <span class="role-badge">Passenger</span>
                </div>
            </div>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <div class="container">

        <?php if ($payment_success): ?>
        <div class="alert-success">
            <i class="fas fa-check-circle"></i>
            Payment completed successfully! Your booking is confirmed.
        </div>
        <?php endif; ?>

        <div class="welcome-section">
            <h1>Welcome, <?php echo htmlspecialchars($user_name); ?>! 🚗</h1>
            <p>Find your next ride and travel smarter with Carpool Connect.</p>
        </div>

        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon rides"><i class="fas fa-route"></i></div>
                <div class="stat-info">
                    <h3><?php echo $total_bookings; ?></h3>
                    <p>Rides Booked</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon savings"><i class="fas fa-money-bill-wave"></i></div>
                <div class="stat-info">
                    <h3>KSh <?php echo number_format($total_spent, 2); ?></h3>
                    <p>Total Spent</p>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="main-content">
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-clock"></i> My Upcoming Bookings</h2>
                        <a href="pending_rides.php" class="view-all">View All <i class="fas fa-chevron-right"></i></a>
                    </div>

                    <?php if (empty($passenger_bookings)): ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar"></i>
                            <h3>No upcoming bookings</h3>
                            <p>You haven't booked any rides yet.</p>
                            <a href="search_rides.php" class="btn btn-primary" style="margin-top:1rem; display:inline-flex;">
                                <i class="fas fa-search"></i> Find a Ride
                            </a>
                        </div>
                    <?php else: ?>
                        <?php foreach (array_slice($passenger_bookings, 0, 2, true) as $booking): ?>
                            <?php
                                $bId    = $booking['id'] ?? $booking['booking_id'] ?? '';
                                $bPrice = $booking['price'] ?? 0;
                                $bFrom  = $booking['from'] ?? $booking['from_location'] ?? 'Location not specified';
                                $bTo    = $booking['to']   ?? $booking['to_location']   ?? 'Location not specified';
                                $bPaid  = ($booking['payment_status'] ?? 'unpaid') === 'paid';
                            ?>
                            <div class="ride-item">
                                <div class="ride-info">
                                    <h4><?php echo htmlspecialchars($bFrom); ?> to <?php echo htmlspecialchars($bTo); ?></h4>
                                    <p><i class="fas fa-user"></i> Driver: <?php echo htmlspecialchars($booking['driver'] ?? 'Not specified'); ?></p>
                                    <p><i class="far fa-calendar"></i>
                                        <?php echo isset($booking['date']) ? date('M j, Y', strtotime($booking['date'])) : 'Date not set'; ?>
                                        at
                                        <?php echo isset($booking['time']) ? date('g:i A', strtotime($booking['time'])) : 'Time not set'; ?>
                                    </p>
                                    <p><i class="fas fa-money-bill"></i> KSh <?php echo htmlspecialchars($bPrice); ?></p>
                                </div>
                                <div class="ride-actions">
                                    <?php if (!$bPaid && $bId !== ''): ?>
                                        <a href="mpesa_payment.php?booking_id=<?php echo urlencode($bId); ?>&amount=<?php echo urlencode($bPrice); ?>" class="btn btn-success">
                                            <i class="fas fa-mobile-alt"></i> Pay Now
                                        </a>
                                    <?php elseif ($bPaid): ?>
                                        <span class="badge badge-success"><i class="fas fa-check"></i> Paid</span>
                                    <?php else: ?>
                                        <span class="badge badge-primary">No ID</span>
                                    <?php endif; ?>
                                    <a href="#" class="btn btn-outline"><i class="fas fa-eye"></i> Details</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-search"></i> Available Rides Near You</h2>
                        <a href="search_rides.php" class="view-all">View All <i class="fas fa-chevron-right"></i></a>
                    </div>

                    <?php if (empty($available_rides)): ?>
                        <div class="empty-state">
                            <i class="fas fa-search"></i>
                            <h3>No available rides</h3>
                            <p>Check back later for new ride opportunities.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach (array_slice($available_rides, 0, 2, true) as $ride): ?>
                            <div class="ride-item">
                                <div class="ride-info">
                                    <h4><?php echo htmlspecialchars($ride['from'] ?? 'Location not specified'); ?> to <?php echo htmlspecialchars($ride['to'] ?? 'Location not specified'); ?></h4>
                                    <p><i class="fas fa-user"></i> <?php echo htmlspecialchars($ride['driver'] ?? 'Driver not specified'); ?></p>
                                    <p><i class="far fa-calendar"></i>
                                        <?php echo isset($ride['date']) ? date('M j, Y', strtotime($ride['date'])) : 'Date not set'; ?>
                                        at
                                        <?php echo isset($ride['time']) ? date('g:i A', strtotime($ride['time'])) : 'Time not set'; ?>
                                    </p>
                                    <p><i class="fas fa-users"></i> <?php echo htmlspecialchars($ride['seats'] ?? '0'); ?> seats • KSh <?php echo htmlspecialchars($ride['price'] ?? '0'); ?>/seat</p>
                                </div>
                                <div class="ride-actions">
                                    <span class="seats-available"><?php echo htmlspecialchars($ride['seats'] ?? '0'); ?> Seats</span>
                                    <a href="book_ride.php?ride_id=<?php echo htmlspecialchars($ride['id'] ?? ''); ?>" class="btn btn-primary">
                                        <i class="fas fa-plus"></i> Book Now
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="sidebar">
                <div class="card">
                    <div class="card-header"><h2><i class="fas fa-bolt"></i> Quick Actions</h2></div>
                    <div class="quick-actions">
                        <a href="search_rides.php" class="action-btn">
                            <div class="action-icon"><i class="fas fa-search"></i></div>
                            <h3>Book Ride</h3><p>Find a ride</p>
                        </a>
                        <a href="pending_rides.php" class="action-btn">
                            <div class="action-icon"><i class="fas fa-clock"></i></div>
                            <h3>My Bookings</h3><p>View all</p>
                        </a>
                        <a href="my_rides.php" class="action-btn">
                            <div class="action-icon"><i class="fas fa-history"></i></div>
                            <h3>Ride History</h3><p>Past rides</p>
                        </a>
                        <a href="profile.php" class="action-btn">
                            <div class="action-icon"><i class="fas fa-user"></i></div>
                            <h3>Profile</h3><p>Edit profile</p>
                        </a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h2><i class="fas fa-history"></i> Recent Activity</h2></div>
                    <div class="ride-item">
                        <div class="ride-info">
                            <h4>Welcome!</h4>
                            <p>You joined as a passenger</p>
                            <p><small>Just now</small></p>
                        </div>
                        <div class="ride-actions"><span class="badge badge-success">New</span></div>
                    </div>
                    <div class="ride-item">
                        <div class="ride-info">
                            <h4>Tip</h4>
                            <p>Book rides in advance for better deals</p>
                        </div>
                        <div class="ride-actions"><span class="badge badge-primary">Tip</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>