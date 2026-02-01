<?php
session_start();
require_once "../config/db.php";

$msg = "";

if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare(
        "SELECT id, name, password, role FROM users WHERE email=?"
    );
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];

            // Success message
            $msg = "<div class='success'>
                        Login successful! Redirecting to dashboard...
                    </div>";

            // Redirect based on role after 2 seconds
            if ($user['role'] === 'admin') {
                header("refresh:2;url=../dashboard/admin.php");
            } else {
                header("refresh:2;url=../dashboard/user.php");
            }
        } else {
            $msg = "<div class='error'>Invalid email or password</div>";
        }
    } else {
        $msg = "<div class='error'>Invalid email or password</div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login | Blood Bank</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body>

<div class="auth-box">
    <h2>Login</h2>

    <?= $msg ?>

    <form method="POST">
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" required>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>

        <button class="btn" name="login">Login</button>
    </form>

    <div class="auth-link">
        Don’t have an account? <a href="register.php">Register</a>
    </div>
</div>

</body>
</html>
