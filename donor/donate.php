<?php
session_start();
require_once "../config/db.php";

/* Login check */
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

/* Fetch blood groups */
$groups = $conn->query("SELECT id, group_name FROM blood_groups");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Donate Blood | Blood Bank</title>
    <link rel="stylesheet" href="../assets/css/form.css">
</head>
<body>

<div class="form-container">
    <h2>Donate Blood</h2>

    <form method="POST" action="save.php">
        <div class="form-group">
            <label>Blood Group</label>
            <select name="blood_group_id" required>
                <option value="">-- Select Blood Group --</option>
                <?php while ($row = $groups->fetch_assoc()): ?>
                    <option value="<?= $row['id']; ?>">
                        <?= htmlspecialchars($row['group_name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Quantity (Units)</label>
            <input type="number" name="quantity" min="1" required>
        </div>

        <div class="form-group">
            <label>Donation Date</label>
            <input type="date" name="donation_date" required>
        </div>

        <button class="btn">Submit Donation</button>
    </form>

    <a href="../dashboard/user.php" class="back-link">← Back to Dashboard</a>
</div>

</body>
</html>
