<?php
session_start();
include 'db_connect.php';
initializeSession();

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit(); }

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';

if (!isset($_SESSION['ratings'])) $_SESSION['ratings'] = [];

$msg = $err = '';

// ── Submit a rating ───────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_rating') {
    $booking_id = trim($_POST['booking_id'] ?? '');
    $driver_id  = trim($_POST['driver_id']  ?? '');
    $driver_name= trim($_POST['driver_name'] ?? '');
    $stars      = (int)($_POST['stars']  ?? 0);
    $comment    = trim($_POST['comment'] ?? '');

    // Validate
    $booking = null;
    foreach ($_SESSION['bookings'] as $b) {
        if (($b['id'] ?? '') === $booking_id) { $booking = $b; break; }
    }

    // Check already rated
    $already = false;
    foreach ($_SESSION['ratings'] as $r) {
        if (($r['booking_id'] ?? '') === $booking_id && ($r['passenger_id'] ?? '') == $user_id) {
            $already = true; break;
        }
    }

    if (!$booking)       $err = 'Booking not found.';
    elseif ($stars < 1 || $stars > 5) $err = 'Please select a star rating.';
    elseif ($already)    $err = 'You have already rated this ride.';
    else {
        $_SESSION['ratings'][] = [
            'id'          => uniqid('rat_'),
            'booking_id'  => $booking_id,
            'passenger_id'=> $user_id,
            'passenger'   => $user_name,
            'driver_id'   => $driver_id,
            'driver_name' => $driver_name,
            'stars'       => $stars,
            'comment'     => $comment,
            'created_at'  => date('Y-m-d H:i:s'),
        ];
        $msg = 'Thank you! Your rating has been submitted.';
    }
}

// ── Data ──────────────────────────────────────────────────────────────────────
$my_bookings = array_values(array_filter($_SESSION['bookings'] ?? [], function($b) use ($user_id) {
    return (string)($b['passenger_id'] ?? $b['user_id'] ?? '') === (string)$user_id
        && ($b['payment_status'] ?? '') === 'paid'; // only paid rides can be rated
}));

$rated_booking_ids = array_map(fn($r) => $r['booking_id'] ?? '', array_filter($_SESSION['ratings'], fn($r) => (string)($r['passenger_id']??'') === (string)$user_id));

// All ratings for display (public)
$all_ratings = array_reverse($_SESSION['ratings']);

// Per-driver averages
$driver_stats = [];
foreach ($_SESSION['ratings'] as $r) {
    $dn = $r['driver_name'] ?? 'Unknown';
    if (!isset($driver_stats[$dn])) $driver_stats[$dn] = ['total'=>0,'count'=>0,'name'=>$dn,'driver_id'=>$r['driver_id']??''];
    $driver_stats[$dn]['total'] += $r['stars'];
    $driver_stats[$dn]['count']++;
}
foreach ($driver_stats as &$ds) $ds['avg'] = round($ds['total']/$ds['count'],1);
unset($ds);
usort($driver_stats, fn($a,$b) => $b['avg'] <=> $a['avg']);

