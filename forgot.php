<?php
include '../db.php'; // adjust path if needed

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $staff_id = $_POST['staff_id'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password !== $confirm_password) {
        echo "<script>alert('Passwords do not match!'); window.history.back();</script>";
        exit();
    }

    $sql = "UPDATE staff SET password = ? WHERE staff_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $new_password, $staff_id);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo "<script>alert('Password updated successfully! Please login again.'); 
              window.location.href='login_staff.php';</script>";
    } else {
        echo "<script>alert('Invalid Staff ID or error updating password.'); window.history.back();</script>";
    }

    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password</title>
    <style>
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: #f5f8fa;
        margin: 0;
        height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
    }
    .forgot-box {
        background: #fff;
        width: 400px;
        padding: 40px;
        border-radius: 8px;
        box-shadow: 0 2px 16px rgba(0, 0, 45, 0.12);
        text-align: center;
    }
    .forgot-box img {
        width: 70px;
        margin-bottom: 20px;
    }
    h2 {
        margin-bottom: 20px;
        color: #112233;
    }
    label {
        display: block;
        margin: 14px 0 8px;
        text-align: left;
        color: #445566;
    }
    input[type="text"], input[type="password"] {
        width: 80%;
        padding: 12px 40px 12px 16px;
        border: 1px solid #ccc;
        border-radius: 6px;
        margin-bottom: 12px;
        font-size: 14px;
    }
    .password-wrapper {
        position: relative;
    }
    .toggle-eye {
        position: absolute;
        top: 35%;
        right: 12px;
        transform: translateY(-50%);
        cursor: pointer;
        font-size: 14px;
        color: #1b8be7ff;
    }
    button {
        width: 100%;
        background: #0073e6;
        color: #fff;
        font-weight: 500;
        padding: 12px;
        border: none;
        border-radius: 6px;
        font-size: 15px;
        cursor: pointer;
    }
    button:hover {
        background: #005bb5;
    }
    a {
        display: inline-block;
        margin-top: 20px;
        color: #0073e6;
        text-decoration: underline;
    }
    </style>
</head>
<body>
<div class="forgot-box">
    <img src="../image/logo.jpeg" alt="Logo" />
    <h2>Reset Password</h2>

    <form method="post">
        <label for="staff_id">Staff ID:</label>
        <input type="text" name="staff_id" id="staff_id" placeholder="Enter Staff ID" required>

        <label for="new_password">New Password:</label>
        <div class="password-wrapper">
            <input type="password" name="new_password" id="new_password" required>
            <span class="toggle-eye" onclick="togglePassword('new_password')">👁‍🗨</span>
        </div>

        <label for="confirm_password">Confirm Password:</label>
        <div class="password-wrapper">
            <input type="password" name="confirm_password" id="confirm_password" required>
            <span class="toggle-eye" onclick="togglePassword('confirm_password')">👁‍🗨</span>
        </div>

        <button type="submit">Reset Password</button>
    </form>

    <a href="login_staff.php">Back to Login</a>
</div>

<script>
function togglePassword(id) {
    const input = document.getElementById(id);
    input.type = input.type === "password" ? "text" : "password";
}
</script>
</body>
</html>
