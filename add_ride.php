<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_name = $_SESSION['user_name'] ?? 'User';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_ride'])) {
    $new_ride = [
        'id' => uniqid(),
        'driver' => $user_name,
        'driver_id' => $_SESSION['user_id'],
        'pickup' => $_POST['pickup_location'],
        'dropoff' => $_POST['dropoff_location'],
        'date' => $_POST['ride_date'],
        'time' => $_POST['ride_time'],
        'seats' => $_POST['available_seats'],
        'price' => $_POST['price'],
        'car_model' => $_POST['car_model'],
        'car_plate' => $_POST['car_plate'],
        'notes' => $_POST['notes'],
        'status' => 'active'
    ];
    
    // Add to available rides
    $_SESSION['available_rides'][] = $new_ride;
    // Also add to user's rides
    $_SESSION['rides'][] = $new_ride;
    
    $success = "Ride added successfully! It's now available for others to book.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Ride - Carpool Connect</title>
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
        .container { max-width: 800px; margin: 2rem auto; padding: 0 2rem; }
        .card { background: white; border-radius: 15px; padding: 2rem; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05); }
        .card-header { text-align: center; margin-bottom: 2rem; }
        .card-header h1 { color: var(--primary); margin-bottom: 0.5rem; }
        .card-header p { color: #666; }
        .form-group { margin-bottom: 1.5rem; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: var(--dark); }
        input, select, textarea { width: 100%; padding: 12px 15px; border: 2px solid #e1e1e1; border-radius: 8px; font-size: 1rem; transition: all 0.3s ease; }
        input:focus, select:focus, textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26, 42, 108, 0.1); outline: none; }
        .btn { padding: 12px 25px; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
        .btn-primary { background: linear-gradient(45deg, var(--primary), var(--secondary)); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2); }
        .btn-outline { background: transparent; border: 2px solid var(--primary); color: var(--primary); }
        .btn-outline:hover { background: var(--primary); color: white; }
        .form-actions { display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem; }
        .message { padding: 12px 15px; border-radius: 8px; margin-bottom: 1.5rem; text-align: center; font-weight: 500; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        @media (max-width: 768px) { .form-row { grid-template-columns: 1fr; } .navbar { flex-direction: column; gap: 1rem; padding: 1rem; } .nav-links { gap: 1rem; } }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo"><i class="fas fa-car"></i><span>Carpool Connect</span></div>
        <div class="nav-links">
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="add_ride.php" class="active"><i class="fas fa-car-side"></i> Add Ride</a>
            <a href="book_ride.php"><i class="fas fa-search"></i> Book Ride</a>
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
        <div class="card">
            <div class="card-header">
                <h1><i class="fas fa-car-side"></i> Add a New Ride</h1>
                <p>Offer a ride to fellow commuters and help them travel conveniently</p>
            </div>
            
            <?php if (isset($success)): ?>
                <div class="message success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="pickup_location">Pickup Location</label>
                        <input type="text" id="pickup_location" name="pickup_location" placeholder="Enter pickup address" required>
                    </div>
                    <div class="form-group">
                        <label for="dropoff_location">Drop-off Location</label>
                        <input type="text" id="dropoff_location" name="dropoff_location" placeholder="Enter destination" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="ride_date">Date</label>
                        <input type="date" id="ride_date" name="ride_date" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="ride_time">Time</label>
                        <input type="time" id="ride_time" name="ride_time" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="available_seats">Available Seats</label>
                        <select id="available_seats" name="available_seats" required>
                            <option value="">Select seats</option>
                            <option value="1">1 Seat</option>
                            <option value="2">2 Seats</option>
                            <option value="3">3 Seats</option>
                            <option value="4">4 Seats</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="price">Price per Seat ($)</label>
                        <input type="number" id="price" name="price" min="0" step="0.01" placeholder="0.00" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="car_model">Car Model</label>
                        <input type="text" id="car_model" name="car_model" placeholder="e.g., Toyota Camry" required>
                    </div>
                    <div class="form-group">
                        <label for="car_plate">License Plate</label>
                        <input type="text" id="car_plate" name="car_plate" placeholder="e.g., ABC123" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="notes">Additional Notes</label>
                    <textarea id="notes" name="notes" rows="4" placeholder="Any additional information about the ride..."></textarea>
                </div>
                
                <div class="form-actions">
                    <a href="dashboard.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
                    <button type="submit" name="add_ride" class="btn btn-primary"><i class="fas fa-plus"></i> Add Ride</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>