<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$stmt = $conn->prepare("SELECT id, name, email, role, created_at FROM users ORDER BY id DESC");
$stmt->execute();
$result = $stmt->get_result();
$users = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin | Manage Users</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .table-container {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th, table td {
            padding: 12px 15px;
            text-align: left;
        }

        table th {
            background: rgba(255, 77, 109, 0.8);
        }

        table tr:nth-child(even) {
            background: rgba(255,255,255,0.05);
        }

        table tr:hover {
            background: rgba(255,77,109,0.2);
        }

        .role-badge {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .role-user { background: #ff7a18; color: #fff; }
        .role-admin { background: #ff4d6d; color: #fff; }

         .back-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.5);
        }  

        .back-btn{
          padding: 10px 12px;
            border-radius: 6px;
            font-size: 12px;
            text-decoration: none;
            color: #fff;
            background: #ff4d6d;
            transition: 0.3s;
            margin-left: 10px;  
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    <header class="admin-header">
        <h2>Manage Users</h2>
        <div class="admin-info">
            <span>Welcome, <?= htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../auth/logout.php" class="logout-btn">Logout</a>
        </div>
    </header>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Registered At</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= $user['id']; ?></td>
                        <td><?= htmlspecialchars($user['name']); ?></td>
                        <td><?= htmlspecialchars($user['email']); ?></td>
                        <td>
                            <span class="role-badge <?= $user['role']=='admin' ? 'role-admin' : 'role-user' ?>">
                                <?= ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td><?= $user['created_at']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<a href="../dashboard/admin.php" class="btn back-btn">⬅ Back to Dashboard</a>
</body>
</html>
