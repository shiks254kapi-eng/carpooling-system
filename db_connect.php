<?php
// db_connect.php - Initialize session data
// DON'T start session here - let individual files do it

// Define user roles
define('ROLE_PASSENGER', 'passenger');
define('ROLE_DRIVER',    'driver');
define('ROLE_ADMIN',     'admin');

function initializeSession() {
    if (!isset($_SESSION['users'])) {
        $_SESSION['users'] = [
            [
                'id'         => 1,
                'name'       => 'Mike Chen',
                'email'      => 'mike@example.com',
                'phone'      => '735212655',
                'password'   => password_hash('password123', PASSWORD_DEFAULT),
                'role'       => ROLE_DRIVER,
                'created_at' => date('Y-m-d H:i:s'),
            ],
            [
                'id'         => 2,
                'name'       => 'Wanjiku',
                'email'      => 'wanjiku@example.com',
                'phone'      => '700333012',
                'password'   => password_hash('password123', PASSWORD_DEFAULT),
                'role'       => ROLE_PASSENGER,
                'created_at' => date('Y-m-d H:i:s'),
            ],
            [
                'id'         => 3,
                'name'       => 'Admin',
                'email'      => 'admin@carpoolconnect.com',
                'phone'      => '700000000',
                'password'   => password_hash('admin123', PASSWORD_DEFAULT),
                'role'       => ROLE_ADMIN,
                'created_at' => date('Y-m-d H:i:s'),
            ],
        ];
    }

    if (!isset($_SESSION['available_rides'])) {
        $_SESSION['available_rides'] = [
            [
                'id'        => 1,
                'driver'    => 'Mike Chen',
                'driver_id' => 1,
                'from'      => 'Main campus',
                'to'        => 'CBD',
                'date'      => date('Y-m-d', strtotime('+1 day')),
                'time'      => '18:00',
                'seats'     => 3,
                'price'     => 8,
                'car'       => 'Toyota Premio',
                'car_plate' => 'KCD 123A',
            ],
            [
                'id'        => 2,
                'driver'    => 'James Omondi',
                'driver_id' => 3,
                'from'      => 'Town campus',
                'to'        => 'main campus',
                'date'      => date('Y-m-d', strtotime('+2 days')),
                'time'      => '04:00',
                'seats'     => 2,
                'price'     => 12,
                'car'       => 'Honda CR-V',
                'car_plate' => 'KAB 456B',
            ],
        ];
    }

    if (!isset($_SESSION['bookings']))   $_SESSION['bookings']   = [];
    if (!isset($_SESSION['rides']))      $_SESSION['rides']      = [];
    if (!isset($_SESSION['ratings']))    $_SESSION['ratings']    = [];

    if (!isset($_SESSION['payments'])) {
        $_SESSION['payments'] = [
            [
                'id'         => 'pay_001',
                'user_id'    => 2,
                'user_name'  => 'Wanjiku',
                'phone'      => '712345678',
                'amount'     => 8,
                'ride_id'    => 1,
                'status'     => 'completed',
                'timestamp'  => date('Y-m-d H:i:s', strtotime('-2 days')),
                'mpesa_code' => 'MPE123456',
            ],
        ];
    }

    if (!isset($_SESSION['initialized'])) $_SESSION['initialized'] = true;
}

// ── Role helpers ─────────────────────────────────────────────────────────────
function getUserRole()  { return $_SESSION['user_role'] ?? ROLE_PASSENGER; }
function isDriver()     { return getUserRole() === ROLE_DRIVER; }
function isPassenger()  { return getUserRole() === ROLE_PASSENGER; }
function isAdmin()      { return getUserRole() === ROLE_ADMIN; }

function findUserByEmail($email) {
    foreach ($_SESSION['users'] ?? [] as $user) {
        if (strtolower($user['email']) === strtolower($email)) return $user;
    }
    return null;
}

function getUserById($id) {
    foreach ($_SESSION['users'] ?? [] as $user) {
        if ($user['id'] == $id) return $user;
    }
    return null;
}
