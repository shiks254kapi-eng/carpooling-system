<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_name = $_SESSION['user_name'] ?? 'User';

// Initialize sample rides if not exists
if (!isset($_SESSION['available_rides'])) {
    $_SESSION['available_rides'] = [
        [
            'id' => 1,
            'driver' => 'Mike Chen',
            'from' => 'Nairobi CBD',
            'to' => 'Thika',
            'date' => date('Y-m-d', strtotime('today')),
            'time' => '18:00',
            'seats' => 3,
            'price' => 8,
            'car' => 'Toyota Premio',
            'car_plate' => 'KCD 123A'
        ],
        [
            'id' => 2,
            'driver' => 'James Omondi',
            'from' => 'Westlands',
            'to' => 'JKIA Airport',
            'date' => date('Y-m-d', strtotime('tomorrow')),
            'time' => '04:00',
            'seats' => 2,
            'price' => 12,
            'car' => 'Honda CR-V',
            'car_plate' => 'KAB 456B'
        ]
    ];
}

// Handle booking
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_ride'])) {
    $ride_id = $_POST['ride_id'];
    
    // Find the ride
    foreach ($_SESSION['available_rides'] as &$ride) {
        if ($ride['id'] == $ride_id && $ride['seats'] > 0) {
            // Create booking
            $booking = [
                'id' => uniqid(),
                'ride_id' => $ride_id,
                'passenger' => $user_name,
                'passenger_id' => $_SESSION['user_id'],
                'from' => $ride['from'],
                'to' => $ride['to'],
                'date' => $ride['date'],
                'time' => $ride['time'],
                'seats' => 1,
                'price' => $ride['price'],
                'status' => 'pending',
                'driver' => $ride['driver']
            ];
            
            // Initialize bookings array if not exists
            if (!isset($_SESSION['bookings'])) {
                $_SESSION['bookings'] = [];
            }
            
            // Add booking
            $_SESSION['bookings'][] = $booking;
            
            // Reduce available seats
            $ride['seats']--;
            
            $success = "Ride booked successfully! Check your pending rides for confirmation.";
            break;
        }
    }
}

