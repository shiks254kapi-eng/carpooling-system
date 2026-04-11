<?php
session_start();
require_once 'db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$admin_user_id = (int)$_SESSION['user_id'];
// Check admin
$aq=mysqli_prepare($conn,"SELECT role FROM admin_users WHERE user_id=?");
mysqli_stmt_bind_param($aq,"i",$admin_user_id); mysqli_stmt_execute($aq);
$admin=mysqli_fetch_assoc(mysqli_stmt_get_result($aq));
if (!$admin) { header("Location: login.php"); exit(); }

// Handle actions
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (isset($_POST['suspend_user'])) {
        $uid=(int)$_POST['user_id'];
        $u=mysqli_prepare($conn,"UPDATE users SET is_suspended=1 WHERE id=?");
        mysqli_stmt_bind_param($u,"i",$uid); mysqli_stmt_execute($u);
    }
    if (isset($_POST['unsuspend_user'])) {
        $uid=(int)$_POST['user_id'];
        $u=mysqli_prepare($conn,"UPDATE users SET is_suspended=0 WHERE id=?");
        mysqli_stmt_bind_param($u,"i",$uid); mysqli_stmt_execute($u);
    }
    if (isset($_POST['verify_driver'])) {
        $uid=(int)$_POST['user_id'];
        $u=mysqli_prepare($conn,"UPDATE users SET is_verified=1 WHERE id=?");
        mysqli_stmt_bind_param($u,"i",$uid); mysqli_stmt_execute($u);
        $dv=mysqli_prepare($conn,"UPDATE driver_verifications SET status='approved',reviewed_at=NOW() WHERE user_id=?");
        mysqli_stmt_bind_param($dv,"i",$uid); mysqli_stmt_execute($dv);
    }
    if (isset($_POST['add_promo'])) {
        $code=strtoupper(trim($_POST['code']??''));
        $type=$_POST['discount_type']??'fixed';
        $val=(float)($_POST['discount_value']??0);
        $max=($_POST['max_uses']??'')?:(null);
        $exp=($_POST['expires_at']??'')?:null;
        if ($code&&$val>0) {
            $pp=mysqli_prepare($conn,"INSERT INTO promo_codes (code,discount_type,discount_value,max_uses,expires_at) VALUES (?,?,?,?,?)");
            mysqli_stmt_bind_param($pp,"ssdis",$code,$type,$val,$max,$exp); mysqli_stmt_execute($pp);
        }
    }
    header("Location: admin_dashboard.php?tab=".($_GET['tab']??'overview')); exit();
}

$tab=$_GET['tab']??'overview';

// Stats
$stats=[];
$stats['users']    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM users"))['c']??0;
$stats['rides']    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM rides WHERE status='active'"))['c']??0;
$stats['bookings'] = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM bookings"))['c']??0;
$stats['revenue']  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(price),0) s FROM bookings WHERE payment_status='paid'"))['s']??0;
$stats['commission']= round($stats['revenue']*0.1,2);
$stats['sos']      = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM sos_alerts WHERE status='active'"))['c']??0;

