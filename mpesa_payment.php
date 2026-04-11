<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'db_connect.php';
require_once 'mpesa_config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

initializeSession();

$booking_id = isset($_GET['booking_id']) ? trim($_GET['booking_id']) : '';
$amount     = isset($_GET['amount'])     ? floatval($_GET['amount'])  : 0;

if (empty($booking_id) || $amount == 0) {
    header("Location: passenger_dashboard.php");
    exit();
}

$booking = null;
foreach ($_SESSION['bookings'] ?? [] as $b) {
    $bUserId = $b['passenger_id'] ?? $b['user_id'] ?? null;
    $bId     = $b['id']           ?? $b['booking_id'] ?? null;
    if ($bId == $booking_id && $bUserId == $_SESSION['user_id']) {
        $booking = $b;
        break;
    }
}

if (!$booking) {
    echo "<pre style='background:#fff3cd;padding:20px;margin:20px;border-radius:8px;'>";
    echo "<strong>DEBUG: Booking not found.</strong>\n\n";
    echo "Looking for: booking_id=" . htmlspecialchars($booking_id) . ", user_id=" . $_SESSION['user_id'] . "\n\n";
    echo "Bookings in session:\n";
    print_r($_SESSION['bookings'] ?? []);
    echo "</pre>";
    echo "<p style='text-align:center'><a href='passenger_dashboard.php'>Back to Dashboard</a></p>";
    exit();
}

$ride     = null;
$allRides = array_merge($_SESSION['available_rides'] ?? [], $_SESSION['rides'] ?? []);
foreach ($allRides as $r) {
    if (($r['id'] ?? null) == ($booking['ride_id'] ?? null)) {
        $ride = $r;
        break;
    }
}

$from_location  = $ride['from']   ?? $booking['from']   ?? 'N/A';
$to_location    = $ride['to']     ?? $booking['to']     ?? 'N/A';
$driver_name    = $ride['driver'] ?? $booking['driver'] ?? 'N/A';
$payment_status = $booking['payment_status'] ?? 'unpaid';

