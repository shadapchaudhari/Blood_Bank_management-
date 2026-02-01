<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}


$stmt = $conn->prepare("
    SELECT 
        d.id,
        u.name AS donor_name,
        bg.group_name,
        d.quantity,
        d.donation_date
    FROM donations d
    JOIN users u ON d.user_id = u.id
    JOIN blood_groups bg ON d.blood_group_id = bg.id
    WHERE d.status = 'pending'
    ORDER BY d.donation_date DESC
");
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Pending Donations | Admin</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
       
         .back-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.5);
        }  
        .back-btn{
            height: 30px;
            width: 100px;
            padding: 20px;
            border-radius: 6px;
            font-size: 12px;
            text-decoration: none;
            color: #fff;
            background: #ff4d6d;
            transition: 0.3s;  
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .app{
            padding: 5px;
            height: 50px;
            width: 100px;
            text-align: center;
            text-decoration: none;
            border-radius: 30px;
            color: #fff;
            font-weight: 500;
            background: linear-gradient(90deg, #ff4d6d, #ff7a18);
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    <h2>Pending Blood Donations</h2>

    <?php if ($result->num_rows > 0): ?>
        <table class="data-table">
            <tr>
                <th>Donor</th>
                <th>Blood Group</th>
                <th>Units</th>
                <th>Date</th>
                <th>Action</th>
            </tr>

            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['donor_name']) ?></td>
                    <td><?= htmlspecialchars($row['group_name']) ?></td>
                    <td><?= $row['quantity'] ?></td>
                    <td><?= $row['donation_date'] ?></td>
                    <td class="">
                        <a 
                            href="approve.php?id=<?= $row['id'] ?>" 
                            class="app"
                            onclick="return confirm('Approve this donation?')"
                        >
                            Approve
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p class="empty">No pending donations.</p>
    <?php endif; ?>

    
    <div class="button">
    <a href="../dashboard/admin.php" class="btn back-btn">⬅ Back to Dashboard</a>
</div>
</div>

</body>
</html>
