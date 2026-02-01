<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$message = "";

if (isset($_GET['complete'])) {

    $request_id = intval($_GET['complete']);

    $stmt = $conn->prepare("
        SELECT blood_group_id, quantity 
        FROM blood_requests 
        WHERE id = ? AND status = 'paid'
    ");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $request = $stmt->get_result()->fetch_assoc();

    if ($request) {

        $blood_group_id = $request['blood_group_id'];
        $required_units = $request['quantity'];

       
        $stmt = $conn->prepare("
            SELECT available_units 
            FROM blood_stock 
            WHERE blood_group_id = ?
        ");
        $stmt->bind_param("i", $blood_group_id);
        $stmt->execute();
        $stock = $stmt->get_result()->fetch_assoc();

        $available_units = $stock ? $stock['available_units'] : 0;

        
        if ($available_units >= $required_units) {

            $new_stock = $available_units - $required_units;
            $stmt = $conn->prepare("
                UPDATE blood_stock 
                SET available_units = ? 
                WHERE blood_group_id = ?
            ");
            $stmt->bind_param("ii", $new_stock, $blood_group_id);
            $stmt->execute();

            $stmt = $conn->prepare("
                UPDATE blood_requests 
                SET status = 'completed' 
                WHERE id = ?
            ");
            $stmt->bind_param("i", $request_id);
            $stmt->execute();

            header("Location: orders.php");
            exit;

        } else {
           
            $message = "<div class='error'>❌ Not enough blood stock to complete this request.</div>";
        }
    }
}


if (isset($_GET['paid'])) {
    $request_id = intval($_GET['paid']);
    $stmt = $conn->prepare("UPDATE blood_requests SET status='paid' WHERE id=?");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    header("Location: orders.php");
    exit;
}

$stmt = $conn->prepare("
    SELECT r.id, u.name AS requester, bg.group_name, r.quantity, r.price, 
           r.status, r.request_date
    FROM blood_requests r
    JOIN users u ON r.user_id = u.id
    JOIN blood_groups bg ON r.blood_group_id = bg.id
    ORDER BY r.request_date DESC
");
$stmt->execute();
$requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin | Blood Requests</title>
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
            background: rgba(102, 51, 153, 0.8);
        }

        table tr:nth-child(even) {
            background: rgba(255,255,255,0.05);
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending { background: #ffb703; color: #fff; }
        .status-paid { background: #06d6a0; color: #fff; }
        .status-completed { background: #118ab2; color: #fff; }

        .action-btn {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            text-decoration: none;
            color: #fff;
            background: #ff4d6d;
            margin-right: 4px;
        }

        .back-btn {
            padding: 10px 14px;
            border-radius: 6px;
            text-decoration: none;
            background: #ff4d6d;
            color: #fff;
            display: inline-block;
            margin-top: 20px;
        }

        .error {
            background: #ff4d6d;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    <header class="admin-header">
        <h2>Manage Blood Requests</h2>
        <div class="admin-info">
            <span>Welcome, <?= htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../auth/logout.php" class="logout-btn">Logout</a>
        </div>
    </header>

    <?= $message ?>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Requester</th>
                    <th>Blood Group</th>
                    <th>Quantity</th>
                    <th>Price (₹)</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $req): ?>
                <tr>
                    <td><?= $req['id']; ?></td>
                    <td><?= htmlspecialchars($req['requester']); ?></td>
                    <td><?= $req['group_name']; ?></td>
                    <td><?= $req['quantity']; ?></td>
                    <td>₹<?= $req['price']; ?></td>
                    <td><?= $req['request_date']; ?></td>
                    <td>
                        <span class="status-badge status-<?= $req['status']; ?>">
                            <?= ucfirst($req['status']); ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($req['status'] === 'pending'): ?>
                            <a href="?paid=<?= $req['id']; ?>" class="action-btn">Mark Paid</a>
                        <?php elseif ($req['status'] === 'paid'): ?>
                            <a href="?complete=<?= $req['id']; ?>" class="action-btn">Mark Completed</a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <a href="../dashboard/admin.php" class="back-btn">⬅ Back to Dashboard</a>
</div>

</body>
</html>
