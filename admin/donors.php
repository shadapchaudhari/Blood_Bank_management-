<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

if (isset($_GET['approve'])) {
    $donation_id = intval($_GET['approve']);
    $stmt = $conn->prepare("UPDATE donations SET status='approved' WHERE id=?");
    $stmt->bind_param("i", $donation_id);
    $stmt->execute();

  
    $stmt2 = $conn->prepare("SELECT blood_group_id, quantity FROM donations WHERE id=?");
    $stmt2->bind_param("i", $donation_id);
    $stmt2->execute();
    $donation = $stmt2->get_result()->fetch_assoc();

    $stmt3 = $conn->prepare("SELECT id, available_units FROM blood_stock WHERE blood_group_id=?");
    $stmt3->bind_param("i", $donation['blood_group_id']);
    $stmt3->execute();
    $stock = $stmt3->get_result()->fetch_assoc();

    if ($stock) {
        
        $new_units = $stock['available_units'] + $donation['quantity'];
        $stmt4 = $conn->prepare("UPDATE blood_stock SET available_units=? WHERE id=?");
        $stmt4->bind_param("ii", $new_units, $stock['id']);
        $stmt4->execute();
    } else {
        
        $stmt5 = $conn->prepare("INSERT INTO blood_stock (blood_group_id, available_units) VALUES (?, ?)");
        $stmt5->bind_param("ii", $donation['blood_group_id'], $donation['quantity']);
        $stmt5->execute();
    }

    header("Location: donors.php");
    exit;
}


$stmt = $conn->prepare("
    SELECT d.id, u.name AS donor_name, bg.group_name, d.quantity, d.donation_date, d.status
    FROM donations d
    JOIN users u ON d.user_id = u.id
    JOIN blood_groups bg ON d.blood_group_id = bg.id
    ORDER BY d.donation_date DESC
");
$stmt->execute();
$donations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin | Manage Donations</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .table-container {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th, table td {
            padding: 12px 15px;
            text-align: left;
        }

        table th {
            background: rgba(255, 77, 109, 0.8);
        }

        table tr:nth-child(even) {
            background: rgba(255,255,255,0.05);
        }

        table tr:hover {
            background: rgba(255,77,109,0.2);
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending { background: #ffb703; color: #fff; }
        .status-approved { background: #06d6a0; color: #fff; }

        .action-btn {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            text-decoration: none;
            color: #fff;
            background: #ff4d6d;
            transition: 0.3s;
        }

        .action-btn:hover {
            background: #ff2f55;
        }
         .back-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.5);
        }  
        .back-btn{
          padding: 10px 12px;
            border-radius: 6px;
            font-size: 12px;
            text-decoration: none;
            color: #fff;
            background: #ff4d6d;
            transition: 0.3s;
            margin-left: 10px;  
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    <header class="admin-header">
        <h2>Manage Donations</h2>
        <div class="admin-info">
            <span>Welcome, <?= htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../auth/logout.php" class="logout-btn">Logout</a>
        </div>
    </header>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Donor Name</th>
                    <th>Blood Group</th>
                    <th>Quantity (units)</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($donations as $donation): ?>
                    <tr>
                        <td><?= $donation['id']; ?></td>
                        <td><?= htmlspecialchars($donation['donor_name']); ?></td>
                        <td><?= $donation['group_name']; ?></td>
                        <td><?= $donation['quantity']; ?></td>
                        <td><?= $donation['donation_date']; ?></td>
                        <td>
                            <span class="status-badge <?= $donation['status']=='approved' ? 'status-approved' : 'status-pending' ?>">
                                <?= ucfirst($donation['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($donation['status'] === 'pending'): ?>
                                <a href="?approve=<?= $donation['id']; ?>" class="action-btn">Approve</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<a href="../dashboard/admin.php" class="btn back-btn">⬅ Back to Dashboard</a>
</body>
</html>
