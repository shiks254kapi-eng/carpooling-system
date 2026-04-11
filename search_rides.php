<?php
session_start();
include 'db_connect.php';
initializeSession();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';

// Get all rides with available seats
$all_rides = array_values(array_filter($_SESSION['available_rides'] ?? [], function($r) {
    return isset($r['seats']) && $r['seats'] > 0;
}));

// Get filter values from GET
$filter_from  = trim($_GET['from']  ?? '');
$filter_to    = trim($_GET['to']    ?? '');
$filter_date  = trim($_GET['date']  ?? '');
$filter_price = trim($_GET['price'] ?? '');
$filter_seats = trim($_GET['seats'] ?? '');

// Apply filters server-side
$filtered_rides = array_values(array_filter($all_rides, function($r) use ($filter_from, $filter_to, $filter_date, $filter_price, $filter_seats) {
    if ($filter_from  && stripos($r['from'] ?? '', $filter_from) === false) return false;
    if ($filter_to    && stripos($r['to']   ?? '', $filter_to)   === false) return false;
    if ($filter_date  && ($r['date'] ?? '') !== $filter_date)              return false;
    if ($filter_price && (float)($r['price'] ?? 0) > (float)$filter_price) return false;
    if ($filter_seats && (int)($r['seats']   ?? 0) < (int)$filter_seats)   return false;
    return true;
}));

// Collect unique from/to locations for datalist autocomplete
$from_locations = array_unique(array_map(fn($r) => $r['from'] ?? '', $all_rides));
$to_locations   = array_unique(array_map(fn($r) => $r['to']   ?? '', $all_rides));

