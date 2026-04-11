<?php
require_once 'db_connect.php';

// Log callback for debugging
file_put_contents('mpesa_callback.log', date('Y-m-d H:i:s') . " - " . file_get_contents('php://input') . "\n", FILE_APPEND);

// Get callback data
$callback_data = json_decode(file_get_contents('php://input'), true);

if (isset($callback_data['Body']['stkCallback'])) {
    $stkCallback = $callback_data['Body']['stkCallback'];
    $checkout_request_id = $stkCallback['CheckoutRequestID'] ?? '';
    $result_code = $stkCallback['ResultCode'] ?? '';
    $result_desc = $stkCallback['ResultDesc'] ?? '';
    
    // Find transaction
    $sql = "SELECT * FROM mpesa_transactions WHERE checkout_request_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $checkout_request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $transaction = $result->fetch_assoc();
        $booking_id = $transaction['booking_id'];
        $passenger_id = $transaction['passenger_id'];
        $amount = $transaction['amount'];
        
        if ($result_code == 0) {
            // Payment successful
            $callback_items = $stkCallback['CallbackMetadata']['Item'] ?? [];
            $mpesa_receipt = '';
            $transaction_date = '';
            
            foreach ($callback_items as $item) {
                if ($item['Name'] == 'MpesaReceiptNumber') {
                    $mpesa_receipt = $item['Value'];
                }
                if ($item['Name'] == 'TransactionDate') {
                    $transaction_date = $item['Value'];
                }
            }
            
            // Update transaction
            $update_sql = "UPDATE mpesa_transactions SET 
                          status = 'completed', 
                          mpesa_receipt = ?, 
                          transaction_date = ?, 
                          result_code = ?, 
                          result_desc = ?, 
                          updated_at = NOW() 
                          WHERE checkout_request_id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("ssiss", $mpesa_receipt, $transaction_date, $result_code, $result_desc, $checkout_request_id);
            $update_stmt->execute();
            $update_stmt->close();
            
            // Update booking
            $booking_sql = "UPDATE bookings SET 
                           payment_status = 'paid', 
                           payment_date = NOW(),
                           payment_method = 'mpesa',
                           payment_reference = ? 
                           WHERE booking_id = ?";
            $booking_stmt = $conn->prepare($booking_sql);
            $booking_stmt->bind_param("si", $mpesa_receipt, $booking_id);
            $booking_stmt->execute();
            $booking_stmt->close();
            
            // Send notification to passenger (you can implement email/SMS here)
            
            error_log("Payment successful for booking #$booking_id, M-Pesa receipt: $mpesa_receipt");
        } else {
            // Payment failed
            $update_sql = "UPDATE mpesa_transactions SET 
                          status = 'failed', 
                          result_code = ?, 
                          result_desc = ?, 
                          updated_at = NOW() 
                          WHERE checkout_request_id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("iss", $result_code, $result_desc, $checkout_request_id);
            $update_stmt->execute();
            $update_stmt->close();
            
            // Update booking
            $booking_sql = "UPDATE bookings SET payment_status = 'failed' WHERE booking_id = ?";
            $booking_stmt = $conn->prepare($booking_sql);
            $booking_stmt->bind_param("i", $booking_id);
            $booking_stmt->execute();
            $booking_stmt->close();
            
            error_log("Payment failed for checkout request: $checkout_request_id, Code: $result_code, Desc: $result_desc");
        }
    }
    
    $stmt->close();
}

// Always return success response to M-Pesa
echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Success']);
?>