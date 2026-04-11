<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
include 'db_connect.php';
initializeSession();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';
$users     = $_SESSION['users'] ?? [];

// Find current user
$current_user = null;
$user_index   = null;
foreach ($users as $i => $u) {
    if ((string)($u['id'] ?? '') === (string)$user_id) {
        $current_user = $u;
        $user_index   = $i;
        break;
    }
}

if (!$current_user) {
    session_destroy();
    header('Location: login.php');
    exit();
}

$success_msg = '';
$error_msg   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $new_name  = trim($_POST['name']  ?? '');
        $new_email = trim($_POST['email'] ?? '');
        $new_phone = trim($_POST['phone'] ?? '');

        if (empty($new_name) || empty($new_email)) {
            $error_msg = 'Name and email are required.';
        } else {
            $email_taken = false;
            foreach ($users as $i => $u) {
                if ($i !== $user_index && strtolower($u['email'] ?? '') === strtolower($new_email)) {
                    $email_taken = true; break;
                }
            }
            if ($email_taken) {
                $error_msg = 'That email is already used by another account.';
            } else {
                $_SESSION['users'][$user_index]['name']  = $new_name;
                $_SESSION['users'][$user_index]['email'] = $new_email;
                $_SESSION['users'][$user_index]['phone'] = $new_phone;
                $_SESSION['user_name']  = $new_name;
                $_SESSION['user_email'] = $new_email;
                $current_user['name']  = $new_name;
                $current_user['email'] = $new_email;
                $current_user['phone'] = $new_phone;
                $user_name = $new_name;
                $success_msg = 'Profile updated successfully!';
            }
        }

    } elseif ($action === 'change_password') {
        $current_pw = $_POST['current_password'] ?? '';
        $new_pw     = $_POST['new_password']     ?? '';
        $confirm_pw = $_POST['confirm_password'] ?? '';
        $stored_pw  = $current_user['password']  ?? '';
        $pw_matches = ($stored_pw === $current_pw) || password_verify($current_pw, $stored_pw);

        if (!$pw_matches) {
            $error_msg = 'Current password is incorrect.';
        } elseif (strlen($new_pw) < 6) {
            $error_msg = 'New password must be at least 6 characters.';
        } elseif ($new_pw !== $confirm_pw) {
            $error_msg = 'New passwords do not match.';
        } else {
            $_SESSION['users'][$user_index]['password'] = password_hash($new_pw, PASSWORD_DEFAULT);
            $success_msg = 'Password changed successfully!';
        }
    }
}

// Booking stats
$all_bookings = $_SESSION['bookings'] ?? [];
$my_bookings  = array_values(array_filter($all_bookings, function($b) use ($user_id) {
    return (string)($b['passenger_id'] ?? $b['user_id'] ?? '') === (string)$user_id;
}));
$total_trips = count($my_bookings);
$paid_trips  = count(array_filter($my_bookings, fn($b) => ($b['payment_status'] ?? '') === 'paid'));
$total_spent = array_sum(array_map(fn($b) => (float)($b['price'] ?? 0), $my_bookings));

