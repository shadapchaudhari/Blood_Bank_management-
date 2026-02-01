<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: donations.php");
    exit;
}

$donation_id = intval($_GET['id']);


$stmt = $conn->prepare("
    SELECT blood_group_id, quantity 
    FROM donations 
    WHERE id = ? AND status = 'pending'
");
$stmt->bind_param("i", $donation_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    header("Location: donations.php");
    exit;
}

$donation = $result->fetch_assoc();
$blood_group_id = $donation['blood_group_id'];
$quantity = $donation['quantity'];

$stmt = $conn->prepare(
    "UPDATE donations SET status='approved' WHERE id=?"
);
$stmt->bind_param("i", $donation_id);
$stmt->execute();

$stmt = $conn->prepare(
    "SELECT id, available_units FROM blood_stock WHERE blood_group_id=?"
);
$stmt->bind_param("i", $blood_group_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    
    $stock = $result->fetch_assoc();
    $new_units = $stock['available_units'] + $quantity;

    $stmt = $conn->prepare(
        "UPDATE blood_stock SET available_units=? WHERE id=?"
    );
    $stmt->bind_param("ii", $new_units, $stock['id']);
    $stmt->execute();
} else {
   
    $stmt = $conn->prepare(
        "INSERT INTO blood_stock (blood_group_id, available_units) VALUES (?, ?)"
    );
    $stmt->bind_param("ii", $blood_group_id, $quantity);
    $stmt->execute();
}

header("Location: donations.php");
exit;
