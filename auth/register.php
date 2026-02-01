<?php
session_start();
require_once "../config/db.php";

$msg = "";

if (isset($_POST['register'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $check = $conn->prepare("SELECT id FROM users WHERE email=?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $msg = "<div class='error'>Email already registered</div>";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO users (name, email, password) VALUES (?, ?, ?)"
        );
        $stmt->bind_param("sss", $name, $email, $password);
        $stmt->execute();

        // Show Success message
        $msg = "<div class='success'>
                    Registration successful! Redirecting to login...
                </div>";

        // Redirect to login page after 2 seconds
        header("refresh:2;url=login.php");
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register | Blood Bank</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body>

<div class="auth-box">
    <h2>Create Account</h2>

    <?= $msg ?>

    <form method="POST">
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="name" required>
        </div>

        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" required>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>

        <button class="btn" name="register">Register</button>
    </form>

    <div class="auth-link">
        Already have an account? <a href="login.php">Login</a>
    </div>
</div>

</body>
</html>
