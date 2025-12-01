<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_name = $_SESSION['user_name'] ?? 'User';
$user_id = $_SESSION['user_id'];

// Get ride details from URL or session
$ride_id = $_GET['ride_id'] ?? null;
$amount = $_GET['amount'] ?? 0;
$ride_details = null;

if ($ride_id) {
    // Find the ride in available rides
    foreach ($_SESSION['available_rides'] as $ride) {
        if ($ride['id'] == $ride_id) {
            $ride_details = $ride;
            break;
        }
    }
}

// Handle M-Pesa payment simulation
$payment_success = false;
$payment_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_mpesa'])) {
    $phone = $_POST['phone'];
    $amount = $_POST['amount'];
    
    // Simulate M-Pesa payment processing
    if ($this->simulateMpesaPayment($phone, $amount)) {
        $payment_success = true;
        $payment_message = "M-Pesa payment of KSh " . number_format($amount) . " processed successfully!";
        
        // Store payment record
        $payment_id = uniqid();
        $_SESSION['payments'][] = [
            'id' => $payment_id,
            'user_id' => $user_id,
            'user_name' => $user_name,
            'phone' => $phone,
            'amount' => $amount,
            'ride_id' => $ride_id,
            'status' => 'completed',
            'timestamp' => date('Y-m-d H:i:s'),
            'mpesa_code' => 'MPE' . rand(100000, 999999)
        ];
        
        // If this is for a ride booking, mark it as paid
        if ($ride_id) {
            foreach ($_SESSION['bookings'] as &$booking) {
                if ($booking['ride_id'] == $ride_id && $booking['passenger_id'] == $user_id) {
                    $booking['payment_status'] = 'paid';
                    $booking['payment_id'] = $payment_id;
                    break;
                }
            }
        }
    } else {
        $payment_message = "M-Pesa payment failed. Please try again.";
    }
}