function stars_html($n, $max=5) {
    $out = '';
    for ($i=1;$i<=$max;$i++) {
        if ($i <= $n)             $out .= '<i class="fas fa-star" style="color:#fdbb2d"></i>';
        elseif ($i-0.5 <= $n)    $out .= '<i class="fas fa-star-half-alt" style="color:#fdbb2d"></i>';
        else                      $out .= '<i class="far fa-star" style="color:#ddd"></i>';
    }
    return $out;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Ratings & Reviews - Carpool Connect</title>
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
.logout-btn { background:rgba(255,255,255,.2); color:white; border:none; padding:8px 15px; border-radius:5px; cursor:pointer; transition:all .3s; display:flex; align-items:center; gap:5px; text-decoration:none; }
.logout-btn:hover { background:rgba(255,255,255,.3); }

.container { max-width:1000px; margin:0 auto; padding:2rem; }
.page-header { background:white; border-radius:15px; padding:1.5rem 2rem; margin-bottom:1.5rem; box-shadow:0 5px 15px rgba(0,0,0,.05); border-left:5px solid var(--accent); }
.page-header h1 { color:var(--primary); font-size:1.5rem; }
.page-header p { color:#666; margin-top:3px; }

.alert { padding:.9rem 1.2rem; border-radius:8px; margin-bottom:1.2rem; display:flex; align-items:center; gap:8px; font-size:.9rem; }
.alert-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
.alert-error   { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }

.grid { display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; align-items:start; }

.card { background:white; border-radius:15px; padding:1.5rem; box-shadow:0 5px 15px rgba(0,0,0,.05); margin-bottom:1.5rem; }
.card-title { color:var(--primary); font-size:1.05rem; font-weight:700; margin-bottom:1.2rem; display:flex; align-items:center; gap:8px; padding-bottom:.8rem; border-bottom:1px solid #eee; }

/* RATE FORM */
.ride-option { padding:1rem; background:#f8f9fa; border-radius:10px; margin-bottom:.8rem; cursor:pointer; border:2px solid transparent; transition:all .2s; }
.ride-option:hover { border-color:var(--accent); }
.ride-option.selected { border-color:var(--primary); background:#e8ecf8; }
.ride-option h4 { color:var(--primary); font-size:.9rem; margin-bottom:3px; }
.ride-option p { font-size:.8rem; color:#777; }
.ride-option .rated-tag { font-size:.75rem; color:#28a745; font-weight:700; }

.star-picker { display:flex; gap:8px; margin:1rem 0; }
.star-picker i { font-size:2rem; color:#ddd; cursor:pointer; transition:all .15s; }
.star-picker i.lit { color:var(--accent); }
.star-picker i:hover { transform:scale(1.15); }

.form-group { margin-bottom:1rem; }
.form-group label { display:block; font-size:.82rem; font-weight:600; color:#555; margin-bottom:5px; text-transform:uppercase; letter-spacing:.5px; }
.form-group textarea { width:100%; padding:10px 14px; border:1.5px solid #ddd; border-radius:8px; font-family:inherit; font-size:.9rem; resize:vertical; min-height:90px; outline:none; transition:border-color .2s; }
.form-group textarea:focus { border-color:var(--primary); }
.btn-submit { padding:11px 24px; background:var(--primary); color:white; border:none; border-radius:8px; font-family:inherit; font-weight:700; font-size:.9rem; cursor:pointer; transition:all .2s; display:flex; align-items:center; gap:6px; }
.btn-submit:hover { background:#152258; transform:translateY(-1px); }

/* DRIVER LEADERBOARD */
.driver-row { display:flex; align-items:center; gap:12px; padding:.9rem 0; border-bottom:1px solid #f0f0f0; }
.driver-row:last-child { border-bottom:none; }
.driver-rank { width:28px; height:28px; border-radius:50%; background:var(--primary); color:white; font-size:.75rem; font-weight:700; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.driver-rank.gold   { background:#fdbb2d; color:#333; }
.driver-rank.silver { background:#aaa; }
.driver-rank.bronze { background:#cd7f32; }
.driver-avg { font-size:1.1rem; font-weight:800; color:var(--primary); margin-left:auto; }
.driver-trips { font-size:.75rem; color:#aaa; }

/* REVIEWS LIST */
.review-item { padding:1.2rem 0; border-bottom:1px solid #f0f0f0; }
.review-item:last-child { border-bottom:none; }
.review-header { display:flex; align-items:center; gap:10px; margin-bottom:.5rem; }
.reviewer-avatar { width:36px; height:36px; border-radius:50%; background:linear-gradient(135deg,var(--primary),var(--secondary)); color:white; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:.85rem; flex-shrink:0; }
.reviewer-name { font-weight:700; font-size:.9rem; }
.review-route { font-size:.8rem; color:#aaa; }
.review-stars { margin:.3rem 0; font-size:.85rem; }
.review-comment { font-size:.88rem; color:#555; line-height:1.5; }
.review-time { font-size:.75rem; color:#bbb; margin-top:.3rem; }

.empty-state { text-align:center; padding:2rem; color:#aaa; }
.empty-state i { font-size:2.5rem; margin-bottom:.8rem; display:block; }

@media(max-width:700px) { .grid { grid-template-columns:1fr; } .navbar { flex-direction:column; gap:1rem; } .nav-links { gap:1rem; flex-wrap:wrap; } }
</style>
</head>
<body>

<nav class="navbar">
    <div class="logo"><i class="fas fa-car"></i><span>Carpool Connect</span></div>
    <div class="nav-links">
        <a href="passenger_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="search_rides.php"><i class="fas fa-search"></i> Book Ride</a>
        <a href="pending_rides.php"><i class="fas fa-clock"></i> My Bookings</a>
        <a href="ratings.php" class="active"><i class="fas fa-star"></i> Ratings</a>
        <a href="notifications.php"><i class="fas fa-bell"></i> Notifications</a>
        <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
    </div>
    <div class="user-menu">
        <div class="avatar"><?php echo strtoupper(substr($user_name,0,1)); ?></div>
        <div>
            <span>Hello, <?php echo htmlspecialchars($user_name); ?>!</span>
            <span class="role-badge">Passenger</span>
        </div>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</nav>

<div class="container">

    <div class="page-header">
        <h1><i class="fas fa-star" style="color:var(--accent);margin-right:8px;"></i>Ratings & Reviews</h1>
        <p>Rate your completed rides and see how drivers are performing.</p>
    </div>

    <?php if ($msg): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

    <div class="grid">

        <!-- LEFT: RATE A RIDE -->
        <div>
            <div class="card">
                <div class="card-title"><i class="fas fa-pen"></i> Rate a Ride</div>
                <?php if (empty($my_bookings)): ?>
                    <div class="empty-state">
                        <i class="fas fa-car"></i>
                        <p>No paid rides to rate yet.<br><a href="search_rides.php" style="color:var(--primary);font-weight:600;">Book a ride first!</a></p>
                    </div>
                <?php else: ?>
                <form method="POST" id="ratingForm">
                    <input type="hidden" name="action"      value="submit_rating">
                    <input type="hidden" name="booking_id"  id="inp_booking_id">
                    <input type="hidden" name="driver_id"   id="inp_driver_id">
                    <input type="hidden" name="driver_name" id="inp_driver_name">
                    <input type="hidden" name="stars"       id="inp_stars" value="0">

                    <p style="font-size:.85rem;color:#666;margin-bottom:.8rem;">Select a completed ride to rate:</p>
                    <?php foreach ($my_bookings as $b):
                        $bid    = $b['id'] ?? '';
                        $rated  = in_array($bid, $rated_booking_ids);
                        $driver = $b['driver'] ?? 'Driver';
                        $did    = $b['driver_id'] ?? '';
                    ?>
                    <div class="ride-option <?php echo $rated?'':''; ?>" 
                         onclick="<?php echo $rated ? '' : "selectRide(this, '".addslashes($bid)."','".addslashes((string)$did)."','".addslashes($driver)."')"; ?>"
                         style="<?php echo $rated?'opacity:.6;cursor:default;':''; ?>">
                        <h4><?php echo htmlspecialchars(($b['from']??'?').' → '.($b['to']??'?')); ?></h4>
                        <p><i class="fas fa-user"></i> <?php echo htmlspecialchars($driver); ?> &nbsp;·&nbsp;
                           <i class="far fa-calendar"></i> <?php echo isset($b['date'])?date('M j, Y',strtotime($b['date'])):''; ?>
                        </p>
                        <?php if ($rated): ?><span class="rated-tag"><i class="fas fa-check-circle"></i> Already rated</span><?php endif; ?>
                    </div>
                    <?php endforeach; ?>

                    <div id="ratingSection" style="display:none;margin-top:1.2rem;">
                        <div class="form-group">
                            <label>Your Rating</label>
                            <div class="star-picker" id="starPicker">
                                <?php for ($i=1;$i<=5;$i++): ?>
                                <i class="far fa-star" data-val="<?php echo $i; ?>" onclick="setStar(<?php echo $i; ?>)"></i>
                                <?php endfor; ?>
                            </div>
                            <p id="starLabel" style="font-size:.82rem;color:#888;"></p>
                        </div>
                        <div class="form-group">
                            <label>Comment (optional)</label>
                            <textarea name="comment" placeholder="Share your experience with this driver..."></textarea>
                        </div>
                        <button type="submit" class="btn-submit" id="submitBtn" disabled>
                            <i class="fas fa-paper-plane"></i> Submit Rating
                        </button>
                    </div>
                </form>
                <?php endif; ?>
            </div>

            <!-- DRIVER LEADERBOARD -->
            <div class="card">
                <div class="card-title"><i class="fas fa-trophy"></i> Top Rated Drivers</div>
                <?php if (empty($driver_stats)): ?>
                    <div class="empty-state"><i class="fas fa-trophy"></i><p>No ratings yet.</p></div>
                <?php else: foreach ($driver_stats as $idx => $ds):
                    $rank_class = $idx===0?'gold':($idx===1?'silver':($idx===2?'bronze':''));
                ?>
                <div class="driver-row">
                    <div class="driver-rank <?php echo $rank_class; ?>"><?php echo $idx+1; ?></div>
                    <div>
                        <div style="font-weight:700;font-size:.9rem;"><?php echo htmlspecialchars($ds['name']); ?></div>
                        <div class="driver-trips"><?php echo $ds['count']; ?> review<?php echo $ds['count']!==1?'s':''; ?></div>
                    </div>
                    <div style="margin-left:auto;text-align:right;">
                        <div><?php echo stars_html($ds['avg']); ?></div>
                        <div class="driver-avg"><?php echo number_format($ds['avg'],1); ?></div>
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <!-- RIGHT: ALL REVIEWS -->
        <div class="card">
            <div class="card-title"><i class="fas fa-comments"></i> Recent Reviews (<?php echo count($all_ratings); ?>)</div>
            <?php if (empty($all_ratings)): ?>
                <div class="empty-state"><i class="fas fa-comment-slash"></i><p>No reviews yet. Be the first to rate a ride!</p></div>
            <?php else: foreach (array_slice($all_ratings,0,20) as $r): ?>
            <div class="review-item">
                <div class="review-header">
                    <div class="reviewer-avatar"><?php echo strtoupper(substr($r['passenger']??'U',0,1)); ?></div>
                    <div>
                        <div class="reviewer-name"><?php echo htmlspecialchars($r['passenger']??''); ?></div>
                        <div class="review-route">Driver: <?php echo htmlspecialchars($r['driver_name']??''); ?></div>
                    </div>
                </div>
                <div class="review-stars"><?php echo stars_html($r['stars']??0); ?></div>
                <?php if (!empty($r['comment'])): ?>
                <div class="review-comment">"<?php echo htmlspecialchars($r['comment']); ?>"</div>
                <?php endif; ?>
                <div class="review-time"><i class="far fa-clock"></i> <?php echo isset($r['created_at'])?date('M j, Y g:ia',strtotime($r['created_at'])):''; ?></div>
            </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>

<script>
const starLabels = ['','Terrible','Poor','Average','Good','Excellent'];

function selectRide(el, bid, did, dname) {
    document.querySelectorAll('.ride-option').forEach(o => o.classList.remove('selected'));
    el.classList.add('selected');
    document.getElementById('inp_booking_id').value  = bid;
    document.getElementById('inp_driver_id').value   = did;
    document.getElementById('inp_driver_name').value = dname;
    document.getElementById('ratingSection').style.display = 'block';
    // Reset stars
    setStar(0);
}

function setStar(n) {
    document.getElementById('inp_stars').value = n;
    document.querySelectorAll('#starPicker i').forEach((el,i) => {
        el.className = i < n ? 'fas fa-star' : 'far fa-star';
        el.style.color = i < n ? '#fdbb2d' : '#ddd';
    });
    document.getElementById('starLabel').textContent = n ? starLabels[n] : '';
    document.getElementById('submitBtn').disabled = n < 1;
}

// Hover effect
document.querySelectorAll('#starPicker i').forEach((el,i) => {
    el.addEventListener('mouseover', () => {
        document.querySelectorAll('#starPicker i').forEach((s,j) => {
            s.style.color = j <= i ? '#fdbb2d' : '#ddd';
        });
    });
    el.addEventListener('mouseout', () => {
        const current = parseInt(document.getElementById('inp_stars').value) || 0;
        document.querySelectorAll('#starPicker i').forEach((s,j) => {
            s.style.color = j < current ? '#fdbb2d' : '#ddd';
        });
    });
});
</script>
</body>
</html>
