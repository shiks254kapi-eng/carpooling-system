<?php
session_start();
require_once 'db_connect.php';
initializeSession();

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit(); }
if (isDriver())                   { header('Location: driver_dashboard.php'); exit(); }

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? '';

// Get this passenger's past bookings
$all_bookings = $_SESSION['bookings'] ?? [];
$my_bookings  = array_values(array_filter($all_bookings, fn($b) =>
    (string)($b['passenger_id'] ?? $b['user_id'] ?? '') === (string)$user_id
));

// Past = ride date is before today OR ride is completed
$past = array_values(array_filter($my_bookings, fn($b) =>
    ($b['status'] ?? '') !== 'cancelled' &&
    strtotime($b['date'] ?? '2099-01-01') < strtotime('today')
));

// Sort: most recent first
usort($past, fn($a,$b) => strtotime($b['date'] ?? '') <=> strtotime($a['date'] ?? ''));

// Stats
$total_rides  = count($past);
$paid_rides   = count(array_filter($past, fn($b) => ($b['payment_status']??'')==='paid'));
$total_spent  = array_sum(array_map(fn($b) => ($b['payment_status']??'')==='paid'?(float)($b['price']??0):0, $past));

// Unique drivers
$unique_drivers = count(array_unique(array_map(fn($b) => $b['driver'] ?? '', $past)));

// Ratings this user has submitted
$my_ratings = array_column(
    array_filter($_SESSION['ratings'] ?? [], fn($r) => (string)($r['passenger_id']??'') === (string)$user_id),
    null, 'booking_id'
);

// Monthly spending (last 6 months)
$monthly_spend = [];
for ($i=5;$i>=0;$i--) {
    $monthly_spend[date('M Y', strtotime("-$i months"))] = 0;
}
foreach ($past as $b) {
    if (($b['payment_status']??'') !== 'paid') continue;
    $mk = date('M Y', strtotime($b['date'] ?? ''));
    if (isset($monthly_spend[$mk])) $monthly_spend[$mk] += (float)($b['price']??0);
}
$max_spend = max($monthly_spend) ?: 1;

// Search
$search = trim($_GET['search'] ?? '');
$filtered = $past;
if ($search) {
    $filtered = array_values(array_filter($past, fn($b) =>
        stripos($b['driver'] ?? '', $search) !== false ||
        stripos(($b['from']??'').' '.($b['to']??''), $search) !== false
    ));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Ride History - Carpool Connect</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif; }
