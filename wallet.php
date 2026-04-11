<?php
session_start();
require_once 'db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
initializeSession();
$user_id   = (int)$_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';
$success = $error = '';

// Ensure wallet exists
$wchk = mysqli_prepare($conn, "INSERT IGNORE INTO wallets (user_id,balance) VALUES (?,0)");
mysqli_stmt_bind_param($wchk,"i",$user_id); mysqli_stmt_execute($wchk);

// Handle top-up via M-Pesa
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['topup'])) {
    $amount = (float)($_POST['amount'] ?? 0);
    $phone  = trim($_POST['phone'] ?? '');
    if ($amount < 10) { $error = "Minimum top-up is KSh 10."; }
    elseif (!preg_match('/^254[17]\d{8}$/',$phone)) { $error = "Enter a valid phone e.g. 254712345678."; }
    else {
        // Trigger STK push via process_mpesa logic
        require_once 'mpesa_config.php';
        $creds = base64_encode(MPESA_CONSUMER_KEY.':'.MPESA_CONSUMER_SECRET);
        $ch = curl_init(MPESA_AUTH_URL);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Authorization: Basic '.$creds]]);
        $tok = json_decode(curl_exec($ch),true); curl_close($ch);
        $accessToken = $tok['access_token'] ?? null;
        if (!$accessToken) { $error = "Could not connect to M-Pesa. Try again."; }
        else {
            $ts  = date('YmdHis');
            $pwd = base64_encode(MPESA_SHORTCODE.MPESA_PASSKEY.$ts);
            $body = ['BusinessShortCode'=>MPESA_SHORTCODE,'Password'=>$pwd,'Timestamp'=>$ts,
                     'TransactionType'=>'CustomerPayBillOnline','Amount'=>(int)ceil($amount),
                     'PartyA'=>$phone,'PartyB'=>MPESA_SHORTCODE,'PhoneNumber'=>$phone,
                     'CallBackURL'=>MPESA_CALLBACK_URL,'AccountReference'=>'WalletTopUp',
                     'TransactionDesc'=>"Wallet top-up for $user_name"];
            $ch = curl_init(MPESA_STK_URL);
            curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,
                CURLOPT_POSTFIELDS=>json_encode($body),
                CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$accessToken,'Content-Type: application/json']]);
            $resp = json_decode(curl_exec($ch),true); curl_close($ch);
            if (isset($resp['CheckoutRequestID'])) {
                // Store pending top-up
                $pt = mysqli_prepare($conn,
                    "INSERT INTO wallet_transactions (user_id,type,amount,description,balance_after,mpesa_code)
                     VALUES (?,'topup',?,?,0,?)");
                $desc = "Wallet top-up pending";
                mysqli_stmt_bind_param($pt,"idss",$user_id,$amount,$desc,$resp['CheckoutRequestID']);
                mysqli_stmt_execute($pt);
                $success = "STK push sent to $phone! Enter your M-Pesa PIN to complete the top-up.";
            } else {
                $error = $resp['errorMessage'] ?? $resp['ResponseDescription'] ?? 'M-Pesa error.';
            }
        }
    }
}

// Fetch wallet
$wq = mysqli_prepare($conn,"SELECT balance FROM wallets WHERE user_id=?");
mysqli_stmt_bind_param($wq,"i",$user_id); mysqli_stmt_execute($wq);
$wallet = mysqli_fetch_assoc(mysqli_stmt_get_result($wq));
$balance = (float)($wallet['balance'] ?? 0);

// Fetch transactions
$tq = mysqli_prepare($conn,
    "SELECT * FROM wallet_transactions WHERE user_id=? ORDER BY created_at DESC LIMIT 30");
mysqli_stmt_bind_param($tq,"i",$user_id); mysqli_stmt_execute($tq);
$transactions = mysqli_fetch_all(mysqli_stmt_get_result($tq),MYSQLI_ASSOC);

