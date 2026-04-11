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

// Get current user
$current_user = getUserById($_SESSION['user_id']);
if (!$current_user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Check if user is a passenger
$user_role = $current_user['role'];
$user_name = $current_user['name'];
$user_id = $current_user['id'];

// If user is driver, redirect to driver dashboard
if ($user_role === ROLE_DRIVER) {
    header("Location: driver_dashboard.php");
    exit();
}

// Check if this is a new passenger (no bookings yet)
$has_bookings = false;
if (isset($_SESSION['bookings'])) {
    foreach ($_SESSION['bookings'] as $booking) {
        if ($booking['passenger_id'] == $user_id) {
            $has_bookings = true;
            break;
        }
    }
}

// If passenger has bookings, redirect to regular passenger dashboard
if ($has_bookings) {
    header("Location: passenger_dashboard.php");
    exit();
}

// Get available rides for display
$available_rides = array_filter($_SESSION['available_rides'] ?? [], function($ride) {
    return $ride['seats'] > 0;
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - Carpool Connect</title>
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
        .nav-links a.active { color: var(--accent); font-weight: 600; }
        .user-menu { display: flex; align-items: center; gap: 1rem; }
        .user-info { display: flex; align-items: center; gap: 10px; }
        .avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; font-weight: bold; color: var(--primary); }
        .logout-btn { background: rgba(255, 255, 255, 0.2); color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center; gap: 5px; text-decoration: none; }
        .logout-btn:hover { background: rgba(255, 255, 255, 0.3); }
        .role-badge { background: var(--accent); color: var(--primary); padding: 0.2rem 0.5rem; border-radius: 15px; font-size: 0.7rem; font-weight: bold; margin-left: 0.5rem; }
        .container { max-width: 1200px; margin: 0 auto; padding: 2rem; }
        
        /* Welcome Hero Section */
        .welcome-hero { 
            background: linear-gradient(135deg, var(--primary), var(--secondary)); 
            color: white; 
            border-radius: 20px; 
            padding: 3rem; 
            margin-bottom: 3rem; 
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .welcome-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path fill="rgba(255,255,255,0.05)" d="M0,0 L100,0 L100,100 Z"></path></svg>');
            background-size: cover;
        }
        .welcome-hero h1 { font-size: 2.5rem; margin-bottom: 1rem; position: relative; }
        .welcome-hero p { font-size: 1.2rem; opacity: 0.9; max-width: 700px; margin: 0 auto 2rem; position: relative; }
        .welcome-icon { font-size: 4rem; margin-bottom: 1.5rem; position: relative; }
        
        /* Get Started Cards */
        .get-started-section { margin-bottom: 3rem; }
        .section-title { color: var(--primary); margin-bottom: 2rem; font-size: 1.8rem; display: flex; align-items: center; gap: 10px; }
        .steps-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 2rem; margin-bottom: 3rem; }
        .step-card { background: white; border-radius: 15px; padding: 2rem; text-align: center; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05); transition: transform 0.3s ease; }
        .step-card:hover { transform: translateY(-5px); }
        .step-number { width: 50px; height: 50px; background: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: bold; margin: 0 auto 1rem; }
        .step-icon { font-size: 2rem; color: var(--primary); margin-bottom: 1rem; }
        .step-card h3 { color: var(--primary); margin-bottom: 1rem; }
        .step-card p { color: #666; margin-bottom: 1.5rem; }
        
        /* Available Rides Preview */
        .rides-preview { background: white; border-radius: 15px; padding: 2rem; margin-bottom: 3rem; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05); }
        .preview-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .preview-header h2 { color: var(--primary); font-size: 1.5rem; }
        .ride-item { display: flex; justify-content: space-between; align-items: center; padding: 1.5rem; background: #f8f9fa; border-radius: 10px; margin-bottom: 1rem; transition: all 0.3s ease; }
        .ride-item:hover { background: #e9ecef; }
        .ride-info h4 { color: var(--dark); margin-bottom: 0.5rem; }
        .ride-info p { color: #666; font-size: 0.9rem; display: flex; align-items: center; gap: 5px; margin-bottom: 0.3rem; }
        .ride-actions { display: flex; gap: 1rem; align-items: center; }
        
        /* Quick Stats */
        .stats-cards { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; margin-bottom: 3rem; }
        .stat-card { background: white; border-radius: 15px; padding: 2rem; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05); text-align: center; }
        .stat-icon { font-size: 2.5rem; color: var(--primary); margin-bottom: 1rem; }
        .stat-card h3 { font-size: 2rem; color: var(--primary); margin-bottom: 0.5rem; }
        .stat-card p { color: #666; }
        
        /* CTA Section */
        .cta-section { text-align: center; padding: 3rem; background: white; border-radius: 20px; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05); }
        .cta-section h2 { color: var(--primary); margin-bottom: 1rem; font-size: 2rem; }
        .cta-section p { color: #666; margin-bottom: 2rem; font-size: 1.1rem; max-width: 600px; margin-left: auto; margin-right: auto; }
        
        /* Buttons */
        .btn { padding: 12px 24px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; font-size: 1rem; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: #152258; transform: translateY(-2px); }
        .btn-success { background: #28a745; color: white; }
        .btn-success:hover { background: #218838; transform: translateY(-2px); }
        .btn-lg { padding: 15px 30px; font-size: 1.1rem; }
        .btn-block { display: block; width: 100%; text-align: center; justify-content: center; }
        
        /* Empty State */
        .empty-state { text-align: center; padding: 3rem; }
        .empty-state i { font-size: 4rem; color: #ddd; margin-bottom: 1rem; }
        .empty-state h3 { color: var(--dark); margin-bottom: 0.5rem; }
        .empty-state p { color: #666; margin-bottom: 1.5rem; }
        
        /* Responsive */
        @media (max-width: 968px) { 
            .steps-grid { grid-template-columns: 1fr; } 
            .stats-cards { grid-template-columns: 1fr; }
            .navbar { flex-direction: column; gap: 1rem; padding: 1rem; } 
            .nav-links { gap: 1rem; } 
            .ride-item { flex-direction: column; gap: 1rem; text-align: center; }
            .ride-actions { justify-content: center; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">
            <i class="fas fa-car"></i>
            <span>Carpool Connect</span>
        </div>
        <div class="nav-links">
            <a href="new_passenger_dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a>
            <a href="book_ride.php"><i class="fas fa-search"></i> Find Rides</a>
            <a href="how_it_works.php"><i class="fas fa-question-circle"></i> How It Works</a>
        </div>
        <div class="user-menu">
            <div class="user-info">
                <div class="avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                <div>
                    <span><?php echo htmlspecialchars($user_name); ?></span>
                    <span class="role-badge">New Passenger</span>
                </div>
            </div>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>
    
    <div class="container">
        <!-- Welcome Hero Section -->
        <div class="welcome-hero">
            <div class="welcome-icon">
                <i class="fas fa-car"></i>
            </div>
            <h1>Welcome to Carpool Connect, <?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?>! 🎉</h1>
            <p>You've joined Kenya's largest carpooling community. Let's get you started on your first ride-sharing journey!</p>
            <a href="#find-ride" class="btn btn-success btn-lg">
                <i class="fas fa-bolt"></i> Book Your First Ride
            </a>
        </div>
        
        <!-- Get Started Steps -->
        <div class="get-started-section">
            <h2 class="section-title"><i class="fas fa-play-circle"></i> How to Get Started</h2>
            <div class="steps-grid">
                <div class="step-card">
                    <div class="step-number">1</div>
                    <div class="step-icon"><i class="fas fa-search"></i></div>
                    <h3>Find a Ride</h3>
                    <p>Search for rides going your way. Filter by location, time, and price.</p>
                    <a href="book_ride.php" class="btn btn-primary btn-block">
                        <i class="fas fa-search"></i> Browse Rides
                    </a>
                </div>
                <div class="step-card">
                    <div class="step-number">2</div>
                    <div class="step-icon"><i class="fas fa-calendar-check"></i></div>
                    <h3>Book & Confirm</h3>
                    <p>Select your seat and confirm booking. Payment can be made via M-Pesa.</p>
                    <a href="how_it_works.php#booking" class="btn btn-primary btn-block">
                        <i class="fas fa-info-circle"></i> Learn More
                    </a>
                </div>
                <div class="step-card">
                    <div class="step-number">3</div>
                    <div class="step-icon"><i class="fas fa-users"></i></div>
                    <h3>Ride & Connect</h3>
                    <p>Meet your driver, enjoy the ride, and save money while reducing emissions.</p>
                    <a href="safety_tips.php" class="btn btn-primary btn-block">
                        <i class="fas fa-shield-alt"></i> Safety Tips
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Quick Stats -->
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                <h3>Save 75%</h3>
                <p>Average savings compared to solo driving</p>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-leaf"></i></div>
                <h3>3.5kg CO₂</h3>
                <p>Reduced per shared ride (avg.)</p>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <h3>5000+</h3>
                <p>Happy passengers in our community</p>
            </div>
        </div>
        
        <!-- Available Rides Preview -->
        <div class="rides-preview" id="find-ride">
            <div class="preview-header">
                <h2><i class="fas fa-bolt"></i> Popular Rides Right Now</h2>
                <a href="book_ride.php" class="btn btn-primary">
                    <i class="fas fa-search"></i> View All Rides
                </a>
            </div>
            
            <?php if (empty($available_rides)): ?>
                <div class="empty-state">
                    <i class="fas fa-search"></i>
                    <h3>No rides available at the moment</h3>
                    <p>Check back later or try searching with different criteria.</p>
                </div>
            <?php else: ?>
                <?php foreach (array_slice($available_rides, 0, 3) as $ride): ?>
                    <div class="ride-item">
                        <div class="ride-info">
                            <h4><?php echo $ride['from']; ?> to <?php echo $ride['to']; ?></h4>
                            <p><i class="fas fa-user"></i> <?php echo $ride['driver']; ?></p>
                            <p><i class="far fa-calendar"></i> <?php echo date('M j, Y', strtotime($ride['date'])); ?> at <?php echo date('g:i A', strtotime($ride['time'])); ?></p>
                            <p><i class="fas fa-users"></i> <?php echo $ride['seats']; ?> seats available • KSh <?php echo $ride['price']; ?> per seat</p>
                        </div>
                        <div class="ride-actions">
                            <span style="background: var(--primary); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-weight: 600;">
                                <?php echo $ride['seats']; ?> Seats
                            </span>
                            <a href="book_ride.php?ride_id=<?php echo $ride['id']; ?>" class="btn btn-success">
                                <i class="fas fa-plus"></i> Book Now
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Final CTA Section -->
        <div class="cta-section">
            <h2>Ready for your first ride?</h2>
            <p>Join thousands of Kenyans who save money, reduce traffic, and make new connections every day through carpooling.</p>
            <div style="display: flex; gap: 1rem; justify-content: center; margin-top: 2rem; flex-wrap: wrap;">
                <a href="book_ride.php" class="btn btn-success btn-lg">
                    <i class="fas fa-car"></i> Find Your First Ride
                </a>
                <a href="how_it_works.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-play-circle"></i> see Tutorial
                </a>
            </div>
        </div>
    </div>
    
    <script>
        // Add some interactive animations
        document.addEventListener('DOMContentLoaded', function() {
            // Animate step cards on scroll
            const observerOptions = {
                threshold: 0.1
            };
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);
            
            // Animate step cards
            document.querySelectorAll('.step-card').forEach(card => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                observer.observe(card);
            });
            
            // Smooth scroll for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const targetId = this.getAttribute('href');
                    if (targetId === '#') return;
                    
                    const targetElement = document.querySelector(targetId);
                    if (targetElement) {
                        window.scrollTo({
                            top: targetElement.offsetTop - 80,
                            behavior: 'smooth'
                        });
                    }
                });
            });
            
            // Add confetti effect on welcome
            setTimeout(() => {
                const welcomeHero = document.querySelector('.welcome-hero');
                if (welcomeHero) {
                    for (let i = 0; i < 50; i++) {
                        const confetti = document.createElement('div');
                        confetti.innerHTML = '🎉';
                        confetti.style.position = 'absolute';
                        confetti.style.fontSize = Math.random() * 20 + 10 + 'px';
                        confetti.style.left = Math.random() * 100 + '%';
                        confetti.style.top = Math.random() * 100 + '%';
                        confetti.style.opacity = '0.7';
                        confetti.style.zIndex = '1';
                        welcomeHero.appendChild(confetti);
                        
                        // Remove after animation
                        setTimeout(() => confetti.remove(), 2000);
                    }
                }
            }, 1000);
        });
    </script>
</body>
</html>