<?php
session_start();
include 'db_connect.php';
initializeSession();

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit(); }
if (isPassenger())                { header('Location: passenger_dashboard.php'); exit(); }

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Driver';

// ── Gather driver data ────────────────────────────────────────────────────────
$all_rides    = $_SESSION['available_rides'] ?? [];
$all_bookings = $_SESSION['bookings']        ?? [];
$all_payments = $_SESSION['payments']        ?? [];
$all_ratings  = $_SESSION['ratings']         ?? [];

$driver_rides = array_values(array_filter($all_rides, fn($r) =>
    ($r['driver'] === $user_name) || ((string)($r['driver_id']??'') === (string)$user_id)
));

$driver_ride_ids = array_column($driver_rides, 'id');

$driver_bookings = array_values(array_filter($all_bookings, fn($b) =>
    in_array($b['ride_id'] ?? '', $driver_ride_ids)
));

$paid_bookings   = array_filter($driver_bookings, fn($b) => ($b['payment_status']??'') === 'paid');
$unpaid_bookings = array_filter($driver_bookings, fn($b) => ($b['payment_status']??'') !== 'paid');

$total_earnings = array_sum(array_map(fn($b) => (float)($b['price']??0), $paid_bookings));
$total_trips    = count($driver_bookings);
$paid_trips     = count($paid_bookings);
$total_passengers = count($driver_bookings);

// Ratings for this driver
$my_ratings = array_values(array_filter($all_ratings, fn($r) =>
    ($r['driver_name'] === $user_name) || ((string)($r['driver_id']??'') === (string)$user_id)
));
$avg_rating  = count($my_ratings) ? round(array_sum(array_column($my_ratings,'stars')) / count($my_ratings), 1) : 0;

// Earnings by ride (for breakdown table)
$ride_earnings = [];
foreach ($driver_rides as $ride) {
    $ride_bks  = array_filter($driver_bookings, fn($b) => ($b['ride_id']??'') == $ride['id']);
    $ride_paid = array_filter($ride_bks, fn($b) => ($b['payment_status']??'') === 'paid');
    $ride_earnings[] = [
        'ride'      => $ride,
        'bookings'  => count($ride_bks),
        'paid'      => count($ride_paid),
        'earned'    => array_sum(array_map(fn($b) => (float)($b['price']??0), $ride_paid)),
        'pending'   => array_sum(array_map(fn($b) => (float)($b['price']??0), array_filter($ride_bks, fn($b)=>($b['payment_status']??'')!=='paid'))),
    ];
}

// Monthly earnings (last 6 months)
$monthly = [];
for ($i=5;$i>=0;$i--) {
    $month_key   = date('Y-m', strtotime("-$i months"));
    $month_label = date('M Y', strtotime("-$i months"));
    $monthly[$month_label] = 0;
}
foreach ($paid_bookings as $b) {
    // Use booking created_at or date field
    $ts = $b['created_at'] ?? $b['date'] ?? null;
    if ($ts) {
        $mk = date('M Y', strtotime($ts));
        if (isset($monthly[$mk])) $monthly[$mk] += (float)($b['price']??0);
    }
}
$max_monthly = max($monthly) ?: 1;

function stars_html($n,$max=5){$o='';for($i=1;$i<=$max;$i++){if($i<=$n)$o.='<i class="fas fa-star" style="color:#fdbb2d;font-size:.8rem"></i>';else $o.='<i class="far fa-star" style="color:#ddd;font-size:.8rem"></i>';}return $o;}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Earnings - Carpool Connect</title>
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