// Stats
$earned  = array_sum(array_column(array_filter($transactions,fn($t)=>$t['type']==='topup'||$t['type']==='refund'),'amount'));
$spent   = array_sum(array_column(array_filter($transactions,fn($t)=>$t['type']==='payment'),'amount'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Wallet - Carpool Connect</title>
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
.user-menu{display:flex;align-items:center;gap:.8rem}
.avatar{width:36px;height:36px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--primary)}
.logout-btn{background:rgba(255,255,255,.2);color:white;border:none;padding:7px 14px;border-radius:5px;text-decoration:none;font-size:.85rem;display:flex;align-items:center;gap:5px}
.container{max-width:780px;margin:2rem auto;padding:0 1.5rem}
.alert{padding:12px 16px;border-radius:8px;margin-bottom:1.2rem;font-size:.9rem;display:flex;align-items:center;gap:8px}
.alert-success{background:#d4edda;color:#155724;border:1px solid #c3e6cb}
.alert-error{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb}
/* Wallet card */
.wallet-hero{background:linear-gradient(135deg,var(--primary),#2d4ba0);border-radius:18px;padding:2rem;color:white;text-align:center;margin-bottom:1.5rem;box-shadow:0 8px 24px rgba(26,42,108,.3);position:relative;overflow:hidden}
.wallet-hero::before{content:'';position:absolute;top:-40px;right:-40px;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.05)}
.wallet-hero::after{content:'';position:absolute;bottom:-60px;left:-30px;width:200px;height:200px;border-radius:50%;background:rgba(255,255,255,.04)}
.wallet-label{font-size:.9rem;opacity:.8;margin-bottom:.4rem}
.wallet-amount{font-size:3rem;font-weight:700;letter-spacing:-1px}
.wallet-amount small{font-size:1.5rem;opacity:.8}
.stats-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-top:1.5rem}
.stat-mini{background:rgba(255,255,255,.15);border-radius:10px;padding:.8rem 1rem;text-align:left}
.stat-mini .lbl{font-size:.75rem;opacity:.7;margin-bottom:.2rem}
.stat-mini .val{font-size:1.1rem;font-weight:700}
/* Top-up form */
.card{background:white;border-radius:14px;padding:1.5rem;box-shadow:0 4px 14px rgba(0,0,0,.06);margin-bottom:1.4rem}
.card h3{color:var(--primary);margin-bottom:1.2rem;display:flex;align-items:center;gap:8px}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem}
label{display:block;margin-bottom:.4rem;font-weight:500;font-size:.88rem;color:#444}
input{width:100%;padding:11px 13px;border:2px solid #e1e1e1;border-radius:8px;font-size:.9rem}
input:focus{border-color:var(--primary);outline:none}
.quick-amounts{display:flex;gap:.5rem;flex-wrap:wrap;margin:.8rem 0}
.qa{background:#f0f4ff;color:var(--primary);border:2px solid #e0e8ff;padding:6px 14px;border-radius:20px;cursor:pointer;font-size:.85rem;font-weight:600;transition:all .2s}
.qa:hover,.qa.active{background:var(--primary);color:white;border-color:var(--primary)}
.btn{padding:11px 22px;border-radius:8px;border:none;cursor:pointer;font-weight:600;font-size:.9rem;display:inline-flex;align-items:center;gap:6px;transition:all .2s}
.btn-primary{background:var(--primary);color:white;width:100%;justify-content:center}
.btn-primary:hover{background:#152258}
/* Transactions */
.tx-list{display:grid;gap:.7rem}
.tx-item{display:flex;align-items:center;gap:1rem;padding:.9rem 1rem;background:#f8f9fa;border-radius:10px;border-left:3px solid #ddd}
.tx-item.topup{border-left-color:#28a745}
.tx-item.payment{border-left-color:#dc3545}
.tx-item.refund{border-left-color:#17a2b8}
.tx-icon{width:38px;height:38px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1rem}
.topup .tx-icon{background:#d4edda;color:#28a745}
.payment .tx-icon{background:#f8d7da;color:#dc3545}
.refund .tx-icon{background:#d1ecf1;color:#17a2b8}
.tx-info{flex:1}
.tx-desc{font-size:.88rem;font-weight:500;color:#333}
.tx-date{font-size:.75rem;color:#888;margin-top:2px}
.tx-amt{font-weight:700;font-size:.95rem;white-space:nowrap}
.topup .tx-amt{color:#28a745}
.payment .tx-amt{color:#dc3545}
.refund .tx-amt{color:#17a2b8}
.empty-state{text-align:center;padding:2.5rem;color:#888}
.empty-state i{font-size:3rem;color:#ddd;display:block;margin-bottom:.8rem}
@media(max-width:500px){.form-row{grid-template-columns:1fr}.stats-row{grid-template-columns:1fr}}
</style>
</head>
<body>
<nav class="navbar">
  <div class="logo"><i class="fas fa-car"></i><span>Carpool Connect</span></div>
  <div class="nav-links">
    <a href="passenger_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <a href="book_ride.php"><i class="fas fa-search"></i> Book Ride</a>
    <a href="pending_rides.php"><i class="fas fa-clock"></i> My Bookings</a>
    <a href="wallet.php" class="active"><i class="fas fa-wallet"></i> Wallet</a>
    <a href="notifications.php"><i class="fas fa-bell"></i> Notifications</a>
  </div>
  <div class="user-menu">
    <div class="avatar"><?php echo strtoupper(substr($user_name,0,1));?></div>
    <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</nav>
<div class="container">
  <?php if($success):?><div class="alert alert-success"><i class="fas fa-check-circle"></i><?php echo $success;?></div><?php endif;?>
  <?php if($error):  ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><?php echo htmlspecialchars($error);?></div><?php endif;?>

  <!-- Wallet hero -->
  <div class="wallet-hero">
    <div class="wallet-label"><i class="fas fa-wallet"></i> Available Balance</div>
    <div class="wallet-amount"><small>KSh</small> <?php echo number_format($balance,2);?></div>
    <div class="stats-row">
      <div class="stat-mini"><div class="lbl">Total Topped Up</div><div class="val">KSh <?php echo number_format($earned,2);?></div></div>
      <div class="stat-mini"><div class="lbl">Total Spent</div><div class="val">KSh <?php echo number_format($spent,2);?></div></div>
    </div>
  </div>

  <!-- Top-up form -->
  <div class="card">
    <h3><i class="fas fa-plus-circle" style="color:#28a745"></i> Top Up Wallet via M-Pesa</h3>
    <form method="POST">
      <div class="form-row">
        <div>
          <label>Amount (KSh)</label>
          <input type="number" name="amount" id="amountInput" min="10" step="1" placeholder="e.g. 500" required>
          <div class="quick-amounts">
            <?php foreach([100,200,500,1000,2000] as $a):?>
            <button type="button" class="qa" onclick="setAmount(<?php echo $a;?>)">KSh <?php echo $a;?></button>
            <?php endforeach;?>
          </div>
        </div>
        <div>
          <label>M-Pesa Phone Number</label>
          <div style="display:flex;align-items:center;gap:.4rem">
            <span style="background:#f0f0f0;padding:11px 10px;border-radius:8px;border:2px solid #e1e1e1;font-size:.9rem;white-space:nowrap">+254</span>
            <input type="text" name="phone" id="phoneInput" placeholder="7XXXXXXXX" maxlength="9" style="flex:1">
          </div>
          <small style="color:#888;font-size:.78rem">9 digits e.g. 712345678</small>
        </div>
      </div>
      <button type="submit" name="topup" class="btn btn-primary" style="margin-top:1rem" onclick="formatPhone()">
        <i class="fas fa-mobile-alt"></i> Send STK Push & Top Up
      </button>
    </form>
  </div>

  <!-- Transaction history -->
  <div class="card">
    <h3><i class="fas fa-history" style="color:var(--primary)"></i> Transaction History</h3>
    <?php if(empty($transactions)):?>
    <div class="empty-state"><i class="fas fa-receipt"></i><p>No transactions yet.</p></div>
    <?php else:?>
    <div class="tx-list">
      <?php foreach($transactions as $t):
        $icons=['topup'=>'fa-arrow-down','payment'=>'fa-arrow-up','refund'=>'fa-undo','commission'=>'fa-percentage'];
        $icon=$icons[$t['type']]??'fa-circle';
        $sign=in_array($t['type'],['topup','refund'])?'+':'-';
      ?>
      <div class="tx-item <?php echo $t['type'];?>">
        <div class="tx-icon"><i class="fas <?php echo $icon;?>"></i></div>
        <div class="tx-info">
          <div class="tx-desc"><?php echo htmlspecialchars($t['description']??ucfirst($t['type']));?></div>
          <div class="tx-date"><?php echo date('M j, Y g:i A',strtotime($t['created_at']));?><?php if($t['mpesa_code']&&$t['type']==='topup'):?> · <?php echo htmlspecialchars($t['mpesa_code']);?><?php endif;?></div>
        </div>
        <div class="tx-amt"><?php echo $sign;?>KSh <?php echo number_format($t['amount'],2);?></div>
      </div>
      <?php endforeach;?>
    </div>
    <?php endif;?>
  </div>
</div>
<script>
function setAmount(a){document.getElementById('amountInput').value=a;document.querySelectorAll('.qa').forEach(b=>b.classList.toggle('active',parseInt(b.textContent.replace(/\D/g,''))===a));}
function formatPhone(){const p=document.getElementById('phoneInput');p.value='254'+p.value.replace(/^0/,'').replace(/\D/g,'');}
</script>
</body>
</html>
