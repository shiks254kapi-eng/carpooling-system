<?php
session_start();
require_once 'db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
initializeSession();
$user_id   = (int)$_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';
$booking_id= (int)($_GET['booking_id'] ?? 0);
if (!$booking_id) { header("Location: pending_rides.php"); exit(); }

// Fetch booking to confirm user is participant
$bq=mysqli_prepare($conn,
    "SELECT b.*,r.`from`,r.`to`,r.driver,r.driver_id,r.date,u.name as passenger_name
     FROM bookings b JOIN rides r ON b.ride_id=r.id JOIN users u ON u.id=b.user_id
     WHERE b.id=? AND (b.user_id=? OR r.driver_id=?)");
mysqli_stmt_bind_param($bq,"iii",$booking_id,$user_id,$user_id);
mysqli_stmt_execute($bq);
$booking=mysqli_fetch_assoc(mysqli_stmt_get_result($bq));
if (!$booking) { header("Location: pending_rides.php"); exit(); }

$other_id   = $user_id===$booking['driver_id'] ? $booking['user_id'] : $booking['driver_id'];
$other_name = $user_id===$booking['driver_id'] ? $booking['passenger_name'] : $booking['driver'];

// Handle send message
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['message'])) {
    $msg=trim($_POST['message']??'');
    if ($msg) {
        $ins=mysqli_prepare($conn,
            "INSERT INTO messages (booking_id,sender_id,receiver_id,message) VALUES (?,?,?,?)");
        mysqli_stmt_bind_param($ins,"iiis",$booking_id,$user_id,$other_id,$msg);
        mysqli_stmt_execute($ins);
        // Notify
        $notif=mysqli_prepare($conn,
            "INSERT INTO notifications (user_id,type,title,body,link) VALUES (?,'message','New Message',?,?)");
        $nb="$user_name: $msg"; $nl="chat.php?booking_id=$booking_id";
        mysqli_stmt_bind_param($notif,"iss",$other_id,$nb,$nl); mysqli_stmt_execute($notif);
        if (isset($_POST['ajax'])) { echo json_encode(['success'=>true]); exit(); }
        header("Location: chat.php?booking_id=$booking_id"); exit();
    }
}

