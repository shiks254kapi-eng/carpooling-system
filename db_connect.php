<?php
// db_connect.php - Session-based data storage
session_start();

// Initialize session data if not exists
if (!isset($_SESSION['initialized'])) {
    // Sample available rides
    $_SESSION['available_rides'] = [
        [
            'id' => 1,
            'driver' => 'Mike Chen',
            'driver_id' => 2,
            'from' => 'Nairobi CBD',
            'to' => 'Thika',
            'date' => date('Y-m-d', strtotime('+1 day')),
            'time' => '18:00',
            'seats' => 3,
            'price' => 8,
            'car' => 'Toyota Premio',
            'car_plate' => 'KCD 123A'
        ],
        [
            'id' => 2,
            'driver' => 'James Omondi',
            'driver_id' => 3,
            'from' => 'Westlands',
            'to' => 'JKIA Airport',
            'date' => date('Y-m-d', strtotime('+2 days')),
            'time' => '04:00',
            'seats' => 2,
            'price' => 12,
            'car' => 'Honda CR-V',
            'car_plate' => 'KAB 456B'
        ]
    ];
    
    $_SESSION['bookings'] = [];
    $_SESSION['rides'] = [];
    
    // Initialize payments array if not exists
    if (!isset($_SESSION['payments'])) {
        $_SESSION['payments'] = [];
        
        // Sample payment history for demo
        $_SESSION['payments'][] = [
            'id' => 'pay_001',
            'user_id' => 1,
            'user_name' => 'Wanjiku',
            'phone' => '712345678',
            'amount' => 8,
            'ride_id' => 1,
            'status' => 'completed',
            'timestamp' => date('Y-m-d H:i:s', strtotime('-2 days')),
            'mpesa_code' => 'MPE123456'
        ];
    }
    
    $_SESSION['initialized'] = true;
}
?>