$js_success = json_encode($success_msg);
$js_error   = json_encode($error_msg);
$js_action  = json_encode($_POST['action'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Carpool Connect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        :root { --primary: #1a2a6c; --secondary: #b21f1f; --accent: #fdbb2d; --light: #f8f9fa; --dark: #343a40; }
        body { background: linear-gradient(135deg, #f8f9fa, #e9ecef); color: var(--dark); min-height: 100vh; }

        /* NAVBAR */
        .navbar { background: linear-gradient(45deg, var(--primary), var(--secondary)); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .logo { display: flex; align-items: center; gap: 10px; font-size: 1.5rem; font-weight: 700; }
        .logo i { color: var(--accent); }
        .nav-links { display: flex; gap: 2rem; align-items: center; }
        .nav-links a { color: white; text-decoration: none; transition: color 0.3s; display: flex; align-items: center; gap: 5px; }
        .nav-links a:hover, .nav-links a.active { color: var(--accent); font-weight: 600; }
        .user-menu { display: flex; align-items: center; gap: 1rem; }
        .user-info { display: flex; align-items: center; gap: 10px; }
        .avatar-nav { width: 40px; height: 40px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; font-weight: bold; color: var(--primary); }
        .role-badge { background: var(--accent); color: var(--primary); padding: 0.2rem 0.5rem; border-radius: 15px; font-size: 0.7rem; font-weight: bold; margin-left: 0.5rem; }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; gap: 5px; text-decoration: none; }
        .logout-btn:hover { background: rgba(255,255,255,0.3); }

        /* LAYOUT */
        .container { max-width: 1000px; margin: 0 auto; padding: 2rem; }
        .page-header { background: white; border-radius: 15px; padding: 1.5rem 2rem; margin-bottom: 2rem; box-shadow: 0 5px 15px rgba(0,0,0,0.05); border-left: 5px solid var(--accent); display: flex; align-items: center; gap: 1rem; }
        .page-header h1 { color: var(--primary); font-size: 1.6rem; }
        .page-header p { color: #666; }

        .profile-grid { display: grid; grid-template-columns: 260px 1fr; gap: 2rem; align-items: start; }

        /* SIDEBAR CARD */
        .profile-card { background: white; border-radius: 15px; padding: 2rem; box-shadow: 0 5px 15px rgba(0,0,0,0.05); text-align: center; }
        .avatar-large { width: 90px; height: 90px; border-radius: 50%; background: linear-gradient(135deg, var(--primary), var(--secondary)); display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 700; color: white; margin: 0 auto 1rem; border: 4px solid var(--accent); }
        .profile-name { font-size: 1.2rem; font-weight: 700; color: var(--primary); margin-bottom: 0.3rem; }
        .profile-role { background: var(--accent); color: var(--primary); padding: 0.2rem 0.8rem; border-radius: 15px; font-size: 0.75rem; font-weight: bold; display: inline-block; margin-bottom: 1.5rem; }
        .profile-meta { text-align: left; border-top: 1px solid #eee; padding-top: 1rem; }
        .meta-item { display: flex; align-items: center; gap: 10px; padding: 0.5rem 0; color: #555; font-size: 0.9rem; }
        .meta-item i { color: var(--primary); width: 16px; }

        /* STATS */
        .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-top: 1rem; }
        .stat-box { background: var(--light); border-radius: 10px; padding: 1rem; text-align: center; }
        .stat-box .val { font-size: 1.4rem; font-weight: 700; color: var(--primary); }
        .stat-box .lbl { font-size: 0.75rem; color: #666; margin-top: 2px; }

        /* TABS */
        .tabs { display: flex; gap: 0; background: white; border-radius: 15px 15px 0 0; box-shadow: 0 5px 15px rgba(0,0,0,0.05); overflow: hidden; border-bottom: 2px solid #eee; }
        .tab-btn { flex: 1; padding: 1rem; background: none; border: none; color: #666; font-family: inherit; font-size: 0.95rem; font-weight: 500; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; justify-content: center; gap: 6px; border-bottom: 3px solid transparent; margin-bottom: -2px; }
        .tab-btn:hover { color: var(--primary); background: #f8f9fa; }
        .tab-btn.active { color: var(--primary); font-weight: 700; border-bottom-color: var(--primary); background: white; }

        /* PANELS */
        .panel { display: none; background: white; border-radius: 0 0 15px 15px; padding: 2rem; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .panel.active { display: block; }

        /* FORM */
        .section-title { font-size: 1rem; font-weight: 700; color: var(--primary); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 8px; padding-bottom: 0.75rem; border-bottom: 1px solid #eee; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .form-group { margin-bottom: 1.2rem; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; color: #555; margin-bottom: 0.4rem; }
        .form-group input { width: 100%; padding: 10px 14px; border: 1px solid #ddd; border-radius: 8px; font-family: inherit; font-size: 0.95rem; color: var(--dark); transition: border-color 0.2s; outline: none; }
        .form-group input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26,42,108,0.08); }

        .btn { padding: 10px 22px; border-radius: 8px; border: none; cursor: pointer; font-family: inherit; font-weight: 600; font-size: 0.9rem; transition: all 0.3s; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: #152258; }
        .btn-danger-outline { background: transparent; border: 1px solid #dc3545; color: #dc3545; }
        .btn-danger-outline:hover { background: #dc3545; color: white; }

        /* ALERTS */
        .alert { padding: 0.9rem 1.2rem; border-radius: 8px; margin-bottom: 1.5rem; font-size: 0.9rem; display: none; align-items: center; gap: 8px; }
        .alert.show { display: flex; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error   { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

        /* BOOKINGS */
        .booking-item { display: flex; justify-content: space-between; align-items: center; padding: 1rem 0; border-bottom: 1px solid #f0f0f0; }
        .booking-item:last-child { border-bottom: none; }
        .booking-route { font-weight: 600; color: var(--dark); margin-bottom: 3px; }
        .booking-meta { font-size: 0.85rem; color: #666; display: flex; align-items: center; gap: 5px; }
        .booking-right { text-align: right; flex-shrink: 0; }
        .booking-price { font-weight: 700; color: var(--primary); margin-bottom: 4px; }
        .badge { padding: 0.25rem 0.6rem; border-radius: 15px; font-size: 0.78rem; font-weight: 600; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger  { background: #f8d7da; color: #721c24; }
        .badge-warning { background: #fff3cd; color: #856404; }

        .empty-state { text-align: center; padding: 2.5rem; color: #888; }
        .empty-state i { font-size: 2.5rem; margin-bottom: 0.8rem; display: block; color: #ddd; }

        /* DANGER ZONE */
        .danger-zone { margin-top: 2rem; background: #fff5f5; border: 1px solid #f5c6cb; border-radius: 10px; padding: 1.2rem 1.5rem; }
        .danger-zone h3 { color: #dc3545; font-size: 0.95rem; margin-bottom: 0.4rem; }
        .danger-zone p { color: #666; font-size: 0.85rem; margin-bottom: 1rem; }

        @media (max-width: 768px) {
            .profile-grid { grid-template-columns: 1fr; }
            .form-row { grid-template-columns: 1fr; }
            .navbar { flex-direction: column; gap: 1rem; padding: 1rem; }
            .nav-links { gap: 1rem; flex-wrap: wrap; }
            .stats-row { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="logo"><i class="fas fa-car"></i><span>Carpool Connect</span></div>
    <div class="nav-links">
        <a href="passenger_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="book_ride.php"><i class="fas fa-search"></i> Book Ride</a>
        <a href="pending_rides.php"><i class="fas fa-clock"></i> My Bookings</a>
        <a href="my_rides.php"><i class="fas fa-route"></i> Ride History</a>
        <a href="profile.php" class="active"><i class="fas fa-user"></i> Profile</a>
    </div>
    <div class="user-menu">
        <div class="user-info">
            <div class="avatar-nav"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
            <div>
                <span><?php echo htmlspecialchars($user_name); ?></span>
                <span class="role-badge">Passenger</span>
            </div>
        </div>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</nav>

<div class="container">

    <div class="page-header">
        <div>
            <h1><i class="fas fa-user-circle" style="color:var(--accent);margin-right:8px;"></i>My Profile</h1>
            <p>Manage your account details and view your ride history.</p>
        </div>
    </div>

    <div class="profile-grid">

        <!-- SIDEBAR -->
        <aside>
            <div class="profile-card">
                <div class="avatar-large"><?php
                    $parts = explode(' ', trim($current_user['name'] ?? 'U'));
                    echo strtoupper(substr($parts[0],0,1) . (isset($parts[1]) ? substr($parts[1],0,1) : ''));
                ?></div>
                <div class="profile-name"><?php echo htmlspecialchars($current_user['name'] ?? ''); ?></div>
                <div class="profile-role"><?php echo ucfirst($current_user['role'] ?? 'passenger'); ?></div>

                <div class="profile-meta">
                    <div class="meta-item"><i class="fas fa-envelope"></i><?php echo htmlspecialchars($current_user['email'] ?? '—'); ?></div>
                    <div class="meta-item"><i class="fas fa-phone"></i><?php echo htmlspecialchars($current_user['phone'] ?? '—'); ?></div>
                    <?php if (!empty($current_user['created_at'])): ?>
                    <div class="meta-item"><i class="fas fa-calendar-alt"></i>Joined <?php echo date('M Y', strtotime($current_user['created_at'])); ?></div>
                    <?php endif; ?>
                </div>

                <div class="stats-row">
                    <div class="stat-box"><div class="val"><?php echo $total_trips; ?></div><div class="lbl">Trips</div></div>
                    <div class="stat-box"><div class="val"><?php echo $paid_trips; ?></div><div class="lbl">Paid</div></div>
                    <div class="stat-box"><div class="val">KSh <?php echo number_format($total_spent,0); ?></div><div class="lbl">Spent</div></div>
                </div>
            </div>
        </aside>

        <!-- MAIN -->
        <main>
            <div class="tabs">
                <button class="tab-btn active" onclick="switchTab('profile',this)"><i class="fas fa-user"></i> Personal Info</button>
                <button class="tab-btn" onclick="switchTab('password',this)"><i class="fas fa-lock"></i> Password</button>
                <button class="tab-btn" onclick="switchTab('history',this)"><i class="fas fa-history"></i> Booking History</button>
            </div>

            <!-- PROFILE TAB -->
            <div id="panel-profile" class="panel active">
                <div class="section-title"><i class="fas fa-id-card"></i> Personal Information</div>
                <div id="alert-profile" class="alert"></div>
                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="name" value="<?php echo htmlspecialchars($current_user['name'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($current_user['email'] ?? ''); ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($current_user['phone'] ?? ''); ?>" placeholder="e.g. 0712345678">
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                </form>
            </div>

            <!-- PASSWORD TAB -->
            <div id="panel-password" class="panel">
                <div class="section-title"><i class="fas fa-lock"></i> Change Password</div>
                <div id="alert-password" class="alert"></div>
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" placeholder="Enter current password" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>New Password</label>
                            <input type="password" name="new_password" placeholder="Min. 6 characters" required>
                        </div>
                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_password" placeholder="Repeat new password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-key"></i> Update Password</button>
                </form>
            </div>

            <!-- HISTORY TAB -->
            <div id="panel-history" class="panel">
                <div class="section-title"><i class="fas fa-history"></i> Booking History</div>
                <?php if (empty($my_bookings)): ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar"></i>
                        <p>No bookings yet. <a href="book_ride.php" style="color:var(--primary);font-weight:600;">Book your first ride!</a></p>
                    </div>
                <?php else: ?>
                    <?php foreach (array_reverse($my_bookings) as $b):
                        $status = $b['payment_status'] ?? 'unpaid';
                        $bc = $status === 'paid' ? 'badge-success' : ($status === 'pending' ? 'badge-warning' : 'badge-danger');
                    ?>
                    <div class="booking-item">
                        <div>
                            <div class="booking-route">
                                <?php echo htmlspecialchars($b['from'] ?? '?'); ?> &rarr; <?php echo htmlspecialchars($b['to'] ?? '?'); ?>
                            </div>
                            <div class="booking-meta">
                                <i class="far fa-calendar"></i>
                                <?php echo htmlspecialchars($b['date'] ?? ''); ?>
                                <?php if (!empty($b['time'])): ?>&nbsp;&middot;&nbsp;<i class="far fa-clock"></i> <?php echo htmlspecialchars($b['time']); ?><?php endif; ?>
                                <?php if (!empty($b['driver'])): ?>&nbsp;&middot;&nbsp;<i class="fas fa-user"></i> <?php echo htmlspecialchars($b['driver']); ?><?php endif; ?>
                            </div>
                        </div>
                        <div class="booking-right">
                            <div class="booking-price">KSh <?php echo number_format((float)($b['price'] ?? 0), 0); ?></div>
                            <span class="badge <?php echo $bc; ?>"><?php echo ucfirst($status); ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div class="danger-zone">
                    <h3><i class="fas fa-exclamation-triangle"></i> Danger Zone</h3>
                    <p>Logging out will end your current session.</p>
                    <a href="logout.php" class="btn btn-danger-outline"><i class="fas fa-sign-out-alt"></i> Log Out</a>
                </div>
            </div>

        </main>
    </div>
</div>

<script>
function switchTab(name, btn) {
    document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('panel-' + name).classList.add('active');
    btn.classList.add('active');
}

const successMsg   = <?php echo $js_success; ?>;
const errorMsg     = <?php echo $js_error; ?>;
const postedAction = <?php echo $js_action; ?>;

document.addEventListener('DOMContentLoaded', () => {
    if (!successMsg && !errorMsg) return;
    const isPassword = postedAction === 'change_password';2
    const panelName  = isPassword ? 'password' : 'profile';
    const tabIndex   = isPassword ? 1 : 0;
    const btn = document.querySelectorAll('.tab-btn')[tabIndex];
    if (btn) switchTab(panelName, btn);
    const alertEl = document.getElementById('alert-' + panelName);
    if (successMsg) { alertEl.innerHTML = '<i class="fas fa-check-circle"></i> ' + successMsg; alertEl.className = 'alert alert-success show'; }
    if (errorMsg)   { alertEl.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + errorMsg; alertEl.className = 'alert alert-error show'; }
});
</script>
</body>
</html>