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
$success = '';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? ROLE_PASSENGER;
    
    // Validation
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Full name is required.";
    }
    
    if (empty($email)) {
        $errors[] = "Email address is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }
    
    if (empty($role) || !in_array($role, [ROLE_PASSENGER, ROLE_DRIVER])) {
        $errors[] = "Please select a valid role.";
    }
    
    // Check if email already exists
    if (findUserByEmail($email)) {
        $errors[] = "Email address already registered.";
    }
    
    if (empty($errors)) {
        // Create new user
        $new_user_id = count($_SESSION['users']) + 1;
        $new_user = [
            'id' => $new_user_id,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        // Add user to session
        $_SESSION['users'][] = $new_user;
        
        // Auto-login the user
        $_SESSION['user_id'] = $new_user['id'];
        $_SESSION['user_name'] = $new_user['name'];
        $_SESSION['user_email'] = $new_user['email'];
        $_SESSION['user_role'] = $new_user['role'];
        $_SESSION['logged_in'] = true;
        
        $success = "Registration successful! Redirecting to dashboard...";
        
        // Redirect after 2 seconds
header("refresh:2;url=dashboard.php");
    } else {
        $error = implode("<br>", $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Carpool Connect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        :root { --primary: #1a2a6c; --secondary: #b21f1f; --accent: #fdbb2d; --light: #f8f9fa; --dark: #343a40; }
        body { background: linear-gradient(135deg, var(--primary), var(--secondary)); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .container { width: 100%; max-width: 400px; }
        .logo { text-align: center; margin-bottom: 2rem; }
        .logo a { display: inline-flex; align-items: center; gap: 10px; color: white; text-decoration: none; font-size: 1.5rem; font-weight: 700; }
        .logo i { color: var(--accent); }
        .register-card { background: white; border-radius: 15px; padding: 2rem; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2); }
        .register-header { text-align: center; margin-bottom: 2rem; }
        .register-header h1 { color: var(--primary); margin-bottom: 0.5rem; font-size: 1.8rem; }
        .register-header p { color: #666; font-size: 0.9rem; }
        .form-group { margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 500; }
        input, select { width: 100%; padding: 12px 15px; border: 2px solid #e1e1e1; border-radius: 8px; font-size: 1rem; transition: all 0.3s ease; }
        input:focus, select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26, 42, 108, 0.1); outline: none; }
        .password-input { position: relative; }
        .password-input input { padding-right: 40px; }
        .toggle-password { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #666; cursor: pointer; }
        .role-selection { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin: 1rem 0; }
        .role-option { border: 2px solid #e1e1e1; border-radius: 8px; padding: 1rem; text-align: center; cursor: pointer; transition: all 0.3s ease; }
        .role-option:hover { border-color: var(--primary); }
        .role-option.selected { border-color: var(--primary); background: rgba(26, 42, 108, 0.05); }
        .role-option i { font-size: 1.5rem; margin-bottom: 0.5rem; display: block; }
        .role-option.passenger i { color: var(--primary); }
        .role-option.driver i { color: var(--secondary); }
        .btn { width: 100%; padding: 12px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; font-size: 1rem; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: #152258; }
        .message { padding: 12px 15px; border-radius: 8px; margin-bottom: 1.5rem; text-align: center; font-weight: 500; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .register-link { text-align: center; margin-top: 1.5rem; color: #666; font-size: 0.9rem; }
        .register-link a { color: var(--primary); text-decoration: none; font-weight: 500; }
        .register-link a:hover { text-decoration: underline; }
        .form-footer { border-top: 1px solid #eee; padding-top: 1.5rem; margin-top: 1.5rem; }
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
        
        <div class="register-card">
            <div class="register-header">
                <h1>Create Account</h1>
                <p>Join Carpool Connect and start sharing rides today!</p>
            </div>
            
            <?php if ($error): ?>
                <div class="message error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="message success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" id="registerForm">
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input type="text" id="name" name="name" placeholder="Enter your full name" required 
                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" placeholder="Enter your email" required 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" placeholder="e.g., 712345678" 
                           value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>Select Your Role *</label>
                    <div class="role-selection">
                        <div class="role-option passenger <?php echo ($_POST['role'] ?? ROLE_PASSENGER) === ROLE_PASSENGER ? 'selected' : ''; ?>" data-role="<?php echo ROLE_PASSENGER; ?>">
                            <i class="fas fa-user"></i>
                            <div>Passenger</div>
                            <small style="color: #666; font-size: 0.8rem;">I want to book rides</small>
                        </div>
                        <div class="role-option driver <?php echo ($_POST['role'] ?? '') === ROLE_DRIVER ? 'selected' : ''; ?>" data-role="<?php echo ROLE_DRIVER; ?>">
                            <i class="fas fa-car"></i>
                            <div>Driver</div>
                            <small style="color: #666; font-size: 0.8rem;">I want to offer rides</small>
                        </div>
                    </div>
                    <input type="hidden" name="role" id="selectedRole" value="<?php echo $_POST['role'] ?? ROLE_PASSENGER; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Password *</label>
                    <div class="password-input">
                        <input type="password" id="password" name="password" placeholder="Enter password (min. 6 characters)" required>
                        <button type="button" class="toggle-password" data-target="password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <div class="password-input">
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                        <button type="button" class="toggle-password" data-target="confirm_password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <button type="submit" name="register" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
                
                <div class="form-footer">
                    <div class="register-link">
                        Already have an account? <a href="login.php">Sign In</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Role selection
            const roleOptions = document.querySelectorAll('.role-option');
            const roleInput = document.getElementById('selectedRole');
            
            roleOptions.forEach(option => {
                option.addEventListener('click', function() {
                    roleOptions.forEach(opt => opt.classList.remove('selected'));
                    this.classList.add('selected');
                    roleInput.value = this.getAttribute('data-role');
                });
            });
            
            // Password toggle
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
            const form = document.getElementById('registerForm');
            form.addEventListener('submit', function(e) {
                const password = document.getElementById('password').value;
                const confirmPassword = document.getElementById('confirm_password').value;
                
                if (password.length < 6) {
                    e.preventDefault();
                    alert('Password must be at least 6 characters long!');
                    return false;
                }
                
                if (password !== confirmPassword) {
                    e.preventDefault();
                    alert('Passwords do not match!');
                    return false;
                }
                
                // Check if role is selected
                const selectedRole = document.getElementById('selectedRole').value;
                if (!selectedRole) {
                    e.preventDefault();
                    alert('Please select a role (Passenger or Driver).');
                    return false;
                }
            });
        });
    </script>
</body>
</html>