// Get available rides (excluding user's own rides)
$available_rides = array_filter($_SESSION['available_rides'] ?? [], function($ride) use ($user_name) {
    return $ride['driver'] !== $user_name && $ride['seats'] > 0;
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Ride - Carpool Connect</title>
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
        .search-card { background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05); margin-bottom: 2rem; }
        .search-form { display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 1rem; align-items: end; }
        .rides-grid { display: grid; gap: 1.5rem; }
        .ride-card { background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05); border-left: 4px solid var(--primary); transition: transform 0.3s ease; }
        .ride-card:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1); }
        .ride-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem; }
        .route { flex: 1; }
        .route h3 { color: var(--primary); margin-bottom: 0.5rem; }
        .route-path { display: flex; align-items: center; gap: 0.5rem; color: #666; margin-bottom: 0.5rem; }
        .route-path i { color: var(--accent); }
        .ride-details { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .detail { display: flex; align-items: center; gap: 0.5rem; }
        .detail i { color: var(--primary); width: 20px; }
        .driver-info { display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem; }
        .driver-avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; font-weight: bold; color: var(--primary); }
        .ride-actions { display: flex; gap: 1rem; justify-content: flex-end; }
        .seats-available { background: var(--primary); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-weight: 600; }
        .btn { padding: 8px 15px; border-radius: 5px; border: none; cursor: pointer; font-weight: 500; transition: all 0.3s ease; display: flex; align-items: center; gap: 5px; text-decoration: none; font-size: 0.9rem; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: #152258; }
        .btn-success { background: #28a745; color: white; }
        .btn-success:hover { background: #218838; }
        .form-group { margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: var(--dark); }
        input, select { width: 100%; padding: 12px 15px; border: 2px solid #e1e1e1; border-radius: 8px; font-size: 1rem; transition: all 0.3s ease; }
        input:focus, select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26, 42, 108, 0.1); outline: none; }
        .message { padding: 12px 15px; border-radius: 8px; margin-bottom: 1.5rem; text-align: center; font-weight: 500; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .empty-state { text-align: center; padding: 3rem; color: #666; }
        .empty-state i { font-size: 4rem; margin-bottom: 1rem; color: #ddd; }
        @media (max-width: 968px) { .search-form { grid-template-columns: 1fr 1fr; } .navbar { flex-direction: column; gap: 1rem; padding: 1rem; } .nav-links { gap: 1rem; } }
        @media (max-width: 576px) { .search-form { grid-template-columns: 1fr; } .ride-actions { flex-direction: column; } }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo"><i class="fas fa-car"></i><span>Carpool Connect</span></div>
        <div class="nav-links">
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="add_ride.php"><i class="fas fa-car-side"></i> Add Ride</a>
            <a href="book_ride.php" class="active"><i class="fas fa-search"></i> Book Ride</a>
            <a href="pending_rides.php"><i class="fas fa-clock"></i> Pending Rides</a>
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
        <div class="search-card">
            <h2 style="margin-bottom: 1.5rem; color: var(--primary);"><i class="fas fa-search"></i> Find Your Ride</h2>
            <form method="GET" class="search-form">
                <div class="form-group">
                    <label for="pickup_location">From</label>
                    <input type="text" id="pickup_location" name="pickup_location" placeholder="Pickup location" value="<?php echo $_GET['pickup_location'] ?? ''; ?>">
                </div>
                <div class="form-group">
                    <label for="dropoff_location">To</label>
                    <input type="text" id="dropoff_location" name="dropoff_location" placeholder="Destination" value="<?php echo $_GET['dropoff_location'] ?? ''; ?>">
                </div>
                <div class="form-group">
                    <label for="ride_date">Date</label>
                    <input type="date" id="ride_date" name="ride_date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo $_GET['ride_date'] ?? ''; ?>">
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary" style="height: 46px;"><i class="fas fa-search"></i> Search</button>
                </div>
         
</form>
        </div>
        
        <?php if ($success): ?>
            <div class="message success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="rides-grid">
            <?php if (empty($available_rides)): ?>
                <div class="empty-state">
                    <i class="fas fa-search"></i>
                    <h3>No Available Rides</h3>
                    <p>There are no rides available matching your criteria.</p>
                    <a href="add_ride.php" class="btn btn-primary" style="margin-top: 1rem;"><i class="fas fa-car-side"></i> Add a Ride</a>
                </div>
            <?php else: ?>
                <?php foreach ($available_rides as $ride): ?>
                    <div class="ride-card">
                        <div class="ride-header">
                            <div class="route">
                                <h3><?php echo $ride['from']; ?> to <?php echo $ride['to']; ?></h3>
                                <div class="route-path">
                                    <i class="fas fa-map-marker-alt"></i><span><?php echo $ride['from']; ?></span>
                                    <i class="fas fa-arrow-right"></i>
                                    <i class="fas fa-map-marker-alt"></i><span><?php echo $ride['to']; ?></span>
                                </div>
                            </div>
                            <div class="seats-available"><?php echo $ride['seats']; ?> Seats</div>
                        </div>
                        
                        <div class="driver-info">
                            <div class="driver-avatar"><?php echo strtoupper(substr($ride['driver'], 0, 1)); ?></div>
                            <div>
                                <strong><?php echo $ride['driver']; ?></strong>
                                <div style="font-size: 0.9rem; color: #666;"><i class="fas fa-car"></i> <?php echo $ride['car']; ?> (<?php echo $ride['car_plate']; ?>)</div>
                            </div>
                        </div>
                        
                        <div class="ride-details">
                            <div class="detail"><i class="far fa-calendar"></i><span><?php echo date('M j, Y', strtotime($ride['date'])); ?> at <?php echo date('g:i A', strtotime($ride['time'])); ?></span></div>
                            <div class="detail"><i class="fas fa-dollar-sign"></i><span>$<?php echo $ride['price']; ?> per seat</span></div>
                            <div class="detail"><i class="fas fa-car"></i><span><?php echo $ride['car']; ?></span></div>
                        </div>
                        
                        <div class="ride-actions">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="ride_id" value="<?php echo $ride['id']; ?>">
                                <button type="submit" name="book_ride" class="btn btn-success"><i class="fas fa-plus"></i> Book This Ride</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>