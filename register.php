<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Carpool Connect</title>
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
            display: flex;
            max-width: 1000px;
            width: 100%;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
        }
        
        .left-panel {
            flex: 1;
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: rgba(0, 0, 0, 0.2);
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 2rem;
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
        
        .left-panel h2 {
            font-size: 2.2rem;
            margin-bottom: 1.5rem;
        }
        
        .left-panel p {
            line-height: 1.6;
            margin-bottom: 2rem;
            opacity: 0.9;
        }
        
        .benefits {
            margin-top: 1.5rem;
        }
        
        .benefit {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 1rem;
        }
        
        .benefit i {
            color: var(--accent);
        }
        
        .form-container {
            flex: 1;
            padding: 3rem;
            background: rgba(255, 255, 255, 0.95);
            color: #333;
        }
        
        .form-container h2 {
            text-align: center;
            margin-bottom: 2rem;
            color: var(--primary);
            font-size: 2rem;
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
            margin-top: 1rem;
        }
        
        button:hover {
            transform: translateY(-3px);
            box-shadow: 0 7px 15px rgba(0, 0, 0, 0.2);
        }
        
        .login-link {
            text-align: center;
            margin-top: 1.5rem;
            color: #555;
        }
        
        .login-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }
        
        .login-link a:hover {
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
                flex-direction: column;
            }
            
            .left-panel {
                padding: 2rem;
            }
            
            .form-container {
                padding: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="floating-car">🚗</div>
    <div class="floating-car">🚙</div>
    
    <div class="container">
        <div class="left-panel">
            <div class="logo">
                <i class="fas fa-car"></i>
                <h1>Carpool Connect</h1>
            </div>
            <h2>Join Our Community</h2>
            <p>Sign up today and start sharing rides with fellow commuters. Save money, reduce traffic, and help the environment.</p>
            
            <div class="benefits">
                <div class="benefit">
                    <i class="fas fa-check-circle"></i>
                    <span>Split travel costs with others</span>
                </div>
                <div class="benefit">
                    <i class="fas fa-check-circle"></i>
                    <span>Access to carpool lanes</span>
                </div>
                <div class="benefit">
                    <i class="fas fa-check-circle"></i>
                    <span>Reduce your carbon footprint</span>
                </div>
                <div class="benefit">
                    <i class="fas fa-check-circle"></i>
                    <span>Meet people in your community</span>
                </div>
            </div>
        </div>
        
        <div class="form-container">
            <h2>Create Account</h2>
            
            <?php
            // Simple registration simulation
            if ($_POST['register'] ?? false) {
                $name = $_POST['name'] ?? '';
                $email = $_POST['email'] ?? '';
                $password = $_POST['password'] ?? '';
                $phone = $_POST['phone'] ?? '';
                
                // Simple validation
                if (!empty($name) && !empty($email) && !empty($password)) {
                    echo "<div class='message success'><i class='fas fa-check-circle'></i> Registration successful! You can now login.</div>";
                    echo "<script>setTimeout(function() { window.location.href = 'login.php'; }, 2000);</script>";
                } else {
                    echo "<div class='message error'><i class='fas fa-exclamation-circle'></i> Please fill in all required fields.</div>";
                }
            }
            ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <i class="fas fa-user"></i>
                    <input type="text" name="name" placeholder="Full Name" value="<?php echo $_POST['name'] ?? ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" placeholder="Email Address" value="<?php echo $_POST['email'] ?? ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-phone"></i>
                    <input type="text" name="phone" placeholder="Phone Number" value="<?php echo $_POST['phone'] ?? ''; ?>">
                </div>
                
                <button type="submit" name="register">Create Account</button>
            </form>
            
            <div class="login-link">
                Already have an account? <a href="login.php">Sign In</a>
            </div>
        </div>
    </div>
</body>
</html>