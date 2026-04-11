<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
if (isDriver())                   { header("Location: driver_dashboard.php"); exit(); }
initializeSession();
$user_name = $_SESSION['user_name'] ?? 'User';
$user_id   = (int)$_SESSION['user_id'];
$success = $error = '';

// ── Handle booking ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_ride'])) {
    $ride_id        = (int)($_POST['ride_id'] ?? 0);
    $promo_code     = strtoupper(trim($_POST['promo_code'] ?? ''));
    $pickup_lat     = $_POST['pickup_lat']     ?? null;
    $pickup_lng     = $_POST['pickup_lng']     ?? null;
    $pickup_address = trim($_POST['pickup_address'] ?? '');

    $chk = mysqli_prepare($conn, "SELECT id FROM bookings WHERE ride_id=? AND user_id=? AND status='active'");
    mysqli_stmt_bind_param($chk, "ii", $ride_id, $user_id);
    mysqli_stmt_execute($chk); mysqli_stmt_store_result($chk);
    if (mysqli_stmt_num_rows($chk) > 0) {
        $error = "You have already booked this ride.";
    } else {
        $rs = mysqli_prepare($conn, "SELECT id, seats, price FROM rides WHERE id=? AND seats>0 AND status='active'");
        mysqli_stmt_bind_param($rs, "i", $ride_id);
        mysqli_stmt_execute($rs);
        $ride_row = mysqli_fetch_assoc(mysqli_stmt_get_result($rs));
        if (!$ride_row) {
            $error = "Sorry, this ride is no longer available.";
        } else {
            $final_price = (float)$ride_row['price'];
            $promo_id = null;
            if ($promo_code) {
                $ps = mysqli_prepare($conn,
                    "SELECT p.* FROM promo_codes p
                     LEFT JOIN promo_uses pu ON pu.promo_id=p.id AND pu.user_id=?
                     WHERE p.code=? AND p.is_active=1
                       AND (p.expires_at IS NULL OR p.expires_at > NOW())
                       AND (p.max_uses IS NULL OR p.used_count < p.max_uses)
                       AND pu.id IS NULL");
                mysqli_stmt_bind_param($ps, "is", $user_id, $promo_code);
                mysqli_stmt_execute($ps);
                $promo = mysqli_fetch_assoc(mysqli_stmt_get_result($ps));
                if ($promo) {
                    $promo_id = $promo['id'];
                    $final_price = $promo['discount_type']==='percent'
                        ? max(0, $final_price - $final_price*$promo['discount_value']/100)
                        : max(0, $final_price - $promo['discount_value']);
                } else {
                    $error = "Invalid or expired promo code.";
                }
            }
            if (!$error) {
                // Check wallet
                $wq = mysqli_prepare($conn, "SELECT balance FROM wallets WHERE user_id=?");
                mysqli_stmt_bind_param($wq, "i", $user_id);
                mysqli_stmt_execute($wq);
                $wrow = mysqli_fetch_assoc(mysqli_stmt_get_result($wq));
                $use_wallet = isset($_POST['pay_wallet']) && $wrow && $wrow['balance'] >= $final_price;
                $pay_status = $use_wallet ? 'paid' : 'unpaid';

                $ins = mysqli_prepare($conn,
                    "INSERT INTO bookings (ride_id,user_id,price,status,payment_status,pickup_lat,pickup_lng,pickup_address)
                     VALUES (?,?,?,'active',?,?,?,?)");
                mysqli_stmt_bind_param($ins, "iidsdds",
                    $ride_id, $user_id, $final_price, $pay_status,
                    $pickup_lat, $pickup_lng, $pickup_address);
                if (mysqli_stmt_execute($ins)) {
                    $new_id = mysqli_insert_id($conn);
                    $upd = mysqli_prepare($conn, "UPDATE rides SET seats=seats-1 WHERE id=? AND seats>0");
                    mysqli_stmt_bind_param($upd, "i", $ride_id); mysqli_stmt_execute($upd);
                    if ($promo_id) {
                        $pu = mysqli_prepare($conn, "INSERT INTO promo_uses (promo_id,user_id,booking_id) VALUES (?,?,?)");
                        mysqli_stmt_bind_param($pu, "iii", $promo_id, $user_id, $new_id); mysqli_stmt_execute($pu);
                        $pc = mysqli_prepare($conn, "UPDATE promo_codes SET used_count=used_count+1 WHERE id=?");
                        mysqli_stmt_bind_param($pc, "i", $promo_id); mysqli_stmt_execute($pc);
                    }
                    if ($use_wallet) {
                        $nb = $wrow['balance'] - $final_price;
                        $wu = mysqli_prepare($conn, "UPDATE wallets SET balance=? WHERE user_id=?");
                        mysqli_stmt_bind_param($wu, "di", $nb, $user_id); mysqli_stmt_execute($wu);
                        $wt = mysqli_prepare($conn, "INSERT INTO wallet_transactions (user_id,type,amount,description,booking_id,balance_after) VALUES (?,'payment',?,?,?,?)");
                        $desc = "Ride payment #$new_id";
                        mysqli_stmt_bind_param($wt, "idsid", $user_id, $final_price, $desc, $new_id, $nb); mysqli_stmt_execute($wt);
                        // Notify driver
                        $notif = mysqli_prepare($conn, "INSERT INTO notifications (user_id,type,title,body,link) SELECT driver_id,'booking','New Booking!',?,? FROM rides WHERE id=?");
                        $nb2 = "$user_name booked your ride"; $nl = "manage_rides.php";
                        mysqli_stmt_bind_param($notif, "ssi", $nb2, $nl, $ride_id); mysqli_stmt_execute($notif);
                        header("Location: pending_rides.php?msg=booked_paid"); exit();
                    }
                    // Notify driver
                    $notif = mysqli_prepare($conn, "INSERT INTO notifications (user_id,type,title,body,link) SELECT driver_id,'booking','New Booking!',?,? FROM rides WHERE id=?");
                    $nb2 = "$user_name booked your ride"; $nl = "manage_rides.php";
                    mysqli_stmt_bind_param($notif, "ssi", $nb2, $nl, $ride_id); mysqli_stmt_execute($notif);
                    header("Location: mpesa_payment.php?booking_id=$new_id&amount=$final_price"); exit();
                } else { $error = "Booking failed: " . mysqli_error($conn); }
            }
        }
    }
}

// ── Handle waitlist ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['join_waitlist'])) {
    $rid = (int)($_POST['ride_id'] ?? 0);
    $wl = mysqli_prepare($conn, "INSERT IGNORE INTO waitlist (ride_id,user_id) VALUES (?,?)");
    mysqli_stmt_bind_param($wl, "ii", $rid, $user_id); mysqli_stmt_execute($wl);
    $success = "Added to waitlist! You'll be notified if a seat opens.";
}