// Fetch messages and mark as read
$mq=mysqli_prepare($conn,
    "SELECT m.*,u.name as sender_name FROM messages m JOIN users u ON u.id=m.sender_id
     WHERE m.booking_id=? ORDER BY m.created_at ASC");
mysqli_stmt_bind_param($mq,"i",$booking_id); mysqli_stmt_execute($mq);
$messages=mysqli_fetch_all(mysqli_stmt_get_result($mq),MYSQLI_ASSOC);

$mr=mysqli_prepare($conn,"UPDATE messages SET is_read=1 WHERE booking_id=? AND receiver_id=?");
mysqli_stmt_bind_param($mr,"ii",$booking_id,$user_id); mysqli_stmt_execute($mr);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Chat - Carpool Connect</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif}
:root{--primary:#1a2a6c;--accent:#fdbb2d}
body{background:#f0f2f8;height:100vh;display:flex;flex-direction:column}
/* Chat header */
.chat-header{background:linear-gradient(45deg,var(--primary),#2d4ba0);color:white;padding:1rem 1.5rem;display:flex;align-items:center;gap:1rem;flex-shrink:0}
.back{color:rgba(255,255,255,.8);text-decoration:none;font-size:1.1rem}
.back:hover{color:white}
.other-av{width:42px;height:42px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--primary);font-size:1.1rem;flex-shrink:0}
.other-info .name{font-weight:700;font-size:1rem}
.other-info .sub{font-size:.78rem;opacity:.7}
.ride-chip{margin-left:auto;background:rgba(255,255,255,.15);padding:.3rem .8rem;border-radius:20px;font-size:.78rem}
/* Messages area */
.messages-area{flex:1;overflow-y:auto;padding:1.2rem;display:flex;flex-direction:column;gap:.7rem}
.day-divider{text-align:center;font-size:.75rem;color:#aaa;margin:.5rem 0}
.msg{max-width:70%;display:flex;flex-direction:column;gap:2px}
.msg.mine{align-self:flex-end;align-items:flex-end}
.msg.theirs{align-self:flex-start;align-items:flex-start}
.bubble{padding:.65rem 1rem;border-radius:18px;font-size:.9rem;line-height:1.4;word-break:break-word}
.mine .bubble{background:var(--primary);color:white;border-bottom-right-radius:4px}
.theirs .bubble{background:white;color:#333;border-bottom-left-radius:4px;box-shadow:0 2px 6px rgba(0,0,0,.06)}
.msg-time{font-size:.68rem;color:#aaa;padding:0 4px}
.empty-chat{flex:1;display:flex;align-items:center;justify-content:center;flex-direction:column;color:#aaa;gap:.5rem}
.empty-chat i{font-size:3rem;color:#ddd}
/* Input */
.chat-input{background:white;padding:.9rem 1rem;display:flex;gap:.8rem;align-items:flex-end;border-top:1px solid #eee;flex-shrink:0}
.chat-input textarea{flex:1;padding:.7rem 1rem;border:2px solid #e1e1e1;border-radius:22px;font-size:.9rem;resize:none;max-height:120px;font-family:inherit;line-height:1.4}
.chat-input textarea:focus{border-color:var(--primary);outline:none}
.send-btn{width:44px;height:44px;border-radius:50%;background:var(--primary);color:white;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0;transition:background .2s}
.send-btn:hover{background:#152258}
</style>
</head>
<body>
<div class="chat-header">
  <a href="pending_rides.php" class="back"><i class="fas fa-arrow-left"></i></a>
  <div class="other-av"><?php echo strtoupper(substr($other_name,0,1));?></div>
  <div class="other-info">
    <div class="name"><?php echo htmlspecialchars($other_name);?></div>
    <div class="sub"><?php echo $user_id===$booking['driver_id']?'Passenger':'Driver';?></div>
  </div>
  <div class="ride-chip"><i class="fas fa-route"></i> <?php echo htmlspecialchars($booking['from']);?> → <?php echo htmlspecialchars($booking['to']);?></div>
</div>

<div class="messages-area" id="msgArea">
  <?php if(empty($messages)):?>
  <div class="empty-chat">
    <i class="fas fa-comments"></i>
    <p>No messages yet. Say hello!</p>
  </div>
  <?php else:
    $last_date='';
    foreach($messages as $m):
      $mdate=date('M j, Y',strtotime($m['created_at']));
      if($mdate!==$last_date): $last_date=$mdate;?>
      <div class="day-divider">── <?php echo $mdate;?> ──</div>
      <?php endif;
      $is_mine=$m['sender_id']==$user_id;
  ?>
  <div class="msg <?php echo $is_mine?'mine':'theirs';?>">
    <div class="bubble"><?php echo nl2br(htmlspecialchars($m['message']));?></div>
    <div class="msg-time"><?php echo date('g:i A',strtotime($m['created_at']));?></div>
  </div>
  <?php endforeach; endif;?>
</div>

<form class="chat-input" id="chatForm" onsubmit="sendMsg(event)">
  <textarea name="message" id="msgInput" placeholder="Type a message..." rows="1" onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();sendMsg(event);}"></textarea>
  <button type="submit" class="send-btn"><i class="fas fa-paper-plane"></i></button>
</form>

<script>
const area=document.getElementById('msgArea');
area.scrollTop=area.scrollHeight;

function sendMsg(e) {
    e.preventDefault();
    const input=document.getElementById('msgInput');
    const msg=input.value.trim();
    if(!msg) return;
    // Optimistic UI
    const div=document.createElement('div');
    div.className='msg mine';
    div.innerHTML=`<div class="bubble">${msg.replace(/\n/g,'<br>')}</div><div class="msg-time">Just now</div>`;
    area.appendChild(div);
    area.scrollTop=area.scrollHeight;
    input.value='';
    // Send
    fetch('chat.php?booking_id=<?php echo $booking_id;?>',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'message='+encodeURIComponent(msg)+'&ajax=1'
    });
}

// Auto-resize textarea
document.getElementById('msgInput').addEventListener('input',function(){
    this.style.height='auto';
    this.style.height=Math.min(this.scrollHeight,120)+'px';
});

// Poll for new messages every 5s
setInterval(()=>{
    fetch('chat_poll.php?booking_id=<?php echo $booking_id;?>&last=<?php echo end($messages)['id']??0;?>')
    .then(r=>r.json()).then(msgs=>{
        msgs.forEach(m=>{
            const div=document.createElement('div');
            div.className='msg theirs';
            div.innerHTML=`<div class="bubble">${m.message.replace(/\n/g,'<br>')}</div><div class="msg-time">Just now</div>`;
            area.appendChild(div);
        });
        if(msgs.length) area.scrollTop=area.scrollHeight;
    }).catch(()=>{});
},5000);
</script>
</body>
</html>