$js_booking_id = json_encode($booking_id);
$js_amount     = json_encode($amount);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>M-Pesa Payment - Carpool Connect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px; }
        .payment-container { background: white; border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); width: 100%; max-width: 500px; overflow: hidden; }
        .payment-header { background: linear-gradient(45deg, #1a2a6c, #b21f1f); color: white; padding: 30px; text-align: center; }
        .payment-header i { font-size: 3rem; margin-bottom: 15px; color: #fdbb2d; display: block; }
        .payment-header h1 { font-size: 1.8rem; margin-bottom: 10px; }
        .payment-body { padding: 30px; }
        .booking-details { background: #f8f9fa; border-radius: 10px; padding: 20px; margin-bottom: 25px; border-left: 4px solid #1a2a6c; }
        .detail-row { display: flex; justify-content: space-between; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #eee; }
        .detail-row:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
        .detail-label { color: #666; font-weight: 500; }
        .detail-value { color: #333; font-weight: 600; text-align: right; }
        .amount-display { text-align: center; margin: 25px 0; padding: 20px; background: linear-gradient(45deg, #fdbb2d, #ffcc00); border-radius: 15px; color: #1a2a6c; }
        .amount-label { font-size: 1rem; margin-bottom: 5px; font-weight: 500; }
        .amount { font-size: 3rem; font-weight: 700; }
        .amount small { font-size: 1.5rem; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 500; }
        .phone-input { position: relative; }
        .phone-prefix { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); background: #f0f0f0; padding: 0 10px; border-right: 1px solid #ddd; color: #666; font-weight: 500; line-height: 50px; }
        .form-control { width: 100%; padding: 15px 15px 15px 80px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 1rem; }
        .form-control:focus { outline: none; border-color: #1a2a6c; box-shadow: 0 0 0 3px rgba(26,42,108,0.1); }
        .btn { width: 100%; padding: 18px; border: none; border-radius: 10px; font-size: 1.1rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; display: flex; justify-content: center; align-items: center; gap: 10px; text-decoration: none; }
        .btn-pay { background: linear-gradient(45deg, #1a2a6c, #152258); color: white; margin-bottom: 15px; }
        .btn-pay:hover:not(:disabled) { transform: translateY(-2px); box-shadow: 0 7px 14px rgba(26,42,108,0.3); }
        .btn-pay:disabled { background: #ccc; cursor: not-allowed; }
        .btn-cancel { background: transparent; color: #666; border: 2px solid #ddd; }
        .btn-cancel:hover { background: #f8f9fa; }
        .payment-status { margin-top: 20px; padding: 15px; border-radius: 10px; text-align: center; display: none; }
        .status-success    { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .status-error      { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .status-processing { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
        .loading { display: inline-block; width: 20px; height: 20px; border: 3px solid rgba(255,255,255,.3); border-radius: 50%; border-top-color: white; animation: spin 1s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .payment-instructions { background: #f0f8ff; border-radius: 10px; padding: 15px; margin-top: 20px; font-size: 0.9rem; color: #555; }
        .payment-instructions ul { margin-left: 20px; margin-top: 8px; }
        .payment-instructions li { margin-bottom: 4px; }
        .footer { text-align: center; padding: 20px; color: #666; font-size: 0.9rem; border-top: 1px solid #eee; }
        .footer a { color: #1a2a6c; text-decoration: none; }
    </style>
</head>
<body>
<div class="payment-container">
    <div class="payment-header">
        <i class="fas fa-mobile-alt"></i>
        <h1>M-Pesa Payment</h1>
        <p>Complete your ride booking payment</p>
    </div>
    <div class="payment-body">
        <div class="booking-details">
            <div class="detail-row">
                <span class="detail-label">Ride:</span>
                <span class="detail-value"><?php echo htmlspecialchars($from_location); ?> → <?php echo htmlspecialchars($to_location); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Driver:</span>
                <span class="detail-value"><?php echo htmlspecialchars($driver_name); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Booking ID:</span>
                <span class="detail-value">#<?php echo htmlspecialchars($booking_id); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Payment Status:</span>
                <span class="detail-value" style="color:<?php echo $payment_status==='paid'?'#28a745':'#dc3545'; ?>">
                    <?php echo strtoupper($payment_status); ?>
                </span>
            </div>
        </div>
        <div class="amount-display">
            <div class="amount-label">Total Amount to Pay</div>
            <div class="amount">KSh <small><?php echo number_format($amount, 2); ?></small></div>
        </div>
        <?php if ($payment_status !== 'paid'): ?>
        <div class="form-group">
            <label for="phone">Enter M-Pesa Phone Number</label>
            <div class="phone-input">
                <span class="phone-prefix">+254</span>
                <input type="tel" id="phone" class="form-control" placeholder="7XXXXXXXX" maxlength="10">
            </div>
            <small style="color:#666;display:block;margin-top:5px;">9 digits without country code e.g. <strong>708374149</strong></small>
        </div>
        <div class="payment-status" id="paymentStatus"></div>
        <button type="button" id="payButton" class="btn btn-pay" onclick="initiatePayment()">
            <span id="payText"><i class="fas fa-lock"></i> Pay Now with M-Pesa</span>
            <span id="payLoader" class="loading" style="display:none;"></span>
        </button>
        <a href="passenger_dashboard.php" class="btn btn-cancel">
            <i class="fas fa-times"></i> Cancel Payment
        </a>
        <div class="payment-instructions">
            <strong>How it works:</strong>
            <ul>
                <li>Enter your Safaricom M-Pesa number</li>
                <li>Click Pay Now — an STK prompt will appear on your phone</li>
                <li>Enter your M-Pesa PIN to confirm</li>
                <li>You'll be redirected once payment is confirmed</li>
            </ul>
        </div>
        <?php else: ?>
        <div style="text-align:center;padding:20px;">
            <i class="fas fa-check-circle" style="font-size:3rem;color:#28a745;display:block;margin-bottom:15px;"></i>
            <h3 style="color:#28a745;margin-bottom:10px;">Payment Completed!</h3>
            <p style="color:#666;margin-bottom:20px;">This booking has already been paid.</p>
            <a href="passenger_dashboard.php" class="btn btn-pay">Return to Dashboard</a>
        </div>
        <?php endif; ?>
    </div>
    <div class="footer">
        <p>Secured by Safaricom M-Pesa &nbsp;|&nbsp; <a href="contact.php">Contact Support</a></p>
    </div>
</div>
<script>
    const BOOKING_ID = <?php echo $js_booking_id; ?>;
    const AMOUNT     = <?php echo $js_amount; ?>;

    function initiatePayment() {
        const rawPhone   = document.getElementById('phone').value.trim();
        const cleanPhone = rawPhone.replace(/^0/, '');
        if (!/^[0-9]{9}$/.test(cleanPhone)) {
            showStatus('Please enter a valid 9-digit number e.g. 708374149', 'error');
            return;
        }
        setLoading(true);
        showStatus('Sending payment request to M-Pesa...', 'processing');
        fetch('process_mpesa.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ phone: '254' + cleanPhone, amount: AMOUNT, booking_id: BOOKING_ID })
        })
        .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
        .then(data => {
            if (data.success) {
                showStatus('✅ STK push sent! Check your phone and enter your M-Pesa PIN.', 'success');
                document.getElementById('payText').textContent = 'Waiting for payment...';
                pollPaymentStatus(data.checkout_request_id);
            } else {
                showStatus('❌ ' + (data.message || 'Payment failed.'), 'error');
                setLoading(false);
            }
        })
        .catch(err => { showStatus('❌ Network error: ' + err.message, 'error'); setLoading(false); });
    }

    function pollPaymentStatus(checkoutRequestId) {
        let attempts = 0;
        const interval = setInterval(() => {
            attempts++;
            fetch('check_payment_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ checkout_request_id: checkoutRequestId, booking_id: BOOKING_ID })
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'paid') {
                    clearInterval(interval);
                    showStatus('✅ Payment confirmed! Redirecting...', 'success');
                    setTimeout(() => { window.location.href = 'passenger_dashboard.php?payment=success'; }, 2000);
                } else if (data.status === 'failed') {
                    clearInterval(interval);
                    showStatus('❌ Payment cancelled or failed. Please try again.', 'error');
                    setLoading(false);
                } else if (attempts >= 60) {
                    clearInterval(interval);
                    showStatus('⏱ Timed out. Check your M-Pesa messages.', 'error');
                    setLoading(false);
                }
            })
            .catch(() => {});
        }, 5000);
    }

    function setLoading(on) {
        document.getElementById('payButton').disabled = on;
        document.getElementById('payLoader').style.display = on ? 'inline-block' : 'none';
        if (!on) document.getElementById('payText').innerHTML = '<i class="fas fa-lock"></i> Pay Now with M-Pesa';
    }

    function showStatus(message, type) {
        const div = document.getElementById('paymentStatus');
        div.textContent = message;
        div.className = 'payment-status status-' + type;
        div.style.display = 'block';
        div.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    document.getElementById('phone')?.focus();
</script>
</body>
</html>