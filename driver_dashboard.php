<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (isPassenger()) {
    header("Location: passenger_dashboard.php");
    exit();
}

$user_name = $_SESSION['user_name'] ?? 'Driver';
$user_id = $_SESSION['user_id'];

$driver_rides = array_filter($_SESSION['available_rides'] ?? [], function($ride) use ($user_name) {
    return $ride['driver'] === $user_name;
});

$driver_bookings = [];
foreach ($_SESSION['bookings'] ?? [] as $booking) {
    foreach ($driver_rides as $ride) {
        if ($booking['ride_id'] == $ride['id']) {
            $driver_bookings[] = $booking;
        }
    }
}

$total_rides = count($driver_rides);
$total_earnings = array_sum(array_column($driver_rides, 'price'));
$total_passengers = count($driver_bookings);

// Rating summary
$my_ratings = array_filter($_SESSION['ratings'] ?? [], fn($r) =>
    ($r['driver_name'] ?? '') === $user_name || (string)($r['driver_id'] ?? '') === (string)$user_id
);
$avg_rating = count($my_ratings) ? round(array_sum(array_column(array_values($my_ratings), 'stars')) / count($my_ratings), 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Dashboard - Carpool Connect</title>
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
        .nav-links a:hover { color: var(--accent); }
        .nav-links a.active { color: var(--accent); font-weight: 600; }
        .user-menu { display: flex; align-items: center; gap: 1rem; }
        .user-info { display: flex; align-items: center; gap: 10px; }
        .avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; font-weight: bold; color: var(--primary); }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center; gap: 5px; text-decoration: none; }
        .logout-btn:hover { background: rgba(255,255,255,0.3); }
        .role-badge { background: var(--accent); color: var(--primary); padding: 0.2rem 0.5rem; border-radius: 15px; font-size: 0.7rem; font-weight: bold; margin-left: 0.5rem; }
        .container { max-width: 1200px; margin: 0 auto; padding: 2rem; }
        .welcome-section { background: white; border-radius: 15px; padding: 2rem; margin-bottom: 2rem; box-shadow: 0 5px 15px rgba(0,0,0,0.05); border-left: 5px solid var(--accent); }
        .welcome-section h1 { color: var(--primary); margin-bottom: 0.5rem; }
        .welcome-section p { color: #666; font-size: 1.1rem; }
        .stats-cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: white; border-radius: 10px; padding: 1.5rem; box-shadow: 0 5px 15px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 1rem; transition: transform 0.3s ease; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-icon { width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
        .rides { background: rgba(26,42,108,0.1); color: var(--primary); }
        .earnings { background: rgba(178,31,31,0.1); color: var(--secondary); }
        .passengers { background: rgba(40,167,69,0.1); color: #28a745; }
        .rating-ic { background: rgba(253,187,45,0.2); color: #856404; }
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
        .ride-actions { display: flex; gap: 0.5rem; }
        .btn { padding: 8px 15px; border-radius: 5px; border: none; cursor: pointer; font-weight: 500; transition: all 0.3s ease; display: flex; align-items: center; gap: 5px; text-decoration: none; font-size: 0.9rem; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: #152258; }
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
        .badge-warning { background: #fff3cd; color: #856404; }
        .seats-available { background: var(--primary); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-weight: 600; font-size: 0.9rem; }
        .booking-item { padding: 1rem; border-radius: 8px; background: #f8f9fa; margin-bottom: 0.5rem; }
        @media (max-width: 968px) { .dashboard-grid { grid-template-columns: 1fr; } .navbar { flex-direction: column; gap: 1rem; padding: 1rem; } .nav-links { gap: 1rem; flex-wrap: wrap; } .stats-cards { grid-template-columns: 1fr 1fr; } }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo"><i class="fas fa-car"></i><span>Carpool Connect</span></div>
        <div class="nav-links">
            <a href="driver_dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a>
            <a href="add_ride.php"><i class="fas fa-car-side"></i> Add Ride</a>
            <a href="manage_rides.php"><i class="fas fa-route"></i> My Rides</a>
            <a href="driver_bookings.php"><i class="fas fa-users"></i> Bookings</a>
            <a href="earnings.php"><i class="fas fa-money-bill-wave"></i> Earnings</a>
            <a href="driver_reviews.php"><i class="fas fa-star"></i> My Reviews</a>
        </div>
        <div class="user-menu">
            <div class="user-info">
                <div class="avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                <div>
                    <span><?php echo htmlspecialchars($user_name); ?></span>
                    <span class="role-badge">Driver</span>
                </div>
            </div>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="welcome-section">
            <h1>Welcome, <?php echo htmlspecialchars($user_name); ?>! 🚘</h1>
            <p>Manage your rides and connect with passengers.</p>
        </div>

        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon rides"><i class="fas fa-route"></i></div>
                <div class="stat-info"><h3><?php echo $total_rides; ?></h3><p>Active Rides</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon earnings"><i class="fas fa-money-bill-wave"></i></div>
                <div class="stat-info"><h3>KSh <?php echo $total_earnings; ?></h3><p>Total Earnings</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon passengers"><i class="fas fa-users"></i></div>
                <div class="stat-info"><h3><?php echo $total_passengers; ?></h3><p>Total Passengers</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon rating-ic"><i class="fas fa-star"></i></div>
                <div class="stat-info">
                    <h3><?php echo $avg_rating > 0 ? number_format($avg_rating,1) : '—'; ?></h3>
                    <p>Avg Rating (<?php echo count($my_ratings); ?> reviews)</p>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="main-content">
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-car-side"></i> My Active Rides</h2>
                        <a href="manage_rides.php" class="view-all">Manage All <i class="fas fa-chevron-right"></i></a>
                    </div>
                    <?php if (empty($driver_rides)): ?>
                        <div class="empty-state">
                            <i class="fas fa-car"></i>
                            <h3>No active rides</h3>
                            <p>You haven't added any rides yet.</p>
                            <a href="add_ride.php" class="btn btn-primary" style="margin-top:1rem;display:inline-flex;">
                                <i class="fas fa-car-side"></i> Add Your First Ride
                            </a>
                        </div>
                    <?php else: ?>
                        <?php foreach (array_slice($driver_rides, 0, 2) as $ride): ?>
                            <div class="ride-item">
                                <div class="ride-info">
                                    <h4><?php echo htmlspecialchars($ride['from']); ?> to <?php echo htmlspecialchars($ride['to']); ?></h4>
                                    <p><i class="far fa-calendar"></i> <?php echo date('M j, Y', strtotime($ride['date'])); ?> at <?php echo date('g:i A', strtotime($ride['time'])); ?></p>
                                    <p><i class="fas fa-users"></i> <?php echo $ride['seats']; ?> seats available</p>
                                    <p><i class="fas fa-car"></i> <?php echo htmlspecialchars($ride['car']); ?> (<?php echo htmlspecialchars($ride['car_plate']); ?>)</p>
                                </div>
                                <div class="ride-actions">
                                    <span class="seats-available"><?php echo $ride['seats']; ?> Seats</span>
                                    <a href="edit_ride.php?id=<?php echo $ride['id']; ?>" class="btn btn-outline">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-users"></i> Recent Bookings</h2>
                        <a href="driver_bookings.php" class="view-all">View All <i class="fas fa-chevron-right"></i></a>
                    </div>
                    <?php if (empty($driver_bookings)): ?>
                        <div class="empty-state">
                            <i class="fas fa-users"></i>
                            <h3>No bookings yet</h3>
                            <p>You don't have any passenger bookings yet.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach (array_slice($driver_bookings, 0, 3) as $booking): ?>
                            <div class="booking-item">
                                <div style="display:flex;justify-content:space-between;align-items:start;">
                                    <div>
                                        <h4 style="margin-bottom:0.5rem;"><?php echo htmlspecialchars($booking['passenger']); ?></h4>
                                        <p style="color:#666;margin-bottom:0.3rem;"><i class="fas fa-route"></i> <?php echo htmlspecialchars($booking['from']); ?> to <?php echo htmlspecialchars($booking['to']); ?></p>
                                        <p style="color:#666;font-size:0.9rem;"><i class="far fa-calendar"></i> <?php echo date('M j', strtotime($booking['date'])); ?> at <?php echo date('g:i A', strtotime($booking['time'])); ?></p>
                                    </div>
                                    <div style="text-align:right;">
                                        <div style="font-weight:bold;color:var(--primary);">KSh <?php echo $booking['price']; ?></div>
                                        <span class="badge <?php echo ($booking['payment_status']??'unpaid')==='paid'?'badge-success':'badge-warning'; ?>">
                                            <?php echo ucfirst($booking['payment_status']??'unpaid'); ?>
                                        </span>
                                    </div>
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
                        <a href="add_ride.php" class="action-btn">
                            <div class="action-icon"><i class="fas fa-car-side"></i></div>
                            <h3>Add Ride</h3><p>Offer a ride</p>
                        </a>
                        <a href="manage_rides.php" class="action-btn">
                            <div class="action-icon"><i class="fas fa-route"></i></div>
                            <h3>My Rides</h3><p>Manage rides</p>
                        </a>
                        <a href="earnings.php" class="action-btn">
                            <div class="action-icon"><i class="fas fa-chart-line"></i></div>
                            <h3>Earnings</h3><p>View stats</p>
                        </a>
                        <a href="driver_reviews.php" class="action-btn">
                            <div class="action-icon"><i class="fas fa-star"></i></div>
                            <h3>My Reviews</h3><p>See ratings</p>
                        </a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h2><i class="fas fa-lightbulb"></i> Driver Tips</h2></div>
                    <div class="booking-item" style="background:#fff3cd;border-left:4px solid #ffc107;">
                        <h4 style="color:#856404;margin-bottom:0.5rem;">Increase Your Earnings</h4>
                        <p style="color:#856404;font-size:0.9rem;">• Offer rides during peak hours<br>• Keep your car clean and comfortable<br>• Maintain good ratings with passengers</p>
                    </div>
                    <div class="booking-item" style="background:#d1ecf1;border-left:4px solid #17a2b8;margin-top:0.5rem;">
                        <h4 style="color:#0c5460;margin-bottom:0.5rem;">Safety First</h4>
                        <p style="color:#0c5460;font-size:0.9rem;">• Verify passenger identity<br>• Share trip details with trusted contacts<br>• Follow traffic rules always</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
