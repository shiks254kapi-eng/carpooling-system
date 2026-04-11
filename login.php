<?php
session_start();
require_once 'db_connect.php';

// Initialize session data
initializeSession();

// Redirect if already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['logged_in'])) {
    header("Location: dashboard.php");
    exit();
}



$error = '';
$demo_notice = '';

// Show demo credentials notice if requested
if (isset($_GET['demo'])) {
    $demo_notice = "Demo credentials:<br>
    <strong>Driver:</strong> mike@example.com / password123<br>
    <strong>Passenger:</strong> wanjiku@example.com / password123";
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Basic validation
    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
        // Find user by email
        $user = findUserByEmail($email);
        
        if ($user && password_verify($password, $user['password'])) {
            // Login successful - set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['logged_in'] = true;
            $_SESSION['login_time'] = time();
            
            // Redirect to dashboard
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid email or password. Please try again.";
        }
    }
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
        :root { --primary: #1a2a6c; --secondary: #b21f1f; --accent: #fdbb2d; --light: #f8f9fa; --dark: #343a40; }
        body { background: linear-gradient(135deg, var(--primary), var(--secondary)); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .container { width: 100%; max-width: 400px; }
        .logo { text-align: center; margin-bottom: 2rem; }
        .logo a { display: inline-flex; align-items: center; gap: 10px; color: white; text-decoration: none; font-size: 1.5rem; font-weight: 700; }
        .logo i { color: var(--accent); }
        .login-card { background: white; border-radius: 15px; padding: 2rem; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2); }
        .login-header { text-align: center; margin-bottom: 2rem; }
        .login-header h1 { color: var(--primary); margin-bottom: 0.5rem; font-size: 1.8rem; }
        .login-header p { color: #666; font-size: 0.9rem; }
        .form-group { margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 500; }
        input { width: 100%; padding: 12px 15px; border: 2px solid #e1e1e1; border-radius: 8px; font-size: 1rem; transition: all 0.3s ease; }
        input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26, 42, 108, 0.1); outline: none; }
        .password-input { position: relative; }
        .password-input input { padding-right: 40px; }
        .toggle-password { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #666; cursor: pointer; }
        .btn { width: 100%; padding: 12px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; font-size: 1rem; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: #152258; }
        .message { padding: 12px 15px; border-radius: 8px; margin-bottom: 1.5rem; text-align: center; font-weight: 500; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .info { background-color: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        .register-link { text-align: center; margin-top: 1.5rem; color: #666; font-size: 0.9rem; }
        .register-link a { color: var(--primary); text-decoration: none; font-weight: 500; }
        .register-link a:hover { text-decoration: underline; }
        .form-footer { border-top: 1px solid #eee; padding-top: 1.5rem; margin-top: 1.5rem; }
        .extra-links { display: flex; justify-content: space-between; margin-top: 1rem; }
        .extra-links a { color: #666; text-decoration: none; font-size: 0.9rem; }
        .extra-links a:hover { color: var(--primary); }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <a href="index.php">
                <i class="fas fa-car"></i>
                <span>Carpool Connect</span>
            </a>
        </div>
        
        <div class="login-card">
            <div class="login-header">
                <h1>Welcome Back</h1>
                <p>Sign in to your Carpool Connect account</p>
            </div>
            
            <?php if ($demo_notice): ?>
                <div class="message info"><i class="fas fa-info-circle"></i> <?php echo $demo_notice; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="message error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" id="loginForm">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="Enter your email" required 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-input">
                        <input type="password" id="password" name="password" placeholder="Enter your password" required>
                        <button type="button" class="toggle-password" data-target="password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <button type="submit" name="login" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
                
                <div class="form-footer">
                    <div class="extra-links">
                        <a href="login.php?demo=1"><i class="fas fa-key"></i> Demo Credentials</a>
                        <a href="#" onclick="alert('Password reset feature coming soon!')"><i class="fas fa-question-circle"></i> Forgot Password?</a>
                    </div>
                    
                    <div class="register-link">
                        Don't have an account? <a href="register.php">Sign Up</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Password toggle functionality
            const toggleButtons = document.querySelectorAll('.toggle-password');
            toggleButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const targetId = this.getAttribute('data-target');
                    const input = document.getElementById(targetId);
                    const icon = this.querySelector('i');
                    
                    if (input.type === 'password') {
                        input.type = 'text';
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                    } else {
                        input.type = 'password';
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                    }
                });
            });
            
            // Form validation
            const form = document.getElementById('loginForm');
            form.addEventListener('submit', function(e) {
                const email = document.getElementById('email').value.trim();
                const password = document.getElementById('password').value.trim();
                
                if (!email || !password) {
                    e.preventDefault();
                    alert('Please fill in all fields.');
                    return false;
                }
            });
        });
    </script>
</body>
</html>