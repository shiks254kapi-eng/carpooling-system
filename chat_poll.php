<?php
session_start();
require_once 'db_connect.php';
if (!isset($_SESSION['user_id'])) { echo json_encode([]); exit(); }
$user_id    = (int)$_SESSION['user_id'];
$booking_id = (int)($_GET['booking_id'] ?? 0);
$last_id    = (int)($_GET['last']       ?? 0);
header('Content-Type: application/json');

// Verify participant
$bq=mysqli_prepare($conn,"SELECT b.id FROM bookings b JOIN rides r ON b.ride_id=r.id WHERE b.id=? AND (b.user_id=? OR r.driver_id=?)");
mysqli_stmt_bind_param($bq,"iii",$booking_id,$user_id,$user_id); mysqli_stmt_execute($bq);
mysqli_stmt_store_result($bq);
if (mysqli_stmt_num_rows($bq)===0) { echo json_encode([]); exit(); }

$mq=mysqli_prepare($conn,
    "SELECT m.id,m.message,m.created_at,u.name as sender_name
     FROM messages m JOIN users u ON u.id=m.sender_id
     WHERE m.booking_id=? AND m.id>? AND m.sender_id!=?
     ORDER BY m.created_at ASC");
mysqli_stmt_bind_param($mq,"iii",$booking_id,$last_id,$user_id);
mysqli_stmt_execute($mq);
$msgs=mysqli_fetch_all(mysqli_stmt_get_result($mq),MYSQLI_ASSOC);

// Mark as read
$mr=mysqli_prepare($conn,"UPDATE messages SET is_read=1 WHERE booking_id=? AND receiver_id=? AND id>?");
mysqli_stmt_bind_param($mr,"iii",$booking_id,$user_id,$last_id); mysqli_stmt_execute($mr);

echo json_encode($msgs);
