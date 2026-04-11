<?php
session_start();
require_once 'db_connect.php';
initializeSession();

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit(); }
if (isPassenger())                { header('Location: passenger_dashboard.php'); exit(); }

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? '';

// ── Flash ─────────────────────────────────────────────────────────────────────
$flash = '';
if (isset($_GET['msg'])) {
    $msgs = ['confirmed'=>['ok','Booking confirmed.'], 'rejected'=>['warn','Booking rejected.']];
    $flash = $msgs[$_GET['msg']] ?? '';
}

// ── Confirm / Reject a booking ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_action'])) {
    $bid    = $_POST['booking_id'] ?? '';
    $action = $_POST['booking_action'];

    foreach ($_SESSION['bookings'] as &$b) {
        if (($b['id'] ?? '') === $bid) {
            if ($action === 'confirm') {
                $b['driver_confirmed'] = true;
                // Notify passenger
                $_SESSION['notifications'][] = [
                    'id'        => uniqid('notif_'),
                    'type'      => 'booking_confirmed',
                    'icon'      => 'fa-check-circle',
                    'color'     => '#28a745',
                    'title'     => 'Booking Confirmed',
                    'message'   => htmlspecialchars($user_name).' confirmed your booking for '.htmlspecialchars(($b['from']??'').' → '.($b['to']??'')),
                    'time'      => date('Y-m-d H:i:s'),
                    'link'      => 'pending_rides.php',
                    'link_text' => 'View Booking',
                    'read'      => false,
                    'for_user'  => $b['passenger_id'] ?? $b['user_id'] ?? null,
                ];
            } elseif ($action === 'reject') {
                $b['status']       = 'cancelled';
                $b['cancelled_at'] = date('Y-m-d H:i:s');
                $b['cancel_reason']= 'Rejected by driver';
                // Restore seat
                foreach ($_SESSION['available_rides'] as &$r) {
                    if ($r['id'] == ($b['ride_id'] ?? '')) { $r['seats'] = ($r['seats'] ?? 0) + 1; break; }
                }
                unset($r);
            }
            break;
        }
    }
    unset($b);
    header('Location: driver_bookings.php?msg='.($action==='confirm'?'confirmed':'rejected'));
    exit();
}

// ── Gather driver's rides & bookings ─────────────────────────────────────────
$my_ride_ids = array_column(
    array_filter($_SESSION['available_rides'] ?? [], fn($r) =>
        (string)($r['driver_id'] ?? '') === (string)$user_id || ($r['driver'] ?? '') === $user_name
    ), 'id'
);

$all_bookings = array_values(array_filter($_SESSION['bookings'] ?? [], fn($b) =>
    in_array($b['ride_id'] ?? '', $my_ride_ids)
));

// Sort newest first
usort($all_bookings, fn($a,$b) =>
    strtotime($b['date'] ?? '2000-01-01') <=> strtotime($a['date'] ?? '2000-01-01')
);

// Stats
$total       = count($all_bookings);
$paid        = count(array_filter($all_bookings, fn($b) => ($b['payment_status']??'')==='paid'));
$unpaid      = count(array_filter($all_bookings, fn($b) => ($b['payment_status']??'')!=='paid' && ($b['status']??'')==='active' || (($b['payment_status']??'')!=='paid' && ($b['status']??'')==='') ));
$cancelled   = count(array_filter($all_bookings, fn($b) => ($b['status']??'')==='cancelled'));
$total_earned= array_sum(array_map(fn($b) => ($b['payment_status']??'')==='paid' ? (float)($b['price']??0) : 0, $all_bookings));

// Active filter tab
$tab = $_GET['tab'] ?? 'all';
$filtered = $all_bookings;
if ($tab === 'paid')       $filtered = array_filter($all_bookings, fn($b) => ($b['payment_status']??'')==='paid' && ($b['status']??'')!=='cancelled');
if ($tab === 'unpaid')     $filtered = array_filter($all_bookings, fn($b) => ($b['payment_status']??'')!=='paid' && ($b['status']??'')!=='cancelled');
if ($tab === 'cancelled')  $filtered = array_filter($all_bookings, fn($b) => ($b['status']??'')==='cancelled');
$filtered = array_values($filtered);

