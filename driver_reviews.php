<?php
session_start();
include 'db_connect.php';
initializeSession();

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit(); }
if (isPassenger())                { header('Location: passenger_dashboard.php'); exit(); }

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Driver';

$my_ratings = array_values(array_filter($_SESSION['ratings'] ?? [], fn($r) =>
    ($r['driver_name'] ?? '') === $user_name || (string)($r['driver_id'] ?? '') === (string)$user_id
));
$my_ratings = array_reverse($my_ratings);

$total_reviews = count($my_ratings);
$avg_rating    = $total_reviews ? round(array_sum(array_column($my_ratings,'stars')) / $total_reviews, 1) : 0;

$star_counts = array_fill(1, 5, 0);
foreach ($my_ratings as $r) $star_counts[(int)($r['stars'] ?? 0)]++;
$max_sc = max($star_counts) ?: 1;

function stars_html($n, $size = '1rem') {
    $out = '';
    for ($i = 1; $i <= 5; $i++) {
        $color = $i <= $n ? '#fdbb2d' : '#ddd';
        $out .= "<i class='fas fa-star' style='color:$color;font-size:$size'></i>";
    }
    return $out;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Reviews - Carpool Connect</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif; }
:root { --primary:#1a2a6c; --secondary:#b21f1f; --accent:#fdbb2d; --light:#f8f9fa; --dark:#343a40; }
body { background:linear-gradient(135deg,#f8f9fa,#e9ecef); color:var(--dark); min-height:100vh; }
.navbar { background:linear-gradient(45deg,var(--primary),var(--secondary)); color:white; padding:1rem 2rem; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 10px rgba(0,0,0,.1); }
.logo { display:flex; align-items:center; gap:10px; font-size:1.5rem; font-weight:700; }
.logo i { color:var(--accent); }
.nav-links { display:flex; gap:2rem; align-items:center; }
.nav-links a { color:white; text-decoration:none; transition:color .3s; display:flex; align-items:center; gap:5px; }
.nav-links a:hover,.nav-links a.active { color:var(--accent); font-weight:600; }
.user-menu { display:flex; align-items:center; gap:1rem; }
.avatar { width:40px; height:40px; border-radius:50%; background:var(--accent); display:flex; align-items:center; justify-content:center; font-weight:bold; color:var(--primary); }
.role-badge { background:var(--accent); color:var(--primary); padding:.2rem .5rem; border-radius:15px; font-size:.7rem; font-weight:bold; margin-left:.5rem; }
.logout-btn { background:rgba(255,255,255,.2); color:white; border:none; padding:8px 15px; border-radius:5px; cursor:pointer; display:flex; align-items:center; gap:5px; text-decoration:none; transition:all .2s; }
.logout-btn:hover { background:rgba(255,255,255,.3); }
.container { max-width:900px; margin:0 auto; padding:2rem; }
.page-header { background:white; border-radius:15px; padding:1.5rem 2rem; margin-bottom:1.5rem; box-shadow:0 5px 15px rgba(0,0,0,.05); border-left:5px solid var(--accent); }
.page-header h1 { color:var(--primary); font-size:1.5rem; }
.page-header p { color:#666; margin-top:3px; }
.summary-grid { display:grid; grid-template-columns:220px 1fr; gap:1.5rem; margin-bottom:1.5rem; align-items:start; }
.rating-summary { background:white; border-radius:15px; padding:2rem; box-shadow:0 5px 15px rgba(0,0,0,.05); text-align:center; }
.rating-big-num { font-size:4rem; font-weight:800; color:var(--primary); line-height:1; }
.rating-stars-lg { margin:.6rem 0; font-size:1.4rem; }
.rating-total { font-size:.9rem; color:#aaa; margin-bottom:1.5rem; }
.rbar-row { display:flex; align-items:center; gap:8px; margin-bottom:7px; }
.rbar-label { font-size:.82rem; color:#555; width:36px; flex-shrink:0; text-align:right; }
.rbar-track { flex:1; background:#eee; border-radius:10px; height:9px; overflow:hidden; }
.rbar-fill  { height:100%; border-radius:10px; background:var(--accent); }
.rbar-count { font-size:.78rem; color:#aaa; width:20px; }
.stats-row { display:grid; grid-template-columns:repeat(3,1fr); gap:1rem; margin-bottom:1.2rem; }
.stat-box { background:white; border-radius:12px; padding:1.2rem; box-shadow:0 3px 10px rgba(0,0,0,.06); text-align:center; }
.stat-val { font-size:1.8rem; font-weight:800; color:var(--primary); }
.stat-lbl { font-size:.78rem; color:#888; margin-top:3px; }
.filter-row { display:flex; gap:8px; margin-bottom:1.2rem; flex-wrap:wrap; }
.filter-btn { padding:6px 16px; border-radius:20px; border:1.5px solid #ddd; background:white; color:#666; font-family:inherit; font-size:.83rem; font-weight:600; cursor:pointer; transition:all .2s; }
.filter-btn:hover,.filter-btn.active { background:var(--primary); color:white; border-color:var(--primary); }
.reviews-list { display:flex; flex-direction:column; gap:12px; }
.review-card { background:white; border-radius:12px; padding:1.3rem 1.5rem; box-shadow:0 3px 10px rgba(0,0,0,.06); border:1.5px solid #eee; transition:all .2s; }
.review-card:hover { box-shadow:0 6px 20px rgba(0,0,0,.1); transform:translateY(-2px); }
.review-card.five  { border-left:4px solid #28a745; }
.review-card.four  { border-left:4px solid #fdbb2d; }
.review-card.three { border-left:4px solid #17a2b8; }
.review-card.two,.review-card.one { border-left:4px solid #dc3545; }
.review-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:.6rem; }
.reviewer-info { display:flex; align-items:center; gap:10px; }
.reviewer-avatar { width:38px; height:38px; border-radius:50%; background:linear-gradient(135deg,var(--primary),var(--secondary)); color:white; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:.88rem; flex-shrink:0; }
.reviewer-name { font-weight:700; font-size:.92rem; }
.reviewer-route { font-size:.78rem; color:#aaa; margin-top:2px; }
.review-comment { font-size:.88rem; color:#555; line-height:1.55; margin:.5rem 0; font-style:italic; }
.review-time { font-size:.75rem; color:#bbb; display:flex; align-items:center; gap:4px; }
.empty-state { text-align:center; padding:3rem 2rem; background:white; border-radius:15px; box-shadow:0 3px 12px rgba(0,0,0,.05); }
.empty-state i { font-size:3rem; color:#ddd; display:block; margin-bottom:1rem; }
.empty-state h3 { color:var(--primary); margin-bottom:.5rem; }
.empty-state p { color:#888; }
@media(max-width:700px) { .summary-grid { grid-template-columns:1fr; } .stats-row { grid-template-columns:1fr 1fr; } .navbar { flex-direction:column; gap:1rem; } .nav-links { gap:1rem; flex-wrap:wrap; } }
</style>
</head>
<body>

<nav class="navbar">
    <div class="logo"><i class="fas fa-car"></i><span>Carpool Connect</span></div>
    <div class="nav-links">
        <a href="driver_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="add_ride.php"><i class="fas fa-car-side"></i> Add Ride</a>
        <a href="manage_rides.php"><i class="fas fa-route"></i> My Rides</a>
        <a href="driver_bookings.php"><i class="fas fa-users"></i> Bookings</a>
        <a href="earnings.php"><i class="fas fa-money-bill-wave"></i> Earnings</a>
        <a href="driver_reviews.php" class="active"><i class="fas fa-star"></i> My Reviews</a>
    </div>
    <div class="user-menu">
        <div class="avatar"><?php echo strtoupper(substr($user_name,0,1)); ?></div>
        <div>
            <span><?php echo htmlspecialchars($user_name); ?></span>
            <span class="role-badge">Driver</span>
        </div>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</nav>

<div class="container">

    <div class="page-header">
        <h1><i class="fas fa-star" style="color:var(--accent);margin-right:8px;"></i>My Reviews</h1>
        <p>See what passengers are saying about your rides.</p>
    </div>

    <?php if ($total_reviews === 0): ?>
        <div class="empty-state">
            <i class="fas fa-star"></i>
            <h3>No reviews yet</h3>
            <p>Complete trips and get paid so passengers can rate your rides.<br>Great service leads to great reviews!</p>
        </div>
    <?php else: ?>

    <div class="summary-grid">
        <!-- RATING SUMMARY CARD -->
        <div class="rating-summary">
            <div class="rating-big-num"><?php echo number_format($avg_rating,1); ?></div>
            <div class="rating-stars-lg"><?php echo stars_html($avg_rating,'1.3rem'); ?></div>
            <div class="rating-total"><?php echo $total_reviews; ?> review<?php echo $total_reviews!==1?'s':''; ?></div>
            <div>
                <?php for ($s=5;$s>=1;$s--): ?>
                <div class="rbar-row">
                    <span class="rbar-label"><?php echo $s; ?> <i class="fas fa-star" style="color:var(--accent);font-size:.65rem;"></i></span>
                    <div class="rbar-track"><div class="rbar-fill" style="width:<?php echo round($star_counts[$s]/$max_sc*100); ?>%"></div></div>
                    <span class="rbar-count"><?php echo $star_counts[$s]; ?></span>
                </div>
                <?php endfor; ?>
            </div>
        </div>

        <!-- RIGHT SIDE -->
        <div>
            <div class="stats-row">
                <div class="stat-box">
                    <div class="stat-val"><?php echo $total_reviews; ?></div>
                    <div class="stat-lbl">Total Reviews</div>
                </div>
                <div class="stat-box">
                    <div class="stat-val" style="color:#28a745;"><?php echo $star_counts[5]+$star_counts[4]; ?></div>
                    <div class="stat-lbl">Positive (4-5★)</div>
                </div>
                <div class="stat-box">
                    <div class="stat-val" style="color:var(--secondary);"><?php echo $star_counts[1]+$star_counts[2]; ?></div>
                    <div class="stat-lbl">Critical (1-2★)</div>
                </div>
            </div>

            <div class="filter-row">
                <button class="filter-btn active" onclick="filterReviews('all',this)">All (<?php echo $total_reviews; ?>)</button>
                <?php for ($s=5;$s>=1;$s--): if ($star_counts[$s]>0): ?>
                <button class="filter-btn" onclick="filterReviews(<?php echo $s; ?>,this)"><?php echo $s; ?>★ (<?php echo $star_counts[$s]; ?>)</button>
                <?php endif; endfor; ?>
            </div>

            <div class="reviews-list" id="reviewsList">
                <?php
                $labels = ['','Terrible','Poor','Average','Good','Excellent'];
                $classes= ['','one','two','three','four','five'];
                foreach ($my_ratings as $r):
                    $stars = (int)($r['stars'] ?? 0);
                    $bk = null;
                    foreach ($_SESSION['bookings'] as $b) {
                        if (($b['id']??'') === ($r['booking_id']??'')) { $bk = $b; break; }
                    }
                ?>
                <div class="review-card <?php echo $classes[$stars]??''; ?>" data-stars="<?php echo $stars; ?>">
                    <div class="review-header">
                        <div class="reviewer-info">
                            <div class="reviewer-avatar"><?php echo strtoupper(substr($r['passenger']??'P',0,1)); ?></div>
                            <div>
                                <div class="reviewer-name"><?php echo htmlspecialchars($r['passenger']??'Passenger'); ?></div>
                                <?php if ($bk): ?>
                                <div class="reviewer-route">
                                    <i class="fas fa-route"></i>
                                    <?php echo htmlspecialchars(($bk['from']??'').' → '.($bk['to']??'')); ?>
                                    &nbsp;·&nbsp; <?php echo isset($bk['date'])?date('M j, Y',strtotime($bk['date'])):''; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div style="text-align:right;">
                            <div><?php echo stars_html($stars,'.9rem'); ?></div>
                            <div style="font-size:.75rem;color:#aaa;margin-top:2px;"><?php echo $labels[$stars]??''; ?></div>
                        </div>
                    </div>
                    <?php if (!empty($r['comment'])): ?>
                    <div class="review-comment">"<?php echo htmlspecialchars($r['comment']); ?>"</div>
                    <?php else: ?>
                    <div style="font-size:.82rem;color:#ccc;font-style:italic;margin:.4rem 0;">No written comment.</div>
                    <?php endif; ?>
                    <div class="review-time">
                        <i class="far fa-clock"></i>
                        <?php echo isset($r['created_at']) ? date('M j, Y \a\t g:ia', strtotime($r['created_at'])) : 'Recently'; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <?php endif; ?>
</div>

<script>
function filterReviews(stars, btn) {
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.review-card').forEach(card => {
        card.style.display = (stars === 'all' || parseInt(card.dataset.stars) === parseInt(stars)) ? '' : 'none';
    });
}
</script>
</body>
</html>
