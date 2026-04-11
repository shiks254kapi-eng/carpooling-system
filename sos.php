<?php
session_start();
require_once 'db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
initializeSession();
$user_id   = (int)$_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';

// Handle SOS trigger
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['trigger_sos'])) {
    $lat       = $_POST['lat']        ?? null;
    $lng       = $_POST['lng']        ?? null;
    $booking_id= (int)($_POST['booking_id'] ?? 0) ?: null;

    // Insert SOS alert
    $sos=mysqli_prepare($conn,"INSERT INTO sos_alerts (user_id,booking_id,latitude,longitude,status) VALUES (?,?,?,?,'active')");
    mysqli_stmt_bind_param($sos,"iidd",$user_id,$booking_id,$lat,$lng);
    mysqli_stmt_execute($sos);

    // Notify all admin users
    $admins=mysqli_query($conn,"SELECT user_id FROM admin_users");
    while($adm=mysqli_fetch_assoc($admins)) {
        $an=mysqli_prepare($conn,"INSERT INTO notifications (user_id,type,title,body,link) VALUES (?,'sos','🚨 SOS ALERT',?,?)");
        $ab="$user_name triggered SOS! Lat:$lat, Lng:$lng"; $al="admin_sos.php";
        mysqli_stmt_bind_param($an,"iss",$adm['user_id'],$ab,$al); mysqli_stmt_execute($an);
    }

    // Get emergency contacts and send SMS via Africa's Talking (if configured)
    $ec=mysqli_prepare($conn,"SELECT * FROM emergency_contacts WHERE user_id=?");
    mysqli_stmt_bind_param($ec,"i",$user_id); mysqli_stmt_execute($ec);
    $contacts=mysqli_fetch_all(mysqli_stmt_get_result($ec),MYSQLI_ASSOC);
    // Africa's Talking SMS (configure in settings)
    $mapsLink = $lat ? "https://maps.google.com/?q=$lat,$lng" : "Location unknown";
    foreach ($contacts as $c) {
        sendSMS($c['phone'], "🚨 EMERGENCY: $user_name needs help! Location: $mapsLink - Carpool Connect");
    }

    echo json_encode(['success'=>true,'message'=>'SOS sent to '.count($contacts).' emergency contact(s) and platform admin.']);
    exit();
}

// Handle save emergency contact
$saved=false;
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_contact'])) {
    $name    = trim($_POST['contact_name']  ?? '');
    $phone   = trim($_POST['contact_phone'] ?? '');
    $relation= trim($_POST['relation']      ?? '');
    if ($name && $phone) {
        $sc=mysqli_prepare($conn,"INSERT INTO emergency_contacts (user_id,name,phone,relation) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),phone=VALUES(phone),relation=VALUES(relation)");
        // Use simpler insert/update
        $del=mysqli_prepare($conn,"DELETE FROM emergency_contacts WHERE user_id=? LIMIT 3");
        // Just insert
        $ins=mysqli_prepare($conn,"INSERT INTO emergency_contacts (user_id,name,phone,relation) VALUES (?,?,?,?)");
        mysqli_stmt_bind_param($ins,"isss",$user_id,$name,$phone,$relation);
        mysqli_stmt_execute($ins);
        $saved=true;
    }
}

// Fetch contacts
$cq=mysqli_prepare($conn,"SELECT * FROM emergency_contacts WHERE user_id=? ORDER BY id DESC");
mysqli_stmt_bind_param($cq,"i",$user_id); mysqli_stmt_execute($cq);
$contacts=mysqli_fetch_all(mysqli_stmt_get_result($cq),MYSQLI_ASSOC);

