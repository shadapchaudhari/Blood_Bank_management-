<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

if (!isset($_GET['request_id'])) {
    die("<div class='error-msg'>Invalid request.</div>");
}

$request_id = intval($_GET['request_id']);

$stmt = $conn->prepare("
    SELECT br.id, br.quantity, br.price, br.status, br.blood_group_id, bg.group_name
    FROM blood_requests br
    JOIN blood_groups bg ON br.blood_group_id = bg.id
    WHERE br.id=? AND br.user_id=?
");
$stmt->bind_param("ii", $request_id, $user_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();

if (!$request) {
    die("<div class='error-msg'>Request not found!</div>");
}

$stmt = $conn->prepare("
    SELECT payment_id, amount, payment_status, created_at
    FROM payments
    WHERE request_id=?
    ORDER BY created_at DESC
    LIMIT 1
");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$payment = $stmt->get_result()->fetch_assoc();

if (!$payment) {
    die("<div class='error-msg'>Payment not found for this request.</div>");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment Success | Blood Bank</title>
    <link rel="stylesheet" href="../assets/css/form.css?v=<?= time(); ?>">
    <style>
        .receipt-box {
            background: rgba(255,255,255,0.1);
            padding: 25px;
            border-radius: 12px;
            max-width: 500px;
            margin: 30px auto;
            text-align: center;
        }

        .receipt-box h2 {
            margin-bottom: 20px;
            color: #06d6a0;
        }

        .receipt-box p {
            font-size: 16px;
            margin: 8px 0;
        }

        .back-btn, .invoice-btn {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 15px;
            color: #fff;
            text-decoration: none;
            border-radius: 6px;
            transition: 0.3s;
        }

        .back-btn {
            background: #ff4d6d;
        }

        .back-btn:hover {
            background: #ff2f55;
        }

        .invoice-btn {
            background: #06d6a0;
            margin-right: 10px;
        }

        .invoice-btn:hover {
            background: #05b38a;
        }
    </style>
</head>
<body>
<div class="form-container">
    <div class="receipt-box">
        <h2>Payment Successful ✅</h2>
        <p><strong>Payment ID:</strong> <?= htmlspecialchars($payment['payment_id']) ?></p>
        <p><strong>Blood Group:</strong> <?= htmlspecialchars($request['group_name']) ?></p>
        <p><strong>Quantity:</strong> <?= $request['quantity'] ?> units</p>
        <p><strong>Total Amount:</strong> ₹ <?= number_format($payment['amount'], 2) ?></p>
        <p><strong>Payment Status:</strong> <?= ucfirst($payment['payment_status']) ?></p>
        <p><strong>Request Status:</strong> <?= ucfirst($request['status']) ?></p>
        <p><strong>Payment Date:</strong> <?= date("d M Y H:i", strtotime($payment['created_at'])) ?></p>

        <a href="invoice.php?request_id=<?= $request_id ?>" class="invoice-btn">
            ⬇ Download Invoice
        </a>

        <a href="../dashboard/user.php" class="back-btn">
            ⬅ Back to Dashboard
        </a>
    </div>
</div>
</body>
</html>
