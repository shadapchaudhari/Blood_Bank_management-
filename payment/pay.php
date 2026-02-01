<?php
session_start();
require_once "../config/db.php";
require_once "razorpay/src/Razorpay.php";
require_once "../config/secrets.php";


use Razorpay\Api\Api;

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

if (!isset($_GET['request_id'])) {
    header("Location: ../blood/orders.php");
    exit;
}

$request_id = intval($_GET['request_id']);

$stmt = $conn->prepare("
    SELECT br.*, bg.group_name 
    FROM blood_requests br
    JOIN blood_groups bg ON br.blood_group_id = bg.id
    WHERE br.id=? AND br.user_id=?
");
$stmt->bind_param("ii", $request_id, $user_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();

if (!$request) die("Request not found!");
if ($request['status'] !== 'pending_payment') die("This request is already paid!");

/* Razorpay config */
$keyId = RAZORPAY_KEY_ID;
$keySecret = RAZORPAY_KEY_SECRET;

$api = new Api($keyId, $keySecret);

$order = $api->order->create([
    'receipt' => 'order_' . $request_id,
    'amount' => $request['price'] * 100,
    'currency' => 'INR'
]);

$order_id = $order['id'];
?>

<!DOCTYPE html>
<html>
<head>
<title>Payment | Blood Bank</title>
<link rel="stylesheet" href="../assets/css/pay.css">
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body>

<div class="pay-container">
    <h2>Complete Your Payment</h2>

    <div class="summary-box">
        <p><strong>Blood Group:</strong> <?= $request['group_name'] ?></p>
        <p><strong>Quantity:</strong> <?= $request['quantity'] ?> units</p>
        <p><strong>Total Amount:</strong> ₹<?= number_format($request['price'],2) ?></p>
    </div>

    <button id="payBtn" class="pay-btn">
        Pay ₹<?= $request['price'] ?>
    </button>

    <p class="secure-text">🔒 100% Secure Payment via Razorpay</p>
</div>

<script>
var options = {
    "key": "<?= $keyId ?>",
    "amount": "<?= $request['price'] * 100 ?>",
    "currency": "INR",
    "name": "Blood Bank",
    "description": "Blood Purchase",
    "order_id": "<?= $order_id ?>",
    "handler": function (response){
        fetch("verify.php", {
            method: "POST",
            headers: {"Content-Type": "application/json"},
            body: JSON.stringify({
                razorpay_payment_id: response.razorpay_payment_id,
                razorpay_order_id: response.razorpay_order_id,
                request_id: <?= $request_id ?>
            })
        }).then(() => {
            window.location.href = "success.php?request_id=<?= $request_id ?>";
        });
    }
};

var rzp = new Razorpay(options);
document.getElementById('payBtn').onclick = function(e){
    rzp.open();
    e.preventDefault();
}
</script>

</body>
</html>