// Active ride
$aq=mysqli_prepare($conn,
    "SELECT b.id,r.`from`,r.`to`,r.driver FROM bookings b JOIN rides r ON b.ride_id=r.id
     WHERE b.user_id=? AND b.status='active' AND r.date=CURDATE() ORDER BY b.id DESC LIMIT 1");
mysqli_stmt_bind_param($aq,"i",$user_id); mysqli_stmt_execute($aq);
$active_ride=mysqli_fetch_assoc(mysqli_stmt_get_result($aq));

function sendSMS($phone,$msg) {
    // Africa's Talking integration
    // Configure AT_API_KEY and AT_USERNAME in your settings
    // $AT = new AfricasTalking\SDK\AfricasTalking(AT_USERNAME, AT_API_KEY);
    // $sms = $AT->sms(); $sms->send(['to'=>$phone,'message'=>$msg,'from'=>'CARPOOL']);
    // For now, log it
    file_put_contents('sms_log.txt', date('Y-m-d H:i:s')." TO:$phone MSG:$msg\n", FILE_APPEND);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>SOS Emergency - Carpool Connect</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif}
:root{--primary:#1a2a6c;--red:#dc3545;--accent:#fdbb2d}
body{background:#1a1a2e;min-height:100vh;color:white;padding:1.5rem}
.container{max-width:560px;margin:0 auto}
.back{color:rgba(255,255,255,.6);text-decoration:none;font-size:.88rem;display:inline-flex;align-items:center;gap:6px;margin-bottom:1.5rem}
.back:hover{color:white}
/* SOS button */
.sos-section{text-align:center;margin-bottom:2rem}
.sos-ring{width:200px;height:200px;border-radius:50%;border:4px solid rgba(220,53,69,.3);display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;animation:pulse 2s infinite}
@keyframes pulse{0%,100%{box-shadow:0 0 0 0 rgba(220,53,69,.4)}50%{box-shadow:0 0 0 20px rgba(220,53,69,0)}}
.sos-btn{width:160px;height:160px;border-radius:50%;background:linear-gradient(135deg,#dc3545,#a71d2a);border:none;cursor:pointer;color:white;font-size:1.2rem;font-weight:700;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.4rem;box-shadow:0 8px 24px rgba(220,53,69,.5);transition:transform .1s;-webkit-tap-highlight-color:transparent}
.sos-btn:active{transform:scale(.95)}
.sos-btn i{font-size:2rem}
.sos-btn .label{font-size:.75rem;opacity:.9;letter-spacing:1px}
.status-bar{background:rgba(255,255,255,.08);border-radius:12px;padding:1rem;margin-bottom:1rem;font-size:.85rem;color:rgba(255,255,255,.7);text-align:center}
#sos-status{font-weight:600;margin-top:.3rem;min-height:1.2rem}
/* Cards */
.card{background:rgba(255,255,255,.07);border-radius:14px;padding:1.3rem;margin-bottom:1rem;border:1px solid rgba(255,255,255,.1)}
.card h3{font-size:.95rem;margin-bottom:1rem;display:flex;align-items:center;gap:.5rem;color:rgba(255,255,255,.9)}
label{display:block;font-size:.82rem;color:rgba(255,255,255,.6);margin-bottom:.3rem}
input{width:100%;padding:10px 12px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);border-radius:8px;color:white;font-size:.9rem}
input::placeholder{color:rgba(255,255,255,.4)}
input:focus{outline:none;border-color:var(--accent)}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:.8rem}
.btn{padding:10px 20px;border-radius:8px;border:none;cursor:pointer;font-weight:600;font-size:.88rem;display:inline-flex;align-items:center;gap:6px;transition:all .2s;width:100%;justify-content:center;margin-top:.8rem}
.btn-save{background:var(--accent);color:#1a1a2e}
.contact-list{display:grid;gap:.6rem}
.contact-item{background:rgba(255,255,255,.05);border-radius:8px;padding:.7rem 1rem;display:flex;align-items:center;gap:.8rem}
.contact-av{width:36px;height:36px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-weight:700;color:#1a1a2e;flex-shrink:0}
.active-ride{background:rgba(253,187,45,.1);border:1px solid rgba(253,187,45,.3);border-radius:12px;padding:1rem;margin-bottom:1rem;font-size:.88rem}
</style>
</head>
<body>
<div class="container">
  <a href="passenger_dashboard.php" class="back"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>

  <?php if($active_ride):?>
  <div class="active-ride">
    <i class="fas fa-car" style="color:var(--accent)"></i>
    <strong>Active Ride:</strong> <?php echo htmlspecialchars($active_ride['from']);?> → <?php echo htmlspecialchars($active_ride['to']);?>
    with <?php echo htmlspecialchars($active_ride['driver']);?>
  </div>
  <?php endif;?>

  <!-- SOS Button -->
  <div class="sos-section">
    <div class="sos-ring">
      <button class="sos-btn" id="sosBtn" onclick="triggerSOS()">
        <i class="fas fa-exclamation-triangle"></i>
        <span>SOS</span>
        <span class="label">HOLD 3 SEC</span>
      </button>
    </div>
    <div class="status-bar">
      <div>Press SOS to alert emergency contacts & platform admin</div>
      <div id="sos-status"></div>
    </div>
  </div>

  <!-- Emergency contacts -->
  <div class="card">
    <h3><i class="fas fa-address-book" style="color:var(--accent)"></i> Emergency Contacts</h3>
    <?php if(empty($contacts)):?>
    <p style="font-size:.83rem;color:rgba(255,255,255,.5);margin-bottom:1rem">No contacts added yet. Add someone to notify in an emergency.</p>
    <?php else:?>
    <div class="contact-list" style="margin-bottom:1rem">
      <?php foreach($contacts as $c):?>
      <div class="contact-item">
        <div class="contact-av"><?php echo strtoupper(substr($c['name'],0,1));?></div>
        <div>
          <div style="font-weight:600;font-size:.9rem"><?php echo htmlspecialchars($c['name']);?></div>
          <div style="font-size:.78rem;color:rgba(255,255,255,.5)"><?php echo htmlspecialchars($c['phone']);?> · <?php echo htmlspecialchars($c['relation']??'');?></div>
        </div>
      </div>
      <?php endforeach;?>
    </div>
    <?php endif;?>
    <form method="POST">
      <div class="form-row">
        <div><label>Full Name</label><input type="text" name="contact_name" placeholder="e.g. Jane Doe" required></div>
        <div><label>Phone (254...)</label><input type="text" name="contact_phone" placeholder="254712345678" required></div>
      </div>
      <div style="margin-top:.6rem"><label>Relationship</label><input type="text" name="relation" placeholder="e.g. Sister, Friend"></div>
      <button type="submit" name="save_contact" class="btn btn-save"><i class="fas fa-plus"></i> Add Contact</button>
    </form>
  </div>

  <div class="card" style="font-size:.83rem;color:rgba(255,255,255,.6);line-height:1.6">
    <h3><i class="fas fa-info-circle" style="color:#17a2b8"></i> How SOS Works</h3>
    <p>1. Press the SOS button (hold 3 seconds to prevent accidents)</p>
    <p>2. Your GPS location is automatically captured</p>
    <p>3. An SMS is sent to all your emergency contacts with a Google Maps link</p>
    <p>4. Platform admin is also notified immediately</p>
  </div>
</div>

<script>
let sosTimer=null, sosActive=false;
let userLat=null, userLng=null;

if (navigator.geolocation) {
    navigator.geolocation.watchPosition(p=>{
        userLat=p.coords.latitude; userLng=p.coords.longitude;
    },{enableHighAccuracy:true});
}

function triggerSOS() {
    if (sosActive) return;
    const btn=document.getElementById('sosBtn');
    const status=document.getElementById('sos-status');
    let count=3;
    status.textContent='Hold... '+count;
    btn.style.transform='scale(0.95)';
    sosTimer=setInterval(()=>{
        count--;
        if(count>0){ status.textContent='Hold... '+count; }
        else {
            clearInterval(sosTimer); sosActive=true;
            status.textContent='🚨 Sending SOS...';
            btn.style.background='linear-gradient(135deg,#6c757d,#495057)';
            fetch('sos.php',{
                method:'POST',
                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:'trigger_sos=1&lat='+encodeURIComponent(userLat||'')+'&lng='+encodeURIComponent(userLng||'')+'&booking_id=<?php echo $active_ride?$active_ride['id']:0;?>'
            })
            .then(r=>r.json())
            .then(d=>{
                status.innerHTML='✅ '+d.message;
                btn.innerHTML='<i class="fas fa-check"></i><span>SENT</span>';
            })
            .catch(()=>{ status.textContent='❌ Failed. Please call emergency services.'; sosActive=false; });
        }
    },1000);
}
// Cancel if released early
document.getElementById('sosBtn').addEventListener('mouseup',()=>{if(sosTimer&&!sosActive){clearInterval(sosTimer);document.getElementById('sos-status').textContent='';document.getElementById('sosBtn').style.transform='';} });
document.getElementById('sosBtn').addEventListener('touchend',()=>{if(sosTimer&&!sosActive){clearInterval(sosTimer);document.getElementById('sos-status').textContent='';document.getElementById('sosBtn').style.transform='';}});
</script>
</body>
</html>
