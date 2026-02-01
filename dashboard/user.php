<?php
session_start();
require_once "../config/db.php";

/* Auth Protection */
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id  = $_SESSION['user_id'];
$userName = $_SESSION['name'];


$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total_donations 
     FROM donations 
     WHERE user_id=?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$totalDonations = $stmt->get_result()->fetch_assoc()['total_donations'];

$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total_requests 
     FROM blood_requests 
     WHERE user_id=?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$totalRequests = $stmt->get_result()->fetch_assoc()['total_requests'];

/* =========================
   BLOOD STOCK (ALL GROUPS)
========================= */
$stmt = $conn->prepare(
    "SELECT bg.group_name, bs.available_units
     FROM blood_stock bs
     JOIN blood_groups bg ON bs.blood_group_id = bg.id"
);
$stmt->execute();
$bloodStock = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);


$stmt = $conn->prepare(
    "SELECT bg.group_name, d.quantity, d.donation_date, d.status
     FROM donations d
     JOIN blood_groups bg ON d.blood_group_id = bg.id
     WHERE d.user_id=?
     ORDER BY d.donation_date DESC
     LIMIT 5"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recentDonations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->prepare(
    "SELECT bg.group_name, br.quantity, br.status, br.request_date
     FROM blood_requests br
     JOIN blood_groups bg ON br.blood_group_id = bg.id
     WHERE br.user_id=?
     ORDER BY br.request_date DESC
     LIMIT 5"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recentRequests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>User Dashboard | Blood Bank</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>
        /* Logout button positioning */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .logout-btn {
            background: #ff4d4d;
            color: #fff;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
        }

        .logout-btn:hover {
            background: #e60000;
        }

        /* Action buttons */
        .actions {
            margin-top: 25px;
        }

        .actions .btn {
            display: inline-block;
            margin-right: 10px;
            padding: 10px 18px;
            background: #ff4d6d;
            color: #fff;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            transition: 0.3s;
        }

        .actions .btn:hover {
            background: #e6003e;
        }
    </style>
</head>
<body>

<div class="dashboard-container">

    <!-- TOP BAR -->
    <div class="top-bar">
        <h2>Welcome, <?= htmlspecialchars($userName) ?> 🩸</h2>
        <a href="../auth/logout.php" class="logout-btn">Logout</a>
    </div>

    <!-- STATS -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3>Your Donations</h3>
            <p><?= $totalDonations ?></p>
        </div>

        <div class="stat-card">
            <h3>Your Requests</h3>
            <p><?= $totalRequests ?></p>
        </div>
    </div>

    <!-- BLOOD STOCK -->
    <div class="card">
        <h3>Available Blood Stock</h3>
        <ul class="blood-list">
            <?php foreach ($bloodStock as $b): ?>
                <li><?= $b['group_name'] ?> : <?= $b['available_units'] ?> units</li>
            <?php endforeach; ?>
        </ul>
    </div>

    <!-- RECENT DONATIONS -->
    <div class="card">
        <h3>Recent Donations</h3>
        <?php if ($recentDonations): ?>
            <ul>
                <?php foreach ($recentDonations as $d): ?>
                    <li>
                        <?= $d['group_name'] ?> |
                        <?= $d['quantity'] ?> units |
                        <?= $d['donation_date'] ?> |
                        <?= ucfirst($d['status']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p>No donations yet.</p>
        <?php endif; ?>
    </div>

    <!-- RECENT REQUESTS -->
    <div class="card">
        <h3>Recent Requests</h3>
        <?php if ($recentRequests): ?>
            <ul>
                <?php foreach ($recentRequests as $r): ?>
                    <li>
                        <?= $r['group_name'] ?> |
                        <?= $r['quantity'] ?> units |
                        <?= ucfirst($r['status']) ?> |
                        <?= $r['request_date'] ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p>No requests yet.</p>
        <?php endif; ?>
    </div>

    <!-- ACTION BUTTONS -->
    <div class="actions">
        <a href="../donor/donate.php" class="btn">Donate Blood</a>
        <a href="../blood/search.php" class="btn">Search Blood</a>
        <a href="../blood/orders.php" class="btn">My Orders</a>
        <!-- NEW: Buy Blood directly -->
        <a href="../payment/buy.php" class="btn">Buy Blood 💳</a>
    </div>

</div>

</body>
</html>