// Search
$search = trim($_GET['search'] ?? '');
if ($search) {
    $filtered = array_values(array_filter($filtered, fn($b) =>
        stripos($b['passenger'] ?? '', $search) !== false ||
        stripos(($b['from']??'').' '.($b['to']??''), $search) !== false
    ));
}

// Build ride lookup for display
$ride_lookup = [];
foreach ($_SESSION['available_rides'] as $r) $ride_lookup[$r['id']] = $r;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Passenger Bookings - Carpool Connect</title>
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
.container { max-width:1050px; margin:0 auto; padding:2rem; }
.page-header { background:white; border-radius:15px; padding:1.4rem 1.8rem; margin-bottom:1.5rem; box-shadow:0 5px 15px rgba(0,0,0,.05); border-left:5px solid var(--primary); }
.page-header h1 { color:var(--primary); font-size:1.4rem; }
.page-header p { color:#888; font-size:.85rem; margin-top:3px; }

/* FLASH */
.flash { padding:10px 16px; border-radius:9px; margin-bottom:1.2rem; display:flex; align-items:center; gap:8px; font-size:.88rem; font-weight:600; }
.flash-ok   { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
.flash-warn { background:#fff3cd; color:#856404; border:1px solid #ffc107; }

/* STATS */
.stats-row { display:grid; grid-template-columns:repeat(4,1fr); gap:1.1rem; margin-bottom:1.5rem; }
.stat-card { background:white; border-radius:12px; padding:1.1rem 1.3rem; box-shadow:0 3px 10px rgba(0,0,0,.06); display:flex; align-items:center; gap:.9rem; transition:transform .2s; cursor:pointer; }
.stat-card:hover { transform:translateY(-3px); }
.stat-icon { width:44px; height:44px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.1rem; flex-shrink:0; }
.ic-blue   { background:rgba(26,42,108,.1);  color:var(--primary); }
.ic-green  { background:rgba(40,167,69,.1);  color:#28a745; }
.ic-yellow { background:rgba(253,187,45,.2); color:#856404; }
.ic-red    { background:rgba(220,53,69,.1);  color:#dc3545; }
.stat-info h3 { font-size:1.35rem; font-weight:800; color:var(--primary); }
.stat-info p  { color:#888; font-size:.78rem; }

/* TOOLBAR */
.toolbar { display:flex; gap:.8rem; margin-bottom:1.2rem; flex-wrap:wrap; align-items:center; }
.search-wrap { position:relative; flex:1; min-width:200px; }
.search-wrap i { position:absolute; left:13px; top:50%; transform:translateY(-50%); color:#bbb; }
.search-wrap input { width:100%; padding:10px 13px 10px 38px; border:1.5px solid #e5e5e5; border-radius:9px; font-family:inherit; font-size:.88rem; outline:none; background:white; transition:border-color .2s; }
.search-wrap input:focus { border-color:var(--primary); }

.tab-bar { display:flex; gap:4px; background:white; padding:4px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,.06); flex-wrap:wrap; }
.tab-btn { padding:7px 15px; border:none; background:none; border-radius:7px; font-family:inherit; font-size:.82rem; font-weight:600; color:#888; cursor:pointer; transition:all .2s; white-space:nowrap; display:flex; align-items:center; gap:5px; }
.tab-btn:hover { color:var(--primary); }
.tab-btn.active { background:var(--primary); color:white; }
.tab-btn .count { background:rgba(255,255,255,.3); padding:1px 6px; border-radius:10px; font-size:.72rem; }
.tab-btn:not(.active) .count { background:#eee; color:#666; }

/* BOOKING CARDS */
.bookings-list { display:flex; flex-direction:column; gap:.9rem; }

.booking-card { background:white; border-radius:13px; box-shadow:0 3px 12px rgba(0,0,0,.06); overflow:hidden; transition:transform .2s,box-shadow .2s; border-left:4px solid var(--primary); }
.booking-card:hover { transform:translateY(-2px); box-shadow:0 7px 22px rgba(0,0,0,.1); }
.booking-card.status-paid      { border-left-color:#28a745; }
.booking-card.status-unpaid    { border-left-color:#ffc107; }
.booking-card.status-cancelled { border-left-color:#dc3545; opacity:.7; }

.booking-inner { display:grid; grid-template-columns:1fr auto; gap:1rem; padding:1.2rem 1.5rem; align-items:center; }

.booking-left { display:flex; gap:1rem; align-items:flex-start; }

/* PASSENGER AVATAR */
.passenger-av { width:44px; height:44px; border-radius:50%; background:linear-gradient(135deg,var(--primary),#2d4a9e); color:white; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:1rem; flex-shrink:0; }

.booking-info h4 { color:var(--primary); font-size:.95rem; font-weight:700; margin-bottom:.3rem; }
.booking-meta { display:flex; gap:1.2rem; flex-wrap:wrap; }
.bm-item { display:flex; align-items:center; gap:4px; font-size:.8rem; color:#666; }
.bm-item i { color:var(--primary); width:13px; }

.booking-route { margin-top:.4rem; font-size:.85rem; color:#888; display:flex; align-items:center; gap:.4rem; }
.booking-route strong { color:var(--dark); }

/* RIGHT SIDE */
.booking-right { display:flex; flex-direction:column; align-items:flex-end; gap:.5rem; }
.price-tag { font-size:1.1rem; font-weight:800; color:var(--primary); }
.status-pill { padding:.25rem .75rem; border-radius:20px; font-size:.73rem; font-weight:700; display:inline-flex; align-items:center; gap:4px; }
.sp-paid      { background:#d4edda; color:#155724; }
.sp-unpaid    { background:#fff3cd; color:#856404; }
.sp-cancelled { background:#f8d7da; color:#721c24; }
.sp-confirmed { background:#d1ecf1; color:#0c5460; }

.action-row { display:flex; gap:.4rem; }
.act-btn { padding:6px 13px; border-radius:7px; border:none; font-family:inherit; font-size:.78rem; font-weight:700; cursor:pointer; transition:all .2s; display:flex; align-items:center; gap:4px; }
.act-confirm { background:#d4edda; color:#155724; }
.act-confirm:hover { background:#28a745; color:white; }
.act-reject  { background:#f8d7da; color:#721c24; }
.act-reject:hover  { background:#dc3545; color:white; }
.act-view    { background:#e8ecf8; color:var(--primary); text-decoration:none; }
.act-view:hover    { background:var(--primary); color:white; }
.act-receipt { background:#f0f0f0; color:#555; text-decoration:none; }
.act-receipt:hover { background:#555; color:white; }

/* EXPAND DETAIL */
.booking-detail { border-top:1px solid #f5f5f5; padding:.9rem 1.5rem; background:#fafafa; display:none; }
.booking-detail.open { display:block; }
.detail-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:.6rem; }
.detail-item { background:white; border-radius:8px; padding:.7rem .9rem; }
.detail-item label { display:block; font-size:.7rem; color:#aaa; text-transform:uppercase; letter-spacing:.4px; margin-bottom:2px; }
.detail-item span  { font-weight:700; font-size:.85rem; color:#333; }

/* EMPTY */
.empty-state { text-align:center; padding:3.5rem 2rem; background:white; border-radius:14px; box-shadow:0 3px 12px rgba(0,0,0,.05); }
.empty-state i { font-size:3rem; color:#ddd; display:block; margin-bottom:1rem; }
.empty-state h3 { color:var(--primary); margin-bottom:.5rem; }
.empty-state p  { color:#aaa; }

/* TOGGLE DETAIL BTN */
.toggle-detail { background:none; border:none; color:#bbb; cursor:pointer; font-size:.8rem; display:flex; align-items:center; gap:4px; padding:0; margin-top:.3rem; }
.toggle-detail:hover { color:var(--primary); }

@media(max-width:800px) {
    .stats-row { grid-template-columns:1fr 1fr; }
    .booking-inner { grid-template-columns:1fr; }
    .booking-right { flex-direction:row; align-items:center; flex-wrap:wrap; }
    .detail-grid { grid-template-columns:1fr 1fr; }
    .navbar { flex-direction:column; gap:1rem; }
    .nav-links { gap:1rem; flex-wrap:wrap; }
}
@media(max-width:480px) {
    .stats-row { grid-template-columns:1fr; }
    .detail-grid { grid-template-columns:1fr; }
}
</style>
</head>
<body>

<nav class="navbar">
    <div class="logo"><i class="fas fa-car"></i><span>Carpool Connect</span></div>
    <div class="nav-links">
        <a href="driver_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="add_ride.php"><i class="fas fa-car-side"></i> Add Ride</a>
        <a href="manage_rides.php"><i class="fas fa-route"></i> My Rides</a>
        <a href="driver_bookings.php" class="active"><i class="fas fa-users"></i> Bookings</a>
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
        <h1><i class="fas fa-users" style="color:var(--primary);margin-right:8px;"></i>Passenger Bookings</h1>
        <p>All bookings across your rides — confirm, reject and track payments.</p>
    </div>

    <?php if ($flash): ?>
    <div class="flash flash-<?php echo $flash[0]; ?>">
        <i class="fas <?php echo $flash[0]==='ok'?'fa-check-circle':'fa-exclamation-triangle'; ?>"></i>
        <?php echo htmlspecialchars($flash[1]); ?>
    </div>
    <?php endif; ?>

    <!-- STATS -->
    <div class="stats-row">
        <div class="stat-card" onclick="setTab('all',document.querySelector('.tab-btn'))">
            <div class="stat-icon ic-blue"><i class="fas fa-ticket-alt"></i></div>
            <div class="stat-info"><h3><?php echo $total; ?></h3><p>Total Bookings</p></div>
        </div>
        <div class="stat-card" onclick="setTab('paid',document.querySelectorAll('.tab-btn')[1])">
            <div class="stat-icon ic-green"><i class="fas fa-check-circle"></i></div>
            <div class="stat-info"><h3><?php echo $paid; ?></h3><p>Paid</p></div>
        </div>
        <div class="stat-card" onclick="setTab('unpaid',document.querySelectorAll('.tab-btn')[2])">
            <div class="stat-icon ic-yellow"><i class="fas fa-clock"></i></div>
            <div class="stat-info"><h3><?php echo $unpaid; ?></h3><p>Awaiting Payment</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon ic-green" style="background:rgba(40,167,69,.1)"><i class="fas fa-money-bill-wave"></i></div>
            <div class="stat-info"><h3>KSh <?php echo number_format($total_earned,0); ?></h3><p>Revenue Collected</p></div>
        </div>
    </div>

    <!-- TOOLBAR -->
    <div class="toolbar">
        <div class="search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Search passenger or route…" oninput="liveSearch()">
        </div>
        <div class="tab-bar">
            <button class="tab-btn <?php echo $tab==='all'?'active':''; ?>" onclick="setTab('all',this)">
                All <span class="count"><?php echo $total; ?></span>
            </button>
            <button class="tab-btn <?php echo $tab==='paid'?'active':''; ?>" onclick="setTab('paid',this)">
                <i class="fas fa-check-circle" style="font-size:.75rem;"></i> Paid <span class="count"><?php echo $paid; ?></span>
            </button>
            <button class="tab-btn <?php echo $tab==='unpaid'?'active':''; ?>" onclick="setTab('unpaid',this)">
                <i class="fas fa-clock" style="font-size:.75rem;"></i> Unpaid <span class="count"><?php echo $unpaid; ?></span>
            </button>
            <button class="tab-btn <?php echo $tab==='cancelled'?'active':''; ?>" onclick="setTab('cancelled',this)">
                <i class="fas fa-times-circle" style="font-size:.75rem;"></i> Cancelled <span class="count"><?php echo $cancelled; ?></span>
            </button>
        </div>
    </div>

    <!-- BOOKINGS LIST -->
    <?php if (empty($all_bookings)): ?>
    <div class="empty-state">
        <i class="fas fa-users"></i>
        <h3>No bookings yet</h3>
        <p>Once passengers book your rides, they'll appear here.</p>
    </div>
    <?php else: ?>

    <div class="bookings-list" id="bookingsList">
        <?php foreach ($filtered as $b):
            $bid        = $b['id'] ?? '';
            $is_paid    = ($b['payment_status'] ?? '') === 'paid';
            $is_cancelled=($b['status'] ?? '') === 'cancelled';
            $is_confirmed=!empty($b['driver_confirmed']);
            $card_class = $is_cancelled ? 'status-cancelled' : ($is_paid ? 'status-paid' : 'status-unpaid');
            $search_str = strtolower(($b['passenger']??'').' '.($b['from']??'').' '.($b['to']??''));
            $ride       = $ride_lookup[$b['ride_id'] ?? ''] ?? null;
        ?>
        <div class="booking-card <?php echo $card_class; ?>" data-search="<?php echo htmlspecialchars($search_str); ?>">

            <div class="booking-inner">
                <div class="booking-left">
                    <!-- AVATAR -->
                    <div class="passenger-av"><?php echo strtoupper(substr($b['passenger']??'P',0,1)); ?></div>

                    <div>
                        <h4>
                            <?php echo htmlspecialchars($b['passenger'] ?? 'Passenger'); ?>
                            <?php if ($is_confirmed && !$is_cancelled): ?>
                            <span style="font-size:.72rem;color:#0c5460;background:#d1ecf1;padding:.1rem .45rem;border-radius:10px;margin-left:5px;font-weight:700;">
                                <i class="fas fa-check"></i> Confirmed
                            </span>
                            <?php endif; ?>
                        </h4>
                        <div class="booking-meta">
                            <div class="bm-item">
                                <i class="far fa-calendar"></i>
                                <?php echo isset($b['date']) ? date('D, M j Y', strtotime($b['date'])) : '—'; ?>
                            </div>
                            <div class="bm-item">
                                <i class="far fa-clock"></i>
                                <?php echo isset($b['time']) ? date('g:i A', strtotime($b['time'])) : '—'; ?>
                            </div>
                            <div class="bm-item">
                                <i class="fas fa-users"></i>
                                <?php echo (int)($b['seats'] ?? 1); ?> seat<?php echo ($b['seats']??1)!=1?'s':''; ?>
                            </div>
                            <?php if (!empty($b['car'])): ?>
                            <div class="bm-item">
                                <i class="fas fa-car"></i>
                                <?php echo htmlspecialchars($b['car']); ?> &nbsp;·&nbsp; <?php echo htmlspecialchars($b['car_plate']??''); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="booking-route">
                            <strong><?php echo htmlspecialchars($b['from'] ?? ''); ?></strong>
                            <i class="fas fa-long-arrow-alt-right" style="color:#ddd;"></i>
                            <strong><?php echo htmlspecialchars($b['to'] ?? ''); ?></strong>
                        </div>
                        <button class="toggle-detail" onclick="toggleDetail('<?php echo addslashes($bid); ?>',this)">
                            <i class="fas fa-chevron-down"></i> Details
                        </button>
                    </div>
                </div>

                <div class="booking-right">
                    <div class="price-tag">KSh <?php echo number_format((float)($b['price']??0),0); ?></div>

                    <?php if ($is_cancelled): ?>
                        <span class="status-pill sp-cancelled"><i class="fas fa-times-circle"></i> Cancelled</span>
                    <?php elseif ($is_paid): ?>
                        <span class="status-pill sp-paid"><i class="fas fa-check-circle"></i> Paid</span>
                    <?php else: ?>
                        <span class="status-pill sp-unpaid"><i class="fas fa-clock"></i> Unpaid</span>
                    <?php endif; ?>

                    <div class="action-row">
                        <?php if (!$is_cancelled && !$is_confirmed): ?>
                        <form method="POST" style="display:contents;">
                            <input type="hidden" name="booking_id"     value="<?php echo htmlspecialchars($bid); ?>">
                            <input type="hidden" name="booking_action" value="confirm">
                            <button type="submit" class="act-btn act-confirm" title="Confirm booking">
                                <i class="fas fa-check"></i> Confirm
                            </button>
                        </form>
                        <form method="POST" style="display:contents;" onsubmit="return confirm('Reject this booking?')">
                            <input type="hidden" name="booking_id"     value="<?php echo htmlspecialchars($bid); ?>">
                            <input type="hidden" name="booking_action" value="reject">
                            <button type="submit" class="act-btn act-reject" title="Reject booking">
                                <i class="fas fa-times"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                        <a href="ride_status.php?id=<?php echo urlencode($bid); ?>" class="act-btn act-view">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="booking_receipt.php?id=<?php echo urlencode($bid); ?>" class="act-btn act-receipt">
                            <i class="fas fa-receipt"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- EXPANDABLE DETAIL -->
            <div class="booking-detail" id="detail-<?php echo htmlspecialchars($bid); ?>">
                <div class="detail-grid">
                    <div class="detail-item">
                        <label>Booking ID</label>
                        <span style="font-size:.72rem;word-break:break-all;font-family:monospace;"><?php echo htmlspecialchars($bid); ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Payment Status</label>
                        <span style="color:<?php echo $is_paid?'#28a745':($is_cancelled?'#dc3545':'#856404'); ?>">
                            <?php echo $is_cancelled ? 'Cancelled' : ($is_paid ? 'Paid via M-Pesa' : 'Awaiting Payment'); ?>
                        </span>
                    </div>
                    <div class="detail-item">
                        <label>Driver Confirmation</label>
                        <span style="color:<?php echo $is_confirmed?'#155724':'#856404'; ?>">
                            <?php echo $is_confirmed ? '✓ Confirmed' : 'Pending'; ?>
                        </span>
                    </div>
                    <?php if ($ride): ?>
                    <div class="detail-item">
                        <label>Vehicle</label>
                        <span><?php echo htmlspecialchars(($ride['car']??'—').' '.($ride['car_plate']??'')); ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Seats Available</label>
                        <span><?php echo (int)($ride['seats']??0); ?> remaining</span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($b['cancel_reason'])): ?>
                    <div class="detail-item">
                        <label>Cancellation Reason</label>
                        <span><?php echo htmlspecialchars($b['cancel_reason']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($filtered) && !empty($all_bookings)): ?>
    <div class="empty-state" style="margin-top:1rem;">
        <i class="fas fa-search"></i>
        <h3>No bookings match</h3>
        <p>Try a different filter or search term.</p>
    </div>
    <?php endif; ?>

    <?php endif; ?>
</div>

<script>
let currentTab = '<?php echo $tab; ?>';

function setTab(tab, btn) {
    currentTab = tab;
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    liveSearch();
}

function liveSearch() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('.booking-card').forEach(card => {
        const search = card.dataset.search || '';
        const cls    = card.classList;
        let tabMatch = true;
        if (currentTab === 'paid')      tabMatch = cls.contains('status-paid');
        if (currentTab === 'unpaid')    tabMatch = cls.contains('status-unpaid');
        if (currentTab === 'cancelled') tabMatch = cls.contains('status-cancelled');
        const textMatch = !q || search.includes(q);
        card.style.display = (tabMatch && textMatch) ? '' : 'none';
    });
}

function toggleDetail(bid, btn) {
    const el = document.getElementById('detail-' + bid);
    if (!el) return;
    const open = el.classList.toggle('open');
    const icon = btn.querySelector('i');
    icon.className = open ? 'fas fa-chevron-up' : 'fas fa-chevron-down';
    btn.innerHTML  = (open ? '<i class="fas fa-chevron-up"></i> Hide' : '<i class="fas fa-chevron-down"></i> Details');
}
</script>
</body>
</html>