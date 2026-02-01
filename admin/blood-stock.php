<?php
session_start();
require_once "../config/db.php";


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}


if (isset($_POST['update_stock'])) {
    $blood_group_id = $_POST['blood_group_id'];
    $units = $_POST['available_units'];

    
    $check = $conn->prepare("SELECT id FROM blood_stock WHERE blood_group_id = ?");
    $check->bind_param("i", $blood_group_id);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        
        $update = $conn->prepare("UPDATE blood_stock SET available_units = ? WHERE blood_group_id = ?");
        $update->bind_param("ii", $units, $blood_group_id);
        $update->execute();
    } else {

        $insert = $conn->prepare("INSERT INTO blood_stock (blood_group_id, available_units) VALUES (?, ?)");
        $insert->bind_param("ii", $blood_group_id, $units);
        $insert->execute();
    }
}

$sql = "
    SELECT bg.id, bg.group_name, 
           IFNULL(bs.available_units, 0) AS available_units
    FROM blood_groups bg
    LEFT JOIN blood_stock bs ON bg.id = bs.blood_group_id
";
$data = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Blood Stock Management</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .back-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.5);
        }   
        .button{
            display: flex;
            justify-content: center;
            align-items: center;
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
    </style>
</head>
<body>

<div class="dashboard-container">
    <h2>🩸 Blood Stock Management</h2>

    <table class="dashboard-table">
        <tr>
            <th>Blood Group</th>
            <th>Available Units</th>
            <th>Update</th>
        </tr>

        <?php while ($row = $data->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($row['group_name']) ?></td>

            <td><?= $row['available_units'] ?> units</td>

            <td>
                <form method="POST" class="inline-form">
                    <input type="hidden" name="blood_group_id" value="<?= $row['id'] ?>">
                    <input 
                        type="number" 
                        name="available_units" 
                        value="<?= $row['available_units'] ?>" 
                        min="0" 
                        required
                    >
                    <button type="submit" name="update_stock" class="btn">
                        Update
                    </button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    <div class="button">
        <a href="../dashboard/admin.php" class="back-btn">⬅ Back to Dashboard</a>
    </div>
    
</div>

</body>
</html>
