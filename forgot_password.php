<?php
session_start();

// Handle password reset request
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_request'])) {
    $email = $_POST['email'] ?? '';
    
    // Simulate email check - in real system, check against database
    if ($email === 'wanjiku@example.com') {
        // Generate reset token (simulated)
        $reset_token = bin2hex(random_bytes(32));
        $_SESSION['reset_token'] = $reset_token;
        $_SESSION['reset_email'] = $email;
        $_SESSION['reset_expires'] = time() + 3600; // 1 hour expiry
        
        $message = "Password reset instructions have been sent to your email.";
    } else {
        $error = "No account found with that email address.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Carpool Connect</title>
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
        }
        
        body {
            background: linear-gradient(135deg, #1a2a6c, #b21f1f, #fdbb2d);
            background-size: 400% 400%;
            animation: gradient 15s ease infinite;
            color: white;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem;
        }
        
        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        .container {
            max-width: 500px;
            width: 100%;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
        }
        
        .header {
            padding: 2rem;
            text-align: center;
            background: rgba(0, 0, 0, 0.2);
        }
        
        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-bottom: 1rem;
        }
        
        .logo i {
            font-size: 2.5rem;
            color: var(--accent);
        }
        
        .logo h1 {
            font-size: 2rem;
            background: linear-gradient(to right, #ffcc00, #ff9900);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .header h2 {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }
        
        .header p {
            opacity: 0.9;
            line-height: 1.6;
        }
        
        .form-container {
            padding: 2rem;
            background: rgba(255, 255, 255, 0.95);
            color: #333;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }
        
        .form-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #777;
        }
        
        input {
            width: 100%;
            padding: 15px 15px 15px 45px;
            border: 2px solid #e1e1e1;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(26, 42, 108, 0.2);
            outline: none;
        }
        
        button {
            width: 100%;
            padding: 15px;
            background: linear-gradient(45deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 1rem;
        }
        
        button:hover {
            transform: translateY(-3px);
            box-shadow: 0 7px 15px rgba(0, 0, 0, 0.2);
        }
        
        .back-link {
            text-align: center;
            margin-top: 1.5rem;
        }
        
        .back-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }
        
        .back-link a:hover {
            text-decoration: underline;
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
        
        .demo-note {
            background: #e3f2fd;
            color: #1565c0;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            text-align: center;
            border: 1px solid #bbdefb;
        }
        
        .floating-car {
            position: absolute;
            font-size: 3rem;
            opacity: 0.7;
            z-index: -1;
            animation: float 20s linear infinite;
        }
        
        .floating-car:nth-child(1) {
            top: 10%;
            left: 5%;
            animation-delay: 0s;
            color: #ffcc00;
        }
        
        .floating-car:nth-child(2) {
            bottom: 15%;
            right: 5%;
            animation-delay: 10s;
            animation-direction: reverse;
            color: #ff9900;
        }
        
        @keyframes float {
            0% { transform: translateX(0) rotate(0deg); }
            100% { transform: translateX(calc(100vw - 100px)) rotate(360deg); }
        }
        
        @media (max-width: 768px) {
            .container {
                margin: 1rem;
            }
            
            .header, .form-container {
                padding: 1.5rem;
            }
            
            .floating-car {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="floating-car">🚗</div>
    <div class="floating-car">🚙</div>
    
    <div class="container">
        <div class="header">
            <div class="logo">
                <i class="fas fa-car"></i>
                <h1>Carpool Connect</h1>
            </div>
            <h2>Reset Your Password</h2>
            <p>Enter your email address and we'll send you instructions to reset your password.</p>
        </div>
        
        <div class="form-container">
            <?php if ($message): ?>
                <div class="message success">
                    <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                    <div style="margin-top: 10px;">
                        <a href="reset_password.php" class="btn" style="background: #28a745; display: inline-block; width: auto; padding: 10px 20px;">
                            <i class="fas fa-key"></i> Reset Password Now
                        </a>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="message error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <div class="demo-note">
                <i class="fas fa-info-circle"></i>
                <strong>Demo:</strong> Use "wanjiku@example.com" to test
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" placeholder="Enter your email address" value="wanjiku@example.com" required>
                </div>
                
                <button type="submit" name="reset_request">
                    <i class="fas fa-paper-plane"></i> Send Reset Instructions
                </button>
            </form>
            
            <div class="back-link">
                <a href="login.php">
                    <i class="fas fa-arrow-left"></i> Back to Login
                </a>
            </div>
        </div>
    </div>
</body>
</html>