<?php
session_start();
include 'db_connect.php';
initializeSession();

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit(); }
if (!isAdmin())                   { header('Location: login.php'); exit(); }

$admin_name = $_SESSION['user_name'] ?? 'Admin';

// ── Handle POST actions ───────────────────────────────────────────────────────
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Delete user
    if ($action === 'delete_user' && isset($_POST['uid'])) {
        $uid = (int)$_POST['uid'];
        if ($uid != $_SESSION['user_id']) {
            $_SESSION['users'] = array_values(array_filter($_SESSION['users'], fn($u) => $u['id'] != $uid));
            $msg = 'User deleted.';
        } else { $msg = 'You cannot delete yourself.'; }
    }

    // Delete ride
    if ($action === 'delete_ride' && isset($_POST['rid'])) {
        $_SESSION['available_rides'] = array_values(array_filter($_SESSION['available_rides'], fn($r) => $r['id'] != $_POST['rid']));
        $msg = 'Ride removed.';
    }

    // Delete booking
    if ($action === 'delete_booking' && isset($_POST['bid'])) {
        $_SESSION['bookings'] = array_values(array_filter($_SESSION['bookings'], fn($b) => ($b['id'] ?? '') !== $_POST['bid']));
        $msg = 'Booking removed.';
    }

    // Change user role
    if ($action === 'change_role' && isset($_POST['uid'], $_POST['role'])) {
        $uid     = (int)$_POST['uid'];
        $newRole = in_array($_POST['role'], [ROLE_PASSENGER, ROLE_DRIVER, ROLE_ADMIN]) ? $_POST['role'] : ROLE_PASSENGER;
        foreach ($_SESSION['users'] as &$u) {
            if ($u['id'] == $uid) { $u['role'] = $newRole; break; }
        }
        unset($u);
        $msg = 'Role updated.';
    }
}

// ── Stats ─────────────────────────────────────────────────────────────────────
$users      = $_SESSION['users']           ?? [];
$rides      = $_SESSION['available_rides'] ?? [];
$bookings   = $_SESSION['bookings']        ?? [];
$payments   = $_SESSION['payments']        ?? [];

$total_users     = count($users);
$total_drivers   = count(array_filter($users,   fn($u) => $u['role'] === ROLE_DRIVER));
$total_passengers= count(array_filter($users,   fn($u) => $u['role'] === ROLE_PASSENGER));
$total_rides     = count($rides);
$total_bookings  = count($bookings);
$paid_bookings   = count(array_filter($bookings, fn($b) => ($b['payment_status'] ?? '') === 'paid'));
$total_revenue   = array_sum(array_map(fn($p) => (float)($p['amount'] ?? 0), array_filter($payments, fn($p) => ($p['status'] ?? '') === 'completed')));

