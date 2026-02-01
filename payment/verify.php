<?php
session_start();
require_once "../config/db.php";
require_once "../config/secrets.php";


$data = json_decode(file_get_contents("php://input"), true);

$payment_id = $data['razorpay_payment_id'];
$request_id = $data['request_id'];

/* Save payment */
$stmt = $conn->prepare("
INSERT INTO payments (request_id, payment_id, amount, payment_status, created_at)
VALUES (?, ?, 
(SELECT price FROM blood_requests WHERE id=?), 
'success', NOW())
");
$stmt->bind_param("isi", $request_id, $payment_id, $request_id);
$stmt->execute();

/* Deduct stock */
$stmt = $conn->prepare("
UPDATE blood_stock 
SET available_units = available_units - 
(SELECT quantity FROM blood_requests WHERE id=?)
WHERE blood_group_id = 
(SELECT blood_group_id FROM blood_requests WHERE id=?)
");
$stmt->bind_param("ii", $request_id, $request_id);
$stmt->execute();

/* Update request */
$stmt = $conn->prepare("UPDATE blood_requests SET status='paid' WHERE id=?");
$stmt->bind_param("i", $request_id);
$stmt->execute();

echo "OK";
