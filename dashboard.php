<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user data from session
$user_name = $_SESSION['user_name'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Carpool Connect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        :root { --primary: #1a2a6c; --secondary: #b21f1f; --accent: #fdbb2d; --light: #f8f9fa; --dark: #343a40; }
        body { background: linear-gradient(135deg, #f8f9fa, #e9ecef); color: var(--dark); min-height: 100vh; }
        .navbar { background: linear-gradient(45deg, var(--primary), var(--secondary)); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); }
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
        .container { max-width: 1200px; margin: 0 auto; padding: 2rem; }
        .welcome-section { background: white; border-radius: 15px; padding: 2rem; margin-bottom: 2rem; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05); border-left: 5px solid var(--accent); }
        .welcome-section h1 { color: var(--primary); margin-bottom: 0.5rem; }
        .welcome-section p { color: #666; font-size: 1.1rem; }
        .stats-cards { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: white; border-radius: 10px; padding: 1.5rem; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05); display: flex; align-items: center; gap: 1rem; transition: transform 0.3s ease; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-icon { width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
        .rides { background: rgba(26, 42, 108, 0.1); color: var(--primary); }
        .savings { background: rgba(178, 31, 31, 0.1); color: var(--secondary); }
        .co2 { background: rgba(40, 167, 69, 0.1); color: #28a745; }
        .stat-info h3 { font-size: 1.8rem; margin-bottom: 0.2rem; }
        .stat-info p { color: #666; font-size: 0.9rem; }
        .dashboard-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; }
        .card { background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05); margin-bottom: 1.5rem; }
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
        .btn-success { background: #28a745; color: white; }
        .btn-success:hover { background: #218838; }
        .quick-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 1.5rem; }
        .action-btn { background: white; border: 1px solid #e0e0e0; border-radius: 10px; padding: 1.5rem; text-align: center; cursor: pointer; transition: all 0.3s ease; text-decoration: none; color: var(--dark); }
        .action-btn:hover { border-color: var(--primary); transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1); }
        .action-icon { font-size: 2rem; margin-bottom: 0.5rem; color: var(--primary); }
        .role-badge { background: var(--accent); color: var(--primary); padding: 0.2rem 0.5rem; border-radius: 15px; font-size: 0.7rem; font-weight: bold; margin-left: 0.5rem; }
        .empty-state { text-align: center; padding: 2rem; color: #666; }
        .empty-state i { font-size: 3rem; margin-bottom: 1rem; color: #ddd; }
        .badge { padding: 0.3rem 0.6rem; border-radius: 15px; font-size: 0.8rem; font-weight: 600; }
        .success { background: #d4edda; color: #155724; }
        .primary { background: #d1ecf1; color: #0c5460; }
        .warning { background: #fff3cd; color: #856404; }
        .seats-available { background: var(--primary); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-weight: 600; font-size: 0.9rem; }
        @media (max-width: 968px) { .dashboard-grid { grid-template-columns: 1fr; } .navbar { flex-direction: column; gap: 1rem; padding: 1rem; } .nav-links { gap: 1rem; } .stats-cards { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">
            <i class="fas fa-car"></i>
            <span>Carpool Connect</span>
        </div>
        <div class="nav-links">
            <a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a>
            <a href="add_ride.php"><i class="fas fa-car-side"></i> Add Ride</a>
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
        <div class="welcome-section">
            <h1>Welcome back, <?php echo htmlspecialchars($user_name); ?>! 👋</h1>
            <p>Ready to share your next ride? Here's what's happening today.</p>
        </div>
        
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon rides"><i class="fas fa-route"></i></div>
                <div class="stat-info"><h3>12</h3><p>Rides Taken</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon savings"><i class="fas fa-money-bill-wave"></i></div>
                <div class="stat-info"><h3>$156</h3><p>Total Savings</p></div>
            </div>
           
        </div>
        
        <div class="dashboard-grid">
            <div class="main-content">
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-calendar-alt"></i> My Upcoming Rides</h2>
                        <a href="my_rides.php" class="view-all">View All <i class="fas fa-chevron-right"></i></a>
                    </div>
                    <div class="ride-item">
                        <div class="ride-info">
                            <h4>Home to Office <span class="role-badge">passenger</span></h4>
                            <p><i class="far fa-calendar"></i> Today, 8:00 AM</p>
                            <p><i class="fas fa-user"></i> Driver: David Kimani</p>
                        </div>
                        <div class="ride-actions">
                            <a href="#" class="btn btn-outline"><i class="fas fa-eye"></i> Details</a>
                            <button class="btn btn-primary"><i class="fas fa-comment"></i> Message</button>
                        </div>
                    </div>
                    <div class="ride-item">
                        <div class="ride-info">
                            <h4>Office to Town <span class="role-badge">driver</span></h4>
                            <p><i class="far fa-calendar"></i> Tomorrow, 5:30 PM</p>
                            <p><i class="fas fa-users"></i> 2 seats available</p>
                        </div>
                        <div class="ride-actions">
                            <a href="#" class="btn btn-outline"><i class="fas fa-eye"></i> Details</a>
                            <a href="#" class="btn btn-primary"><i class="fas fa-edit"></i> Manage</a>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-search"></i> Available Rides</h2>
                        <a href="book_ride.php" class="view-all">View All <i class="fas fa-chevron-right"></i></a>
                    </div>
                    <div class="ride-item">
                        <div class="ride-info">
                            <h4>Nairobi CBD to Thika</h4>
                            <p><i class="fas fa-user"></i> Mike Chen</p>
                            <p><i class="far fa-calendar"></i> Today, 6:00 PM</p>
                            <p><i class="fas fa-users"></i> 3 seats available • $8 per seat</p>
                        </div>
                        <div class="ride-actions">
                            <span class="seats-available">3 Seats</span>
                            <a href="book_ride.php" class="btn btn-success"><i class="fas fa-plus"></i> Join</a>
                        </div>
                    </div>
                    <div class="ride-item">
                        <div class="ride-info">
                            <h4>Westlands to JKIA Airport</h4>
                            <p><i class="fas fa-user"></i> James Omondi</p>
                            <p><i class="far fa-calendar"></i> Tomorrow, 4:00 AM</p>
                            <p><i class="fas fa-users"></i> 2 seats available • $12 per seat</p>
                        </div>
                        <div class="ride-actions">
                            <span class="seats-available">2 Seats</span>
                            <a href="book_ride.php" class="btn btn-success"><i class="fas fa-plus"></i> Join</a>
                        </div>
                    </div>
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
                        <a href="book_ride.php" class="action-btn">
                            <div class="action-icon"><i class="fas fa-search"></i></div>
                            <h3>Book Ride</h3><p>Find a ride</p>
                        </a>
                        <a href="pending_rides.php" class="action-btn">
                            <div class="action-icon"><i class="fas fa-clock"></i></div>
                            <h3>Pending</h3><p>View requests</p>
                        </a>
                        <a href="my_rides.php" class="action-btn">
                            <div class="action-icon"><i class="fas fa-route"></i></div>
                            <h3>My Rides</h3><p>All rides</p>
                        </a>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header"><h2><i class="fas fa-history"></i> Recent Activity</h2></div>
                    <div class="ride-item">
                        <div class="ride-info"><h4>Ride Completed</h4><p>Home to Office</p><p><small>Yesterday, 8:30 AM</small></p></div>
                        <div class="ride-actions"><span class="badge success">Completed</span></div>
                    </div>
                    <div class="ride-item">
                        <div class="ride-info"><h4>Payment Received</h4><p>$24 from David</p><p><small>Today, 9:15 AM</small></p></div>
                        <div class="ride-actions"><span class="badge primary">Paid</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>