<?php
ini_set('display_errors', 0);
session_start();
require_once 'db_connect.php';
require_once 'mpesa_config.php';

header('Content-Type: application/json');

register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR])) {
        echo json_encode(['success' => false, 'message' => 'Server error: ' . $error['message']]);
    }
});

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit();
}
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON body.']);
    exit();
}
$phone      = isset($input['phone'])      ? preg_replace('/\D/', '', $input['phone']) : '';
$amount     = isset($input['amount'])     ? intval($input['amount'])                  : 0;
$booking_id = isset($input['booking_id']) ? trim($input['booking_id'])                : '';
if (!preg_match('/^2547[0-9]{8}$/', $phone)) {
    echo json_encode(['success' => false, 'message' => 'Invalid phone number. Got: ' . $phone]);
    exit();
}
if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid amount.']);
    exit();
}
if (empty($booking_id)) {
    echo json_encode(['success' => false, 'message' => 'Missing booking ID.']);
    exit();
}
initializeSession();
$booking = null;
foreach ($_SESSION['bookings'] as $b) {
    $bUserId = $b['passenger_id'] ?? $b['user_id'] ?? null;
    $bId     = $b['id'] ?? $b['booking_id'] ?? null;
    if ($bId == $booking_id && $bUserId == $_SESSION['user_id']) { $booking = $b; break; }
}
if (!$booking) {
    echo json_encode(['success' => false, 'message' => 'Booking not found.']);
    exit();
}
if (($booking['payment_status'] ?? 'unpaid') === 'paid') {
    echo json_encode(['success' => false, 'message' => 'Already paid.']);
    exit();
}
// Get OAuth token
$credentials = base64_encode(MPESA_CONSUMER_KEY . ':' . MPESA_CONSUMER_SECRET);
$ch = curl_init(MPESA_BASE_URL . '/oauth/v1/generate?grant_type=client_credentials');
curl_setopt_array($ch, [CURLOPT_HTTPHEADER => ['Authorization: Basic ' . $credentials], CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_TIMEOUT => 30]);
$tokenResponse = curl_exec($ch);
$tokenCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$tokenCurlErr = curl_error($ch);
curl_close($ch);
if ($tokenCurlErr || $tokenCode !== 200) {
    echo json_encode(['success' => false, 'message' => 'Failed to get access token. ' . $tokenCurlErr]);
    exit();
}
$tokenData = json_decode($tokenResponse, true);
if (!isset($tokenData['access_token'])) {
    echo json_encode(['success' => false, 'message' => 'No access token in response: ' . $tokenResponse]);
    exit();
}
$token = $tokenData['access_token'];
// Send STK Push
$timestamp = date('YmdHis');
$password  = base64_encode(MPESA_SHORTCODE . MPESA_PASSKEY . $timestamp);
$payload = [
    'BusinessShortCode' => MPESA_SHORTCODE,
    'Password'          => $password,
    'Timestamp'         => $timestamp,
    'TransactionType'   => 'CustomerPayBillOnline',
    'Amount'            => $amount,
    'PartyA'            => $phone,
    'PartyB'            => MPESA_SHORTCODE,
    'PhoneNumber'       => $phone,
    'CallBackURL'       => MPESA_CALLBACK_URL,
    'AccountReference'  => 'Booking' . $booking_id,
    'TransactionDesc'   => 'Carpool ride payment',
];
$ch2 = curl_init(MPESA_BASE_URL . '/mpesa/stkpush/v1/processrequest');
curl_setopt_array($ch2, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($payload), CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token, 'Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_TIMEOUT => 30]);
$stkResponse = curl_exec($ch2);
$stkCode = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
$stkCurlErr = curl_error($ch2);
curl_close($ch2);
if ($stkCurlErr) {
    echo json_encode(['success' => false, 'message' => 'STK push cURL error: ' . $stkCurlErr]);
    exit();
}
$stkData = json_decode($stkResponse, true);
if ($stkCode === 200 && isset($stkData['CheckoutRequestID'])) {
    if (!isset($_SESSION['pending_payments'])) $_SESSION['pending_payments'] = [];
    $_SESSION['pending_payments'][$stkData['CheckoutRequestID']] = ['booking_id' => $booking_id, 'amount' => $amount, 'phone' => $phone, 'status' => 'pending', 'initiated_at' => time()];
    echo json_encode(['success' => true, 'message' => 'STK push sent! Check your phone.', 'checkout_request_id' => $stkData['CheckoutRequestID']]);
} else {
    $errMsg = $stkData['errorMessage'] ?? $stkData['ResponseDescription'] ?? 'Unknown error';
    echo json_encode(['success' => false, 'message' => 'M-Pesa error: ' . $errMsg, 'debug' => $stkResponse]);
}