$active_tab = $_GET['tab'] ?? 'overview';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel - Carpool Connect</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif; }
:root { --primary:#1a2a6c; --secondary:#b21f1f; --accent:#fdbb2d; --light:#f8f9fa; --dark:#343a40; }
body { background:linear-gradient(135deg,#f8f9fa,#e9ecef); color:var(--dark); min-height:100vh; }

.navbar { background:linear-gradient(45deg,var(--primary),var(--secondary)); color:white; padding:1rem 2rem; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 10px rgba(0,0,0,.1); }
.logo { display:flex; align-items:center; gap:10px; font-size:1.5rem; font-weight:700; }
.logo i { color:var(--accent); }
.nav-links { display:flex; gap:1.5rem; align-items:center; }
.nav-links a { color:white; text-decoration:none; display:flex; align-items:center; gap:5px; font-size:.9rem; transition:color .2s; }
.nav-links a:hover,.nav-links a.active { color:var(--accent); font-weight:600; }
.user-menu { display:flex; align-items:center; gap:1rem; }
.avatar { width:40px; height:40px; border-radius:50%; background:var(--accent); display:flex; align-items:center; justify-content:center; font-weight:bold; color:var(--primary); }
.role-badge { background:#dc3545; color:white; padding:.2rem .5rem; border-radius:15px; font-size:.7rem; font-weight:bold; margin-left:.5rem; }
.logout-btn { background:rgba(255,255,255,.2); color:white; border:none; padding:8px 15px; border-radius:5px; cursor:pointer; display:flex; align-items:center; gap:5px; text-decoration:none; transition:all .2s; }
.logout-btn:hover { background:rgba(255,255,255,.3); }

.container { max-width:1200px; margin:0 auto; padding:2rem; }
.page-header { background:white; border-radius:15px; padding:1.5rem 2rem; margin-bottom:1.5rem; box-shadow:0 5px 15px rgba(0,0,0,.05); border-left:5px solid #dc3545; }
.page-header h1 { color:var(--primary); font-size:1.6rem; }
.page-header p { color:#666; margin-top:3px; }

.msg { padding:.9rem 1.2rem; border-radius:8px; margin-bottom:1.2rem; background:#d4edda; color:#155724; border:1px solid #c3e6cb; display:flex; align-items:center; gap:8px; }

/* STATS GRID */
.stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:1.2rem; margin-bottom:1.5rem; }
.stat-card { background:white; border-radius:12px; padding:1.4rem; box-shadow:0 3px 10px rgba(0,0,0,.06); display:flex; align-items:center; gap:1rem; transition:transform .2s; }
.stat-card:hover { transform:translateY(-3px); }
.stat-icon { width:52px; height:52px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.3rem; flex-shrink:0; }
.ic-blue   { background:rgba(26,42,108,.1); color:var(--primary); }
.ic-red    { background:rgba(178,31,31,.1); color:var(--secondary); }
.ic-green  { background:rgba(40,167,69,.1); color:#28a745; }
.ic-yellow { background:rgba(253,187,45,.2); color:#856404; }
.stat-info h3 { font-size:1.6rem; font-weight:800; color:var(--primary); }
.stat-info p { color:#888; font-size:.85rem; }

/* TABS */
.tabs { display:flex; gap:4px; background:white; border-radius:12px 12px 0 0; box-shadow:0 3px 10px rgba(0,0,0,.06); padding:6px; margin-bottom:0; border-bottom:2px solid #eee; }
.tab-btn { flex:1; padding:10px; background:none; border:none; color:#888; font-family:inherit; font-size:.88rem; font-weight:600; border-radius:8px; cursor:pointer; transition:all .2s; display:flex; align-items:center; justify-content:center; gap:6px; border-bottom:3px solid transparent; margin-bottom:-2px; }
.tab-btn:hover { color:var(--primary); background:#f8f9fa; }
.tab-btn.active { color:var(--primary); background:#f0f2fa; border-bottom-color:var(--primary); }

.panel { display:none; background:white; border-radius:0 0 12px 12px; padding:1.5rem; box-shadow:0 5px 15px rgba(0,0,0,.06); }
.panel.active { display:block; }

/* TABLE */
.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; font-size:.875rem; }
th { background:#f8f9fa; color:var(--primary); font-weight:700; padding:10px 12px; text-align:left; border-bottom:2px solid #eee; white-space:nowrap; }
td { padding:10px 12px; border-bottom:1px solid #f0f0f0; vertical-align:middle; }
tr:last-child td { border-bottom:none; }
tr:hover td { background:#fafafa; }

.badge { padding:.25rem .65rem; border-radius:20px; font-size:.75rem; font-weight:700; }
.badge-driver    { background:#d1ecf1; color:#0c5460; }
.badge-passenger { background:#d4edda; color:#155724; }
.badge-admin     { background:#f8d7da; color:#721c24; }
.badge-paid      { background:#d4edda; color:#155724; }
.badge-unpaid    { background:#fff3cd; color:#856404; }
.badge-completed { background:#d4edda; color:#155724; }

.btn { padding:6px 12px; border-radius:6px; border:none; cursor:pointer; font-family:inherit; font-size:.8rem; font-weight:600; display:inline-flex; align-items:center; gap:4px; transition:all .2s; text-decoration:none; }
.btn-danger  { background:#f8d7da; color:#721c24; }
.btn-danger:hover  { background:#dc3545; color:white; }
.btn-primary { background:var(--primary); color:white; }
.btn-primary:hover { background:#152258; }

/* ROLE SELECT */
.role-select { padding:4px 8px; border-radius:6px; border:1.5px solid #ddd; font-size:.8rem; font-family:inherit; outline:none; cursor:pointer; }
.role-select:focus { border-color:var(--primary); }

/* OVERVIEW CHARTS */
.overview-grid { display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; }
.ov-card { background:#f8f9fa; border-radius:10px; padding:1.2rem; }
.ov-card h3 { color:var(--primary); font-size:.95rem; margin-bottom:1rem; display:flex; align-items:center; gap:6px; }
.bar-row { display:flex; align-items:center; gap:10px; margin-bottom:8px; }
.bar-label { font-size:.8rem; color:#555; width:90px; flex-shrink:0; }
.bar-track { flex:1; background:#e9ecef; border-radius:20px; height:10px; overflow:hidden; }
.bar-fill  { height:100%; border-radius:20px; background:linear-gradient(90deg,var(--primary),var(--secondary)); transition:width .5s ease; }
.bar-val { font-size:.8rem; font-weight:700; color:var(--primary); width:30px; text-align:right; }

.activity-item { display:flex; align-items:center; gap:10px; padding:.6rem 0; border-bottom:1px solid #eee; }
.activity-item:last-child { border:none; }
.activity-dot { width:10px; height:10px; border-radius:50%; flex-shrink:0; }
.activity-text { font-size:.85rem; color:#555; }
.activity-time { font-size:.75rem; color:#aaa; margin-left:auto; }

@media(max-width:900px) { .stats-grid { grid-template-columns:1fr 1fr; } .overview-grid { grid-template-columns:1fr; } }
@media(max-width:600px) { .stats-grid { grid-template-columns:1fr; } .navbar { flex-direction:column; gap:1rem; } .nav-links { gap:1rem; flex-wrap:wrap; } }
</style>
</head>
<body>

<nav class="navbar">
    <div class="logo"><i class="fas fa-car"></i><span>Carpool Connect</span></div>
    <div class="nav-links">
        <a href="admin.php?tab=overview" class="<?php echo $active_tab==='overview'?'active':''; ?>"><i class="fas fa-chart-pie"></i> Overview</a>
        <a href="admin.php?tab=users"    class="<?php echo $active_tab==='users'?'active':''; ?>"><i class="fas fa-users"></i> Users</a>
        <a href="admin.php?tab=rides"    class="<?php echo $active_tab==='rides'?'active':''; ?>"><i class="fas fa-car-side"></i> Rides</a>
        <a href="admin.php?tab=bookings" class="<?php echo $active_tab==='bookings'?'active':''; ?>"><i class="fas fa-ticket-alt"></i> Bookings</a>
        <a href="admin.php?tab=payments" class="<?php echo $active_tab==='payments'?'active':''; ?>"><i class="fas fa-money-bill-wave"></i> Payments</a>
    </div>
    <div class="user-menu">
        <div class="avatar"><?php echo strtoupper(substr($admin_name,0,1)); ?></div>
        <div>
            <span><?php echo htmlspecialchars($admin_name); ?></span>
            <span class="role-badge">Admin</span>
        </div>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</nav>

<div class="container">

    <div class="page-header">
        <h1><i class="fas fa-shield-alt" style="color:#dc3545;margin-right:8px;"></i>Admin Panel</h1>
        <p>Manage users, rides, bookings and payments across Carpool Connect.</p>
    </div>

    <?php if ($msg): ?>
    <div class="msg"><i class="fas fa-check-circle"></i><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <!-- STATS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon ic-blue"><i class="fas fa-users"></i></div>
            <div class="stat-info"><h3><?php echo $total_users; ?></h3><p>Total Users</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon ic-red"><i class="fas fa-car-side"></i></div>
            <div class="stat-info"><h3><?php echo $total_rides; ?></h3><p>Active Rides</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon ic-green"><i class="fas fa-ticket-alt"></i></div>
            <div class="stat-info"><h3><?php echo $total_bookings; ?></h3><p>Bookings</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon ic-yellow"><i class="fas fa-money-bill-wave"></i></div>
            <div class="stat-info"><h3>KSh <?php echo number_format($total_revenue,0); ?></h3><p>Revenue</p></div>
        </div>
    </div>

    <!-- TABS -->
    <div class="tabs">
        <button class="tab-btn <?php echo $active_tab==='overview'?'active':''; ?>" onclick="goTab('overview')"><i class="fas fa-chart-pie"></i> Overview</button>
        <button class="tab-btn <?php echo $active_tab==='users'?'active':''; ?>"    onclick="goTab('users')"><i class="fas fa-users"></i> Users (<?php echo $total_users; ?>)</button>
        <button class="tab-btn <?php echo $active_tab==='rides'?'active':''; ?>"    onclick="goTab('rides')"><i class="fas fa-car-side"></i> Rides (<?php echo $total_rides; ?>)</button>
        <button class="tab-btn <?php echo $active_tab==='bookings'?'active':''; ?>" onclick="goTab('bookings')"><i class="fas fa-ticket-alt"></i> Bookings (<?php echo $total_bookings; ?>)</button>
        <button class="tab-btn <?php echo $active_tab==='payments'?'active':''; ?>" onclick="goTab('payments')"><i class="fas fa-money-bill-wave"></i> Payments (<?php echo count($payments); ?>)</button>
    </div>

    <!-- OVERVIEW -->
    <div id="panel-overview" class="panel <?php echo $active_tab==='overview'?'active':''; ?>">
        <div class="overview-grid">
            <div class="ov-card">
                <h3><i class="fas fa-users"></i> User Breakdown</h3>
                <?php
                $roles = ['passenger'=>$total_passengers,'driver'=>$total_drivers,'admin'=>count(array_filter($users,fn($u)=>$u['role']===ROLE_ADMIN))];
                $max_r = max($roles) ?: 1;
                $colors = ['passenger'=>'#28a745','driver'=>'#1a2a6c','admin'=>'#dc3545'];
                foreach ($roles as $role=>$cnt):
                    $pct = round($cnt/$max_r*100);
                ?>
                <div class="bar-row">
                    <span class="bar-label"><?php echo ucfirst($role); ?></span>
                    <div class="bar-track"><div class="bar-fill" style="width:<?php echo $pct; ?>%;background:<?php echo $colors[$role]; ?>"></div></div>
                    <span class="bar-val"><?php echo $cnt; ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="ov-card">
                <h3><i class="fas fa-ticket-alt"></i> Booking Status</h3>
                <?php
                $unpaid = count(array_filter($bookings,fn($b)=>($b['payment_status']??'unpaid')==='unpaid'));
                $bk_stats = ['Paid'=>$paid_bookings,'Unpaid'=>$unpaid];
                $max_b = max($bk_stats) ?: 1;
                foreach ($bk_stats as $label=>$cnt):
                    $pct = round($cnt/$max_b*100);
                    $col = $label==='Paid'?'#28a745':'#ffc107';
                ?>
                <div class="bar-row">
                    <span class="bar-label"><?php echo $label; ?></span>
                    <div class="bar-track"><div class="bar-fill" style="width:<?php echo $pct; ?>%;background:<?php echo $col; ?>"></div></div>
                    <span class="bar-val"><?php echo $cnt; ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="ov-card" style="grid-column:1/-1">
                <h3><i class="fas fa-history"></i> Recent Activity</h3>
                <?php
                $activities = [];
                foreach (array_slice(array_reverse($bookings),0,5) as $b) {
                    $activities[] = ['dot'=>'#1a2a6c','text'=>'Booking by '.htmlspecialchars($b['passenger']??'Passenger').' — '.htmlspecialchars(($b['from']??'').' → '.($b['to']??'')),'time'=>''];
                }
                foreach (array_slice(array_reverse($payments),0,3) as $p) {
                    $activities[] = ['dot'=>'#28a745','text'=>'Payment KSh '.number_format((float)($p['amount']??0),0).' by '.htmlspecialchars($p['user_name']??'User'),'time'=>$p['timestamp']??''];
                }
                if (empty($activities)): ?>
                    <p style="color:#aaa;font-size:.9rem;">No activity yet.</p>
                <?php else: foreach (array_slice($activities,0,6) as $a): ?>
                <div class="activity-item">
                    <div class="activity-dot" style="background:<?php echo $a['dot']; ?>"></div>
                    <span class="activity-text"><?php echo $a['text']; ?></span>
                    <?php if ($a['time']): ?><span class="activity-time"><?php echo date('M j, g:ia',strtotime($a['time'])); ?></span><?php endif; ?>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <!-- USERS -->
    <div id="panel-users" class="panel <?php echo $active_tab==='users'?'active':''; ?>">
        <div class="table-wrap">
            <table>
                <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Joined</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?php echo $u['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($u['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                    <td><?php echo htmlspecialchars($u['phone']??'—'); ?></td>
                    <td>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="action" value="change_role">
                            <input type="hidden" name="uid"    value="<?php echo $u['id']; ?>">
                            <select name="role" class="role-select" onchange="this.form.submit()">
                                <option value="passenger" <?php echo $u['role']==='passenger'?'selected':''; ?>>Passenger</option>
                                <option value="driver"    <?php echo $u['role']==='driver'   ?'selected':''; ?>>Driver</option>
                                <option value="admin"     <?php echo $u['role']==='admin'    ?'selected':''; ?>>Admin</option>
                            </select>
                        </form>
                    </td>
                    <td><?php echo isset($u['created_at']) ? date('M j, Y', strtotime($u['created_at'])) : '—'; ?></td>
                    <td>
                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Delete this user?')">
                            <input type="hidden" name="action" value="delete_user">
                            <input type="hidden" name="uid"    value="<?php echo $u['id']; ?>">
                            <button type="submit" class="btn btn-danger"><i class="fas fa-trash"></i> Delete</button>
                        </form>
                        <?php else: ?>
                        <span style="font-size:.8rem;color:#aaa;">You</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- RIDES -->
    <div id="panel-rides" class="panel <?php echo $active_tab==='rides'?'active':''; ?>">
        <div class="table-wrap">
            <table>
                <thead><tr><th>#</th><th>Route</th><th>Driver</th><th>Date & Time</th><th>Seats</th><th>Price</th><th>Car</th><th>Actions</th></tr></thead>
                <tbody>
                <?php if (empty($rides)): ?>
                <tr><td colspan="8" style="text-align:center;color:#aaa;padding:2rem;">No rides available.</td></tr>
                <?php else: foreach ($rides as $r): ?>
                <tr>
                    <td><?php echo $r['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($r['from']??''); ?></strong> → <?php echo htmlspecialchars($r['to']??''); ?></td>
                    <td><?php echo htmlspecialchars($r['driver']??''); ?></td>
                    <td><?php echo isset($r['date'])?date('M j, Y',strtotime($r['date'])):'—'; ?> <?php echo isset($r['time'])?date('g:ia',strtotime($r['time'])):''; ?></td>
                    <td><?php echo $r['seats']??0; ?></td>
                    <td>KSh <?php echo number_format((float)($r['price']??0),0); ?></td>
                    <td><?php echo htmlspecialchars(($r['car']??'').' '.($r['car_plate']??'')); ?></td>
                    <td>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Remove this ride?')">
                            <input type="hidden" name="action" value="delete_ride">
                            <input type="hidden" name="rid"    value="<?php echo $r['id']; ?>">
                            <button type="submit" class="btn btn-danger"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- BOOKINGS -->
    <div id="panel-bookings" class="panel <?php echo $active_tab==='bookings'?'active':''; ?>">
        <div class="table-wrap">
            <table>
                <thead><tr><th>ID</th><th>Passenger</th><th>Route</th><th>Driver</th><th>Date</th><th>Price</th><th>Payment</th><th>Actions</th></tr></thead>
                <tbody>
                <?php if (empty($bookings)): ?>
                <tr><td colspan="8" style="text-align:center;color:#aaa;padding:2rem;">No bookings yet.</td></tr>
                <?php else: foreach ($bookings as $b):
                    $paid = ($b['payment_status']??'unpaid')==='paid';
                ?>
                <tr>
                    <td style="font-size:.75rem;color:#aaa;"><?php echo htmlspecialchars(substr($b['id']??'',0,12)); ?>…</td>
                    <td><strong><?php echo htmlspecialchars($b['passenger']??''); ?></strong></td>
                    <td><?php echo htmlspecialchars(($b['from']??'').' → '.($b['to']??'')); ?></td>
                    <td><?php echo htmlspecialchars($b['driver']??''); ?></td>
                    <td><?php echo isset($b['date'])?date('M j',strtotime($b['date'])):'—'; ?></td>
                    <td>KSh <?php echo number_format((float)($b['price']??0),0); ?></td>
                    <td><span class="badge <?php echo $paid?'badge-paid':'badge-unpaid'; ?>"><?php echo $paid?'Paid':'Unpaid'; ?></span></td>
                    <td>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Remove booking?')">
                            <input type="hidden" name="action" value="delete_booking">
                            <input type="hidden" name="bid"    value="<?php echo htmlspecialchars($b['id']??''); ?>">
                            <button type="submit" class="btn btn-danger"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- PAYMENTS -->
    <div id="panel-payments" class="panel <?php echo $active_tab==='payments'?'active':''; ?>">
        <div class="table-wrap">
            <table>
                <thead><tr><th>ID</th><th>User</th><th>Phone</th><th>Amount</th><th>M-Pesa Code</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                <?php if (empty($payments)): ?>
                <tr><td colspan="7" style="text-align:center;color:#aaa;padding:2rem;">No payments yet.</td></tr>
                <?php else: foreach ($payments as $p): ?>
                <tr>
                    <td style="font-size:.75rem;color:#aaa;"><?php echo htmlspecialchars($p['id']??''); ?></td>
                    <td><strong><?php echo htmlspecialchars($p['user_name']??''); ?></strong></td>
                    <td><?php echo htmlspecialchars($p['phone']??''); ?></td>
                    <td><strong>KSh <?php echo number_format((float)($p['amount']??0),0); ?></strong></td>
                    <td><code><?php echo htmlspecialchars($p['mpesa_code']??'—'); ?></code></td>
                    <td><span class="badge badge-<?php echo $p['status']??''; ?>"><?php echo ucfirst($p['status']??''); ?></span></td>
                    <td><?php echo isset($p['timestamp'])?date('M j, Y g:ia',strtotime($p['timestamp'])):'—'; ?></td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
function goTab(name) {
    document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('panel-' + name).classList.add('active');
    event.target.closest('.tab-btn').classList.add('active');
    history.replaceState(null,'','?tab='+name);
}
</script>
</body>
</html>
