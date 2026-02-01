<?php
session_start();
require_once "../config/db.php";

/* Security Check */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | Blood Bank</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= time(); ?>">
</head>
<body>

<div class="admin-container">

    <!-- Header -->
    <header class="admin-header">
        <h2>Admin Dashboard</h2>
        <div class="admin-info">
            <span>Welcome, <?= htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../auth/logout.php" class="logout-btn">Logout</a>
        </div>
    </header>

    <!-- Dashboard Cards -->
    <div class="admin-grid">

        <a href="../admin/donations.php" class="admin-card">
            <h3>Donation Approvals</h3>
            <p>Approve or reject blood donations</p>
        </a>

        <a href="../admin/blood-stock.php" class="admin-card">
            <h3>Blood Stock</h3>
            <p>Manage available blood units</p>
        </a>

        <a href="../admin/users.php" class="admin-card">
            <h3>Users</h3>
            <p>View registered users</p>
        </a>

        <a href="../admin/donors.php" class="admin-card">
            <h3>Donors</h3>
            <p>View donation history</p>
        </a>

        <a href="../admin/orders.php" class="admin-card">
            <h3>Blood Requests</h3>
            <p>Manage blood orders</p>
        </a>

    </div>

</div>

</body>
</html>
