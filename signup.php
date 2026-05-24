<?php
session_start();
require_once 'db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $mobile = trim($_POST['mobile']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($fullname) || empty($email) || empty($mobile) || empty($password) || empty($confirm_password)) {
        $error = "All structural input fields are mandatory!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Incorrect formatting rules pattern for email addresses!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimum size requirement must exceed 5 characters!";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords comparison failed! Values do not match.";
    } else {
        $check_stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($check_stmt, "s", $email);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);
        
        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $error = "This email identifier has already been registered!";
            mysqli_stmt_close($check_stmt);
        } else {
            mysqli_stmt_close($check_stmt);
            $hashed_pass = password_hash($password, PASSWORD_BCRYPT);
            
            $ins_stmt = mysqli_prepare($conn, "INSERT INTO users (fullname, email, mobile, password) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($ins_stmt, "ssss", $fullname, $email, $mobile, $hashed_pass);
            
            if (mysqli_stmt_execute($ins_stmt)) {
                $success = "Registration completed successfully! Moving to validation terminal interface...";
                header("refresh:2;url=login.php");
            } else {
                $error = "Server framework operation fault. Record placement rejected.";
            }
            mysqli_stmt_close($ins_stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - Ledger Workspace</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="auth-container">
        <h2>Create Account</h2>
        
        <?php if(!empty($error)): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
        <?php if(!empty($success)): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>

        <form action="signup.php" method="POST">
            <div class="form-group"><label>Full Name</label><input type="text" name="fullname" class="form-control" required></div>
            <div class="form-group"><label>Email Address</label><input type="email" name="email" class="form-control" required></div>
            <div class="form-group"><label>Mobile Number</label><input type="tel" name="mobile" class="form-control" required></div>
            <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" required></div>
            <div class="form-group"><label>Confirm Password</label><input type="password" name="confirm_password" class="form-control" required></div>
            <button type="submit" class="btn">Sign Up</button>
            <p class="center-link">Registered already? <a href="login.php">Login here</a></p>
        </form>
    </div>
</body>
</html>