// Simulate M-Pesa payment (in a real system, this would call Safaricom API)
function simulateMpesaPayment($phone, $amount) {
    // Simulate API call delay
    sleep(2);
    
    // Simulate successful payment (90% success rate for demo)
    return rand(1, 10) <= 9;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>M-Pesa Payment - Carpool Connect</title>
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
            --mpesa-dark: #007B3A;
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
            max-width: 600px;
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
        
        .payment-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .mpesa-logo {
            background: var(--mpesa-green);
            color: white;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin: 0 auto 1rem;
            font-weight: bold;
        }
        
        .payment-header h1 {
            color: var(--mpesa-dark);
            margin-bottom: 0.5rem;
        }
        
        .payment-header p {
            color: #666;
        }
        
        .ride-summary {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-left: 4px solid var(--mpesa-green);
        }
        
        .ride-summary h3 {
            color: var(--mpesa-dark);
            margin-bottom: 1rem;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #e9ecef;
        }
        
        .summary-item:last-child {
            border-bottom: none;
            font-weight: bold;
            font-size: 1.1rem;
            color: var(--mpesa-dark);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #333;
        }
        
        input, select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e1e1;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        input:focus, select:focus {
            border-color: var(--mpesa-green);
            box-shadow: 0 0 0 3px rgba(0, 166, 80, 0.1);
            outline: none;
        }
        
        .phone-input {
            display: flex;
            align-items: center;
        }
        
        .phone-prefix {
            background: #f8f9fa;
            padding: 12px 15px;
            border: 2px solid #e1e1e1;
            border-right: none;
            border-radius: 8px 0 0 8px;
            font-weight: 500;
        }
        
        .phone-input input {
            border-radius: 0 8px 8px 0;
        }
        
        .btn {
            padding: 15px 25px;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            width: 100%;
            justify-content: center;
        }
        
        .btn-mpesa {
            background: linear-gradient(45deg, var(--mpesa-green), var(--mpesa-dark));
            color: white;
        }
        
        .btn-mpesa:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 166, 80, 0.3);
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }
        
        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .message {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            text-align: center;
            font-weight: 500;
        }
        
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .info {
            background-color: #e3f2fd;
            color: #1565c0;
            border: 1px solid #bbdefb;
        }
        
        .payment-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2rem;
            position: relative;
        }
        
        .payment-steps::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            height: 2px;
            background: #e1e1e1;
            z-index: 1;
        }
        
        .step {
            text-align: center;
            position: relative;
            z-index: 2;
            flex: 1;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e1e1e1;
            color: #666;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 0.5rem;
            font-weight: bold;
        }
        
        .step.active .step-number {
            background: var(--mpesa-green);
            color: white;
        }
        
        .step-label {
            font-size: 0.9rem;
            color: #666;
        }
        
        .step.active .step-label {
            color: var(--mpesa-dark);
            font-weight: 500;
        }
        
        .demo-note {
            background: #fff3cd;
            color: #856404;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid #ffeaa7;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }
            
            .navbar {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
            }
            
            .nav-links {
                gap: 1rem;
            }
            
            .form-actions {
                flex-direction: column;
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
            <a href="payment_history.php"><i class="fas fa-receipt"></i> Payments</a>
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
            <div class="payment-header">
                <div class="mpesa-logo">M</div>
                <h1>M-Pesa Payment</h1>
                <p>Complete your payment securely via M-Pesa</p>
            </div>
            
            <?php if ($payment_success): ?>
                <div class="message success">
                    <i class="fas fa-check-circle"></i> <?php echo $payment_message; ?>
                    <div style="margin-top: 10px;">
                        <a href="my_rides.php" class="btn btn-mpesa" style="width: auto; padding: 10px 20px;">
                            <i class="fas fa-arrow-left"></i> Back to My Rides
                        </a>
                    </div>
                </div>
            <?php elseif ($payment_message && !$payment_success): ?>
                <div class="message error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $payment_message; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!$payment_success): ?>
                <div class="payment-steps">
                    <div class="step active">
                        <div class="step-number">1</div>
                        <div class="step-label">Enter Details</div>
                    </div>
                    <div class="step">
                        <div class="step-number">2</div>
                        <div class="step-label">Confirm Payment</div>
                    </div>
                    <div class="step">
                        <div class="step-number">3</div>
                        <div class="step-label">Complete</div>
                    </div>
                </div>
                
                <?php if ($ride_details): ?>
                    <div class="ride-summary">
                        <h3><i class="fas fa-receipt"></i> Ride Summary</h3>
                        <div class="summary-item">
                            <span>Route:</span>
                            <span><?php echo $ride_details['from']; ?> to <?php echo $ride_details['to']; ?></span>
                        </div>
                        <div class="summary-item">
                            <span>Driver:</span>
                            <span><?php echo $ride_details['driver']; ?></span>
                        </div>
                        <div class="summary-item">
                            <span>Date:</span>
                            <span><?php echo date('M j, Y', strtotime($ride_details['date'])); ?></span>
                        </div>
                        <div class="summary-item">
                            <span>Amount:</span>
                            <span>KSh <?php echo number_format($amount, 2); ?></span>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="demo-note">
                    <i class="fas fa-info-circle"></i>
                    <strong>Demo Mode:</strong> This simulates M-Pesa payment. Use any phone number to test.
                </div>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="phone">M-Pesa Phone Number</label>
                        <div class="phone-input">
                            <div class="phone-prefix">+254</div>
                            <input type="tel" id="phone" name="phone" placeholder="7XXXXXXXX" pattern="[0-9]{9}" required>
                        </div>
                        <small style="color: #666; margin-top: 0.5rem; display: block;">
                            Enter your M-Pesa registered phone number
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <label for="amount">Amount (KSh)</label>
                        <input type="number" id="amount" name="amount" value="<?php echo $amount; ?>" min="1" required readonly>
                    </div>
                    
                    <div class="form-actions">
                        <a href="<?php echo $ride_id ? 'book_ride.php' : 'dashboard.php'; ?>" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i> Cancel
                        </a>
                        <button type="submit" name="process_mpesa" class="btn btn-mpesa">
                            <i class="fas fa-mobile-alt"></i> Pay with M-Pesa
                        </button>
                    </div>
                </form>
                
                <div class="message info" style="margin-top: 2rem;">
                    <i class="fas fa-shield-alt"></i>
                    <strong>Secure Payment:</strong> Your payment is processed securely through M-Pesa.
                    You will receive a confirmation message.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Format phone number input
        document.getElementById('phone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 9) {
                value = value.substring(0, 9);
            }
            e.target.value = value;
        });

        // Simulate payment processing
        document.querySelector('form').addEventListener('submit', function(e) {
            const phone = document.getElementById('phone').value;
            const amount = document.getElementById('amount').value;
            
            if (phone.length !== 9) {
                e.preventDefault();
                alert('Please enter a valid 9-digit phone number (without +254)');
                return false;
            }
            
            if (amount <= 4) {
                e.preventDefault();
                alert('Please enter a valid amount');
                return false;
            }
            
            // Show processing message
            const submitBtn = document.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            submitBtn.disabled = true;
            
            return true;
        });
    </script>
</body>
</html>