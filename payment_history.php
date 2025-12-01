<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_name = $_SESSION['user_name'] ?? 'User';
$user_id = $_SESSION['user_id'];

// Get user's payment history
$user_payments = array_filter($_SESSION['payments'] ?? [], function($payment) use ($user_id) {
    return $payment['user_id'] == $user_id;
});

// Sort by timestamp (newest first)
usort($user_payments, function($a, $b) {
    return strtotime($b['timestamp']) - strtotime($a['timestamp']);
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment History - Carpool Connect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        :root {
            --primary: #1a2a6c;
            --secondary: #b21f1f;
            --accent: #fdbb2d;
            --mpesa-green: #00A650;
        }
        
        body {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            color: #333;
            min-height: 100vh;
        }
        
        .navbar {
            background: linear-gradient(45deg, var(--primary), var(--secondary));
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .logo i {
            color: var(--accent);
        }
        
        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }
        
        .nav-links a {
            color: white;
            text-decoration: none;
            transition: color 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .nav-links a:hover {
            color: var(--accent);
        }
        
        .user-menu {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--accent);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: var(--primary);
        }
        
        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
        }
        
        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .container {
            max-width: 1000px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e9ecef;
        }
        
        .card-header h1 {
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
            border-left: 4px solid var(--mpesa-green);
        }
        
        .stat-card i {
            font-size: 2rem;
            color: var(--mpesa-green);
            margin-bottom: 0.5rem;
        }
        
        .stat-card h3 {
            font-size: 1.8rem;
            color: var(--primary);
            margin-bottom: 0.2rem;
        }
        
        .stat-card p {
            color: #666;
            font-size: 0.9rem;
        }
        
        .payment-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 1px solid #f0f0f0;
            transition: background-color 0.3s ease;
        }
        
        .payment-item:hover {
            background-color: #f8f9fa;
        }
        
        .payment-item:last-child {
            border-bottom: none;
        }
        
        .payment-info h4 {
            color: var(--primary);
            margin-bottom: 0.5rem;
        }
        
        .payment-details {
            display: flex;
            gap: 2rem;
            color: #666;
            font-size: 0.9rem;
        }
        
        .payment-amount {
            text-align: right;
        }
        
        .amount {
            font-size: 1.3rem;
            font-weight: bold;
            color: var(--mpesa-green);
            margin-bottom: 0.3rem;
        }
        
        .payment-status {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-completed {
            background: #d4edda;
            color: #155724;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-failed {
            background: #f8d7da;
            color: #721c24;
        }
        
        .mpesa-badge {
            background: var(--mpesa-green);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #666;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #ddd;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: #152258;
        }
        
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
            }
            
            .nav-links {
                gap: 1rem;
            }
            
            .payment-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .payment-amount {
                text-align: left;
                width: 100%;
            }
            
            .payment-details {
                flex-direction: column;
                gap: 0.5rem;
            }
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
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="my_rides.php"><i class="fas fa-route"></i> My Rides</a>
            <a href="payment_history.php" class="active"><i class="fas fa-receipt"></i> Payments</a>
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
                <h1><i class="fas fa-receipt"></i> Payment History</h1>
                <span class="mpesa-badge"><i class="fas fa-mobile-alt"></i> M-Pesa</span>
            </div>
            
            <div class="stats-cards">
                <div class="stat-card">
                    <i class="fas fa-wallet"></i>
                    <h3>KSh <?php echo number_format(array_sum(array_column($user_payments, 'amount'))); ?></h3>
                    <p>Total Spent</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-check-circle"></i>
                    <h3><?php echo count($user_payments); ?></h3>
                    <p>Total Payments</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-car"></i>
                    <h3><?php echo count(array_unique(array_column($user_payments, 'ride_id'))); ?></h3>
                    <p>Rides Paid</p>
                </div>
            </div>
            
            <?php if (empty($user_payments)): ?>
                <div class="empty-state">
                    <i class="fas fa-receipt"></i>
                    <h3>No Payment History</h3>
                    <p>You haven't made any payments yet.</p>
                    <a href="book_ride.php" class="btn btn-primary" style="margin-top: 1rem;">
                        <i class="fas fa-search"></i> Book Your First Ride
                    </a>
                </div>
            <?php else: ?>
                <div class="payment-list">
                    <?php foreach ($user_payments as $payment): ?>
                        <div class="payment-item">
                            <div class="payment-info">
                                <h4>Ride Payment</h4>
                                <div class="payment-details">
                                    <span><i class="fas fa-mobile-alt"></i> <?php echo $payment['phone']; ?></span>
                                    <span><i class="fas fa-calendar"></i> <?php echo date('M j, Y g:i A', strtotime($payment['timestamp'])); ?></span>
                                    <span><i class="fas fa-receipt"></i> <?php echo $payment['mpesa_code']; ?></span>
                                </div>
                            </div>
                            <div class="payment-amount">
                                <div class="amount">KSh <?php echo number_format($payment['amount'], 2); ?></div>
                                <span class="payment-status status-completed">Completed</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>