:root { --primary:#1a2a6c; --secondary:#b21f1f; --accent:#fdbb2d; --dark:#343a40; }
body { background:linear-gradient(135deg,#f8f9fa,#e9ecef); min-height:100vh; color:var(--dark); }

.navbar { background:linear-gradient(45deg,var(--primary),var(--secondary)); color:white; padding:1rem 2rem; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 10px rgba(0,0,0,.1); }
.logo { display:flex; align-items:center; gap:10px; font-size:1.5rem; font-weight:700; }
.logo i { color:var(--accent); }
.nav-links { display:flex; gap:2rem; align-items:center; }
.nav-links a { color:white; text-decoration:none; font-size:.9rem; display:flex; align-items:center; gap:5px; transition:color .2s; }
.nav-links a:hover,.nav-links a.active { color:var(--accent); font-weight:600; }
.user-menu { display:flex; align-items:center; gap:1rem; }
.avatar { width:38px; height:38px; border-radius:50%; background:var(--accent); display:flex; align-items:center; justify-content:center; font-weight:700; color:var(--primary); }
.role-badge { background:var(--accent); color:var(--primary); padding:.2rem .5rem; border-radius:12px; font-size:.7rem; font-weight:700; margin-left:.4rem; }
.logout-btn { background:rgba(255,255,255,.2); color:white; border:none; padding:7px 14px; border-radius:5px; cursor:pointer; display:flex; align-items:center; gap:5px; text-decoration:none; font-size:.85rem; }
.logout-btn:hover { background:rgba(255,255,255,.3); }

.container { max-width:950px; margin:0 auto; padding:2rem; }
.page-header { background:white; border-radius:15px; padding:1.4rem 1.8rem; margin-bottom:1.5rem; box-shadow:0 5px 15px rgba(0,0,0,.05); border-left:5px solid var(--accent); }
.page-header h1 { color:var(--primary); font-size:1.4rem; }
.page-header p { color:#888; font-size:.85rem; margin-top:3px; }

/* STATS */
.stats-row { display:grid; grid-template-columns:repeat(4,1fr); gap:1rem; margin-bottom:1.4rem; }
.stat-card { background:white; border-radius:12px; padding:1.1rem 1.2rem; box-shadow:0 3px 10px rgba(0,0,0,.06); display:flex; align-items:center; gap:.9rem; transition:transform .2s; }
.stat-card:hover { transform:translateY(-2px); }
.stat-icon { width:42px; height:42px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1rem; flex-shrink:0; }
.ic-blue   { background:rgba(26,42,108,.1);  color:var(--primary); }
.ic-green  { background:rgba(40,167,69,.1);  color:#28a745; }
.ic-yellow { background:rgba(253,187,45,.2); color:#856404; }
.ic-red    { background:rgba(220,53,69,.1);  color:#dc3545; }
.stat-info h3 { font-size:1.3rem; font-weight:800; color:var(--primary); }
.stat-info p  { color:#888; font-size:.75rem; }

/* LAYOUT */
.main-layout { display:grid; grid-template-columns:1fr 280px; gap:1.5rem; align-items:start; }

/* TOOLBAR */
.toolbar { display:flex; gap:.8rem; margin-bottom:1.1rem; }
.search-wrap { position:relative; flex:1; }
.search-wrap i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#bbb; }
.search-wrap input { width:100%; padding:10px 13px 10px 36px; border:1.5px solid #e5e5e5; border-radius:9px; font-family:inherit; font-size:.88rem; outline:none; background:white; transition:border-color .2s; }
.search-wrap input:focus { border-color:var(--primary); }

/* HISTORY CARDS */
.history-list { display:flex; flex-direction:column; gap:.9rem; }

.history-card { background:white; border-radius:13px; box-shadow:0 3px 10px rgba(0,0,0,.06); overflow:hidden; transition:transform .2s,box-shadow .2s; border-left:4px solid #28a745; }
.history-card:hover { transform:translateY(-2px); box-shadow:0 7px 20px rgba(0,0,0,.1); }
.history-card.not-paid { border-left-color:#ffc107; }

.hc-inner { display:grid; grid-template-columns:70px 1fr auto; }

.hc-date { background:#f8f9fa; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:.8rem .4rem; text-align:center; border-right:1px solid #f0f0f0; }
.hc-date .hc-month { font-size:.6rem; text-transform:uppercase; color:#aaa; letter-spacing:.6px; }
.hc-date .hc-day   { font-size:1.6rem; font-weight:800; color:var(--primary); line-height:1; }
.hc-date .hc-year  { font-size:.6rem; color:#bbb; }

.hc-body { padding:1rem 1.2rem; }
.hc-route { display:flex; align-items:center; gap:.5rem; margin-bottom:.4rem; }
.hc-route .place { font-size:.95rem; font-weight:800; color:var(--primary); }
.hc-route .arrow { color:#ddd; font-size:.8rem; }
.hc-meta { display:flex; gap:1rem; flex-wrap:wrap; }
.hm-item { display:flex; align-items:center; gap:4px; font-size:.78rem; color:#777; }
.hm-item i { color:var(--primary); width:12px; }

/* RATING DISPLAY / PROMPT */
.rating-row { margin-top:.5rem; display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; }
.stars-display i { font-size:.85rem; }
.rate-prompt { font-size:.78rem; color:var(--primary); font-weight:600; text-decoration:none; display:flex; align-items:center; gap:4px; background:#e8ecf8; padding:.2rem .6rem; border-radius:10px; }
.rate-prompt:hover { background:var(--primary); color:white; }

.hc-actions { display:flex; flex-direction:column; align-items:flex-end; justify-content:space-between; padding:.9rem .9rem .9rem .4rem; gap:.4rem; min-width:100px; }
.hc-price { font-size:1rem; font-weight:800; color:var(--primary); }
.pi-paid    { background:#d4edda; color:#155724; padding:.2rem .6rem; border-radius:12px; font-size:.72rem; font-weight:700; }
.pi-unpaid  { background:#fff3cd; color:#856404; padding:.2rem .6rem; border-radius:12px; font-size:.72rem; font-weight:700; }
.hc-btn { padding:5px 10px; border-radius:7px; border:none; font-family:inherit; font-size:.75rem; font-weight:700; cursor:pointer; transition:all .2s; text-decoration:none; display:flex; align-items:center; gap:4px; color:#555; background:#f5f5f5; }
.hc-btn:hover { background:#ddd; }

/* SIDEBAR */
.sidebar-card { background:white; border-radius:14px; padding:1.3rem; box-shadow:0 5px 15px rgba(0,0,0,.05); margin-bottom:1.2rem; }
.sidebar-title { font-size:.9rem; font-weight:700; color:var(--primary); margin-bottom:1rem; display:flex; align-items:center; gap:7px; padding-bottom:.6rem; border-bottom:1px solid #eee; }

/* SPENDING CHART */
.spend-chart { display:flex; align-items:flex-end; gap:5px; height:90px; padding-top:8px; }
.spend-col { flex:1; display:flex; flex-direction:column; align-items:center; gap:3px; }
.spend-bar { width:100%; border-radius:4px 4px 0 0; background:linear-gradient(180deg,var(--primary),#2d4a9e); min-height:3px; }
.spend-label { font-size:.58rem; color:#bbb; }

/* TOP DRIVERS */
.driver-row { display:flex; align-items:center; gap:10px; padding:.55rem 0; border-bottom:1px solid #f5f5f5; }
.driver-row:last-child { border:none; }
.driver-av { width:32px; height:32px; border-radius:50%; background:linear-gradient(135deg,var(--primary),var(--secondary)); color:white; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:.8rem; flex-shrink:0; }
.driver-name { font-size:.85rem; font-weight:600; color:#333; }
.driver-trips { font-size:.72rem; color:#aaa; }
.driver-spend { font-size:.82rem; font-weight:700; color:var(--primary); margin-left:auto; }

/* EMPTY */
.empty-state { text-align:center; padding:3rem 2rem; background:white; border-radius:14px; box-shadow:0 3px 12px rgba(0,0,0,.05); }
.empty-state i { font-size:3rem; color:#ddd; display:block; margin-bottom:1rem; }
.empty-state h3 { color:var(--primary); margin-bottom:.5rem; }
.empty-state p  { color:#aaa; margin-bottom:1.5rem; }
.btn-search { display:inline-flex; align-items:center; gap:6px; padding:10px 20px; background:var(--primary); color:white; border-radius:9px; text-decoration:none; font-weight:700; font-size:.88rem; }

@media(max-width:750px) {
    .main-layout { grid-template-columns:1fr; }
    .stats-row   { grid-template-columns:1fr 1fr; }
    .hc-inner    { grid-template-columns:60px 1fr; }
    .hc-actions  { display:none; }
    .navbar { flex-direction:column; gap:1rem; }
    .nav-links { gap:1rem; flex-wrap:wrap; }
}
</style>
</head>
<body>

<nav class="navbar">
    <div class="logo"><i class="fas fa-car"></i><span>Carpool Connect</span></div>
    <div class="nav-links">
        <a href="passenger_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="search_rides.php"><i class="fas fa-search"></i> Book Ride</a>
        <a href="pending_rides.php"><i class="fas fa-clock"></i> My Bookings</a>
        <a href="my_rides.php" class="active"><i class="fas fa-history"></i> Ride History</a>
        <a href="notifications.php"><i class="fas fa-bell"></i> Notifications</a>
        <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
    </div>
    <div class="user-menu">
        <div class="avatar"><?php echo strtoupper(substr($user_name,0,1)); ?></div>
        <div>
            <span style="color:white;">Hello, <?php echo htmlspecialchars($user_name); ?>!</span>
            <span class="role-badge">Passenger</span>
        </div>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</nav>

<div class="container">

    <div class="page-header">
        <h1><i class="fas fa-history" style="color:var(--accent);margin-right:8px;"></i>Ride History</h1>
        <p>All your completed past rides and spending summary.</p>
    </div>

    <!-- STATS -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-icon ic-blue"><i class="fas fa-route"></i></div>
            <div class="stat-info"><h3><?php echo $total_rides; ?></h3><p>Total Rides</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon ic-green"><i class="fas fa-wallet"></i></div>
            <div class="stat-info"><h3>KSh <?php echo number_format($total_spent,0); ?></h3><p>Total Spent</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon ic-yellow"><i class="fas fa-user-friends"></i></div>
            <div class="stat-info"><h3><?php echo $unique_drivers; ?></h3><p>Unique Drivers</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon ic-green"><i class="fas fa-star"></i></div>
            <div class="stat-info"><h3><?php echo count($my_ratings); ?></h3><p>Ratings Given</p></div>
        </div>
    </div>

    <?php if (empty($past)): ?>
    <div class="empty-state">
        <i class="fas fa-history"></i>
        <h3>No ride history yet</h3>
        <p>Your completed rides will appear here after your trips.</p>
        <a href="search_rides.php" class="btn-search"><i class="fas fa-search"></i> Find a Ride</a>
    </div>
    <?php else: ?>

    <div class="main-layout">
        <!-- LEFT: RIDE LIST -->
        <div>
            <div class="toolbar">
                <div class="search-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search driver or route…" oninput="liveSearch()">
                </div>
            </div>

            <div class="history-list" id="historyList">
                <?php foreach ($filtered as $b):
                    $bid      = $b['id'] ?? '';
                    $is_paid  = ($b['payment_status'] ?? '') === 'paid';
                    $rated    = isset($my_ratings[$bid]);
                    $ride_ts  = strtotime($b['date'] ?? '');
                    $search_str = strtolower(($b['driver']??'').' '.($b['from']??'').' '.($b['to']??''));
                ?>
                <div class="history-card <?php echo $is_paid?'':'not-paid'; ?>" data-search="<?php echo htmlspecialchars($search_str); ?>">
                    <div class="hc-inner">
                        <!-- DATE -->
                        <div class="hc-date">
                            <div class="hc-month"><?php echo date('M',$ride_ts); ?></div>
                            <div class="hc-day"><?php echo date('j',$ride_ts); ?></div>
                            <div class="hc-year"><?php echo date('Y',$ride_ts); ?></div>
                        </div>
                        <!-- BODY -->
                        <div class="hc-body">
                            <div class="hc-route">
                                <span class="place"><?php echo htmlspecialchars($b['from']??''); ?></span>
                                <span class="arrow"><i class="fas fa-long-arrow-alt-right"></i></span>
                                <span class="place"><?php echo htmlspecialchars($b['to']??''); ?></span>
                            </div>
                            <div class="hc-meta">
                                <div class="hm-item"><i class="fas fa-user"></i><?php echo htmlspecialchars($b['driver']??'—'); ?></div>
                                <div class="hm-item"><i class="far fa-clock"></i><?php echo isset($b['time'])?date('g:i A',strtotime($b['time'])):'—'; ?></div>
                                <div class="hm-item"><i class="fas fa-car"></i><?php echo htmlspecialchars(($b['car']??'—').' '.($b['car_plate']??'')); ?></div>
                            </div>
                            <div class="rating-row">
                                <?php if ($rated): ?>
                                    <?php $stars = (int)($my_ratings[$bid]['stars'] ?? 0);
                                          for ($i=1;$i<=5;$i++) echo '<i class="'.($i<=$stars?'fas':'far').' fa-star stars-display" style="color:'.($i<=$stars?'#fdbb2d':'#ddd').';font-size:.85rem;"></i>';
                                    ?>
                                    <span style="font-size:.75rem;color:#aaa;margin-left:4px;">You rated this ride</span>
                                <?php elseif ($is_paid): ?>
                                    <a href="ratings.php" class="rate-prompt"><i class="fas fa-star"></i> Rate this ride</a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <!-- ACTIONS -->
                        <div class="hc-actions">
                            <div>
                                <div class="hc-price">KSh <?php echo number_format((float)($b['price']??0),0); ?></div>
                                <div style="margin-top:4px;">
                                    <?php if ($is_paid): ?>
                                        <span class="pi-paid"><i class="fas fa-check-circle" style="font-size:.65rem;"></i> Paid</span>
                                    <?php else: ?>
                                        <span class="pi-unpaid"><i class="fas fa-clock" style="font-size:.65rem;"></i> Unpaid</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div style="display:flex;flex-direction:column;gap:.3rem;">
                                <a href="booking_receipt.php?id=<?php echo urlencode($bid); ?>" class="hc-btn">
                                    <i class="fas fa-receipt"></i> Receipt
                                </a>
                                <?php if (!$rated && $is_paid): ?>
                                <a href="ratings.php" class="hc-btn" style="background:#e8ecf8;color:var(--primary);">
                                    <i class="fas fa-star"></i> Rate
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if (empty($filtered) && !empty($past)): ?>
                <div class="empty-state" style="margin-top:.5rem;">
                    <i class="fas fa-search"></i>
                    <h3>No rides match</h3>
                    <p>Try a different search term.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- SIDEBAR -->
        <div>
            <!-- SPENDING CHART -->
            <div class="sidebar-card">
                <div class="sidebar-title"><i class="fas fa-chart-bar"></i> Monthly Spending</div>
                <div class="spend-chart">
                    <?php foreach ($monthly_spend as $label => $amt):
                        $h = $max_spend > 0 ? round(($amt / $max_spend) * 80) : 0;
                    ?>
                    <div class="spend-col">
                        <div class="spend-bar" style="height:<?php echo max(3,$h); ?>px;"
                             title="KSh <?php echo number_format($amt,0); ?>"></div>
                        <div class="spend-label"><?php echo substr($label,0,3); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div style="text-align:center;margin-top:.6rem;font-size:.75rem;color:#aaa;">
                    Total last 6 months: <strong style="color:var(--primary);">KSh <?php echo number_format(array_sum($monthly_spend),0); ?></strong>
                </div>
            </div>

            <!-- FAVOURITE DRIVERS -->
            <?php
            $driver_tallies = [];
            foreach ($past as $b) {
                $dn = $b['driver'] ?? 'Unknown';
                if (!isset($driver_tallies[$dn])) $driver_tallies[$dn] = ['trips'=>0,'spent'=>0];
                $driver_tallies[$dn]['trips']++;
                $driver_tallies[$dn]['spent'] += (float)($b['price']??0);
            }
            arsort($driver_tallies);
            $top_drivers = array_slice($driver_tallies, 0, 4, true);
            ?>
            <?php if (!empty($top_drivers)): ?>
            <div class="sidebar-card">
                <div class="sidebar-title"><i class="fas fa-heart"></i> Favourite Drivers</div>
                <?php foreach ($top_drivers as $name => $info): ?>
                <div class="driver-row">
                    <div class="driver-av"><?php echo strtoupper(substr($name,0,1)); ?></div>
                    <div>
                        <div class="driver-name"><?php echo htmlspecialchars($name); ?></div>
                        <div class="driver-trips"><?php echo $info['trips']; ?> ride<?php echo $info['trips']!=1?'s':''; ?></div>
                    </div>
                    <div class="driver-spend">KSh <?php echo number_format($info['spent'],0); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- QUICK LINKS -->
            <div class="sidebar-card">
                <div class="sidebar-title"><i class="fas fa-bolt"></i> Quick Actions</div>
                <div style="display:flex;flex-direction:column;gap:.6rem;">
                    <a href="search_rides.php" style="display:flex;align-items:center;gap:8px;padding:.7rem .9rem;background:#f0f2fa;border-radius:9px;text-decoration:none;color:var(--primary);font-weight:600;font-size:.85rem;">
                        <i class="fas fa-search"></i> Book a New Ride
                    </a>
                    <a href="ratings.php" style="display:flex;align-items:center;gap:8px;padding:.7rem .9rem;background:#f0f2fa;border-radius:9px;text-decoration:none;color:var(--primary);font-weight:600;font-size:.85rem;">
                        <i class="fas fa-star"></i> Rate a Driver
                    </a>
                    <a href="pending_rides.php" style="display:flex;align-items:center;gap:8px;padding:.7rem .9rem;background:#f0f2fa;border-radius:9px;text-decoration:none;color:var(--primary);font-weight:600;font-size:.85rem;">
                        <i class="fas fa-clock"></i> Upcoming Bookings
                    </a>
                </div>
            </div>
        </div>
    </div>

    <?php endif; ?>
</div>

<script>
function liveSearch() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('.history-card').forEach(card => {
        const s = card.dataset.search || '';
        card.style.display = (!q || s.includes(q)) ? '' : 'none';
    });
}
</script>
</body>
</html>