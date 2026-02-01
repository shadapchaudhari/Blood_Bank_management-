<?php
session_start();
require_once "../config/db.php";

// User login check
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle Pay Now click
if (isset($_GET['pay'])) {
    $request_id = intval($_GET['pay']);

    // Move request to payment_pending
    $stmt = $conn->prepare("
        UPDATE blood_requests 
        SET status='payment_pending' 
        WHERE id=? AND user_id=? AND status='approved'
    ");
    $stmt->bind_param("ii", $request_id, $user_id);
    $stmt->execute();

    header("Location: ../payment/pay.php?request_id=$request_id");
    exit;
}

// Fetch user blood requests
$sql = "
    SELECT br.id, br.quantity, br.price, br.status, br.request_date,
           bg.group_name
    FROM blood_requests br
    JOIN blood_groups bg ON br.blood_group_id = bg.id
    WHERE br.user_id = ?
    ORDER BY br.request_date DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Blood Requests | Blood Bank</title>
    <link rel="stylesheet" href="../assets/css/table.css?v=<?= time(); ?>">
</head>
<body>

<div class="table-container">
    <h2>My Blood Requests</h2>

    <?php if ($orders->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Blood Group</th>
                    <th>Quantity</th>
                    <th>Total Price</th>
                    <th>Status</th>
                    <th>Action</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $orders->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['group_name']); ?></td>
                        <td><?= $row['quantity']; ?> units</td>
                        <td>₹ <?= number_format($row['price'], 2); ?></td>
                        <td><?= ucfirst($row['status']); ?></td>
                        <td>
                            <?php if ($row['status'] === 'approved'): ?>
                                <a href="?pay=<?= $row['id']; ?>" class="btn pay-btn">
                                    Pay Now
                                </a>
                            <?php elseif ($row['status'] === 'payment_pending'): ?>
                                <span class="status pending">Waiting for payment</span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?= date("d M Y", strtotime($row['request_date'])); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="empty-msg">You have not made any blood requests yet.</p>
    <?php endif; ?>

    <a href="../dashboard/user.php" class="back-btn">⬅ Back to Dashboard</a>
</div>

</body>
</html>
