<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Carpool Connect - Ride Together, Save Together</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif; }
:root { --primary:#1a2a6c; --secondary:#b21f1f; --accent:#fdbb2d; --light:#f8f9fa; --dark:#343a40; }
html { scroll-behavior:smooth; }
body { color:var(--dark); }

/* NAV */
.navbar {
    position:fixed; top:0; left:0; right:0; z-index:1000;
    background:rgba(26,42,108,.95); backdrop-filter:blur(10px);
    padding:1rem 2rem; display:flex; justify-content:space-between; align-items:center;
    box-shadow:0 2px 20px rgba(0,0,0,.2); transition:all .3s;
}
.logo { display:flex; align-items:center; gap:10px; font-size:1.4rem; font-weight:700; color:white; text-decoration:none; }
.logo i { color:var(--accent); }
.nav-links { display:flex; gap:2rem; align-items:center; }
.nav-links a { color:rgba(255,255,255,.85); text-decoration:none; font-size:.95rem; transition:color .2s; }
.nav-links a:hover { color:var(--accent); }
.nav-cta { display:flex; gap:10px; }
.btn-nav-outline { padding:8px 20px; border:2px solid white; color:white; border-radius:25px; text-decoration:none; font-weight:600; font-size:.88rem; transition:all .2s; }
.btn-nav-outline:hover { background:white; color:var(--primary); }
.btn-nav-solid { padding:8px 20px; background:var(--accent); color:var(--primary); border-radius:25px; text-decoration:none; font-weight:700; font-size:.88rem; transition:all .2s; }
.btn-nav-solid:hover { background:#e5a800; transform:translateY(-1px); }

/* HERO */
.hero {
    min-height:100vh;
    background:linear-gradient(135deg,var(--primary) 0%,#2d4a9e 50%,var(--secondary) 100%);
    display:flex; align-items:center; justify-content:center;
    text-align:center; color:white; padding:6rem 2rem 4rem; position:relative; overflow:hidden;
}
.hero::before {
    content:''; position:absolute; inset:0;
    background:url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
}
.hero-content { position:relative; z-index:1; max-width:700px; }
.hero-badge { display:inline-flex; align-items:center; gap:6px; background:rgba(253,187,45,.2); border:1px solid rgba(253,187,45,.4); color:var(--accent); padding:6px 16px; border-radius:20px; font-size:.82rem; font-weight:700; margin-bottom:1.5rem; letter-spacing:.5px; }
.hero h1 { font-size:3.2rem; font-weight:800; line-height:1.15; margin-bottom:1.2rem; }
.hero h1 span { color:var(--accent); }
.hero p { font-size:1.15rem; opacity:.88; margin-bottom:2.5rem; line-height:1.7; }
.hero-btns { display:flex; gap:1rem; justify-content:center; flex-wrap:wrap; }
.btn-hero-primary { padding:14px 32px; background:var(--accent); color:var(--primary); border-radius:30px; text-decoration:none; font-weight:700; font-size:1rem; transition:all .2s; box-shadow:0 4px 20px rgba(253,187,45,.4); }
.btn-hero-primary:hover { transform:translateY(-2px); box-shadow:0 8px 30px rgba(253,187,45,.5); }
.btn-hero-outline { padding:14px 32px; border:2px solid rgba(255,255,255,.6); color:white; border-radius:30px; text-decoration:none; font-weight:600; font-size:1rem; transition:all .2s; }
.btn-hero-outline:hover { background:rgba(255,255,255,.1); border-color:white; }
.hero-stats { display:flex; gap:3rem; justify-content:center; margin-top:3.5rem; padding-top:2.5rem; border-top:1px solid rgba(255,255,255,.15); flex-wrap:wrap; }
.hero-stat-val { font-size:2rem; font-weight:800; color:var(--accent); }
.hero-stat-lbl { font-size:.8rem; opacity:.75; margin-top:2px; }

/* FLOATING CARDS DECORATION */
.hero-cars { position:absolute; bottom:0; left:0; right:0; height:120px; opacity:.08; font-size:5rem; display:flex; align-items:flex-end; justify-content:space-around; padding-bottom:10px; }

/* HOW IT WORKS */
.section { padding:5rem 2rem; }
.section-inner { max-width:1100px; margin:0 auto; }
.section-tag { display:inline-block; background:rgba(26,42,108,.08); color:var(--primary); padding:5px 14px; border-radius:20px; font-size:.8rem; font-weight:700; text-transform:uppercase; letter-spacing:.8px; margin-bottom:.8rem; }
.section-title { font-size:2.1rem; font-weight:800; color:var(--primary); margin-bottom:.7rem; }
.section-sub { color:#666; font-size:1.05rem; max-width:560px; line-height:1.7; }

.steps { display:grid; grid-template-columns:repeat(3,1fr); gap:2rem; margin-top:3rem; }
.step { text-align:center; padding:2rem 1.5rem; background:white; border-radius:16px; box-shadow:0 5px 20px rgba(0,0,0,.06); transition:transform .2s; position:relative; }
.step:hover { transform:translateY(-5px); }
.step-num { width:52px; height:52px; border-radius:50%; background:linear-gradient(135deg,var(--primary),var(--secondary)); color:white; display:flex; align-items:center; justify-content:center; font-size:1.3rem; font-weight:800; margin:0 auto 1.2rem; }
.step h3 { color:var(--primary); font-size:1.05rem; margin-bottom:.6rem; }
.step p { color:#666; font-size:.9rem; line-height:1.6; }
.step-connector { position:absolute; top:50px; right:-20px; color:#ddd; font-size:1.5rem; z-index:1; }

/* FEATURES */
.features-bg { background:linear-gradient(135deg,#f8f9fa,#e9ecef); }
.features { display:grid; grid-template-columns:repeat(3,1fr); gap:1.5rem; margin-top:3rem; }
.feature { background:white; border-radius:14px; padding:1.8rem; box-shadow:0 3px 12px rgba(0,0,0,.06); border-top:4px solid transparent; transition:all .25s; }
.feature:hover { border-top-color:var(--accent); transform:translateY(-3px); }
.feature-icon { width:50px; height:50px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.3rem; margin-bottom:1rem; }
.fi-blue   { background:rgba(26,42,108,.1); color:var(--primary); }
.fi-red    { background:rgba(178,31,31,.1); color:var(--secondary); }
.fi-green  { background:rgba(40,167,69,.1); color:#28a745; }
.fi-yellow { background:rgba(253,187,45,.2); color:#856404; }
.fi-purple { background:rgba(111,66,193,.1); color:#6f42c1; }
.fi-teal   { background:rgba(23,162,184,.1); color:#17a2b8; }
.feature h3 { color:var(--primary); margin-bottom:.5rem; font-size:1rem; }
.feature p { color:#666; font-size:.88rem; line-height:1.6; }

/* ROLES */
.roles { display:grid; grid-template-columns:1fr 1fr; gap:2rem; margin-top:3rem; }
.role-card { border-radius:16px; padding:2.5rem; color:white; position:relative; overflow:hidden; }
.role-card.passenger { background:linear-gradient(135deg,var(--primary),#2d4a9e); }
.role-card.driver    { background:linear-gradient(135deg,var(--secondary),#8b0000); }
.role-card::before { content:''; position:absolute; right:-30px; bottom:-30px; width:150px; height:150px; border-radius:50%; background:rgba(255,255,255,.06); }
.role-card::after  { content:''; position:absolute; right:30px; bottom:30px; width:80px; height:80px; border-radius:50%; background:rgba(255,255,255,.06); }
.role-icon { font-size:2.5rem; margin-bottom:1rem; }
.role-card h3 { font-size:1.5rem; font-weight:800; margin-bottom:.6rem; }
.role-card p { opacity:.88; line-height:1.6; margin-bottom:1.5rem; }
.role-list { list-style:none; margin-bottom:2rem; }
.role-list li { display:flex; align-items:center; gap:8px; margin-bottom:.4rem; font-size:.9rem; opacity:.9; }
.role-list li::before { content:'\f00c'; font-family:'Font Awesome 6 Free'; font-weight:900; font-size:.7rem; color:var(--accent); }
.btn-role { display:inline-flex; align-items:center; gap:6px; padding:10px 24px; background:var(--accent); color:var(--primary); border-radius:25px; text-decoration:none; font-weight:700; font-size:.9rem; transition:all .2s; }
.btn-role:hover { transform:translateY(-2px); box-shadow:0 5px 15px rgba(253,187,45,.4); }

/* TESTIMONIALS */
.testimonials { display:grid; grid-template-columns:repeat(3,1fr); gap:1.5rem; margin-top:3rem; }
.testimonial { background:white; border-radius:14px; padding:1.8rem; box-shadow:0 3px 12px rgba(0,0,0,.06); }
.stars { color:var(--accent); margin-bottom:.8rem; font-size:.9rem; }
.testimonial p { color:#555; font-size:.9rem; line-height:1.6; margin-bottom:1.2rem; font-style:italic; }
.testimonial-author { display:flex; align-items:center; gap:10px; }
.author-avatar { width:40px; height:40px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:.9rem; color:white; }
.author-name { font-weight:700; font-size:.88rem; color:var(--dark); }
.author-role { font-size:.78rem; color:#aaa; }

/* CTA */
.cta { background:linear-gradient(135deg,var(--primary),var(--secondary)); color:white; text-align:center; padding:5rem 2rem; }
.cta h2 { font-size:2.2rem; font-weight:800; margin-bottom:1rem; }
.cta p { font-size:1.05rem; opacity:.88; margin-bottom:2.5rem; }
.cta-btns { display:flex; gap:1rem; justify-content:center; flex-wrap:wrap; }
.btn-cta-white { padding:14px 32px; background:white; color:var(--primary); border-radius:30px; text-decoration:none; font-weight:700; font-size:1rem; transition:all .2s; }
.btn-cta-white:hover { transform:translateY(-2px); box-shadow:0 8px 25px rgba(0,0,0,.2); }
.btn-cta-outline { padding:14px 32px; border:2px solid rgba(255,255,255,.6); color:white; border-radius:30px; text-decoration:none; font-weight:600; font-size:1rem; transition:all .2s; }
.btn-cta-outline:hover { background:rgba(255,255,255,.1); }

/* FOOTER */
footer { background:var(--primary); color:rgba(255,255,255,.7); text-align:center; padding:2rem; font-size:.88rem; }
footer a { color:var(--accent); text-decoration:none; }

@media(max-width:900px) {
    .steps,.features,.testimonials { grid-template-columns:1fr 1fr; }
    .roles { grid-template-columns:1fr; }
    .hero h1 { font-size:2.2rem; }
}
@media(max-width:600px) {
    .steps,.features,.testimonials { grid-template-columns:1fr; }
    .navbar { padding:.8rem 1rem; }
    .nav-links { display:none; }
    .hero h1 { font-size:1.8rem; }
    .hero-stats { gap:1.5rem; }
}
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <a href="index.php" class="logo"><i class="fas fa-car"></i> Carpool Connect</a>
    <div class="nav-links">
        <a href="#how-it-works">How it works</a>
        <a href="#features">Features</a>
        <a href="#testimonials">Reviews</a>
    </div>
    <div class="nav-cta">
        <a href="login.php"    class="btn-nav-outline">Login</a>
        <a href="register.php" class="btn-nav-solid">Sign Up Free</a>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="hero-content">
        <div class="hero-badge"><i class="fas fa-map-marker-alt"></i> Nairobi's #1 Campus Carpool</div>
        <h1>Ride Together,<br><span>Save Together</span></h1>
        <p>Connect with drivers and passengers going your way. Save money, reduce traffic, and make your commute more enjoyable with Carpool Connect.</p>
        <div class="hero-btns">
            <a href="register.php" class="btn-hero-primary"><i class="fas fa-user-plus"></i> Get Started Free</a>
            <a href="login.php"    class="btn-hero-outline"><i class="fas fa-sign-in-alt"></i> I have an account</a>
        </div>
        <div class="hero-stats">
            <div><div class="hero-stat-val">500+</div><div class="hero-stat-lbl">Active Riders</div></div>
            <div><div class="hero-stat-val">1,200+</div><div class="hero-stat-lbl">Rides Completed</div></div>
            <div><div class="hero-stat-val">KSh 50K+</div><div class="hero-stat-lbl">Saved by Riders</div></div>
        </div>
    </div>
    <div class="hero-cars">
        <i class="fas fa-car"></i><i class="fas fa-car-side"></i><i class="fas fa-taxi"></i><i class="fas fa-car"></i>
    </div>
</section>

<!-- HOW IT WORKS -->
<section class="section" id="how-it-works">
    <div class="section-inner">
        <div style="text-align:center;margin-bottom:1rem;">
            <span class="section-tag">Simple Process</span>
            <div class="section-title">How Carpool Connect Works</div>
            <p class="section-sub" style="margin:0 auto;">Get started in minutes — no complicated setup required.</p>
        </div>
        <div class="steps">
            <div class="step">
                <div class="step-num"><i class="fas fa-user-plus"></i></div>
                <h3>1. Create Account</h3>
                <p>Sign up as a passenger or driver in under 2 minutes. No fees, no credit card required.</p>
                <span class="step-connector"><i class="fas fa-chevron-right"></i></span>
            </div>
            <div class="step">
                <div class="step-num"><i class="fas fa-search"></i></div>
                <h3>2. Find or Post a Ride</h3>
                <p>Passengers search available rides by route, date and price. Drivers post their upcoming trips.</p>
                <span class="step-connector"><i class="fas fa-chevron-right"></i></span>
            </div>
            <div class="step">
                <div class="step-num"><i class="fas fa-mobile-alt"></i></div>
                <h3>3. Book & Pay via M-Pesa</h3>
                <p>Book your seat instantly and pay securely via M-Pesa STK push. Simple and fast.</p>
            </div>
        </div>
    </div>
</section>

<!-- FEATURES -->
<section class="section features-bg" id="features">
    <div class="section-inner">
        <span class="section-tag">Why Choose Us</span>
        <div class="section-title">Everything You Need</div>
        <p class="section-sub">Built specifically for Nairobi commuters with features that make every ride better.</p>
        <div class="features">
            <div class="feature">
                <div class="feature-icon fi-blue"><i class="fas fa-shield-alt"></i></div>
                <h3>Verified Drivers</h3>
                <p>All drivers are registered and their vehicle details are on record for your safety.</p>
            </div>
            <div class="feature">
                <div class="feature-icon fi-green"><i class="fas fa-mobile-alt"></i></div>
                <h3>M-Pesa Payments</h3>
                <p>Pay directly from your phone via M-Pesa STK push. No cash, no hassle.</p>
            </div>
            <div class="feature">
                <div class="feature-icon fi-yellow"><i class="fas fa-star"></i></div>
                <h3>Ratings & Reviews</h3>
                <p>Rate your driver after each trip. Build trust across the community.</p>
            </div>
            <div class="feature">
                <div class="feature-icon fi-red"><i class="fas fa-bell"></i></div>
                <h3>Live Notifications</h3>
                <p>Get instant alerts for booking confirmations, payment receipts and ride updates.</p>
            </div>
            <div class="feature">
                <div class="feature-icon fi-purple"><i class="fas fa-search"></i></div>
                <h3>Smart Search</h3>
                <p>Filter rides by route, date, price and seats. Find exactly what you need, fast.</p>
            </div>
            <div class="feature">
                <div class="feature-icon fi-teal"><i class="fas fa-chart-line"></i></div>
                <h3>Earnings Dashboard</h3>
                <p>Drivers track earnings, completed trips and passenger history in one place.</p>
            </div>
        </div>
    </div>
</section>

<!-- FOR PASSENGERS & DRIVERS -->
<section class="section">
    <div class="section-inner">
        <span class="section-tag">Join as</span>
        <div class="section-title">Passenger or Driver?</div>
        <p class="section-sub">Carpool Connect works for both sides of the journey.</p>
        <div class="roles">
            <div class="role-card passenger">
                <div class="role-icon"><i class="fas fa-user"></i></div>
                <h3>I'm a Passenger</h3>
                <p>Find affordable rides to campus, CBD, or anywhere around Nairobi.</p>
                <ul class="role-list">
                    <li>Search rides by route and date</li>
                    <li>Pay securely via M-Pesa</li>
                    <li>Track your booking history</li>
                    <li>Rate your driver after the ride</li>
                </ul>
                <a href="register.php?role=passenger" class="btn-role"><i class="fas fa-search"></i> Find a Ride</a>
            </div>
            <div class="role-card driver">
                <div class="role-icon"><i class="fas fa-car"></i></div>
                <h3>I'm a Driver</h3>
                <p>Earn money on your daily commute by offering seats to fellow commuters.</p>
                <ul class="role-list">
                    <li>Post your rides easily</li>
                    <li>Receive M-Pesa payments directly</li>
                    <li>Track earnings and trip history</li>
                    <li>Build your driver reputation</li>
                </ul>
                <a href="register.php?role=driver" class="btn-role"><i class="fas fa-car-side"></i> Start Driving</a>
            </div>
        </div>
    </div>
</section>

<!-- TESTIMONIALS -->
<section class="section features-bg" id="testimonials">
    <div class="section-inner">
        <div style="text-align:center;margin-bottom:1rem;">
            <span class="section-tag">What Riders Say</span>
            <div class="section-title">Trusted by Commuters</div>
        </div>
        <div class="testimonials">
            <div class="testimonial">
                <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                <p>"I save over KSh 2,000 a month commuting from Main Campus to CBD. The M-Pesa payment is so convenient!"</p>
                <div class="testimonial-author">
                    <div class="author-avatar" style="background:var(--primary);">W</div>
                    <div><div class="author-name">Wanjiku M.</div><div class="author-role">Student, Nairobi University</div></div>
                </div>
            </div>
            <div class="testimonial">
                <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                <p>"As a driver, I cover my fuel costs every week. The dashboard makes it easy to see my earnings at a glance."</p>
                <div class="testimonial-author">
                    <div class="author-avatar" style="background:var(--secondary);">M</div>
                    <div><div class="author-name">Mike C.</div><div class="author-role">Driver, Toyota Premio</div></div>
                </div>
            </div>
            <div class="testimonial">
                <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i></div>
                <p>"Super easy to use. I found a ride from Town Campus to home within 5 minutes of signing up. Highly recommended!"</p>
                <div class="testimonial-author">
                    <div class="author-avatar" style="background:#28a745;">A</div>
                    <div><div class="author-name">Amina K.</div><div class="author-role">Passenger, Westlands</div></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="cta">
    <h2>Ready to Start Carpooling?</h2>
    <p>Join hundreds of commuters already saving time and money across Nairobi.</p>
    <div class="cta-btns">
        <a href="register.php" class="btn-cta-white"><i class="fas fa-user-plus"></i> Create Free Account</a>
        <a href="login.php"    class="btn-cta-outline"><i class="fas fa-sign-in-alt"></i> Sign In</a>
    </div>
</section>

<footer>
    <p>&copy; <?php echo date('Y'); ?> Carpool Connect &nbsp;|&nbsp; Built for Nairobi commuters &nbsp;|&nbsp; <a href="login.php">Login</a> &nbsp;|&nbsp; <a href="register.php">Register</a></p>
</footer>

<script>
// Shrink navbar on scroll
window.addEventListener('scroll', () => {
    const nav = document.querySelector('.navbar');
    if (window.scrollY > 50) {
        nav.style.padding = '.6rem 2rem';
        nav.style.boxShadow = '0 4px 30px rgba(0,0,0,.3)';
    } else {
        nav.style.padding = '1rem 2rem';
        nav.style.boxShadow = '0 2px 20px rgba(0,0,0,.2)';
    }
});
</script>
</body>
</html>
