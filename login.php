<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Simple login - ALWAYS SUCCESS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['user_name'] = 'Wanjiku';
    $_SESSION['user_email'] = 'wanjiku@example.com';
    
    header("Location: dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Carpool Connect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        :root { --primary: #1a2a6c; --secondary: #b21f1f; --accent: #fdbb2d; }
        body { background: linear-gradient(135deg, #1a2a6c, #b21f1f, #fdbb2d); background-size: 400% 400%; animation: gradient 15s ease infinite; color: white; min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 2rem; }
        @keyframes gradient { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }
        .container { display: flex; max-width: 1000px; width: 100%; background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(10px); border-radius: 20px; overflow: hidden; box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3); }
        .left-panel { flex: 1; padding: 3rem; display: flex; flex-direction: column; justify-content: center; background: rgba(0, 0, 0, 0.2); }
        .logo { display: flex; align-items: center; gap: 15px; margin-bottom: 2rem; }
        .logo i { font-size: 2.5rem; color: var(--accent); }
        .logo h1 { font-size: 2rem; background: linear-gradient(to right, #ffcc00, #ff9900); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .left-panel h2 { font-size: 2.2rem; margin-bottom: 1.5rem; }
        .left-panel p { line-height: 1.6; margin-bottom: 2rem; opacity: 0.9; }
        .features { margin-top: 1.5rem; }
        .feature { display: flex; align-items: center; gap: 10px; margin-bottom: 1rem; }
        .feature i { color: var(--accent); }
        .form-container { flex: 1; padding: 3rem; background: rgba(255, 255, 255, 0.95); color: #333; }
        .form-container h2 { text-align: center; margin-bottom: 2rem; color: var(--primary); font-size: 2rem; }
        .form-group { margin-bottom: 1.5rem; position: relative; }
        .form-group i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #777; }
        input { width: 100%; padding: 15px 15px 15px 45px; border: 2px solid #e1e1e1; border-radius: 10px; font-size: 1rem; transition: all 0.3s ease; }
        input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26, 42, 108, 0.2); outline: none; }
        .remember-forgot { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; font-size: 0.9rem; }
        .remember-me { display: flex; align-items: center; gap: 5px; }
        .remember-me input { width: auto; }
        .forgot-password { color: var(--primary); text-decoration: none; }
        .forgot-password:hover { text-decoration: underline; }
        button { width: 100%; padding: 15px; background: linear-gradient(45deg, var(--primary), var(--secondary)); color: white; border: none; border-radius: 10px; font-size: 1.1rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; margin-bottom: 1.5rem; }
        button:hover { transform: translateY(-3px); box-shadow: 0 7px 15px rgba(0, 0, 0, 0.2); }
        .register-link { text-align: center; margin-top: 1.5rem; color: #555; }
        .register-link a { color: var(--primary); text-decoration: none; font-weight: 600; }
        .register-link a:hover { text-decoration: underline; }
        @media (max-width: 768px) { .container { flex-direction: column; } .left-panel, .form-container { padding: 2rem; } .remember-forgot { flex-direction: column; gap: 10px; align-items: flex-start; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="left-panel">
            <div class="logo">
                <i class="fas fa-car"></i>
                <h1>Carpool Connect</h1>
            </div>
            <h2>Welcome Back!</h2>
            <p>Sign in to your account to continue sharing rides, managing your trips, and connecting with fellow commuters.</p>
            
            <div class="features">
                <div class="feature"><i class="fas fa-route"></i><span>Manage your ride schedules</span></div>
                <div class="feature"><i class="fas fa-users"></i><span>Connect with other commuters</span></div>
                <div class="feature"><i class="fas fa-wallet"></i><span>Track your savings</span></div>
                <div class="feature"><i class="fas fa-star"></i><span>Rate your carpool experiences</span></div>
            </div>
        </div>
        
        <div class="form-container">
            <h2>Sign In</h2>
            
            <p style="text-align: center; color: #666; margin-bottom: 1rem;">
                <strong>Demo Account:</strong><br>
                Click "Sign In" to continue
            </p>
            
            <form method="POST" action="">
                <div class="form-group">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" placeholder="Email Address" value="wanjiku@example.com" required readonly>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="Password" value="password" required readonly>
                </div>
                
                <div class="remember-forgot">
                    <div class="remember-me">
                        <input type="checkbox" id="remember" name="remember" checked>
                        <label for="remember">Remember me</label>
                    </div>
                    <a href="#" class="forgot-password">Forgot Password?</a>
                </div>
                
                <button type="submit" name="login">Sign In</button>
            </form>
            
            <div class="register-link">
                Don't have an account? <a href="register.php">Create Account</a>
            </div>
        </div>
    </div>
</body>
</html>