$has_filters = $filter_from || $filter_to || $filter_date || $filter_price || $filter_seats;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Rides - Carpool Connect</title>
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
        .avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; font-weight: bold; color: var(--primary); }
        .role-badge { background: var(--accent); color: var(--primary); padding: 0.2rem 0.5rem; border-radius: 15px; font-size: 0.7rem; font-weight: bold; margin-left: 0.5rem; }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; gap: 5px; text-decoration: none; }
        .logout-btn:hover { background: rgba(255,255,255,0.3); }

        /* HERO SEARCH BAR */
        .search-hero {
            background: linear-gradient(45deg, var(--primary), var(--secondary));
            padding: 2.5rem 2rem;
            color: white;
        }
        .search-hero h1 { font-size: 1.8rem; margin-bottom: 0.4rem; }
        .search-hero p { opacity: 0.85; margin-bottom: 1.8rem; }
        .search-box {
            max-width: 1000px; margin: 0 auto;
            background: white; border-radius: 15px;
            padding: 1.5rem; box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .search-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 1fr 1fr auto;
            gap: 12px; align-items: end;
        }
        .field-group { display: flex; flex-direction: column; gap: 5px; }
        .field-group label { font-size: 0.78rem; font-weight: 600; color: #555; text-transform: uppercase; letter-spacing: 0.5px; }
        .field-group input, .field-group select {
            padding: 10px 12px; border: 1.5px solid #ddd; border-radius: 8px;
            font-family: inherit; font-size: 0.92rem; color: var(--dark);
            transition: border-color 0.2s; outline: none; background: white;
        }
        .field-group input:focus, .field-group select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26,42,108,0.08); }
        .btn-search {
            padding: 10px 22px; background: var(--primary); color: white;
            border: none; border-radius: 8px; font-family: inherit;
            font-weight: 700; font-size: 0.95rem; cursor: pointer;
            transition: all 0.2s; display: flex; align-items: center; gap: 6px;
            white-space: nowrap;
        }
        .btn-search:hover { background: #152258; transform: translateY(-1px); }
        .filter-tags { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 1rem; }
        .filter-tag {
            background: #e8ecf8; color: var(--primary); padding: 4px 12px;
            border-radius: 20px; font-size: 0.8rem; font-weight: 600;
            display: flex; align-items: center; gap: 6px;
        }
        .filter-tag a { color: var(--primary); text-decoration: none; font-weight: 700; opacity: 0.6; }
        .filter-tag a:hover { opacity: 1; }
        .clear-all { color: var(--secondary); text-decoration: none; font-size: 0.82rem; font-weight: 700; display: flex; align-items: center; gap: 4px; }
        .clear-all:hover { text-decoration: underline; }

        /* RESULTS */
        .container { max-width: 1000px; margin: 0 auto; padding: 2rem; }
        .results-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 1.2rem;
        }
        .results-count { color: #555; font-size: 0.95rem; }
        .results-count strong { color: var(--primary); font-size: 1.1rem; }
        .sort-select {
            padding: 7px 12px; border: 1.5px solid #ddd; border-radius: 8px;
            font-family: inherit; font-size: 0.85rem; color: var(--dark);
            outline: none; cursor: pointer; background: white;
        }
        .sort-select:focus { border-color: var(--primary); }

        /* RIDE CARDS */
        .rides-list { display: flex; flex-direction: column; gap: 14px; }
        .ride-card {
            background: white; border-radius: 14px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
            border: 1.5px solid #eee;
            padding: 1.4rem 1.6rem;
            display: grid; grid-template-columns: 1fr auto;
            gap: 1rem; align-items: center;
            transition: all 0.25s; cursor: default;
        }
        .ride-card:hover { transform: translateY(-3px); box-shadow: 0 8px 24px rgba(0,0,0,0.1); border-color: #c5cde8; }
        .ride-card.highlight { border-color: var(--accent); }

        .ride-route { display: flex; align-items: center; gap: 10px; margin-bottom: 0.7rem; }
        .route-from, .route-to { font-size: 1.05rem; font-weight: 700; color: var(--primary); }
        .route-arrow { color: var(--secondary); font-size: 1rem; }
        .ride-meta { display: flex; flex-wrap: wrap; gap: 14px; }
        .meta-chip {
            display: flex; align-items: center; gap: 5px;
            font-size: 0.85rem; color: #555;
        }
        .meta-chip i { color: var(--primary); width: 14px; }
        .meta-chip.price { color: #1a7a1a; font-weight: 700; font-size: 0.95rem; }
        .meta-chip.price i { color: #1a7a1a; }

        .driver-chip {
            display: flex; align-items: center; gap: 8px; margin-top: 0.6rem;
        }
        .driver-avatar {
            width: 32px; height: 32px; border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white; display: flex; align-items: center; justify-content: center;
            font-size: 0.8rem; font-weight: 700; flex-shrink: 0;
        }
        .driver-name { font-size: 0.88rem; color: #444; }
        .driver-car { font-size: 0.78rem; color: #888; }

        .ride-actions-col { display: flex; flex-direction: column; align-items: flex-end; gap: 10px; }
        .seats-badge {
            background: rgba(26,42,108,0.08); color: var(--primary);
            padding: 5px 12px; border-radius: 20px;
            font-size: 0.82rem; font-weight: 700;
            display: flex; align-items: center; gap: 5px;
        }
        .seats-badge.low { background: #fff3cd; color: #856404; }
        .seats-badge.one { background: #f8d7da; color: #721c24; }
        .price-large { font-size: 1.4rem; font-weight: 800; color: var(--primary); text-align: right; }
        .price-label { font-size: 0.75rem; color: #888; text-align: right; margin-top: -4px; }
        .btn-book {
            padding: 10px 22px; background: var(--primary); color: white;
            border: none; border-radius: 8px; font-family: inherit;
            font-weight: 700; font-size: 0.9rem; cursor: pointer;
            transition: all 0.2s; text-decoration: none;
            display: inline-flex; align-items: center; gap: 6px;
        }
        .btn-book:hover { background: #152258; transform: translateY(-1px); }
        .btn-book.booked {
            background: #d4edda; color: #155724; cursor: default;
        }
        .btn-book.booked:hover { transform: none; }

        /* EMPTY STATE */
        .empty-state {
            text-align: center; padding: 3rem 2rem;
            background: white; border-radius: 15px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }
        .empty-state i { font-size: 3rem; color: #ddd; display: block; margin-bottom: 1rem; }
        .empty-state h3 { color: var(--primary); margin-bottom: 0.5rem; }
        .empty-state p { color: #888; margin-bottom: 1.5rem; }
        .btn-clear { padding: 10px 22px; background: transparent; border: 2px solid var(--primary); color: var(--primary); border-radius: 8px; font-family: inherit; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s; }
        .btn-clear:hover { background: var(--primary); color: white; }

        /* DATALIST SUGGESTIONS */
        datalist { display: none; }

        @media (max-width: 860px) {
            .search-grid { grid-template-columns: 1fr 1fr; }
            .btn-search { grid-column: 1 / -1; justify-content: center; }
            .ride-card { grid-template-columns: 1fr; }
            .ride-actions-col { flex-direction: row; align-items: center; flex-wrap: wrap; }
            .navbar { flex-direction: column; gap: 1rem; padding: 1rem; }
            .nav-links { gap: 1rem; flex-wrap: wrap; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="logo"><i class="fas fa-car"></i><span>Carpool Connect</span></div>
    <div class="nav-links">
        <a href="passenger_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="search_rides.php" class="active"><i class="fas fa-search"></i> Book Ride</a>
        <a href="pending_rides.php"><i class="fas fa-clock"></i> My Bookings</a>
        <a href="my_rides.php"><i class="fas fa-route"></i> Ride History</a>
        <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
    </div>
    <div class="user-menu">
        <div class="user-info">
            <div class="avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
            <div>
                <span>Hello, <?php echo htmlspecialchars($user_name); ?>!</span>
                <span class="role-badge">Passenger</span>
            </div>
        </div>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</nav>

<!-- HERO SEARCH -->
<div class="search-hero">
    <div style="max-width:1000px;margin:0 auto;">
        <h1><i class="fas fa-search" style="color:var(--accent);margin-right:8px;"></i>Find Your Ride</h1>
        <p>Search <?php echo count($all_rides); ?> available ride<?php echo count($all_rides) !== 1 ? 's' : ''; ?> across all routes</p>
    </div>
    <div class="search-box" style="max-width:1000px;margin:0 auto;">
        <form method="GET" id="searchForm">
            <div class="search-grid">
                <div class="field-group">
                    <label><i class="fas fa-map-marker-alt"></i> From</label>
                    <input type="text" name="from" value="<?php echo htmlspecialchars($filter_from); ?>"
                           placeholder="Pickup location" list="from-list" autocomplete="off">
                </div>
                <div class="field-group">
                    <label><i class="fas fa-flag-checkered"></i> To</label>
                    <input type="text" name="to" value="<?php echo htmlspecialchars($filter_to); ?>"
                           placeholder="Destination" list="to-list" autocomplete="off">
                </div>
                <div class="field-group">
                    <label><i class="far fa-calendar"></i> Date</label>
                    <input type="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>">
                </div>
                <div class="field-group">
                    <label><i class="fas fa-tag"></i> Max Price (KSh)</label>
                    <input type="number" name="price" value="<?php echo htmlspecialchars($filter_price); ?>"
                           placeholder="Any price" min="0" step="1">
                </div>
                <div class="field-group">
                    <label><i class="fas fa-users"></i> Seats Needed</label>
                    <select name="seats">
                        <option value="">Any</option>
                        <?php for ($s = 1; $s <= 6; $s++): ?>
                        <option value="<?php echo $s; ?>" <?php echo $filter_seats == $s ? 'selected' : ''; ?>><?php echo $s; ?> seat<?php echo $s > 1 ? 's' : ''; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <button type="submit" class="btn-search">
                    <i class="fas fa-search"></i> Search
                </button>
            </div>
        </form>

        <!-- Active filter tags -->
        <?php if ($has_filters): ?>
        <div class="filter-tags">
            <span style="font-size:.8rem;color:#888;display:flex;align-items:center;">Active filters:</span>
            <?php if ($filter_from): ?><span class="filter-tag"><i class="fas fa-map-marker-alt"></i> From: <?php echo htmlspecialchars($filter_from); ?> <a href="?<?php echo http_build_query(array_merge($_GET, ['from'=>''])); ?>">×</a></span><?php endif; ?>
            <?php if ($filter_to):   ?><span class="filter-tag"><i class="fas fa-flag-checkered"></i> To: <?php echo htmlspecialchars($filter_to); ?> <a href="?<?php echo http_build_query(array_merge($_GET, ['to'=>''])); ?>">×</a></span><?php endif; ?>
            <?php if ($filter_date): ?><span class="filter-tag"><i class="far fa-calendar"></i> <?php echo date('M j, Y', strtotime($filter_date)); ?> <a href="?<?php echo http_build_query(array_merge($_GET, ['date'=>''])); ?>">×</a></span><?php endif; ?>
            <?php if ($filter_price): ?><span class="filter-tag"><i class="fas fa-tag"></i> Max KSh <?php echo htmlspecialchars($filter_price); ?> <a href="?<?php echo http_build_query(array_merge($_GET, ['price'=>''])); ?>">×</a></span><?php endif; ?>
            <?php if ($filter_seats): ?><span class="filter-tag"><i class="fas fa-users"></i> <?php echo htmlspecialchars($filter_seats); ?> seat(s) <a href="?<?php echo http_build_query(array_merge($_GET, ['seats'=>''])); ?>">×</a></span><?php endif; ?>
            <a href="search_rides.php" class="clear-all"><i class="fas fa-times-circle"></i> Clear all</a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- RESULTS -->
<div class="container">
    <div class="results-header">
        <div class="results-count">
            Showing <strong><?php echo count($filtered_rides); ?></strong>
            <?php echo $has_filters ? 'matching' : 'available'; ?>
            ride<?php echo count($filtered_rides) !== 1 ? 's' : ''; ?>
            <?php if ($has_filters && count($filtered_rides) !== count($all_rides)): ?>
            <span style="color:#888;font-size:.85rem;"> (<?php echo count($all_rides); ?> total)</span>
            <?php endif; ?>
        </div>
        <select class="sort-select" id="sortSelect" onchange="sortRides(this.value)">
            <option value="default">Sort: Default</option>
            <option value="price_asc">Price: Low to High</option>
            <option value="price_desc">Price: High to Low</option>
            <option value="date_asc">Date: Soonest First</option>
            <option value="seats_desc">Most Seats First</option>
        </select>
    </div>

    <?php if (empty($filtered_rides)): ?>
        <div class="empty-state">
            <i class="fas fa-search-minus"></i>
            <h3>No rides found</h3>
            <p><?php echo $has_filters ? 'Try adjusting your filters — no rides match your current search.' : 'No rides are available right now. Check back soon!'; ?></p>
            <?php if ($has_filters): ?>
            <a href="search_rides.php" class="btn-clear"><i class="fas fa-times"></i> Clear Filters</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="rides-list" id="ridesList">
            <?php foreach ($filtered_rides as $ride):
                $seats    = (int)($ride['seats'] ?? 0);
                $price    = (float)($ride['price'] ?? 0);
                $ride_id  = $ride['id'] ?? '';
                $driver   = $ride['driver'] ?? 'Unknown Driver';
                $initials = strtoupper(substr(explode(' ', $driver)[0], 0, 1) . (isset(explode(' ', $driver)[1]) ? substr(explode(' ', $driver)[1], 0, 1) : ''));
                $seats_class = $seats === 1 ? 'one' : ($seats === 2 ? 'low' : '');

                // Check if passenger already booked this ride
                $already_booked = false;
                foreach ($_SESSION['bookings'] ?? [] as $b) {
                    if (($b['ride_id'] ?? '') == $ride_id &&
                        (string)($b['passenger_id'] ?? $b['user_id'] ?? '') === (string)$user_id) {
                        $already_booked = true; break;
                    }
                }
            ?>
            <div class="ride-card <?php echo $already_booked ? 'highlight' : ''; ?>"
                 data-price="<?php echo $price; ?>"
                 data-date="<?php echo $ride['date'] ?? ''; ?>"
                 data-seats="<?php echo $seats; ?>">
                <div>
                    <div class="ride-route">
                        <span class="route-from"><i class="fas fa-circle" style="font-size:.5rem;color:var(--primary);margin-right:4px;"></i><?php echo htmlspecialchars($ride['from'] ?? ''); ?></span>
                        <span class="route-arrow"><i class="fas fa-long-arrow-alt-right"></i></span>
                        <span class="route-to"><i class="fas fa-map-marker-alt" style="font-size:.75rem;color:var(--secondary);margin-right:4px;"></i><?php echo htmlspecialchars($ride['to'] ?? ''); ?></span>
                    </div>
                    <div class="ride-meta">
                        <span class="meta-chip">
                            <i class="far fa-calendar"></i>
                            <?php echo isset($ride['date']) ? date('D, M j Y', strtotime($ride['date'])) : 'Date TBD'; ?>
                        </span>
                        <span class="meta-chip">
                            <i class="far fa-clock"></i>
                            <?php echo isset($ride['time']) ? date('g:i A', strtotime($ride['time'])) : 'Time TBD'; ?>
                        </span>
                        <?php if (!empty($ride['car'])): ?>
                        <span class="meta-chip">
                            <i class="fas fa-car"></i>
                            <?php echo htmlspecialchars($ride['car']); ?>
                            <?php if (!empty($ride['car_plate'])): ?>(<?php echo htmlspecialchars($ride['car_plate']); ?>)<?php endif; ?>
                        </span>
                        <?php endif; ?>
                        <span class="meta-chip price">
                            <i class="fas fa-money-bill-wave"></i>
                            KSh <?php echo number_format($price, 0); ?> / seat
                        </span>
                    </div>
                    <div class="driver-chip">
                        <div class="driver-avatar"><?php echo $initials; ?></div>
                        <div>
                            <div class="driver-name"><strong><?php echo htmlspecialchars($driver); ?></strong></div>
                            <?php if (!empty($ride['car'])): ?>
                            <div class="driver-car"><?php echo htmlspecialchars($ride['car']); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="ride-actions-col">
                    <div class="price-large">KSh <?php echo number_format($price, 0); ?></div>
                    <div class="price-label">per seat</div>
                    <span class="seats-badge <?php echo $seats_class; ?>">
                        <i class="fas fa-users"></i>
                        <?php echo $seats; ?> seat<?php echo $seats !== 1 ? 's' : ''; ?> left
                    </span>
                    <?php if ($already_booked): ?>
                        <span class="btn-book booked"><i class="fas fa-check"></i> Booked</span>
                    <?php else: ?>
                        <a href="book_ride.php?ride_id=<?php echo urlencode($ride_id); ?>" class="btn-book">
                            <i class="fas fa-plus"></i> Book Now
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Datalist autocomplete options -->
<datalist id="from-list">
    <?php foreach ($from_locations as $loc): if ($loc): ?>
    <option value="<?php echo htmlspecialchars($loc); ?>">
    <?php endif; endforeach; ?>
</datalist>
<datalist id="to-list">
    <?php foreach ($to_locations as $loc): if ($loc): ?>
    <option value="<?php echo htmlspecialchars($loc); ?>">
    <?php endif; endforeach; ?>
</datalist>

<script>
// Client-side sort (no page reload)
function sortRides(mode) {
    const list  = document.getElementById('ridesList');
    if (!list) return;
    const cards = Array.from(list.querySelectorAll('.ride-card'));

    cards.sort((a, b) => {
        switch (mode) {
            case 'price_asc':  return parseFloat(a.dataset.price) - parseFloat(b.dataset.price);
            case 'price_desc': return parseFloat(b.dataset.price) - parseFloat(a.dataset.price);
            case 'date_asc':   return (a.dataset.date > b.dataset.date ? 1 : -1);
            case 'seats_desc': return parseInt(b.dataset.seats) - parseInt(a.dataset.seats);
            default:           return 0;
        }
    });

    // Animate sort
    cards.forEach(c => { c.style.opacity = '0'; c.style.transform = 'translateY(8px)'; });
    list.innerHTML = '';
    cards.forEach((c, i) => {
        list.appendChild(c);
        setTimeout(() => { c.style.transition = 'all 0.25s ease'; c.style.opacity = '1'; c.style.transform = ''; }, i * 40);
    });
}

// Live search on input (debounced)
let debounceTimer;
document.querySelectorAll('#searchForm input, #searchForm select').forEach(el => {
    el.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            document.getElementById('searchForm').submit();
        }, 600);
    });
});
</script>

</body>
</html>