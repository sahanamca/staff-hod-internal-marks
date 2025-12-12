<?php
include '../db.php';
session_start();

$message = ''; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $dept_id  = $_POST['department'] ?? '';
    $staff_id = $_POST['staff_id'] ?? '';
    $password = $_POST['password'] ?? '';

    // Prepared statement: include can_login column
    $stmt = $conn->prepare("SELECT id, password, can_login FROM staff WHERE staff_id = ?");
    $stmt->bind_param("s", $staff_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        // bind all selected columns (important!)
        $stmt->bind_result($id, $stored_password, $can_login);
        $stmt->fetch();

        // check HOD-granted login right
        if ((int)$can_login !== 1) {
            $message = "❌ You are not authorized to login. Please contact HOD.";
        } else {
            // verify password (supports both hashed and plain for backward compatibility)
         // ✅ Plain-text password check only
          $password_ok = (trim($password) === trim($stored_password));


            if ($password_ok) {
                // get numeric dept id and name
                $dept_stmt = $conn->prepare("SELECT id, dept_name FROM department WHERE dept_id = ?");
                $dept_stmt->bind_param("s", $dept_id);
                $dept_stmt->execute();
                $dept_stmt->store_result();

                if ($dept_stmt->num_rows === 1) {
                    $dept_stmt->bind_result($numeric_dept_id, $dept_name);
                    $dept_stmt->fetch();
                    $dept_stmt->close();

                    // update staff department info (staff.dept_id holds dept_code)
                    $update = $conn->prepare("UPDATE staff SET dept_id = ?, dept_name = ?, updated_at = NOW() WHERE id = ?");
                    $update->bind_param("ssi", $dept_id, $dept_name, $id);

                    if ($update->execute()) {
                        $_SESSION['staff_id']  = $staff_id;
                        $_SESSION['dept_id']   = $numeric_dept_id;  
                        $_SESSION['dept_code'] = $dept_id;          
                        $_SESSION['dept_name'] = $dept_name;

                        header("Location: index.php");
                        exit;
                    } else {
                        $message = "❌ Failed to update department info.";
                    }
                } else {
                    $message = "❌ Invalid department selected.";
                }
            } else {
                $message = "❌ Incorrect password.";
            }
        }
    } else {
        $message = "❌ Staff ID not found.";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Staff Login</title>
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

    .login-box {
        background: #fff;
        width: 400px;
        padding: 40px;
        border-radius: 8px;
        box-shadow: 0 2px 16px rgba(0, 0, 45, 0.12);
        border: 1px solid rgba(0, 0, 45, 0.08);
        box-sizing: border-box;
        text-align: center;
    }

    .login-box img {
        width: 80px;
        height: 80px;
        margin-bottom: 20px;
    }

    h2 {
        margin-bottom: 30px;
        color: #112233;
        font-size: 24px;
        font-weight: 600;
    }

    label {
        display: block;
        margin: 14px 0 8px;
        color: #445566;
        font-weight: 500;
        font-size: 14px;
        text-align: left;
    }

    select,
    input[type="text"],
    input[type="password"] {
        width: 100%;
        padding: 12px 16px;
        border: 1px solid #d3dce6;
        border-radius: 6px;
        background: #f9fbfc;
        font-size: 15px;
        color: #223344;
        margin-bottom: 8px;
        box-sizing: border-box;
        transition: border-color 0.2s;
    }

    select:focus,
    input[type="text"]:focus,
    input[type="password"]:focus {
        outline: none;
        border-color: #0073e6;
        background: #f4f8ff;
    }

    button {
        width: 100%;
        background: #0073e6;
        color: #fff;
        font-weight: 500;
        padding: 14px;
        border: none;
        border-radius: 6px;
        font-size: 15px;
        margin-top: 24px;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(0, 115, 230, 0.2);
        transition: background 0.2s, transform 0.1s;
    }

    button:hover {
        background: #0060bf;
        transform: scale(1.02);
    }

    button:active {
        transform: scale(0.99);
    }

    ::placeholder {
        color: #99aabb;
    }

    select option {
        background: #f5f8fa;
        color: #223344;
        padding: 8px;
    }
</style>
</head>
<body>

<div class="login-box">
    <!-- Logo -->
    <img src="../image/logo.jpeg" alt="Logo" style="width: 70px; height: 70px; margin-bottom: 20px;"/>

    <!-- Heading -->
    <h2>Staff Login</h2>

    <!-- Form -->
    <?php if (!empty($message)) : ?>
        <div class="error-message"><?= $message ?></div>
    <?php endif; ?>

    <form method="POST">
        <label for="department">Department</label>
        <select name="department" id="department" required>
            <option value="">-- Select Department --</option>
            <?php
            $dept_sql = "SELECT dept_id, dept_name FROM department";
            $dept_result = mysqli_query($conn, $dept_sql);
            while ($row = mysqli_fetch_assoc($dept_result)) {
                echo '<option value="' . $row['dept_id'] . '">' . htmlspecialchars($row['dept_name']) . '</option>';
            }
            ?>
        </select>

        <label for="staff_id">Staff ID</label>
        <input type="text" name="staff_id" id="staff_id" required>

        <label for="password">Password</label>
        <input type="password" name="password" id="password" required>

        <p style="text-align: center; margin-top: 6px; margin-bottom: 0;">
    <a href="../staff/forgot.php" style="text-decoration: underline; color: #0073e6; font-size: 14px;">Forgot Password?</a>
</p>

<div class="register-link">
            <p>Not registered? <a href="../staff/register_staff.php">Register here</a></p>
        </div>

        <button type="submit">Login</button>
    </form>
</div>
<script>
$(document).on("change", ".login-toggle", function() {
    let staffId = $(this).data("id");
    let toggle  = $(this).is(":checked") ? 1 : 0;
    $.post("staff_list.php", { staff_id: staffId, toggle: toggle }, function(response) {
        console.log(response);
    });
});
</script>
</body>
</html>
