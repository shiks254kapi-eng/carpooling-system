<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carpool Connect - Share Rides, Save Together</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #1a2a6c, #b21f1f, #fdbb2d);
            background-size: 400% 400%;
            animation: gradient 15s ease infinite;
            color: white;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }
        
        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }
        
        .logo {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }
        
        .logo i {
            color: #ffcc00;
            filter: drop-shadow(0 0 10px rgba(255, 204, 0, 0.5));
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        h1 {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
            text-shadow: 2px 2px 8px rgba(0, 0, 0, 0.3);
            background: linear-gradient(to right, #ffcc00, #ff9900);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .tagline {
            font-size: 1.5rem;
            margin-bottom: 2rem;
            max-width: 800px;
            line-height: 1.6;
            text-shadow: 1px 1px 4px rgba(0, 0, 0, 0.3);
        }
        
        .benefits {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 2rem;
            margin: 3rem 0;
        }
        
        .benefit-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 1.5rem;
            width: 250px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .benefit-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
        }
        
        .benefit-card i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: #ffcc00;
        }
        
        .benefit-card h3 {
            margin-bottom: 0.5rem;
            font-size: 1.3rem;
        }
        
        .btn-container {
            display: flex;
            gap: 1.5rem;
            margin-top: 2rem;
            flex-wrap: wrap;
            justify-content: center;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 1rem 2rem;
            font-size: 1.2rem;
            font-weight: 600;
            text-decoration: none;
            border-radius: 50px;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #ff8c00, #ffcc00);
            color: #1a1a2e;
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.4);
        }
        
        .btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }
        
        .btn-primary:hover {
            background: linear-gradient(45deg, #ff9900, #ffd700);
        }
        
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .stats {
            display: flex;
            justify-content: center;
            gap: 3rem;
            margin-top: 3rem;
            flex-wrap: wrap;
        }
        
        .stat {
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #ffcc00;
            text-shadow: 0 0 10px rgba(255, 204, 0, 0.5);
        }
        
        .stat-label {
            font-size: 1rem;
            margin-top: 0.5rem;
            opacity: 0.9;
        }
        
        .floating-cars {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            pointer-events: none;
            z-index: -1;
        }
        
        .car {
            position: absolute;
            font-size: 2rem;
            opacity: 0.7;
            animation: float 20s linear infinite;
        }
        
        .car:nth-child(1) {
            top: 15%;
            left: -50px;
            animation-delay: 0s;
            color: #ffcc00;
        }
        
        .car:nth-child(2) {
            top: 40%;
            right: -50px;
            animation-delay: 5s;
            animation-direction: reverse;
            color: #ff9900;
        }
        
        .car:nth-child(3) {
            bottom: 25%;
            left: -50px;
            animation-delay: 10s;
            color: #ff6600;
        }
        
        @keyframes float {
            0% { transform: translateX(0) rotate(0deg); }
            100% { transform: translateX(calc(100vw + 100px)) rotate(360deg); }
        }
        
        footer {
            text-align: center;
            padding: 1.5rem;
            background: rgba(0, 0, 0, 0.2);
            margin-top: 2rem;
        }
        
        .social-icons {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .social-icons a {
            color: white;
            font-size: 1.5rem;
            transition: color 0.3s ease;
        }
        
        .social-icons a:hover {
            color: #ffcc00;
        }
        
        @media (max-width: 768px) {
            h1 {
                font-size: 2.5rem;
            }
            
            .tagline {
                font-size: 1.2rem;
            }
            
            .benefit-card {
                width: 100%;
                max-width: 300px;
            }
            
            .btn {
                padding: 0.8rem 1.5rem;
                font-size: 1rem;
            }
            
            .stats {
                gap: 1.5rem;
            }
            
            .stat-number {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="floating-cars">
        <div class="car">🚗</div>
        <div class="car">🚙</div>
        <div class="car">🚕</div>
    </div>
    
    <div class="container">
        <div class="logo">
            <i class="fas fa-car"></i>
            <span>Carpool Connect</span>
        </div>
        
        <h1>Share Rides, Save Together</h1>
        
        <p class="tagline">Join thousands of commuters saving money, reducing traffic, and helping the environment by sharing daily rides.</p>
        
        <div class="benefits">
            <div class="benefit-card">
                <i class="fas fa-money-bill-wave"></i>
                <h3>Save Money</h3>
                <p>Split fuel and parking costs with fellow commuters</p>
            </div>
            
            <div class="benefit-card">
                <i class="fas fa-leaf"></i>
                <h3>Eco-Friendly</h3>
                <p>Reduce carbon footprint by sharing your journey</p>
            </div>
            
            <div class="benefit-card">
                <i class="fas fa-road"></i>
                <h3>Beat Traffic</h3>
                <p>Use carpool lanes and reduce commute time</p>
            </div>
            
            <div class="benefit-card">
                <i class="fas fa-users"></i>
                <h3>Connect</h3>
                <p>Meet new people in your community</p>
            </div>
        </div>
        
        <div class="btn-container">
            <a href="register.php" class="btn btn-primary">
                <i class="fas fa-user-plus"></i> Get Started
            </a>
            <a href="login.php" class="btn btn-secondary">
                <i class="fas fa-sign-in-alt"></i> Sign In
            </a>
        </div>
        
        <div class="stats">
            <div class="stat">
                <div class="stat-number">10K+</div>
                <div class="stat-label">Active Users</div>
            </div>
            <div class="stat">
                <div class="stat-number">50K+</div>
                <div class="stat-label">Rides Shared</div>
            </div>
            <div class="stat">
                <div class="stat-number">200+</div>
                <div class="stat-label">Tons CO₂ Saved</div>
            </div>
        </div>
    </div>
    
    <footer>
        <p>© 2023 Carpool Connect. Making commuting better, together.</p>
        <div class="social-icons">
            <a href="#"><i class="fab fa-facebook"></i></a>
            <a href="#"><i class="fab fa-twitter"></i></a>
            <a href="#"><i class="fab fa-instagram"></i></a>
            <a href="#"><i class="fab fa-linkedin"></i></a>
        </div>
    </footer>
</body>
</html>