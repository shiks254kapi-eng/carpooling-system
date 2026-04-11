<?php
session_start();
require_once 'db_connect.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);
$checkout_request_id = $data['checkout_request_id'] ?? '';
$booking_id = $data['booking_id'] ?? 0;

if (empty($checkout_request_id) || $booking_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

// Check transaction status
$sql = "SELECT t.status, t.mpesa_receipt, b.payment_status 
        FROM mpesa_transactions t 
        JOIN bookings b ON t.booking_id = b.booking_id 
        WHERE t.checkout_request_id = ? AND t.booking_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $checkout_request_id, $booking_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $data = $result->fetch_assoc();
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'status' => $data['payment_status'],
        'transaction_status' => $data['status'],
        'mpesa_receipt' => $data['mpesa_receipt']
    ]);
} else {
    $stmt->close();
    echo json_encode(['success' => false, 'message' => 'Transaction not found']);
}
?>