// ── Fetch rides ────────────────────────────────────────────────
$pickup = trim($_GET['pickup_location'] ?? '');
$dropoff = trim($_GET['dropoff_location'] ?? '');
$rideDate = trim($_GET['ride_date'] ?? '');
$sql = "SELECT r.*, r.driver as driver_name,
               COALESCE(ROUND(AVG(rt.rating),1),0) as driver_rating,
               COUNT(rt.id) as rating_count,
               (SELECT COUNT(*) FROM waitlist w WHERE w.ride_id=r.id) as waitlist_count,
               u.is_verified
        FROM rides r
        LEFT JOIN ratings rt ON rt.reviewed_id=r.driver_id AND rt.role='driver'
        LEFT JOIN users u ON u.id=r.driver_id
        WHERE r.status='active' AND r.date>=CURDATE() AND r.driver_id!=?";
$params=[$user_id]; $types="i";
if ($pickup)   { $sql.=" AND r.`from` LIKE ?"; $params[]="%$pickup%";  $types.="s"; }
if ($dropoff)  { $sql.=" AND r.`to` LIKE ?";   $params[]="%$dropoff%"; $types.="s"; }
if ($rideDate) { $sql.=" AND r.date=?";         $params[]=$rideDate;    $types.="s"; }
$sql.=" GROUP BY r.id ORDER BY r.date ASC,r.time ASC";
$stmt=mysqli_prepare($conn,$sql); mysqli_stmt_bind_param($stmt,$types,...$params);
mysqli_stmt_execute($stmt);
$available_rides=mysqli_fetch_all(mysqli_stmt_get_result($stmt),MYSQLI_ASSOC);

