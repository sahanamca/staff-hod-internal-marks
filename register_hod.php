<?php
include '../db.php';

// Fetch departments for dropdown
$departments = [];
$sql = "SELECT dept_id, dept_name FROM department";
$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
    $departments[] = $row;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $hod_id = trim($_POST['hod_id']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $dept_id = $_POST['dept_id'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Backend validation: confirm passwords must match
    if ($password !== $confirm_password) {
        echo "<script>alert('Passwords do not match!'); window.history.back();</script>";
        exit;
    }

    // Fetch dept_name from department table
    $stmt_dept = $conn->prepare("SELECT dept_name FROM department WHERE dept_id = ?");
    $stmt_dept->bind_param("s", $dept_id);
    $stmt_dept->execute();
    $stmt_dept->bind_result($dept_name);
    $stmt_dept->fetch();
    $stmt_dept->close();

    // Hash password securely
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $conn->prepare("INSERT INTO hod (dept_name,hod_id, name, email_id, phone, dept_id, password) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $dept_name, $hod_id, $name, $email, $phone, $dept_id, $hashedPassword);

    if ($stmt->execute()) {
        echo "<script>alert('Registration Successful! You can now login.'); window.location='login_hod.php';</script>";
    } else {
        echo "<p style='color:red;'>Error: " . $conn->error . "</p>";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>HOD Registration</title>
    <style>
body {
    margin: 0;
    font-family: 'Segoe UI', sans-serif;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
    background: #f8f9fa;
}
.main-content {
    display: flex;
    justify-content: center;
    align-items: center;
    flex: 1;
}
.register-box {
    background: #fff;
    padding: 30px 35px;
    border-radius: 12px;
    box-shadow: 0px 6px 20px rgba(0,0,0,0.2);
    width: 450px;
}
.register-box h2 {
    text-align: center;
    margin-bottom: 20px;
    color: #333;
}
label {
    font-weight: bold;
    display: block;
    margin-bottom: 5px;
    color: #555;
}
input, select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #ccc;
    border-radius: 8px;
    font-size: 14px;
    box-sizing: border-box;
    margin-bottom: 8px;
}
.password-wrapper {
    position: relative;
    width: 100%;
}
.password-wrapper input {
    padding-right: 40px;
}
.toggle-eye {
    position: absolute;
    right: 12px;
    top: 0;
    bottom: 0;
    display: flex;
    align-items: center;
    cursor: pointer;
    font-size: 18px;
    color: #666;
}

/* Two-column layout for rows */
.form-row {
    display: flex;
    gap: 15px;
    margin-bottom: 15px;
}
.form-col {
    flex: 1;
    display: flex;
    flex-direction: column;
}

/* Center button */
.button-container {
    display: flex;
    justify-content: center;
    margin-top: 10px;
}
button {
    padding: 12px 40px;
    background: #2575fc;
    color: #fff;
    font-size: 16px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: 0.3s;
}
button:hover {
    background: #1a5edb;
}
footer {
    background-color: #2c3e50;
    color: #bbb;
    text-align: center;
    padding: 15px 10px;
    font-size: 14px;
}
.footer-text {
    text-align: center;
    margin-top: 10px;
    font-size: 14px;
}
.footer-text a {
    color: #2575fc;
    text-decoration: none;
    font-weight: bold;
}
.footer-text a:hover {
    text-decoration: underline;
}
    </style>
    <script>
function togglePassword(fieldId, eyeId) {
    const field = document.getElementById(fieldId);
    const eye = document.getElementById(eyeId);
    if (field.type === "password") {
        field.type = "text";
        eye.textContent = "🙈";
    } else {
        field.type = "password";
        eye.textContent = "👁️";
    }
}

function validateForm() {
    const email = document.forms["regForm"]["email"].value;
    const phone = document.forms["regForm"]["phone"].value;
    const password = document.forms["regForm"]["password"].value;
    const confirmPassword = document.forms["regForm"]["confirm_password"].value;

    if (!email.includes("@")) {
        alert("Invalid email! It must contain @");
        return false;
    }

    const phonePattern = /^[0-9]{10}$/;
    if (!phonePattern.test(phone)) {
        alert("Phone number must be exactly 10 digits");
        return false;
    }

    if (password !== confirmPassword) {
        alert("Passwords do not match!");
        return false;
    }
    return true;
}
    </script>
</head>
<body>
<div class="main-content">
    <div class="register-box">
        <h2>HOD Registration</h2>
        <form name="regForm" method="POST" action="" autocomplete="off" onsubmit="return validateForm()">

            <div class="form-group">
                <label for="dept_id">Select Department</label>
                <select name="dept_id" required>
                    <option value="">-- Select Department --</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= htmlspecialchars($dept['dept_id']) ?>"><?= htmlspecialchars($dept['dept_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <div class="form-col">
                    <label for="hod_id">HOD ID</label>
                    <input type="text" name="hod_id" required>
                </div>
                <div class="form-col">
                    <label for="name">Name</label>
                    <input type="text" name="name" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-col">
                    <label for="email">Email</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-col">
                    <label for="phone">Phone</label>
                    <input type="text" name="phone" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-col">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="password" required autocomplete="new-password">
                        <span class="toggle-eye" id="eye1" onclick="togglePassword('password','eye1')">👁️</span>
                    </div>
                </div>
                <div class="form-col">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="password-wrapper">
                        <input type="password" name="confirm_password" id="confirm_password" required autocomplete="new-password">
                        <span class="toggle-eye" id="eye2" onclick="togglePassword('confirm_password','eye2')">👁️</span>
                    </div>
                </div>
            </div>

            <div class="button-container">
                <button type="submit">Register</button>
            </div>
        </form>
        <div class="footer-text">
            <p>Already registered? <a href="login_hod.php">Login here</a></p>
        </div>
    </div>
</div>
<footer>
    &copy; <?php echo date("Y"); ?> MCA Department | Course Management System
</footer>
</body>
</html>