// Recent data
$recent_bookings=mysqli_fetch_all(mysqli_query($conn,
    "SELECT b.*,r.`from`,r.`to`,r.driver,u.name as passenger_name
     FROM bookings b JOIN rides r ON b.ride_id=r.id JOIN users u ON u.id=b.user_id
     ORDER BY b.created_at DESC LIMIT 10"),MYSQLI_ASSOC);
$all_users=mysqli_fetch_all(mysqli_query($conn,
    "SELECT u.*,(SELECT COUNT(*) FROM rides WHERE driver_id=u.id) rides_count,
            (SELECT COUNT(*) FROM bookings WHERE user_id=u.id) bookings_count
     FROM users u ORDER BY u.id DESC LIMIT 50"),MYSQLI_ASSOC);
$all_rides=mysqli_fetch_all(mysqli_query($conn,
    "SELECT r.*,(SELECT COUNT(*) FROM bookings WHERE ride_id=r.id) booking_count
     FROM rides r ORDER BY r.created_at DESC LIMIT 30"),MYSQLI_ASSOC);
$promos=mysqli_fetch_all(mysqli_query($conn,"SELECT * FROM promo_codes ORDER BY created_at DESC"),MYSQLI_ASSOC);
$sos_alerts=mysqli_fetch_all(mysqli_query($conn,
    "SELECT s.*,u.name FROM sos_alerts s JOIN users u ON u.id=s.user_id ORDER BY s.created_at DESC LIMIT 20"),MYSQLI_ASSOC);

// Revenue by day (last 7 days)
$rev_data=mysqli_fetch_all(mysqli_query($conn,
    "SELECT DATE(created_at) d,SUM(price) s FROM bookings WHERE payment_status='paid' AND created_at>=DATE_SUB(NOW(),INTERVAL 7 DAY) GROUP BY DATE(created_at) ORDER BY d"),MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Admin Dashboard - Carpool Connect</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif}
:root{--primary:#1a2a6c;--secondary:#b21f1f;--accent:#fdbb2d;--dark:#1e1e2e}
body{background:#f0f2f8;min-height:100vh;display:flex}
/* Sidebar */
.sidebar{width:220px;background:var(--dark);color:white;min-height:100vh;padding:1.5rem 0;flex-shrink:0;position:sticky;top:0;height:100vh;overflow-y:auto}
.sidebar .logo{padding:0 1.2rem 1.5rem;border-bottom:1px solid rgba(255,255,255,.1);display:flex;align-items:center;gap:8px;font-size:1.1rem;font-weight:700}
.sidebar .logo i{color:var(--accent)}
.nav-item{display:flex;align-items:center;gap:.7rem;padding:.8rem 1.2rem;color:rgba(255,255,255,.7);text-decoration:none;font-size:.88rem;transition:all .2s;cursor:pointer;border:none;background:none;width:100%;text-align:left}
.nav-item:hover,.nav-item.active{background:rgba(255,255,255,.1);color:white;padding-left:1.5rem}
.nav-item i{width:18px;text-align:center}
.nav-section{padding:.6rem 1.2rem .3rem;font-size:.68rem;text-transform:uppercase;letter-spacing:1px;color:rgba(255,255,255,.3);margin-top:.5rem}
.badge-red{background:var(--secondary);color:white;border-radius:20px;padding:1px 7px;font-size:.68rem;font-weight:700;margin-left:auto}
/* Main */
.main{flex:1;padding:1.5rem;overflow-y:auto;max-width:calc(100vw - 220px)}
.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem}
.topbar h1{color:var(--primary);font-size:1.4rem}
/* Stats */
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;margin-bottom:1.5rem}
.stat-card{background:white;border-radius:14px;padding:1.2rem;box-shadow:0 3px 10px rgba(0,0,0,.06);border-top:3px solid transparent}
.stat-card.blue{border-top-color:var(--primary)}.stat-card.red{border-top-color:var(--secondary)}.stat-card.green{border-top-color:#28a745}.stat-card.yellow{border-top-color:var(--accent)}.stat-card.purple{border-top-color:#6f42c1}.stat-card.danger{border-top-color:#dc3545}
.stat-card .icon{font-size:1.5rem;margin-bottom:.5rem}
.stat-card .num{font-size:1.8rem;font-weight:700;color:var(--primary)}
.stat-card .lbl{font-size:.78rem;color:#888;margin-top:2px}
/* Table */
.card{background:white;border-radius:14px;padding:1.3rem;box-shadow:0 3px 10px rgba(0,0,0,.06);margin-bottom:1.3rem}
.card h3{color:var(--primary);margin-bottom:1rem;display:flex;align-items:center;gap:.5rem;font-size:.95rem}
table{width:100%;border-collapse:collapse}
th{text-align:left;padding:.6rem .8rem;font-size:.78rem;text-transform:uppercase;letter-spacing:.4px;color:#888;border-bottom:2px solid #f0f0f0}
td{padding:.7rem .8rem;font-size:.85rem;border-bottom:1px solid #f8f8f8;vertical-align:middle}
tr:last-child td{border-bottom:none}
tr:hover td{background:#fafafe}
.badge{padding:.25rem .7rem;border-radius:20px;font-size:.72rem;font-weight:600}
.badge-paid{background:#d4edda;color:#155724}.badge-unpaid{background:#fff3cd;color:#856404}
.badge-active{background:#cce5ff;color:#004085}.badge-cancelled{background:#f8d7da;color:#721c24}
.badge-verified{background:#d4edda;color:#155724}.badge-pending{background:#fff3cd;color:#856404}
.badge-suspended{background:#f8d7da;color:#721c24}
.btn{padding:6px 13px;border-radius:5px;border:none;cursor:pointer;font-size:.78rem;font-weight:600;display:inline-flex;align-items:center;gap:4px;transition:all .2s;text-decoration:none}
.btn-sm-danger{background:#f8d7da;color:#721c24}.btn-sm-danger:hover{background:#dc3545;color:white}
.btn-sm-success{background:#d4edda;color:#155724}.btn-sm-success:hover{background:#28a745;color:white}
.btn-sm-primary{background:#cce5ff;color:#004085}.btn-sm-primary:hover{background:var(--primary);color:white}
.btn-primary-full{background:var(--primary);color:white;padding:9px 20px;border-radius:8px;font-size:.88rem}
input,select{padding:9px 11px;border:2px solid #e1e1e1;border-radius:7px;font-size:.88rem;width:100%}
input:focus,select:focus{border-color:var(--primary);outline:none}
.form-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.8rem;margin-bottom:.8rem}
.sos-alert{background:#fce4ec;border:2px solid #f48fb1;border-radius:10px;padding:.8rem 1rem;display:flex;align-items:center;gap:.8rem;margin-bottom:.6rem}
@media(max-width:768px){.sidebar{display:none}.main{max-width:100vw}.stats-grid{grid-template-columns:1fr 1fr}}
</style>
</head>
<body>
<!-- Sidebar -->
<div class="sidebar">
  <div class="logo"><i class="fas fa-car-side"></i> Admin Panel</div>
  <div class="nav-section">Main</div>
  <a href="?tab=overview" class="nav-item <?php echo $tab==='overview'?'active':'';?>"><i class="fas fa-chart-line"></i> Overview</a>
  <a href="?tab=users"    class="nav-item <?php echo $tab==='users'?'active':'';?>"><i class="fas fa-users"></i> Users</a>
  <a href="?tab=rides"    class="nav-item <?php echo $tab==='rides'?'active':'';?>"><i class="fas fa-car"></i> Rides</a>
  <a href="?tab=bookings" class="nav-item <?php echo $tab==='bookings'?'active':'';?>"><i class="fas fa-ticket-alt"></i> Bookings</a>
  <div class="nav-section">Tools</div>
  <a href="?tab=promos"   class="nav-item <?php echo $tab==='promos'?'active':'';?>"><i class="fas fa-tag"></i> Promo Codes</a>
  <a href="?tab=sos"      class="nav-item <?php echo $tab==='sos'?'active':'';?>"><i class="fas fa-exclamation-triangle"></i> SOS Alerts <?php if($stats['sos']>0):?><span class="badge-red"><?php echo $stats['sos'];?></span><?php endif;?></a>
  <div class="nav-section">System</div>
  <a href="passenger_dashboard.php" class="nav-item"><i class="fas fa-arrow-left"></i> Back to App</a>
  <a href="logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">
<!-- ── Overview ── -->
<?php if($tab==='overview'):?>
<div class="topbar"><h1><i class="fas fa-chart-line"></i> Overview</h1><span style="color:#888;font-size:.85rem"><?php echo date('D, M j Y');?></span></div>
<div class="stats-grid">
  <div class="stat-card blue"><div class="icon">👥</div><div class="num"><?php echo $stats['users'];?></div><div class="lbl">Total Users</div></div>
  <div class="stat-card green"><div class="icon">🚗</div><div class="num"><?php echo $stats['rides'];?></div><div class="lbl">Active Rides</div></div>
  <div class="stat-card yellow"><div class="icon">🎫</div><div class="num"><?php echo $stats['bookings'];?></div><div class="lbl">Total Bookings</div></div>
  <div class="stat-card red"><div class="icon">💰</div><div class="num">KSh <?php echo number_format($stats['revenue'],0);?></div><div class="lbl">Total Revenue</div></div>
  <div class="stat-card purple"><div class="icon">📊</div><div class="num">KSh <?php echo number_format($stats['commission'],0);?></div><div class="lbl">Commission (10%)</div></div>
  <?php if($stats['sos']>0):?><div class="stat-card danger"><div class="icon">🚨</div><div class="num"><?php echo $stats['sos'];?></div><div class="lbl">Active SOS</div></div><?php endif;?>
</div>
<!-- Recent Bookings -->
<div class="card">
  <h3><i class="fas fa-ticket-alt"></i> Recent Bookings</h3>
  <table>
    <tr><th>#</th><th>Passenger</th><th>Route</th><th>Driver</th><th>Amount</th><th>Payment</th><th>Date</th></tr>
    <?php foreach($recent_bookings as $b):?>
    <tr>
      <td>#<?php echo $b['id'];?></td>
      <td><?php echo htmlspecialchars($b['passenger_name']??'');?></td>
      <td><?php echo htmlspecialchars($b['from']);?> → <?php echo htmlspecialchars($b['to']);?></td>
      <td><?php echo htmlspecialchars($b['driver']);?></td>
      <td>KSh <?php echo number_format($b['price'],2);?></td>
      <td><span class="badge badge-<?php echo $b['payment_status'];?>"><?php echo strtoupper($b['payment_status']);?></span></td>
      <td><?php echo date('M j',strtotime($b['created_at']));?></td>
    </tr>
    <?php endforeach;?>
  </table>
</div>

<!-- ── Users ── -->
<?php elseif($tab==='users'):?>
<div class="topbar"><h1><i class="fas fa-users"></i> All Users</h1></div>
<div class="card">
  <table>
    <tr><th>ID</th><th>Name</th><th>Email</th><th>Rides</th><th>Bookings</th><th>Rating</th><th>Status</th><th>Actions</th></tr>
    <?php foreach($all_users as $u):?>
    <tr>
      <td>#<?php echo $u['id'];?></td>
      <td><?php echo htmlspecialchars($u['name']);?><?php if($u['is_verified']):?> <span class="badge badge-verified">✓</span><?php endif;?></td>
      <td style="font-size:.8rem;color:#888"><?php echo htmlspecialchars($u['email']??'');?></td>
      <td><?php echo $u['rides_count'];?></td>
      <td><?php echo $u['bookings_count'];?></td>
      <td><?php if($u['avg_rating']>0): echo number_format($u['avg_rating'],1).'★'; else: echo '–'; endif;?></td>
      <td><span class="badge <?php echo $u['is_suspended']?'badge-cancelled':'badge-active';?>"><?php echo $u['is_suspended']?'SUSPENDED':'ACTIVE';?></span></td>
      <td style="display:flex;gap:.3rem;flex-wrap:wrap">
        <?php if(!$u['is_verified']):?>
        <form method="POST" style="display:inline"><input type="hidden" name="user_id" value="<?php echo $u['id'];?>"><button class="btn btn-sm-success" name="verify_driver"><i class="fas fa-check"></i> Verify</button></form>
        <?php endif;?>
        <?php if(!$u['is_suspended']):?>
        <form method="POST" style="display:inline"><input type="hidden" name="user_id" value="<?php echo $u['id'];?>"><button class="btn btn-sm-danger" name="suspend_user">Suspend</button></form>
        <?php else:?>
        <form method="POST" style="display:inline"><input type="hidden" name="user_id" value="<?php echo $u['id'];?>"><button class="btn btn-sm-success" name="unsuspend_user">Unsuspend</button></form>
        <?php endif;?>
      </td>
    </tr>
    <?php endforeach;?>
  </table>
</div>

<!-- ── Rides ── -->
<?php elseif($tab==='rides'):?>
<div class="topbar"><h1><i class="fas fa-car"></i> All Rides</h1></div>
<div class="card">
  <table>
    <tr><th>ID</th><th>Route</th><th>Driver</th><th>Date</th><th>Seats</th><th>Price</th><th>Bookings</th><th>Status</th></tr>
    <?php foreach($all_rides as $r):?>
    <tr>
      <td>#<?php echo $r['id'];?></td>
      <td><?php echo htmlspecialchars($r['from']);?> → <?php echo htmlspecialchars($r['to']);?></td>
      <td><?php echo htmlspecialchars($r['driver']);?></td>
      <td><?php echo date('M j, Y',strtotime($r['date']));?></td>
      <td><?php echo $r['seats'];?></td>
      <td>KSh <?php echo number_format($r['price'],2);?></td>
      <td><?php echo $r['booking_count'];?></td>
      <td><span class="badge badge-<?php echo $r['status']==='active'?'active':'cancelled';?>"><?php echo strtoupper($r['status']);?></span></td>
    </tr>
    <?php endforeach;?>
  </table>
</div>

<!-- ── Bookings ── -->
<?php elseif($tab==='bookings'):?>
<div class="topbar"><h1><i class="fas fa-ticket-alt"></i> All Bookings</h1></div>
<div class="card">
  <table>
    <tr><th>#</th><th>Passenger</th><th>Route</th><th>Price</th><th>Payment</th><th>M-Pesa Code</th><th>Date</th></tr>
    <?php foreach($recent_bookings as $b):?>
    <tr>
      <td>#<?php echo $b['id'];?></td>
      <td><?php echo htmlspecialchars($b['passenger_name']??'');?></td>
      <td><?php echo htmlspecialchars($b['from']);?> → <?php echo htmlspecialchars($b['to']);?></td>
      <td>KSh <?php echo number_format($b['price'],2);?></td>
      <td><span class="badge badge-<?php echo $b['payment_status'];?>"><?php echo strtoupper($b['payment_status']);?></span></td>
      <td style="font-size:.78rem;color:#888"><?php echo htmlspecialchars($b['mpesa_code']??'—');?></td>
      <td><?php echo date('M j, Y',strtotime($b['created_at']));?></td>
    </tr>
    <?php endforeach;?>
  </table>
</div>

<!-- ── Promo Codes ── -->
<?php elseif($tab==='promos'):?>
<div class="topbar"><h1><i class="fas fa-tag"></i> Promo Codes</h1></div>
<div class="card">
  <h3><i class="fas fa-plus"></i> Create Promo Code</h3>
  <form method="POST">
    <div class="form-row">
      <div><label style="font-size:.82rem;font-weight:600">Code</label><input type="text" name="code" placeholder="e.g. RIDE50" style="text-transform:uppercase"></div>
      <div><label style="font-size:.82rem;font-weight:600">Type</label><select name="discount_type"><option value="fixed">Fixed (KSh)</option><option value="percent">Percent (%)</option></select></div>
      <div><label style="font-size:.82rem;font-weight:600">Value</label><input type="number" name="discount_value" min="1" placeholder="e.g. 50"></div>
      <div><label style="font-size:.82rem;font-weight:600">Max Uses</label><input type="number" name="max_uses" placeholder="Leave blank = unlimited"></div>
      <div><label style="font-size:.82rem;font-weight:600">Expires At</label><input type="date" name="expires_at"></div>
    </div>
    <button type="submit" name="add_promo" class="btn btn-primary-full"><i class="fas fa-plus"></i> Create Code</button>
  </form>
</div>
<div class="card">
  <h3><i class="fas fa-list"></i> All Promo Codes</h3>
  <table>
    <tr><th>Code</th><th>Type</th><th>Value</th><th>Used</th><th>Max</th><th>Expires</th><th>Status</th></tr>
    <?php foreach($promos as $p):?>
    <tr>
      <td><strong><?php echo htmlspecialchars($p['code']);?></strong></td>
      <td><?php echo ucfirst($p['discount_type']);?></td>
      <td><?php echo $p['discount_type']==='percent'?$p['discount_value'].'%':'KSh '.$p['discount_value'];?></td>
      <td><?php echo $p['used_count'];?></td>
      <td><?php echo $p['max_uses']??'∞';?></td>
      <td><?php echo $p['expires_at']?date('M j, Y',strtotime($p['expires_at'])):'Never';?></td>
      <td><span class="badge <?php echo $p['is_active']?'badge-active':'badge-cancelled';?>"><?php echo $p['is_active']?'ACTIVE':'INACTIVE';?></span></td>
    </tr>
    <?php endforeach;?>
  </table>
</div>

<!-- ── SOS Alerts ── -->
<?php elseif($tab==='sos'):?>
<div class="topbar"><h1 style="color:#dc3545"><i class="fas fa-exclamation-triangle"></i> SOS Alerts</h1></div>
<?php if(empty($sos_alerts)):?>
<div class="card" style="text-align:center;padding:3rem;color:#888"><i class="fas fa-shield-alt" style="font-size:3rem;color:#28a745;display:block;margin-bottom:1rem"></i><h3>No SOS Alerts</h3><p>All clear!</p></div>
<?php else: foreach($sos_alerts as $s):?>
<div class="sos-alert">
  <i class="fas fa-exclamation-triangle" style="font-size:1.5rem;color:#dc3545;flex-shrink:0"></i>
  <div style="flex:1">
    <strong><?php echo htmlspecialchars($s['name']);?></strong> triggered SOS
    <?php if($s['latitude']):?> · <a href="https://maps.google.com/?q=<?php echo $s['latitude'];?>,<?php echo $s['longitude'];?>" target="_blank" style="color:var(--primary)"><i class="fas fa-map-marker-alt"></i> View Location</a><?php endif;?>
    <div style="font-size:.78rem;color:#888;margin-top:2px"><?php echo date('M j Y g:i A',strtotime($s['created_at']));?> · Status: <?php echo strtoupper($s['status']);?></div>
  </div>
  <?php if($s['status']==='active'):?>
  <a href="?tab=sos&resolve=<?php echo $s['id'];?>" class="btn btn-sm-success">Resolve</a>
  <?php endif;?>
</div>
<?php endforeach; endif;?>
<?php endif;?>
</div>
</body>
</html>