$wq=mysqli_prepare($conn,"SELECT balance FROM wallets WHERE user_id=?");
mysqli_stmt_bind_param($wq,"i",$user_id); mysqli_stmt_execute($wq);
$wrow=mysqli_fetch_assoc(mysqli_stmt_get_result($wq));
$wallet_balance=(float)($wrow['balance']??0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Book Ride - Carpool Connect</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif}
:root{--primary:#1a2a6c;--secondary:#b21f1f;--accent:#fdbb2d}
body{background:linear-gradient(135deg,#f8f9fa,#e9ecef);min-height:100vh}
.navbar{background:linear-gradient(45deg,var(--primary),var(--secondary));padding:1rem 2rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem}
.logo{display:flex;align-items:center;gap:10px;font-size:1.4rem;font-weight:700;color:white}
.logo i{color:var(--accent)}
.nav-links{display:flex;gap:1.5rem;flex-wrap:wrap}
.nav-links a{color:white;text-decoration:none;font-size:.9rem;display:flex;align-items:center;gap:5px;transition:color .2s}
.nav-links a:hover,.nav-links a.active{color:var(--accent);font-weight:600}
.user-menu{display:flex;align-items:center;gap:.8rem}
.avatar{width:36px;height:36px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--primary)}
.logout-btn{background:rgba(255,255,255,.2);color:white;border:none;padding:7px 14px;border-radius:5px;text-decoration:none;font-size:.85rem;display:flex;align-items:center;gap:5px}
.container{max-width:1050px;margin:2rem auto;padding:0 1.5rem}
.alert{padding:12px 16px;border-radius:8px;margin-bottom:1.2rem;font-size:.9rem;display:flex;align-items:center;gap:8px}
.alert-success{background:#d4edda;color:#155724;border:1px solid #c3e6cb}
.alert-error{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb}
.wallet-bar{background:white;border-radius:12px;padding:.9rem 1.5rem;margin-bottom:1.2rem;box-shadow:0 3px 10px rgba(0,0,0,.06);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem}
.wallet-bal{display:flex;align-items:center;gap:10px;font-weight:600;color:var(--primary)}
.wallet-bal span{color:#28a745;font-size:1.05rem}
.search-card{background:white;border-radius:15px;padding:1.5rem;box-shadow:0 5px 15px rgba(0,0,0,.05);margin-bottom:1.8rem}
.search-form{display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:1rem;align-items:end}
label{display:block;margin-bottom:.4rem;font-weight:500;font-size:.88rem}
input{width:100%;padding:11px 13px;border:2px solid #e1e1e1;border-radius:8px;font-size:.9rem;transition:border .2s}
input:focus{border-color:var(--primary);outline:none}
.rides-grid{display:grid;gap:1.3rem}
.ride-card{background:white;border-radius:14px;padding:1.4rem;box-shadow:0 4px 14px rgba(0,0,0,.06);border-left:4px solid var(--primary);transition:transform .2s,box-shadow .2s}
.ride-card:hover{transform:translateY(-3px);box-shadow:0 8px 24px rgba(0,0,0,.1)}
.ride-card.full{border-left-color:#dc3545}
.ride-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:.9rem;flex-wrap:wrap;gap:.5rem}
.route h3{color:var(--primary);font-size:1.05rem}
.seats-badge{padding:.35rem .9rem;border-radius:20px;font-weight:700;font-size:.82rem;white-space:nowrap}
.seats-ok{background:#e8f5e9;color:#1b5e20}
.seats-low{background:#fff3e0;color:#e65100}
.seats-full{background:#fce4ec;color:#880e4f}
.driver-row{display:flex;align-items:center;gap:.8rem;margin:.7rem 0}
.driver-av{width:40px;height:40px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--primary);flex-shrink:0}
.stars{color:#f59e0b;font-size:.85rem;letter-spacing:1px}
.verified{background:#28a745;color:white;font-size:.65rem;padding:2px 7px;border-radius:10px;font-weight:700;margin-left:5px}
.ride-details{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:.6rem;margin:.8rem 0}
.detail{display:flex;align-items:center;gap:7px;font-size:.87rem;color:#555}
.detail i{color:var(--primary);width:16px;text-align:center}
.ride-foot{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.8rem;border-top:1px solid #f0f0f0;padding-top:1rem;margin-top:.5rem}
.promo-wrap{display:flex;align-items:center;gap:.5rem}
.promo-wrap input{width:120px;padding:7px 10px;font-size:.82rem;border-radius:6px}
.actions{display:flex;gap:.5rem;flex-wrap:wrap}
.btn{padding:9px 16px;border-radius:6px;border:none;cursor:pointer;font-weight:600;font-size:.85rem;display:inline-flex;align-items:center;gap:5px;text-decoration:none;transition:all .2s}
.btn-green{background:#28a745;color:white}.btn-green:hover{background:#218838}
.btn-gold{background:var(--accent);color:var(--primary)}.btn-gold:hover{filter:brightness(.95)}
.btn-outline{background:white;color:#555;border:2px solid #ddd}.btn-outline:hover{background:#f8f9fa}
.btn-navy{background:var(--primary);color:white}.btn-navy:hover{background:#152258}
.pickup-info{font-size:.78rem;color:#28a745;display:flex;align-items:center;gap:4px}
.empty-state{text-align:center;padding:3rem;background:white;border-radius:14px}
.empty-state i{font-size:3.5rem;color:#ddd;display:block;margin-bottom:1rem}
/* Map modal */
.overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:999;align-items:center;justify-content:center}
.overlay.show{display:flex}
.modal{background:white;border-radius:16px;padding:1.5rem;width:90%;max-width:560px;max-height:90vh;overflow-y:auto}
.modal h3{color:var(--primary);margin-bottom:.8rem}
#modal-map{width:100%;height:300px;border-radius:10px;border:2px solid #e1e1e1;margin-bottom:.8rem}
#modal-addr{font-size:.83rem;color:#555;background:#f8f9fa;padding:8px 12px;border-radius:6px;margin-bottom:1rem;min-height:32px}
.modal-foot{display:flex;gap:.8rem;justify-content:flex-end}
@media(max-width:768px){.search-form{grid-template-columns:1fr 1fr}}
@media(max-width:500px){.search-form{grid-template-columns:1fr}.navbar{flex-direction:column;align-items:flex-start}}
</style>
</head>
<body>
<nav class="navbar">
  <div class="logo"><i class="fas fa-car"></i><span>Carpool Connect</span></div>
  <div class="nav-links">
    <a href="passenger_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <a href="book_ride.php" class="active"><i class="fas fa-search"></i> Book Ride</a>
    <a href="pending_rides.php"><i class="fas fa-clock"></i> My Bookings</a>
    <a href="wallet.php"><i class="fas fa-wallet"></i> Wallet</a>
    <a href="notifications.php"><i class="fas fa-bell"></i> Notifications</a>
  </div>
  <div class="user-menu">
    <div class="avatar"><?php echo strtoupper(substr($user_name,0,1)); ?></div>
    <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</nav>

<div class="container">
  <?php if($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i><?php echo $success;?></div><?php endif;?>
  <?php if($error):   ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><?php echo htmlspecialchars($error);?></div><?php endif;?>

  <div class="wallet-bar">
    <div class="wallet-bal"><i class="fas fa-wallet" style="color:#28a745"></i>Wallet: <span>KSh <?php echo number_format($wallet_balance,2);?></span><?php if($wallet_balance>0):?><span style="font-size:.75rem;color:#888;font-weight:400">(can pay directly from wallet)</span><?php endif;?></div>
    <a href="wallet.php" class="btn btn-gold" style="padding:7px 14px;font-size:.82rem"><i class="fas fa-plus"></i> Top Up</a>
  </div>

  <div class="search-card">
    <h2 style="margin-bottom:1.2rem;color:var(--primary)"><i class="fas fa-search"></i> Find Your Ride</h2>
    <form method="GET" class="search-form">
      <div><label>From</label><input type="text" name="pickup_location" placeholder="e.g. Westlands" value="<?php echo htmlspecialchars($pickup);?>"></div>
      <div><label>To</label><input type="text" name="dropoff_location" placeholder="e.g. CBD" value="<?php echo htmlspecialchars($dropoff);?>"></div>
      <div><label>Date</label><input type="date" name="ride_date" min="<?php echo date('Y-m-d');?>" value="<?php echo htmlspecialchars($rideDate);?>"></div>
      <button type="submit" class="btn btn-navy" style="height:44px"><i class="fas fa-search"></i> Search</button>
    </form>
  </div>

  <div class="rides-grid">
  <?php if(empty($available_rides)):?>
    <div class="empty-state"><i class="fas fa-car-side"></i><h3>No Rides Found</h3><p>Try different filters or check back later.</p></div>
  <?php else: foreach($available_rides as $ride):
    $seats=(int)$ride['seats'];
    $sc=$seats===0?'seats-full':($seats<=2?'seats-low':'seats-ok');
    $sl=$seats===0?'Full':"$seats Seats";
    $rat=round((float)$ride['driver_rating'],1);
    $canWallet=$wallet_balance>=(float)$ride['price'];
  ?>
  <div class="ride-card <?php echo $seats===0?'full':'';?>">
    <div class="ride-header">
      <div class="route"><h3><?php echo htmlspecialchars($ride['from']);?> → <?php echo htmlspecialchars($ride['to']);?></h3></div>
      <span class="seats-badge <?php echo $sc;?>"><?php echo $sl;?></span>
    </div>
    <div class="driver-row">
      <div class="driver-av"><?php echo strtoupper(substr($ride['driver_name']??'D',0,1));?></div>
      <div>
        <strong><?php echo htmlspecialchars($ride['driver_name']??'Driver');?></strong>
        <?php if(!empty($ride['is_verified'])):?><span class="verified"><i class="fas fa-check"></i> Verified</span><?php endif;?>
        <div class="stars">
          <?php for($s=1;$s<=5;$s++) echo $s<=$rat?'★':'☆';?>
          <span style="color:#888;font-size:.75rem"><?php echo $rat;?>/5 (<?php echo $ride['rating_count'];?> reviews)</span>
        </div>
      </div>
    </div>
    <div class="ride-details">
      <div class="detail"><i class="far fa-calendar"></i><span><?php echo date('D M j, Y',strtotime($ride['date']));?> at <?php echo date('g:i A',strtotime($ride['time']));?></span></div>
      <div class="detail"><i class="fas fa-money-bill-wave"></i><span>KSh <?php echo number_format((float)$ride['price'],2);?> per seat</span></div>
      <div class="detail"><i class="fas fa-car"></i><span><?php echo htmlspecialchars($ride['car']??'N/A');?> · <?php echo htmlspecialchars($ride['car_plate']??'');?></span></div>
      <?php if(!empty($ride['notes'])):?>
      <div class="detail"><i class="fas fa-info-circle"></i><span><?php echo htmlspecialchars($ride['notes']);?></span></div>
      <?php endif;?>
    </div>
    <?php if($seats>0):?>
    <form method="POST" id="form-<?php echo $ride['id'];?>">
      <input type="hidden" name="ride_id" value="<?php echo (int)$ride['id'];?>">
      <input type="hidden" name="pickup_lat" class="f-lat" value="">
      <input type="hidden" name="pickup_lng" class="f-lng" value="">
      <input type="hidden" name="pickup_address" class="f-addr" value="">
      <div class="ride-foot">
        <div style="display:flex;flex-direction:column;gap:.5rem">
          <div class="promo-wrap">
            <i class="fas fa-tag" style="color:var(--accent)"></i>
            <input type="text" name="promo_code" placeholder="Promo code" style="text-transform:uppercase">
          </div>
          <button type="button" class="btn btn-outline" style="font-size:.78rem;padding:6px 12px" onclick="openMap(<?php echo (int)$ride['id'];?>)">
            <i class="fas fa-map-marker-alt" style="color:var(--secondary)"></i>
            <span id="map-label-<?php echo $ride['id'];?>">Set exact pickup location</span>
          </button>
        </div>
        <div class="actions">
          <?php if($canWallet):?>
          <button type="submit" name="book_ride" value="1" onclick="document.querySelector('#form-<?php echo $ride['id'];?> [name=pay_wallet]').value='1'" class="btn btn-gold">
            <i class="fas fa-wallet"></i> Pay from Wallet
          </button>
          <input type="hidden" name="pay_wallet" value="">
          <?php endif;?>
          <button type="submit" name="book_ride" value="1" class="btn btn-green">
            <i class="fas fa-mobile-alt"></i> Book & Pay M-Pesa
          </button>
        </div>
      </div>
    </form>
    <?php else:?>
    <div class="ride-foot">
      <span style="color:#dc3545;font-size:.85rem"><i class="fas fa-times-circle"></i> Ride full · <?php echo $ride['waitlist_count'];?> on waitlist</span>
      <form method="POST">
        <input type="hidden" name="ride_id" value="<?php echo (int)$ride['id'];?>">
        <button type="submit" name="join_waitlist" class="btn btn-outline"><i class="fas fa-clock"></i> Join Waitlist</button>
      </form>
    </div>
    <?php endif;?>
  </div>
  <?php endforeach; endif;?>
  </div>
</div>

<!-- Map Modal -->
<div class="overlay" id="mapOverlay">
  <div class="modal">
    <h3><i class="fas fa-map-marker-alt" style="color:var(--secondary)"></i> Set Your Exact Pickup Point</h3>
    <p style="font-size:.83rem;color:#888;margin-bottom:.8rem">Click the map or drag the marker to your exact pickup location</p>
    <div id="modal-map"></div>
    <div id="modal-addr">Detecting your location...</div>
    <div class="modal-foot">
      <button class="btn btn-outline" onclick="closeMap()">Cancel</button>
      <button class="btn btn-green" onclick="confirmPickup()"><i class="fas fa-check"></i> Confirm</button>
    </div>
  </div>
</div>

<script>
let gMap, gMarker, gGeocoder;
let selLat=null, selLng=null, selAddr='', activeRide=null;

function openMap(rideId) {
    activeRide = rideId;
    document.getElementById('mapOverlay').classList.add('show');
    if (!gMap) {
        setTimeout(initGMap, 100);
    }
}
function closeMap() { document.getElementById('mapOverlay').classList.remove('show'); }

function initGMap() {
    const def = {lat:-1.2921,lng:36.8219};
    gMap = new google.maps.Map(document.getElementById('modal-map'),{center:def,zoom:13});
    gGeocoder = new google.maps.Geocoder();
    gMarker = new google.maps.Marker({position:def,map:gMap,draggable:true});
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(p=>{
            const loc={lat:p.coords.latitude,lng:p.coords.longitude};
            gMap.setCenter(loc); gMap.setZoom(15); gMarker.setPosition(loc); doGeocode(loc);
        });
    }
    gMap.addListener('click',e=>{gMarker.setPosition(e.latLng);doGeocode(e.latLng);});
    gMarker.addListener('dragend',()=>doGeocode(gMarker.getPosition()));
}
function doGeocode(pos) {
    selLat = typeof pos.lat==='function'?pos.lat():pos.lat;
    selLng = typeof pos.lng==='function'?pos.lng():pos.lng;
    gGeocoder.geocode({location:pos},(res,status)=>{
        if(status==='OK'&&res[0]){
            selAddr=res[0].formatted_address;
            document.getElementById('modal-addr').innerHTML='📍 '+selAddr;
        }
    });
}
function confirmPickup() {
    if (!selLat) { alert('Please select a location on the map first.'); return; }
    const form = document.getElementById('form-'+activeRide);
    form.querySelector('.f-lat').value = selLat;
    form.querySelector('.f-lng').value = selLng;
    form.querySelector('.f-addr').value = selAddr;
    document.getElementById('map-label-'+activeRide).innerHTML = '✅ '+selAddr.substring(0,40)+'...';
    closeMap();
}
</script>
<!-- Replace YOUR_GOOGLE_MAPS_API_KEY with your actual key from console.cloud.google.com -->
<script src="https://maps.googleapis.com/maps/api/js?key=YOUR_GOOGLE_MAPS_API_KEY&libraries=places" async defer></script>
</body>
</html>