.container { max-width:1100px; margin:0 auto; padding:2rem; }
.page-header { background:white; border-radius:15px; padding:1.5rem 2rem; margin-bottom:1.5rem; box-shadow:0 5px 15px rgba(0,0,0,.05); border-left:5px solid #28a745; }
.page-header h1 { color:var(--primary); font-size:1.5rem; }
.page-header p { color:#666; margin-top:3px; }

/* STATS */
.stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:1.2rem; margin-bottom:1.5rem; }
.stat-card { background:white; border-radius:12px; padding:1.4rem; box-shadow:0 3px 10px rgba(0,0,0,.06); display:flex; align-items:center; gap:1rem; transition:transform .2s; }
.stat-card:hover { transform:translateY(-3px); }
.stat-icon { width:52px; height:52px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.3rem; flex-shrink:0; }
.ic-green  { background:rgba(40,167,69,.1);  color:#28a745; }
.ic-blue   { background:rgba(26,42,108,.1);  color:var(--primary); }
.ic-yellow { background:rgba(253,187,45,.2); color:#856404; }
.ic-red    { background:rgba(178,31,31,.1);  color:var(--secondary); }
.stat-info h3 { font-size:1.6rem; font-weight:800; color:var(--primary); }
.stat-info p { color:#888; font-size:.85rem; }

/* GRID */
.main-grid { display:grid; grid-template-columns:2fr 1fr; gap:1.5rem; align-items:start; }
.card { background:white; border-radius:15px; padding:1.5rem; box-shadow:0 5px 15px rgba(0,0,0,.05); margin-bottom:1.5rem; }
.card-title { color:var(--primary); font-size:1.05rem; font-weight:700; margin-bottom:1.2rem; display:flex; align-items:center; gap:8px; padding-bottom:.8rem; border-bottom:1px solid #eee; }

/* CHART */
.chart { display:flex; align-items:flex-end; gap:10px; height:140px; padding-top:10px; }
.bar-col { flex:1; display:flex; flex-direction:column; align-items:center; gap:5px; }
.bar-fill { width:100%; border-radius:6px 6px 0 0; background:linear-gradient(180deg,var(--primary),#2d4a9e); min-height:4px; transition:height .5s ease; position:relative; }
.bar-fill:hover { background:linear-gradient(180deg,var(--secondary),#8b0000); }
.bar-fill .bar-tip { position:absolute; top:-24px; left:50%; transform:translateX(-50%); background:var(--primary); color:white; font-size:.65rem; font-weight:700; padding:2px 6px; border-radius:4px; white-space:nowrap; opacity:0; transition:opacity .15s; pointer-events:none; }
.bar-fill:hover .bar-tip { opacity:1; }
.bar-month { font-size:.65rem; color:#aaa; text-align:center; }

/* TABLE */
.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; font-size:.875rem; }
th { background:#f8f9fa; color:var(--primary); font-weight:700; padding:10px 12px; text-align:left; border-bottom:2px solid #eee; }
td { padding:10px 12px; border-bottom:1px solid #f0f0f0; vertical-align:middle; }
tr:last-child td { border-bottom:none; }
tr:hover td { background:#fafafa; }
.badge { padding:.25rem .65rem; border-radius:20px; font-size:.75rem; font-weight:700; }
.badge-paid   { background:#d4edda; color:#155724; }
.badge-unpaid { background:#fff3cd; color:#856404; }

/* RATING SUMMARY */
.rating-big { text-align:center; padding:1.5rem 0; }
.rating-num { font-size:3rem; font-weight:800; color:var(--primary); line-height:1; }
.rating-stars { margin:.5rem 0; font-size:1.2rem; }
.rating-count { font-size:.85rem; color:#aaa; }
.rating-bars { margin-top:1.2rem; }
.rbar-row { display:flex; align-items:center; gap:8px; margin-bottom:6px; }
.rbar-label { font-size:.8rem; color:#555; width:40px; flex-shrink:0; }
.rbar-track { flex:1; background:#eee; border-radius:10px; height:8px; overflow:hidden; }
.rbar-fill  { height:100%; border-radius:10px; background:var(--accent); }
.rbar-count { font-size:.75rem; color:#aaa; width:20px; text-align:right; }

/* RECENT PAYMENTS */
.payment-item { display:flex; justify-content:space-between; align-items:center; padding:.8rem 0; border-bottom:1px solid #f0f0f0; }
.payment-item:last-child { border-bottom:none; }
.payment-name { font-weight:600; font-size:.88rem; }
.payment-meta { font-size:.78rem; color:#aaa; }
.payment-amount { font-weight:800; color:#28a745; font-size:.95rem; }

.empty-state { text-align:center; padding:2rem; color:#aaa; }
.empty-state i { font-size:2.5rem; margin-bottom:.8rem; display:block; }

@media(max-width:900px) { .stats-grid { grid-template-columns:1fr 1fr; } .main-grid { grid-template-columns:1fr; } }
@media(max-width:600px) { .stats-grid { grid-template-columns:1fr; } .navbar { flex-direction:column; gap:1rem; } .nav-links { gap:1rem; flex-wrap:wrap; } }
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
        <a href="earnings.php" class="active"><i class="fas fa-money-bill-wave"></i> Earnings</a>
        <a href="driver_reviews.php"><i class="fas fa-star"></i> My Reviews</a>
        <a href="driver_reviews.php"><i class="fas fa-star"></i> My Reviews</a>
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
        <h1><i class="fas fa-chart-line" style="color:#28a745;margin-right:8px;"></i>Earnings Dashboard</h1>
        <p>Track your income, trips and passenger reviews all in one place.</p>
    </div>

    <!-- STATS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon ic-green"><i class="fas fa-money-bill-wave"></i></div>
            <div class="stat-info"><h3>KSh <?php echo number_format($total_earnings,0); ?></h3><p>Total Earned</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon ic-blue"><i class="fas fa-route"></i></div>
            <div class="stat-info"><h3><?php echo $total_trips; ?></h3><p>Total Trips</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon ic-yellow"><i class="fas fa-star"></i></div>
            <div class="stat-info">
                <h3><?php echo $avg_rating > 0 ? number_format($avg_rating,1) : '—'; ?></h3>
                <p>Avg Rating (<?php echo count($my_ratings); ?> reviews)</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon ic-red"><i class="fas fa-clock"></i></div>
            <div class="stat-info">
                <?php
                $pending_total = 0;
                foreach ($unpaid_bookings as $ub) $pending_total += (float)($ub['price'] ?? 0);
                ?>
                <h3>KSh <?php echo number_format($pending_total, 0); ?></h3>
                <p>Pending Payments</p>
            </div>
        </div>
    </div>

    <div class="main-grid">
        <div>
            <!-- EARNINGS CHART -->
            <div class="card">
                <div class="card-title"><i class="fas fa-chart-bar"></i> Monthly Earnings (Last 6 Months)</div>
                <?php if (array_sum($monthly) === 0.0): ?>
                    <div class="empty-state"><i class="fas fa-chart-bar"></i><p>No earnings data yet. Complete trips to see your chart.</p></div>
                <?php else: ?>
                <div class="chart">
                    <?php foreach ($monthly as $label => $amount):
                        $pct = $max_monthly > 0 ? ($amount / $max_monthly * 100) : 0;
                    ?>
                    <div class="bar-col">
                        <div class="bar-fill" style="height:<?php echo max(4,$pct * 1.3); ?>px">
                            <span class="bar-tip">KSh <?php echo number_format($amount,0); ?></span>
                        </div>
                        <div class="bar-month"><?php echo substr($label,0,3); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- EARNINGS BY RIDE -->
            <div class="card">
                <div class="card-title"><i class="fas fa-list"></i> Earnings by Ride</div>
                <?php if (empty($ride_earnings)): ?>
                    <div class="empty-state"><i class="fas fa-car"></i><p>No rides posted yet.</p></div>
                <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Route</th><th>Date</th><th>Bookings</th><th>Earned</th><th>Pending</th></tr></thead>
                        <tbody>
                        <?php foreach ($ride_earnings as $re): $r = $re['ride']; ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars(($r['from']??'').' → '.($r['to']??'')); ?></strong></td>
                            <td><?php echo isset($r['date'])?date('M j, Y',strtotime($r['date'])):'—'; ?></td>
                            <td><?php echo $re['bookings']; ?> (<?php echo $re['paid']; ?> paid)</td>
                            <td style="color:#28a745;font-weight:700;">KSh <?php echo number_format($re['earned'],0); ?></td>
                            <td style="color:#856404;">KSh <?php echo number_format($re['pending'],0); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

            <!-- PASSENGER HISTORY -->
            <div class="card">
                <div class="card-title"><i class="fas fa-users"></i> Passenger History</div>
                <?php if (empty($driver_bookings)): ?>
                    <div class="empty-state"><i class="fas fa-users"></i><p>No passengers yet.</p></div>
                <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Passenger</th><th>Route</th><th>Date</th><th>Fare</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach (array_reverse($driver_bookings) as $b):
                            $paid = ($b['payment_status']??'unpaid')==='paid';
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($b['passenger']??''); ?></strong></td>
                            <td><?php echo htmlspecialchars(($b['from']??'').' → '.($b['to']??'')); ?></td>
                            <td><?php echo isset($b['date'])?date('M j',strtotime($b['date'])):'—'; ?></td>
                            <td>KSh <?php echo number_format((float)($b['price']??0),0); ?></td>
                            <td><span class="badge <?php echo $paid?'badge-paid':'badge-unpaid'; ?>"><?php echo $paid?'Paid':'Unpaid'; ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- SIDEBAR -->
        <div>
            <!-- RATING SUMMARY -->
            <div class="card">
                <div class="card-title"><i class="fas fa-star"></i> Your Rating</div>
                <div class="rating-big">
                    <div class="rating-num"><?php echo $avg_rating > 0 ? number_format($avg_rating,1) : '—'; ?></div>
                    <div class="rating-stars"><?php echo stars_html($avg_rating); ?></div>
                    <div class="rating-count"><?php echo count($my_ratings); ?> review<?php echo count($my_ratings)!==1?'s':''; ?></div>
                </div>
                <?php if (!empty($my_ratings)):
                    $star_counts = array_fill(1,5,0);
                    foreach ($my_ratings as $r) $star_counts[(int)($r['stars']??0)]++;
                    $max_sc = max($star_counts) ?: 1;
                ?>
                <div class="rating-bars">
                    <?php for ($s=5;$s>=1;$s--): ?>
                    <div class="rbar-row">
                        <span class="rbar-label"><?php echo $s; ?> <i class="fas fa-star" style="color:var(--accent);font-size:.7rem;"></i></span>
                        <div class="rbar-track"><div class="rbar-fill" style="width:<?php echo round($star_counts[$s]/$max_sc*100); ?>%"></div></div>
                        <span class="rbar-count"><?php echo $star_counts[$s]; ?></span>
                    </div>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- RECENT REVIEWS -->
            <div class="card">
                <div class="card-title"><i class="fas fa-comments"></i> Recent Reviews</div>
                <?php if (empty($my_ratings)): ?>
                    <div class="empty-state"><i class="fas fa-comment-slash"></i><p>No reviews yet.</p></div>
                <?php else: foreach (array_slice(array_reverse($my_ratings),0,5) as $r): ?>
                <div class="payment-item">
                    <div>
                        <div class="payment-name"><?php echo htmlspecialchars($r['passenger']??'Passenger'); ?></div>
                        <div><?php echo stars_html($r['stars']??0); ?></div>
                        <?php if (!empty($r['comment'])): ?>
                        <div style="font-size:.8rem;color:#666;margin-top:3px;font-style:italic;">"<?php echo htmlspecialchars(substr($r['comment'],0,80)); ?><?php echo strlen($r['comment'])>80?'…':''; ?>"</div>
                        <?php endif; ?>
                        <div class="payment-meta"><?php echo isset($r['created_at'])?date('M j, Y',strtotime($r['created_at'])):''; ?></div>
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>