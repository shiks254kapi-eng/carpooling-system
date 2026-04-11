<?php
session_start();
require_once 'db_connect.php';
initializeSession();

if (!isset($_SESSION['user_id']))  { header('Location: login.php'); exit(); }
if (isPassenger())                 { header('Location: passenger_dashboard.php'); exit(); }

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? '';

// ── Flash message from redirects ─────────────────────────────────────────────
$flash = '';
if (isset($_GET['msg'])) {
    $flash_map = [
        'updated'  => ['ok',  'Ride updated successfully.'],
        'deleted'  => ['ok',  'Ride deleted.'],
        'added'    => ['ok',  'New ride posted!'],
    ];
    $flash = $flash_map[$_GET['msg']] ?? '';
}

// ── DELETE a ride ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_ride'])) {
    $del_id = (int)$_POST['ride_id'];
    $_SESSION['available_rides'] = array_values(
        array_filter($_SESSION['available_rides'], fn($r) => $r['id'] != $del_id)
    );
    // Also cancel related bookings
    foreach ($_SESSION['bookings'] as &$b) {
        if (($b['ride_id'] ?? '') == $del_id && ($b['status'] ?? '') !== 'cancelled') {
            $b['status'] = 'cancelled';
            $b['cancelled_at'] = date('Y-m-d H:i:s');
            $b['cancel_reason'] = 'Driver removed the ride';
        }
    }
    unset($b);
    header('Location: manage_rides.php?msg=deleted');
    exit();
}

// ── TOGGLE ride status (active / full / cancelled) ────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    $tog_id  = (int)$_POST['ride_id'];
    $new_st  = $_POST['new_status'] ?? 'active';
    foreach ($_SESSION['available_rides'] as &$r) {
        if ($r['id'] == $tog_id) { $r['status'] = $new_st; break; }
    }
    unset($r);
    header('Location: manage_rides.php');
    exit();
}

// ── Gather driver's rides ─────────────────────────────────────────────────────
$all_rides = $_SESSION['available_rides'] ?? [];
$my_rides  = array_values(array_filter($all_rides, fn($r) =>
    (string)($r['driver_id'] ?? '') === (string)$user_id || ($r['driver'] ?? '') === $user_name
));

// Sort: upcoming first
usort($my_rides, fn($a,$b) => strtotime($a['date']??'') <=> strtotime($b['date']??''));

// Stats
$total_rides    = count($my_rides);
$upcoming_rides = count(array_filter($my_rides, fn($r) => strtotime($r['date']??'') >= strtotime('today')));
$past_rides     = $total_rides - $upcoming_rides;

// Per-ride booking counts
$booking_counts = [];
foreach ($_SESSION['bookings'] ?? [] as $b) {
    $rid = $b['ride_id'] ?? '';
    if (!isset($booking_counts[$rid])) $booking_counts[$rid] = ['total'=>0,'paid'=>0];
    $booking_counts[$rid]['total']++;
    if (($b['payment_status'] ?? '') === 'paid') $booking_counts[$rid]['paid']++;
}

// Filter
$filter = $_GET['filter'] ?? 'all';

