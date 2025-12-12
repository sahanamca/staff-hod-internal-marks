<?php
session_start();
include '../db.php';

$error = "";

// Fetch departments dynamically
$departments = [];
$sql = "SELECT id,dept_id, dept_name FROM department";
$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
    $departments[] = $row;
}
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $dept_numeric_id = $_POST['dept_id'];  // dropdown gives numeric id
    $hod_id = $_POST['hod_id'];
    $password = $_POST['password'];

    // 1. Find department code and name using numeric id
    $stmt = $conn->prepare("SELECT dept_id, dept_name FROM department WHERE id = ?");
    $stmt->bind_param("i", $dept_numeric_id);
    $stmt->execute();
    $deptRes = $stmt->get_result();

    if ($deptRes->num_rows === 0) {
        $error = "Invalid department selection!";
    } else {
        $deptRow   = $deptRes->fetch_assoc();
        $dept_code = $deptRow['dept_id'];     // string code e.g. "mca01"
        $dept_name = $deptRow['dept_name'];   // "MCA"

        // 2. Match against HOD table using dept_code
        $sql = "SELECT * FROM hod WHERE hod_id = ? AND dept_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $hod_id, $dept_code);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();
                $_SESSION['hod_id']    = $row['hod_id'];
                $_SESSION['dept_id']   = $dept_numeric_id; // numeric id (for students)
                $_SESSION['dept_code'] = $dept_code;       // string code (for hod table)
                $_SESSION['dept_name'] = $dept_name;       // for display

                header("Location: hod_dashboard.php");
                exit();
            // }
        } else {
            $error = "Invalid Department, HOD ID or Password!";
        }
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>HOD Login</title>
    <style>
        /* body {  font-family: 'Segoe UI', Tahoma, Verdana, sans-serif;  background: #f5f7fa; display: flex; justify-content: center; align-items: center; height: 100vh; } */
        .login-box { 
            /* display: flex; justify-content: center; align-items: center;
            background: white;  */
            padding: 30px; 
            border-radius: 10px; 
            box-shadow: 0px 4px 12px rgba(0,0,0,0.1); 
            width: 350px; }
        .login-box h2 { 
            text-align: center; 
            margin-bottom: 20px; }
        label { 
            display: block; 
            margin-top: 10px; }
        input, select { 
            width: 100%; 
            padding: 10px; 
            margin-top: 5px; 
            border: 1px solid #ccc; 
            border-radius: 5px; }
        button { 
            width: 100%; 
            padding: 10px; 
            background: #007bff; 
            color: white; 
            border: none; 
            border-radius: 5px; 
            margin-top: 15px; 
            cursor: pointer; }
        button:hover { 
            background: #0056b3; }
        .register-link {
    text-align: center;   /* Centers the text */
    margin-top: 15px;
}
 * {
            box-sizing: border-box;
        }
 .main-container {
            flex: 1;
            display: flex;
        }
        body {
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            flex-direction: column;
            /* display: flex; 
            justify-content: center; 
            align-items: center; */
            height: 100vh;
            
        }

.register-link a {
    color: #007bff;       /* Blue link */
    text-decoration: none;
}

.register-link a:hover {
    text-decoration: underline;
    color: #0056b3;       /* Darker blue on hover */
}
/* .breadcrumb {
        background: #ecf0f1;
        padding: 10px 20px;
        font-size: 14px;
        border-bottom: 1px solid #ccc;
        margin-bottom:0px;
    }

    .breadcrumb a {
        text-decoration: none;
        color: #3498db;
        margin: 0 5px;
    }

    .breadcrumb a:hover {
        text-decoration: underline;
    }

    .breadcrumb span {
        color: #7f8c8d;
    } */

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #3498db;
            color: white;
            padding: 15px 30px;
        }

        header h1 {
            margin: 0;
            font-size: 24px;
        }

        .main-container {
            /* flex: 1; */
            display: flex;
              height: 100%;
        }

        /* .sidebar {
        width: 250px;
        background: linear-gradient(135deg, #ecf0f1, #d0e3f3);
        padding: 40px 20px;
        box-shadow: 2px 0 10px rgba(0, 0, 0, 0.05);
    flex-shrink: 0;  }

    .sidebar a {
        display: block;
        color: #2c3e50;
        text-decoration: none;
        font-size: 18px;
        margin: 20px 0;
        transition: font-size 0.3s ease, color 0.3s ease;
        padding: 8px 0;
    }

    .sidebar a:hover {
        font-size: 20px;
        color: #2980b9;
    } */
       /* .content {
    flex: 1;
    padding: 60px;
    background-color: #f8f9fa;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    font-size: 22px;
    color: #666;
} */
    .content {
    flex: 1;
    display: flex;
    justify-content: center;  /* center horizontally */
    align-items: center;      /* center vertically */
    background: #f8f9fa;
}

        footer {
            background-color: #2c3e50;
            color: #bbb;
            text-align: center;
            padding: 15px 10px;
            font-size: 14px;
        }

        footer a {
            color: #bbb;
            text-decoration: underline;
            margin-left: 5px;
        }

        footer a:hover {
            color: white;
        }


    </style>
</head>
<body>

<header>
    <div style="display: flex; align-items: center;">
        <img src="../image/logo.jpeg" alt="Logo" style="width: 50px; height: 50px; margin-right: 15px;">
        <h1>Course Registration System</h1>
    </div>
    <!-- <div class="dropdown profile-dropdown">
<div class="profile-icon" data-bs-toggle="dropdown" aria-expanded="false">
    <i class="bi bi-person-circle"></i>
</div>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#myAccountModal">My Account</a></li>
            <li><a class="dropdown-item" href="logout.php">Logout</a></li>
        </ul>
    </div> -->
</header>
<!-- <nav class="breadcrumb">
    <a href="../index/index.html">Home</a> 
</nav> -->

<div class="main-container">
    <!-- <div class="sidebar">
        <a href ="./view_marks.php">view Marks</a>
        <a href ="../hod/staff_list.php">Staff list</a>
        
    </div> -->



<div class="content">
    <div class="login-box">
        <h2>HOD Login</h2>
        <?php if ($error): ?>
            <p style="color:red;"><?= $error ?></p>
        <?php endif; ?>
        <form action="" method="POST" autocomplete="off">
            <label for="dept_id">Department:</label>
            <select name="dept_id" required>
                <option value="">-- Select Department --</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?= $dept['id'] ?>"><?= $dept['dept_name'] ?></option>
                <?php endforeach; ?>
            </select>

            <label for="hod_id">HOD ID</label>
            <input type="text" name="hod_id" required autocomplete="new-password">

            <label for="password">Password</label>
            <input type="password" name="password" required autocomplete="new-password">

            <button type="submit">Login</button>
        </form>

        <div class="register-link">
            <p>Not registered? <a href="../hod/register_hod.php">Register here</a></p>
            <a href="../hod/forgot.php" style="text-decoration: underline; color: #0073e6; font-size: 14px;">Forgot Password?</a>

        </div>
    </div>
</div>
                </div>

                <footer>
    &copy; <?php echo date("Y"); ?> MCA Department | Course Management System
    <a href="#">Copyright</a>
</footer>
</body>
</html>
