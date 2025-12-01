<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_name = $_SESSION['user_name'] ?? 'User';
$user_id = $_SESSION['user_id'];

// Get user's rides (both as driver and passenger)
$my_rides = [];

// Rides as driver
if (isset($_SESSION['rides'])) {
    foreach ($_SESSION['rides'] as $ride) {
        if ($ride['driver'] == $user_name) {
            $my_rides[] = [
                'id' => $ride['id'],
                'type' => 'driver',
                'from' => $ride['pickup'],
                'to' => $ride['dropoff'],
                'date' => $ride['date'],
                'time' => $ride['time'],
                'status' => 'upcoming',
                'seats' => $ride['seats'],
                'car' => $ride['car_model'],
                'price' => $ride['price']
            ];
        }
    }
}

// Rides as passenger (from bookings)
if (isset($_SESSION['bookings'])) {
    foreach ($_SESSION['bookings'] as $booking) {
        if ($booking['passenger_id'] == $user_id && $booking['status'] == 'confirmed') {
            $my_rides[] = [
                'id' => $booking['id'],
                'type' => 'passenger',
                'from' => $booking['from'],
                'to' => $booking['to'],
                'date' => $booking['date'],
                'time' => $booking['time'],
                'status' => 'upcoming',
                'seats' => $booking['seats'],
                'driver' => $booking['driver'],
                'price' => $booking['price']
            ];
        }
    }
}

// Sort rides by date
usort($my_rides, function($a, $b) {
    return strtotime($a['date'] . ' ' . $a['time']) - strtotime($b['date'] . ' ' . $b['time']);
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Rides - Carpool Connect</title>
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
        .btn-outline { background: transparent; border: 1px solid var(--primary); color: var(--primary); }
        .btn-outline:hover { background: var(--primary); color: white; }
        .status-badge { padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .status-upcoming { background: #d1edff; color: #004085; }
        .status-completed { background: #d4edda; color: #155724; }
        .role-badge { background: var(--accent); color: var(--primary); padding: 0.2rem 0.5rem; border-radius: 15px; font-size: 0.7rem; font-weight: bold; margin-left: 0.5rem; }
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
            <a href="pending_rides.php"><i class="fas fa-clock"></i> Pending Rides</a>
            <a href="my_rides.php" class="active"><i class="fas fa-route"></i> My Rides</a>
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
                <h2><i class="fas fa-route"></i> My Rides</h2>
                <span class="status-badge status-upcoming"><?php echo count($my_rides); ?> Total</span>
            </div>
            
            <?php if (empty($my_rides)): ?>
                <div class="empty-state">
                    <i class="fas fa-route"></i>
                    <h3>No Rides Yet</h3>
                    <p>You haven't taken or offered any rides yet.</p>
                    <div style="margin-top: 1rem;">
                        <a href="add_ride.php" class="btn btn-primary"><i class="fas fa-car-side"></i> Add a Ride</a>
                        <a href="book_ride.php" class="btn btn-outline"><i class="fas fa-search"></i> Find Rides</a>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($my_rides as $ride): ?>
                    <div class="ride-item">
                        <div class="ride-info">
                            <h4>
                                <?php echo $ride['from']; ?> to <?php echo $ride['to']; ?>
                                <span class="role-badge"><?php echo $ride['type']; ?></span>
                            </h4>
                            <p><i class="far fa-calendar"></i> <?php echo date('M j, Y', strtotime($ride['date'])); ?> at <?php echo date('g:i A', strtotime($ride['time'])); ?></p>
                            <p>
                                <i class="fas fa-user"></i> 
                                <?php if ($ride['type'] === 'driver'): ?>
                                    You are driving • $<?php echo $ride['price']; ?> per seat
                                <?php else: ?>
                                    Driver: <?php echo $ride['driver']; ?> • $<?php echo $ride['price']; ?> paid
                                <?php endif; ?>
                            </p>
                            <p><i class="fas fa-users"></i> <?php echo $ride['seats']; ?> seats</p>
                        </div>
                        <div class="ride-actions">
                            <span class="status-badge status-<?php echo $ride['status']; ?>">
                                <?php echo ucfirst($ride['status']); ?>
                            </span>
                            <button class="btn btn-outline"><i class="fas fa-eye"></i> Details</button>
                            <?php if ($ride['status'] === 'upcoming'): ?>
                                <button class="btn btn-primary"><i class="fas fa-edit"></i> Manage</button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>