// Search
$search = trim($_GET['search'] ?? '');
$filtered = $my_rides;
if ($filter === 'upcoming') $filtered = array_filter($filtered, fn($r) => strtotime($r['date']??'') >= strtotime('today'));
if ($filter === 'past')     $filtered = array_filter($filtered, fn($r) => strtotime($r['date']??'') <  strtotime('today'));
if ($search) $filtered = array_filter($filtered, fn($r) =>
    stripos($r['from']??'','') !== false ||
    stripos(($r['from']??'').' '.($r['to']??''), $search) !== false
);
$filtered = array_values($filtered);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Manage Rides - Carpool Connect</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif; }
:root { --primary:#1a2a6c; --secondary:#b21f1f; --accent:#fdbb2d; --dark:#343a40; }
body { background:linear-gradient(135deg,#f8f9fa,#e9ecef); min-height:100vh; color:var(--dark); }

/* NAV */
.navbar { background:linear-gradient(45deg,var(--primary),var(--secondary)); color:white; padding:1rem 2rem; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 10px rgba(0,0,0,.1); }
.logo { display:flex; align-items:center; gap:10px; font-size:1.5rem; font-weight:700; }
.logo i { color:var(--accent); }
.nav-links { display:flex; gap:2rem; align-items:center; }
.nav-links a { color:white; text-decoration:none; font-size:.9rem; display:flex; align-items:center; gap:5px; transition:color .2s; }
.nav-links a:hover,.nav-links a.active { color:var(--accent); font-weight:600; }
.user-menu { display:flex; align-items:center; gap:1rem; }
.avatar { width:38px; height:38px; border-radius:50%; background:var(--accent); display:flex; align-items:center; justify-content:center; font-weight:700; color:var(--primary); font-size:.9rem; }
.role-badge { background:var(--accent); color:var(--primary); padding:.2rem .5rem; border-radius:12px; font-size:.7rem; font-weight:700; margin-left:.4rem; }
.logout-btn { background:rgba(255,255,255,.2); color:white; border:none; padding:7px 14px; border-radius:5px; cursor:pointer; display:flex; align-items:center; gap:5px; text-decoration:none; font-size:.85rem; transition:background .2s; }
.logout-btn:hover { background:rgba(255,255,255,.3); }

/* PAGE */
.container { max-width:1100px; margin:0 auto; padding:2rem; }
.page-header { background:white; border-radius:15px; padding:1.4rem 1.8rem; margin-bottom:1.5rem; box-shadow:0 5px 15px rgba(0,0,0,.05); border-left:5px solid var(--accent); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; }
.page-header h1 { color:var(--primary); font-size:1.4rem; }
.page-header p { color:#888; font-size:.85rem; margin-top:3px; }
.btn-add { padding:10px 20px; background:linear-gradient(135deg,var(--primary),#2d4a9e); color:white; border:none; border-radius:9px; font-family:inherit; font-size:.9rem; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:7px; text-decoration:none; transition:all .2s; box-shadow:0 4px 12px rgba(26,42,108,.25); }
.btn-add:hover { transform:translateY(-1px); box-shadow:0 6px 18px rgba(26,42,108,.3); }

/* FLASH */
.flash { padding:10px 16px; border-radius:9px; margin-bottom:1.2rem; display:flex; align-items:center; gap:8px; font-size:.88rem; font-weight:600; }
.flash-ok { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }

/* STATS */
.stats-row { display:grid; grid-template-columns:repeat(3,1fr); gap:1.2rem; margin-bottom:1.5rem; }
.stat-card { background:white; border-radius:12px; padding:1.2rem 1.5rem; box-shadow:0 3px 10px rgba(0,0,0,.06); display:flex; align-items:center; gap:1rem; transition:transform .2s; }
.stat-card:hover { transform:translateY(-3px); }
.stat-icon { width:48px; height:48px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.2rem; flex-shrink:0; }
.ic-blue   { background:rgba(26,42,108,.1);  color:var(--primary); }
.ic-green  { background:rgba(40,167,69,.1);  color:#28a745; }
.ic-yellow { background:rgba(253,187,45,.2); color:#856404; }
.stat-info h3 { font-size:1.5rem; font-weight:800; color:var(--primary); }
.stat-info p  { color:#888; font-size:.82rem; }

/* TOOLBAR */
.toolbar { display:flex; gap:.8rem; margin-bottom:1.2rem; flex-wrap:wrap; align-items:center; }
.search-wrap { position:relative; flex:1; min-width:200px; }
.search-wrap i { position:absolute; left:13px; top:50%; transform:translateY(-50%); color:#bbb; font-size:.9rem; }
.search-wrap input { width:100%; padding:10px 13px 10px 38px; border:1.5px solid #e5e5e5; border-radius:9px; font-family:inherit; font-size:.88rem; outline:none; background:white; transition:border-color .2s; }
.search-wrap input:focus { border-color:var(--primary); }
.filter-tabs { display:flex; gap:4px; background:white; padding:4px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,.06); }
.filter-tab { padding:7px 16px; border:none; background:none; border-radius:7px; font-family:inherit; font-size:.82rem; font-weight:600; color:#888; cursor:pointer; transition:all .2s; white-space:nowrap; }
.filter-tab:hover { color:var(--primary); }
.filter-tab.active { background:var(--primary); color:white; }

/* RIDE CARDS */
.rides-grid { display:flex; flex-direction:column; gap:1rem; }

.ride-card { background:white; border-radius:14px; box-shadow:0 3px 12px rgba(0,0,0,.06); overflow:hidden; transition:transform .2s,box-shadow .2s; border:1.5px solid transparent; }
.ride-card:hover { transform:translateY(-2px); box-shadow:0 8px 25px rgba(0,0,0,.1); border-color:#e8ecf8; }
.ride-card.past-ride { opacity:.75; }

.ride-card-inner { display:grid; grid-template-columns:auto 1fr auto; gap:0; }

/* LEFT: date strip */
.ride-date-strip { width:72px; background:linear-gradient(180deg,var(--primary),#2d4a9e); color:white; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:1.2rem .5rem; text-align:center; flex-shrink:0; }
.ride-date-strip .month { font-size:.65rem; text-transform:uppercase; letter-spacing:.8px; opacity:.8; }
.ride-date-strip .day   { font-size:2rem; font-weight:800; line-height:1; }
.ride-date-strip .year  { font-size:.65rem; opacity:.7; margin-top:2px; }
.ride-card.past-ride .ride-date-strip { background:linear-gradient(180deg,#888,#aaa); }

/* CENTRE: main info */
.ride-main { padding:1.2rem 1.5rem; }
.ride-route { display:flex; align-items:center; gap:.6rem; margin-bottom:.7rem; }
.ride-route .place { font-size:1.05rem; font-weight:800; color:var(--primary); }
.ride-route .arrow { color:#ddd; font-size:.9rem; }
.ride-time-row { display:flex; gap:1.5rem; flex-wrap:wrap; margin-bottom:.8rem; }
.ride-meta-item { display:flex; align-items:center; gap:5px; font-size:.82rem; color:#666; }
.ride-meta-item i { color:var(--primary); width:14px; }

/* BOOKING PROGRESS */
.booking-bar-wrap { margin-top:.5rem; }
.booking-bar-label { display:flex; justify-content:space-between; font-size:.75rem; color:#aaa; margin-bottom:3px; }
.booking-bar-track { height:6px; background:#eee; border-radius:3px; overflow:hidden; }
.booking-bar-fill  { height:100%; border-radius:3px; background:linear-gradient(90deg,#28a745,#20c997); transition:width .5s; }

/* RIGHT: actions */
.ride-actions { padding:1.2rem 1.2rem 1.2rem .5rem; display:flex; flex-direction:column; align-items:flex-end; justify-content:space-between; gap:.6rem; min-width:130px; }
.price-badge { background:linear-gradient(135deg,var(--accent),#f0a500); color:#333; padding:.35rem .9rem; border-radius:20px; font-weight:800; font-size:.95rem; }
.status-pill { padding:.25rem .7rem; border-radius:20px; font-size:.72rem; font-weight:700; }
.sp-upcoming  { background:#e8ecf8; color:var(--primary); }
.sp-today     { background:#fff3cd; color:#856404; }
.sp-past      { background:#f0f0f0; color:#888; }
.sp-full      { background:#f8d7da; color:#721c24; }

.action-btns { display:flex; gap:.4rem; }
.action-btn { width:34px; height:34px; border-radius:8px; border:none; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:.85rem; transition:all .2s; }
.ab-edit   { background:#e8ecf8; color:var(--primary); }
.ab-edit:hover   { background:var(--primary); color:white; }
.ab-view   { background:#e8f5e9; color:#28a745; }
.ab-view:hover   { background:#28a745; color:white; }
.ab-delete { background:#fef2f2; color:#dc3545; }
.ab-delete:hover { background:#dc3545; color:white; }

/* EXPANDED BOOKINGS ROW */
.bookings-row { border-top:1px solid #f0f0f0; padding:1rem 1.5rem; display:none; background:#fafafa; }
.bookings-row.open { display:block; }
.bookings-row h4 { font-size:.82rem; font-weight:700; color:var(--primary); margin-bottom:.7rem; text-transform:uppercase; letter-spacing:.5px; }
.mini-booking { display:flex; justify-content:space-between; align-items:center; padding:.5rem .8rem; background:white; border-radius:8px; margin-bottom:.4rem; font-size:.83rem; border:1px solid #eee; }
.mini-booking:last-child { margin-bottom:0; }
.mb-name { font-weight:600; color:#333; }
.mb-status { padding:.2rem .6rem; border-radius:12px; font-size:.72rem; font-weight:700; }
.mb-paid   { background:#d4edda; color:#155724; }
.mb-unpaid { background:#fff3cd; color:#856404; }
.mb-cancelled { background:#f8d7da; color:#721c24; }
.no-bookings-msg { font-size:.83rem; color:#aaa; text-align:center; padding:.5rem; }

/* EMPTY STATE */
.empty-state { text-align:center; padding:4rem 2rem; background:white; border-radius:14px; box-shadow:0 3px 12px rgba(0,0,0,.05); }
.empty-state i { font-size:3.5rem; color:#ddd; display:block; margin-bottom:1rem; }
.empty-state h3 { color:var(--primary); margin-bottom:.5rem; }
.empty-state p  { color:#aaa; margin-bottom:1.5rem; }

@media(max-width:700px) {
    .stats-row { grid-template-columns:1fr; }
    .ride-card-inner { grid-template-columns:1fr; }
    .ride-date-strip { flex-direction:row; justify-content:flex-start; gap:.8rem; width:100%; padding:1rem 1.2rem; }
    .ride-date-strip .day { font-size:1.3rem; }
    .ride-actions { flex-direction:row; align-items:center; padding:0 1.2rem 1rem; }
    .navbar { flex-direction:column; gap:1rem; }
    .nav-links { gap:1rem; flex-wrap:wrap; }
}
</style>
</head>
<body>

<nav class="navbar">
    <div class="logo"><i class="fas fa-car"></i><span>Carpool Connect</span></div>
    <div class="nav-links">
        <a href="driver_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="add_ride.php"><i class="fas fa-car-side"></i> Add Ride</a>
        <a href="manage_rides.php" class="active"><i class="fas fa-route"></i> My Rides</a>
        <a href="driver_bookings.php"><i class="fas fa-users"></i> Bookings</a>
        <a href="earnings.php"><i class="fas fa-money-bill-wave"></i> Earnings</a>
        <a href="driver_reviews.php"><i class="fas fa-star"></i> My Reviews</a>
    </div>
    <div class="user-menu">
        <div class="avatar"><?php echo strtoupper(substr($user_name,0,1)); ?></div>
        <div>
            <span style="color:white;"><?php echo htmlspecialchars($user_name); ?></span>
            <span class="role-badge">Driver</span>
        </div>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</nav>

<div class="container">

    <div class="page-header">
        <div>
            <h1><i class="fas fa-route" style="color:var(--accent);margin-right:8px;"></i>Manage My Rides</h1>
            <p>View, edit and track all your posted rides in one place.</p>
        </div>
        <a href="add_ride.php" class="btn-add"><i class="fas fa-plus"></i> Post New Ride</a>
    </div>

    <?php if ($flash): ?>
    <div class="flash flash-ok"><i class="fas fa-check-circle"></i><?php echo htmlspecialchars($flash[1]); ?></div>
    <?php endif; ?>

    <!-- STATS -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-icon ic-blue"><i class="fas fa-car-side"></i></div>
            <div class="stat-info"><h3><?php echo $total_rides; ?></h3><p>Total Rides Posted</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon ic-green"><i class="fas fa-calendar-check"></i></div>
            <div class="stat-info"><h3><?php echo $upcoming_rides; ?></h3><p>Upcoming Rides</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon ic-yellow"><i class="fas fa-history"></i></div>
            <div class="stat-info"><h3><?php echo $past_rides; ?></h3><p>Past Rides</p></div>
        </div>
    </div>

    <!-- TOOLBAR -->
    <div class="toolbar">
        <div class="search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Search by route…" oninput="filterRides()" value="<?php echo htmlspecialchars($search); ?>">
        </div>
        <div class="filter-tabs">
            <button class="filter-tab <?php echo $filter==='all'     ?'active':''; ?>" onclick="setFilter('all',this)">All (<?php echo $total_rides; ?>)</button>
            <button class="filter-tab <?php echo $filter==='upcoming'?'active':''; ?>" onclick="setFilter('upcoming',this)">Upcoming (<?php echo $upcoming_rides; ?>)</button>
            <button class="filter-tab <?php echo $filter==='past'    ?'active':''; ?>" onclick="setFilter('past',this)">Past (<?php echo $past_rides; ?>)</button>
        </div>
    </div>

    <!-- RIDES LIST -->
    <?php if (empty($my_rides)): ?>
    <div class="empty-state">
        <i class="fas fa-car"></i>
        <h3>No rides posted yet</h3>
        <p>Start by posting your first ride to connect with passengers going your way.</p>
        <a href="add_ride.php" class="btn-add" style="display:inline-flex;"><i class="fas fa-plus"></i> Post Your First Ride</a>
    </div>
    <?php else: ?>

    <div class="rides-grid" id="ridesGrid">
        <?php foreach ($filtered as $ride):
            $rid        = $ride['id'];
            $ride_ts    = strtotime($ride['date'] ?? '');
            $today_ts   = strtotime('today');
            $tomorrow_ts= strtotime('tomorrow');
            $is_past    = $ride_ts < $today_ts;
            $is_today   = $ride_ts >= $today_ts && $ride_ts < $tomorrow_ts;
            $bc         = $booking_counts[$rid] ?? ['total'=>0,'paid'=>0];
            $max_seats  = (int)($ride['seats'] ?? 1) + $bc['total'];
            $booked_pct = $max_seats > 0 ? round($bc['total'] / $max_seats * 100) : 0;

            if ($is_past)       $status_class = 'sp-past';
            elseif ($is_today)  $status_class = 'sp-today';
            elseif ((int)($ride['seats'] ?? 1) === 0) $status_class = 'sp-full';
            else                $status_class = 'sp-upcoming';

            $status_label = $is_past ? 'Past' : ($is_today ? 'Today' : ((int)($ride['seats']??1)===0 ? 'Full' : 'Upcoming'));

            // Bookings for this ride
            $ride_bookings = array_values(array_filter($_SESSION['bookings'] ?? [], fn($b) => ($b['ride_id']??'') == $rid));
        ?>
        <div class="ride-card <?php echo $is_past ? 'past-ride' : ''; ?>"
             data-route="<?php echo strtolower(($ride['from']??'').' '.($ride['to']??'')); ?>"
             data-filter="<?php echo $is_past ? 'past' : 'upcoming'; ?>">

            <div class="ride-card-inner">
                <!-- DATE STRIP -->
                <div class="ride-date-strip">
                    <div class="month"><?php echo isset($ride['date']) ? date('M', $ride_ts) : '—'; ?></div>
                    <div class="day"><?php echo isset($ride['date'])   ? date('j', $ride_ts) : '—'; ?></div>
                    <div class="year"><?php echo isset($ride['date'])  ? date('Y', $ride_ts) : ''; ?></div>
                </div>

                <!-- MAIN INFO -->
                <div class="ride-main">
                    <div class="ride-route">
                        <span class="place"><?php echo htmlspecialchars($ride['from'] ?? ''); ?></span>
                        <span class="arrow"><i class="fas fa-long-arrow-alt-right"></i></span>
                        <span class="place"><?php echo htmlspecialchars($ride['to'] ?? ''); ?></span>
                    </div>
                    <div class="ride-time-row">
                        <div class="ride-meta-item">
                            <i class="far fa-clock"></i>
                            <?php echo isset($ride['time']) ? date('g:i A', strtotime($ride['time'])) : '—'; ?>
                        </div>
                        <div class="ride-meta-item">
                            <i class="fas fa-users"></i>
                            <?php echo (int)($ride['seats'] ?? 0); ?> seat<?php echo ($ride['seats']??0)!=1?'s':''; ?> left
                        </div>
                        <div class="ride-meta-item">
                            <i class="fas fa-car"></i>
                            <?php echo htmlspecialchars(($ride['car']??'N/A').' · '.($ride['car_plate']??'')); ?>
                        </div>
                        <div class="ride-meta-item">
                            <i class="fas fa-ticket-alt"></i>
                            <?php echo $bc['total']; ?> booking<?php echo $bc['total']!=1?'s':''; ?>
                            <?php if ($bc['paid']): ?>
                            <span style="color:#28a745;">(<?php echo $bc['paid']; ?> paid)</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($bc['total'] > 0): ?>
                    <div class="booking-bar-wrap">
                        <div class="booking-bar-label">
                            <span>Seats booked</span>
                            <span><?php echo $bc['total']; ?> / <?php echo $max_seats; ?></span>
                        </div>
                        <div class="booking-bar-track">
                            <div class="booking-bar-fill" style="width:<?php echo $booked_pct; ?>%"></div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- ACTIONS -->
                <div class="ride-actions">
                    <div style="display:flex;flex-direction:column;align-items:flex-end;gap:.4rem;">
                        <span class="price-badge">KSh <?php echo number_format((float)($ride['price']??0),0); ?></span>
                        <span class="status-pill <?php echo $status_class; ?>"><?php echo $status_label; ?></span>
                    </div>
                    <div class="action-btns">
                        <a href="edit_ride.php?id=<?php echo $rid; ?>" class="action-btn ab-edit" title="Edit ride">
                            <i class="fas fa-edit"></i>
                        </a>
                        <?php if ($bc['total'] > 0): ?>
                        <button class="action-btn ab-view" title="View bookings" onclick="toggleBookings(<?php echo $rid; ?>,this)">
                            <i class="fas fa-users"></i>
                        </button>
                        <?php endif; ?>
                        <?php if (!$is_past): ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this ride? All related bookings will be cancelled.')">
                            <input type="hidden" name="ride_id" value="<?php echo $rid; ?>">
                            <button type="submit" name="delete_ride" class="action-btn ab-delete" title="Delete ride">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- EXPANDABLE BOOKINGS -->
            <?php if ($bc['total'] > 0): ?>
            <div class="bookings-row" id="bookings-<?php echo $rid; ?>">
                <h4><i class="fas fa-users"></i> Passengers (<?php echo count($ride_bookings); ?>)</h4>
                <?php if (empty($ride_bookings)): ?>
                    <div class="no-bookings-msg">No booking details found.</div>
                <?php else: foreach ($ride_bookings as $bk):
                    $bk_status = $bk['status'] ?? 'active';
                    $bk_paid   = ($bk['payment_status'] ?? '') === 'paid';
                ?>
                <div class="mini-booking">
                    <div>
                        <div class="mb-name">
                            <i class="fas fa-user" style="color:var(--primary);font-size:.8rem;margin-right:4px;"></i>
                            <?php echo htmlspecialchars($bk['passenger'] ?? 'Passenger'); ?>
                        </div>
                        <div style="font-size:.75rem;color:#aaa;margin-top:2px;">
                            Booked <?php echo isset($bk['booked_at']) ? date('M j', strtotime($bk['booked_at'])) : ''; ?>
                            · KSh <?php echo number_format((float)($bk['price']??0),0); ?>
                        </div>
                    </div>
                    <div style="display:flex;gap:.4rem;align-items:center;">
                        <?php if ($bk_status === 'cancelled'): ?>
                            <span class="mb-status mb-cancelled">Cancelled</span>
                        <?php elseif ($bk_paid): ?>
                            <span class="mb-status mb-paid"><i class="fas fa-check" style="font-size:.65rem;"></i> Paid</span>
                        <?php else: ?>
                            <span class="mb-status mb-unpaid">Unpaid</span>
                        <?php endif; ?>
                        <a href="ride_status.php?id=<?php echo urlencode($bk['id']??''); ?>" style="color:var(--primary);font-size:.8rem;" title="View status">
                            <i class="fas fa-external-link-alt"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>
            <?php endif; ?>

        </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($filtered) && !empty($my_rides)): ?>
    <div class="empty-state" style="margin-top:1rem;">
        <i class="fas fa-search"></i>
        <h3>No rides match your filter</h3>
        <p>Try a different search term or filter.</p>
    </div>
    <?php endif; ?>

    <?php endif; ?>
</div>

<script>
let currentFilter = '<?php echo $filter; ?>';

function setFilter(f, btn) {
    currentFilter = f;
    document.querySelectorAll('.filter-tab').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    filterRides();
}

function filterRides() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('.ride-card').forEach(card => {
        const route  = card.dataset.route || '';
        const filter = card.dataset.filter || '';
        const matchSearch = !q || route.includes(q);
        const matchFilter = currentFilter === 'all' || filter === currentFilter;
        card.style.display = (matchSearch && matchFilter) ? '' : 'none';
    });
}

function toggleBookings(rid, btn) {
    const row = document.getElementById('bookings-' + rid);
    if (!row) return;
    const open = row.classList.toggle('open');
    btn.style.background = open ? 'var(--primary)' : '';
    btn.style.color      = open ? 'white'          : '';
}
</script>
</body>
</html>