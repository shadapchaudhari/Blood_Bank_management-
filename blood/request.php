<?php
session_start();
require_once "../config/db.php";

// Protect page
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$msg = "";

// Fetch blood groups with stock
$sql = "
    SELECT bg.id, bg.group_name, IFNULL(bs.available_units,0) AS available_units
    FROM blood_groups bg
    LEFT JOIN blood_stock bs ON bg.id = bs.blood_group_id
";
$bloodData = $conn->query($sql);

// Handle request submission
if (isset($_POST['request_blood'])) {
    $blood_group_id = intval($_POST['blood_group']);
    $quantity = intval($_POST['quantity']);

    $unit_price = 500; // ₹500 per unit
    $total_price = $quantity * $unit_price;

    // Check available stock
    $check = $conn->prepare("SELECT available_units FROM blood_stock WHERE blood_group_id=?");
    $check->bind_param("i", $blood_group_id);
    $check->execute();
    $result = $check->get_result();
    $available = ($result->num_rows > 0) ? $result->fetch_assoc()['available_units'] : 0;

    if ($quantity <= 0) {
        $msg = "<div class='error'>Please enter a valid quantity.</div>";
    } elseif ($quantity > $available) {
        $msg = "<div class='error'>Only $available units available.</div>";
    } else {
        // Insert blood request
        $stmt = $conn->prepare("
            INSERT INTO blood_requests 
            (user_id, blood_group_id, quantity, price, status, request_date)
            VALUES (?, ?, ?, ?, 'pending', CURDATE())
        ");
        $stmt->bind_param("iiid", $user_id, $blood_group_id, $quantity, $total_price);
        $stmt->execute();

        $msg = "<div class='success'>Blood request submitted successfully! Waiting for admin approval.</div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Request Blood | Blood Bank</title>
    <link rel="stylesheet" href="../assets/css/form.css?v=<?= time(); ?>">

    <script>
        function calculatePrice() {
            const unitPrice = 500;
            const quantity = document.getElementById('quantity').value || 0;
            document.getElementById('price').value = "₹ " + (quantity * unitPrice);
        }

        function showAvailable(select) {
            const units = select.options[select.selectedIndex].dataset.available || 0;
            document.getElementById('available_units').innerText = units;
        }
    </script>
</head>
<body>

<div class="form-container">
    <h2>Request Blood</h2>

    <?= $msg ?>

    <form method="POST">
        <div class="form-group">
            <label>Blood Group</label>
            <select name="blood_group" required onchange="showAvailable(this)">
                <option value="">-- Select Blood Group --</option>
                <?php while ($row = $bloodData->fetch_assoc()): ?>
                    <option value="<?= $row['id'] ?>" data-available="<?= $row['available_units'] ?>">
                        <?= htmlspecialchars($row['group_name']) ?> (<?= $row['available_units'] ?> units)
                    </option>
                <?php endwhile; ?>
            </select>
            <small>Available units: <strong><span id="available_units">0</span></strong></small>
        </div>

        <div class="form-group">
            <label>Quantity (Units)</label>
            <input type="number" name="quantity" id="quantity" min="1" value="1" required oninput="calculatePrice()">
        </div>

        <div class="form-group">
            <label>Total Price</label>
            <input type="text" id="price" value="₹ 500" readonly>
        </div>

        <button class="btn" name="request_blood">Submit Blood Request</button>
    </form>

    <a href="../dashboard/user.php" class="back-btn">⬅ Back to Dashboard</a>
</div>

</body>
</html>
