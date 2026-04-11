<?php
session_start();
require_once 'db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
initializeSession();
$user_id   = (int)$_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';
$booking_id= (int)($_GET['booking_id'] ?? 0);
if (!$booking_id) { header("Location: pending_rides.php"); exit(); }

// Fetch booking + ride info
$bq = mysqli_prepare($conn,
    "SELECT b.*,r.`from`,r.`to`,r.date,r.driver,r.driver_id,r.car
     FROM bookings b JOIN rides r ON b.ride_id=r.id
     WHERE b.id=? AND b.user_id=? AND b.payment_status='paid'");
mysqli_stmt_bind_param($bq,"ii",$booking_id,$user_id);
mysqli_stmt_execute($bq);
$booking=mysqli_fetch_assoc(mysqli_stmt_get_result($bq));
if (!$booking) { header("Location: pending_rides.php"); exit(); }

// Already rated?
$rq=mysqli_prepare($conn,"SELECT id FROM ratings WHERE booking_id=? AND reviewer_id=? AND role='passenger'");
mysqli_stmt_bind_param($rq,"ii",$booking_id,$user_id); mysqli_stmt_execute($rq);
mysqli_stmt_store_result($rq);
$already_rated = mysqli_stmt_num_rows($rq)>0;

$success=$error='';
if ($_SERVER['REQUEST_METHOD']==='POST' && !$already_rated) {
    $rating  = (int)($_POST['rating']  ?? 0);
    $comment = trim($_POST['comment']  ?? '');
    if ($rating<1||$rating>5) { $error="Please select a rating."; }
    else {
        $ins=mysqli_prepare($conn,
            "INSERT INTO ratings (booking_id,ride_id,reviewer_id,reviewed_id,role,rating,comment)
             VALUES (?,?,?,?,'passenger',?,?)");
        mysqli_stmt_bind_param($ins,"iiiiii",$booking_id,$booking['ride_id'],$user_id,$booking['driver_id'],$rating,$comment);
        // Fix types
        $ins2=mysqli_prepare($conn,
            "INSERT INTO ratings (booking_id,ride_id,reviewer_id,reviewed_id,role,rating,comment)
             VALUES (?,?,?,?,'passenger',?,?)");
        mysqli_stmt_bind_param($ins2,"iiiiis",$booking_id,$booking['ride_id'],$user_id,$booking['driver_id'],$rating,$comment);
        if (mysqli_stmt_execute($ins2)) {
            // Update driver avg rating
            $avg=mysqli_prepare($conn,
                "UPDATE users SET avg_rating=(SELECT ROUND(AVG(rating),2) FROM ratings WHERE reviewed_id=? AND role='passenger'),
                                  total_ratings=(SELECT COUNT(*) FROM ratings WHERE reviewed_id=? AND role='passenger')
                 WHERE id=?");
            mysqli_stmt_bind_param($avg,"iii",$booking['driver_id'],$booking['driver_id'],$booking['driver_id']);
            mysqli_stmt_execute($avg);
            // Notify driver
            $notif=mysqli_prepare($conn,"INSERT INTO notifications (user_id,type,title,body,link) VALUES (?,'rating','New Rating!',?,?)");
            $nb="$user_name rated your ride ".str_repeat('★',$rating); $nl="manage_rides.php";
            mysqli_stmt_bind_param($notif,"iss",$booking['driver_id'],$nb,$nl); mysqli_stmt_execute($notif);
            $success="Rating submitted! Thank you.";
            $already_rated=true;
        } else { $error="Failed to submit rating: ".mysqli_error($conn); }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Rate Your Ride - Carpool Connect</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif}
:root{--primary:#1a2a6c;--accent:#fdbb2d}
body{background:linear-gradient(135deg,#f8f9fa,#e9ecef);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1.5rem}
.card{background:white;border-radius:20px;padding:2rem;width:100%;max-width:480px;box-shadow:0 10px 30px rgba(0,0,0,.1)}
.card-header{text-align:center;margin-bottom:1.5rem}
.card-header i{font-size:3rem;color:var(--accent);display:block;margin-bottom:.5rem}
.card-header h2{color:var(--primary);font-size:1.5rem}
.ride-info{background:#f8f9fa;border-radius:10px;padding:1rem;margin-bottom:1.5rem;border-left:4px solid var(--primary)}
.ride-info .route{font-weight:700;color:var(--primary);font-size:1rem;margin-bottom:.4rem}
.ride-info .meta{font-size:.85rem;color:#666;display:flex;align-items:center;gap:.8rem;flex-wrap:wrap}
.driver-row{display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;padding:.8rem;background:#fffdf0;border-radius:10px}
.driver-av{width:50px;height:50px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.2rem;color:var(--primary)}
.driver-av .big{font-size:1.4rem}
label{display:block;font-weight:600;color:#444;margin-bottom:.6rem;font-size:.9rem}
.star-rating{display:flex;gap:.5rem;margin-bottom:1.5rem;justify-content:center}
.star-rating input{display:none}
.star-rating label{font-size:2.5rem;color:#ddd;cursor:pointer;margin:0;font-weight:400;transition:color .15s}
.star-rating input:checked~label,.star-rating label:hover,.star-rating label:hover~label{color:#f59e0b}
.star-rating{flex-direction:row-reverse;justify-content:center}
.star-rating input:checked~label{color:#f59e0b}
textarea{width:100%;padding:11px 13px;border:2px solid #e1e1e1;border-radius:8px;font-size:.9rem;resize:vertical;min-height:90px;font-family:inherit}
textarea:focus{border-color:var(--primary);outline:none}
.btn{width:100%;padding:13px;border-radius:10px;border:none;cursor:pointer;font-weight:700;font-size:1rem;display:flex;align-items:center;justify-content:center;gap:8px;margin-top:1rem;transition:all .2s}
.btn-primary{background:var(--primary);color:white}.btn-primary:hover{background:#152258}
.btn-outline{background:white;color:#555;border:2px solid #ddd;margin-top:.5rem}.btn-outline:hover{background:#f8f9fa}
.alert{padding:12px;border-radius:8px;margin-bottom:1rem;font-size:.88rem;display:flex;align-items:center;gap:8px}
.alert-success{background:#d4edda;color:#155724}.alert-error{background:#f8d7da;color:#721c24}
.already-rated{text-align:center;padding:1.5rem}
.already-rated i{font-size:3rem;color:#28a745;display:block;margin-bottom:.8rem}
</style>
</head>
<body>
<div class="card">
  <div class="card-header">
    <i class="fas fa-star"></i>
    <h2>Rate Your Ride</h2>
    <p style="color:#888;font-size:.88rem">How was your experience?</p>
  </div>
  <div class="ride-info">
    <div class="route"><?php echo htmlspecialchars($booking['from']);?> → <?php echo htmlspecialchars($booking['to']);?></div>
    <div class="meta">
      <span><i class="far fa-calendar"></i> <?php echo date('M j, Y',strtotime($booking['date']));?></span>
      <span><i class="fas fa-car"></i> <?php echo htmlspecialchars($booking['car']??'');?></span>
    </div>
  </div>
  <div class="driver-row">
    <div class="driver-av"><span class="big"><?php echo strtoupper(substr($booking['driver'],0,1));?></span></div>
    <div><strong style="font-size:1rem"><?php echo htmlspecialchars($booking['driver']);?></strong><div style="font-size:.82rem;color:#888;margin-top:2px">Your driver</div></div>
  </div>
  <?php if($success):?><div class="alert alert-success"><i class="fas fa-check-circle"></i><?php echo $success;?></div><?php endif;?>
  <?php if($error):  ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><?php echo htmlspecialchars($error);?></div><?php endif;?>
  <?php if($already_rated&&!$error):?>
  <div class="already-rated">
    <i class="fas fa-check-circle"></i>
    <h3 style="color:#28a745;margin-bottom:.5rem">Rating Submitted!</h3>
    <p style="color:#888;font-size:.88rem">Thank you for your feedback.</p>
    <a href="pending_rides.php" class="btn btn-outline" style="max-width:200px;margin:1rem auto 0">Back to Bookings</a>
  </div>
  <?php else:?>
  <form method="POST">
    <label style="text-align:center;display:block">Tap to rate</label>
    <div class="star-rating">
      <?php for($i=5;$i>=1;$i--):?>
      <input type="radio" name="rating" id="s<?php echo $i;?>" value="<?php echo $i;?>" <?php echo isset($_POST['rating'])&&$_POST['rating']==$i?'checked':'';?>>
      <label for="s<?php echo $i;?>" title="<?php echo $i;?> star<?php echo $i>1?'s':'';?>">★</label>
      <?php endfor;?>
    </div>
    <div style="margin-bottom:1rem">
      <label>Leave a comment (optional)</label>
      <textarea name="comment" placeholder="How was the ride? Was the driver punctual, friendly?"><?php echo htmlspecialchars($_POST['comment']??'');?></textarea>
    </div>
    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit Rating</button>
    <a href="pending_rides.php" class="btn btn-outline">Skip</a>
  </form>
  <?php endif;?>
</div>
</body>
</html>
