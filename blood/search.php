<?php
session_start();
require_once "../config/db.php";

/* Fetch blood groups */
$groups = $conn->query("SELECT id, group_name FROM blood_groups");

$results = [];
$selected_group = null;

if (isset($_GET['group_id'])) {

    $group_id = intval($_GET['group_id']);
    $selected_group = $group_id;

    $stmt = $conn->prepare(
        "SELECT 
            bg.id AS group_id,
            bg.group_name, 
            IFNULL(bs.available_units, 0) AS available_units
         FROM blood_groups bg
         LEFT JOIN blood_stock bs 
            ON bg.id = bs.blood_group_id
         WHERE bg.id = ?"
    );
    $stmt->bind_param("i", $group_id);
    $stmt->execute();
    $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Search Blood | Blood Bank</title>
    <link rel="stylesheet" href="../assets/css/form.css">
</head>
<body>

<div class="form-container">
    <h2>Search Blood</h2>

    <form method="GET">
        <div class="form-group">
            <label>Select Blood Group</label>
            <select name="group_id" required>
                <option value="">-- Choose --</option>
                <?php while ($row = $groups->fetch_assoc()): ?>
                    <option 
                        value="<?= $row['id']; ?>"
                        <?= ($selected_group == $row['id']) ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($row['group_name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <button class="btn">Search</button>
    </form>

    <?php if (!empty($results)): ?>
        <div class="result-box">
            <?php foreach ($results as $row): ?>
                <p>
                    <strong><?= htmlspecialchars($row['group_name']); ?></strong> :
                    <?= $row['available_units']; ?> units available
                </p>

                <?php if ($row['available_units'] > 0): ?>
                    <a 
                        href="../blood/request.php?group_id=<?= $row['group_id']; ?>" 
                        class="btn"
                        style="margin-top:10px; display:inline-block;"
                    >
                        Request Blood
                    </a>
                <?php else: ?>
                    <p style="color:#ff4d6d; margin-top:10px;">
                        ❌ Currently out of stock
                    </p>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <a href="../dashboard/user.php" class="back-link">← Back to Dashboard</a>
</div>

</body>
</html>
