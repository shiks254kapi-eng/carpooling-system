<?php
session_start();
require_once 'db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
initializeSession();
$user_id   = (int)$_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';

// Mark all as read
if (isset($_GET['mark_read'])) {
    $mu = mysqli_prepare($conn,"UPDATE notifications SET is_read=1 WHERE user_id=?");
    mysqli_stmt_bind_param($mu,"i",$user_id); mysqli_stmt_execute($mu);
    header("Location: notifications.php"); exit();
}
// Delete one
if (isset($_GET['delete'])) {
    $del = mysqli_prepare($conn,"DELETE FROM notifications WHERE id=? AND user_id=?");
    $did=(int)$_GET['delete'];
    mysqli_stmt_bind_param($del,"ii",$did,$user_id); mysqli_stmt_execute($del);
    header("Location: notifications.php"); exit();
}

$nq = mysqli_prepare($conn,"SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
mysqli_stmt_bind_param($nq,"i",$user_id); mysqli_stmt_execute($nq);
$notifs = mysqli_fetch_all(mysqli_stmt_get_result($nq),MYSQLI_ASSOC);
$unread = count(array_filter($notifs,fn($n)=>!$n['is_read']));

// Mark fetched ones as read
$mr = mysqli_prepare($conn,"UPDATE notifications SET is_read=1 WHERE user_id=?");
mysqli_stmt_bind_param($mr,"i",$user_id); mysqli_stmt_execute($mr);

$icons=['booking'=>['fa-ticket-alt','#1a2a6c'],'payment'=>['fa-check-circle','#28a745'],
        'ride'=>['fa-car','#f59e0b'],'cancel'=>['fa-times-circle','#dc3545'],
        'message'=>['fa-comment','#17a2b8'],'sos'=>['fa-exclamation-triangle','#dc3545'],
        'waitlist'=>['fa-clock','#6f42c1'],'promo'=>['fa-tag','#fd7e14']];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Notifications - Carpool Connect</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif}
