<?php
/**
 * wallet_callback.php
 * Receives M-Pesa callback for wallet top-ups.
 * Add this URL to your mpesa_config.php as MPESA_WALLET_CALLBACK_URL
 * or handle both ride payments and wallet top-ups in mpesa_callback.php
 * by checking the AccountReference field.
 */
require_once 'db_connect.php';

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

file_put_contents('wallet_callback_log.txt',
    date('Y-m-d H:i:s')."\n".$raw."\n\n", FILE_APPEND);

$body       = $data['Body']['stkCallback']      ?? null;
$resultCode = $body['ResultCode']               ?? null;
$checkoutId = $body['CheckoutRequestID']        ?? null;

if (!$body || !$checkoutId) { http_response_code(400); exit(); }

if ($resultCode === 0) {
    $items   = $body['CallbackMetadata']['Item'] ?? [];
    $mpesa_code = ''; $amount = 0; $phone = '';
    foreach ($items as $item) {
        if ($item['Name']==='MpesaReceiptNumber') $mpesa_code = $item['Value'];
        if ($item['Name']==='Amount')             $amount     = $item['Value'];
        if ($item['Name']==='PhoneNumber')        $phone      = $item['Value'];
    }

    // Find the pending wallet transaction by checkout_request_id stored in mpesa_code
    $ft = mysqli_prepare($conn,
        "SELECT * FROM wallet_transactions WHERE mpesa_code=? AND type='topup' ORDER BY id DESC LIMIT 1");
    mysqli_stmt_bind_param($ft,"s",$checkoutId); mysqli_stmt_execute($ft);
    $tx = mysqli_fetch_assoc(mysqli_stmt_get_result($ft));

    if ($tx) {
        $uid = $tx['user_id'];
        // Credit wallet
        $wq = mysqli_prepare($conn,"SELECT balance FROM wallets WHERE user_id=?");
        mysqli_stmt_bind_param($wq,"i",$uid); mysqli_stmt_execute($wq);
        $w = mysqli_fetch_assoc(mysqli_stmt_get_result($wq));
        $new_bal = ((float)($w['balance']??0)) + $amount;

        $wu = mysqli_prepare($conn,"UPDATE wallets SET balance=? WHERE user_id=?");
        mysqli_stmt_bind_param($wu,"di",$new_bal,$uid); mysqli_stmt_execute($wu);

        // Update transaction
        $tu = mysqli_prepare($conn,
            "UPDATE wallet_transactions SET balance_after=?,mpesa_code=?,description='Wallet top-up confirmed' WHERE id=?");
        mysqli_stmt_bind_param($tu,"dsi",$new_bal,$mpesa_code,$tx['id']); mysqli_stmt_execute($tu);

        // Notify user
        $notif = mysqli_prepare($conn,
            "INSERT INTO notifications (user_id,type,title,body,link) VALUES (?,'payment','Wallet Topped Up!',?,?)");
        $nb = "KSh $amount added to your wallet. New balance: KSh $new_bal"; $nl="wallet.php";
        mysqli_stmt_bind_param($notif,"iss",$uid,$nb,$nl); mysqli_stmt_execute($notif);
    }
}

http_response_code(200);
echo json_encode(['ResultCode'=>0,'ResultDesc'=>'Accepted']);
