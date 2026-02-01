<?php
session_start();
require_once "../config/db.php";

/*  Login check */
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $user_id        = $_SESSION['user_id'];
    $blood_group_id = $_POST['blood_group_id'];
    $quantity       = $_POST['quantity'];
    $donation_date  = $_POST['donation_date'];

    $stmt = $conn->prepare(
        "INSERT INTO donations 
        (user_id, blood_group_id, quantity, donation_date, status)
        VALUES (?, ?, ?, ?, 'pending')"
    );

    $stmt->bind_param(
        "iiis",
        $user_id,
        $blood_group_id,
        $quantity,
        $donation_date
    );

    $stmt->execute();

    header("Location: ../dashboard/user.php?donated=success");
    exit;
}