:root{--primary:#1a2a6c;--secondary:#b21f1f;--accent:#fdbb2d}
body{background:linear-gradient(135deg,#f8f9fa,#e9ecef);min-height:100vh}
.navbar{background:linear-gradient(45deg,var(--primary),var(--secondary));padding:1rem 2rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem}
.logo{display:flex;align-items:center;gap:10px;font-size:1.4rem;font-weight:700;color:white}.logo i{color:var(--accent)}
.nav-links{display:flex;gap:1.5rem;flex-wrap:wrap}
.nav-links a{color:white;text-decoration:none;font-size:.9rem;display:flex;align-items:center;gap:5px}
.nav-links a:hover,.nav-links a.active{color:var(--accent);font-weight:600}
.notif-badge{background:var(--secondary);color:white;border-radius:50%;width:18px;height:18px;font-size:.68rem;display:inline-flex;align-items:center;justify-content:center;font-weight:700}
.user-menu{display:flex;align-items:center;gap:.8rem}
.avatar{width:36px;height:36px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--primary)}
.logout-btn{background:rgba(255,255,255,.2);color:white;border:none;padding:7px 14px;border-radius:5px;text-decoration:none;font-size:.85rem;display:flex;align-items:center;gap:5px}
.container{max-width:720px;margin:2rem auto;padding:0 1.5rem}
.page-header{background:white;border-radius:14px;padding:1.2rem 1.5rem;margin-bottom:1.2rem;box-shadow:0 4px 12px rgba(0,0,0,.05);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.8rem}
.page-header h1{color:var(--primary);font-size:1.3rem;display:flex;align-items:center;gap:.6rem}
.btn{padding:8px 16px;border-radius:6px;border:none;cursor:pointer;font-size:.85rem;font-weight:600;display:inline-flex;align-items:center;gap:5px;text-decoration:none;transition:all .2s}
.btn-outline{background:white;color:#555;border:2px solid #ddd}.btn-outline:hover{background:#f0f0f0}
.notif-list{display:grid;gap:.7rem}
.notif-item{background:white;border-radius:12px;padding:1rem 1.2rem;box-shadow:0 3px 10px rgba(0,0,0,.05);display:flex;align-items:flex-start;gap:1rem;border-left:4px solid #eee;transition:transform .2s}
.notif-item:hover{transform:translateX(3px)}
.notif-item.unread{border-left-color:var(--primary);background:#f8f9ff}
.notif-icon{width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1rem}
.notif-body{flex:1}
.notif-title{font-weight:600;font-size:.92rem;color:#333;margin-bottom:.2rem}
.notif-msg{font-size:.85rem;color:#666;line-height:1.4}
.notif-time{font-size:.75rem;color:#aaa;margin-top:.3rem}
.notif-actions{display:flex;gap:.4rem;flex-shrink:0}
.btn-icon{width:30px;height:30px;border-radius:50%;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:.8rem;background:#f0f0f0;color:#666;transition:all .2s;text-decoration:none}
.btn-icon:hover{background:#e0e0e0}
.empty-state{text-align:center;padding:3rem;background:white;border-radius:14px}
.empty-state i{font-size:3.5rem;color:#ddd;display:block;margin-bottom:1rem}
</style>
</head>
<body>
<nav class="navbar">
  <div class="logo"><i class="fas fa-car"></i><span>Carpool Connect</span></div>
  <div class="nav-links">
    <a href="passenger_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <a href="book_ride.php"><i class="fas fa-search"></i> Book Ride</a>
    <a href="pending_rides.php"><i class="fas fa-clock"></i> My Bookings</a>
    <a href="wallet.php"><i class="fas fa-wallet"></i> Wallet</a>
    <a href="notifications.php" class="active"><i class="fas fa-bell"></i> Notifications <?php if($unread>0):?><span class="notif-badge"><?php echo $unread;?></span><?php endif;?></a>
  </div>
  <div class="user-menu">
    <div class="avatar"><?php echo strtoupper(substr($user_name,0,1));?></div>
    <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</nav>
<div class="container">
  <div class="page-header">
    <h1><i class="fas fa-bell"></i> Notifications <?php if($unread>0):?><span style="background:var(--secondary);color:white;border-radius:20px;padding:2px 10px;font-size:.7rem"><?php echo $unread;?> new</span><?php endif;?></h1>
    <?php if(!empty($notifs)):?>
    <a href="?mark_read=1" class="btn btn-outline"><i class="fas fa-check-double"></i> Mark All Read</a>
    <?php endif;?>
  </div>
  <?php if(empty($notifs)):?>
  <div class="empty-state"><i class="fas fa-bell-slash"></i><h3>No Notifications</h3><p>You're all caught up!</p></div>
  <?php else:?>
  <div class="notif-list">
    <?php foreach($notifs as $n):
      $type=$n['type']??'ride';
      [$ico,$col]=$icons[$type]??['fa-info-circle','#888'];
    ?>
    <div class="notif-item <?php echo $n['is_read']?'':'unread';?>">
      <div class="notif-icon" style="background:<?php echo $col;?>22;color:<?php echo $col;?>">
        <i class="fas <?php echo $ico;?>"></i>
      </div>
      <div class="notif-body">
        <div class="notif-title"><?php echo htmlspecialchars($n['title']);?></div>
        <div class="notif-msg"><?php echo htmlspecialchars($n['body']);?></div>
        <div class="notif-time"><i class="far fa-clock"></i> <?php
          $diff=time()-strtotime($n['created_at']);
          if($diff<60) echo "Just now";
          elseif($diff<3600) echo floor($diff/60)."m ago";
          elseif($diff<86400) echo floor($diff/3600)."h ago";
          else echo date('M j',strtotime($n['created_at']));
        ?></div>
      </div>
      <div class="notif-actions">
        <?php if($n['link']):?>
        <a href="<?php echo htmlspecialchars($n['link']);?>" class="btn-icon" title="View"><i class="fas fa-arrow-right"></i></a>
        <?php endif;?>
        <a href="?delete=<?php echo $n['id'];?>" class="btn-icon" title="Delete" onclick="return confirm('Delete this notification?')"><i class="fas fa-trash"></i></a>
      </div>
    </div>
    <?php endforeach;?>
  </div>
  <?php endif;?>
</div>
</body>
</html>
