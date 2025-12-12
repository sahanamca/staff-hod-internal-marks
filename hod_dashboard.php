<?php
include '../db.php'; // Ensure correct path if db.php is in another folder

session_start();
$dept_code = $_SESSION['dept_id'] ?? '';  // department id/code from session
$studentCount = 0;
$numeric_dept_id = $_SESSION['dept_id'] ?? null;
$dept_code       = $_SESSION['dept_code'] ?? '';
$dept_name       = $_SESSION['dept_name'] ?? '';

if ($numeric_dept_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM students WHERE dept_id = ?");
    $stmt->bind_param("i", $numeric_dept_id); // numeric id
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $row = $result->fetch_assoc()) {
        $studentCount = $row['total'];
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Course Registration System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            flex-direction: column;
            height: 100vh;
        }
         .breadcrumb {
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
    }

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
            flex: 1;
            display: flex;
        }

        .sidebar {
        width: 250px;
        background: linear-gradient(135deg, #ecf0f1, #d0e3f3);
        padding: 40px 20px;
        box-shadow: 2px 0 10px rgba(0, 0, 0, 0.05);
    }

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
    }
       .content {
    flex: 1;
    padding: 60px;
    background-color: #f8f9fa;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    font-size: 22px;
    color: #666;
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

        /* Profile Dropdown */
        .profile-dropdown {
            position: relative;
        }

       .profile-icon {
    width: 45px;
    height: 45px;
    background-color: white;
    color: #3498db;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 24px;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
}
.tile-container {
    display: flex;
}

.tile {
    background-color: #3498db;
    color: white;
    padding: 10px;
    border-radius: 16px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    text-align: center;
    min-width: 20px;
    transition: transform 0.3s;
}

    </style>
</head>
<body>

<header>
    <div style="display: flex; align-items: center;">
        <img src="../image/logo.jpeg" alt="Logo" style="width: 50px; height: 50px; margin-right: 15px;">
        <h1>Course Registration System</h1>
    </div>

    <div style="display: flex; align-items: center; gap: 30px;">
        <!-- Department Name -->
        <div class="dept-name" style="font-size:20px;font-weight:600; color:white;">
            Department of <?php echo htmlspecialchars($dept_name); ?>
        </div>

    <div class="dropdown profile-dropdown">
            <div class="profile-icon" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-person-circle"></i>
            </div>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#myAccountModal">My Account</a></li>
            <li><a class="dropdown-item" href="../index/index.html">Logout</a></li>
        </ul>
    </div>
</div>
</header>
<nav class="breadcrumb">
    <a href="hod_dashboard.php">Home</a> 
</nav>

<div class="main-container">
    <div class="sidebar">
        <a href ="./view_marks.php">view Marks</a>
        <a href ="../hod/staff_list.php">Staff list</a>
        <!-- <a href="list/view.php">View Registrations</a>
        <a href="marks/enter_marks.php">Enter Internal Marks</a> -->
    </div>
   <div class="content">
    <div class="tile-container">
        <div class="tile">
            <h3><?php echo $studentCount; ?></h3>
            <p>Total Students</p>
        </div>
    </div>

</div>
</div>

<footer>
    &copy; <?php echo date("Y"); ?> MCA Department | Course Management System
    <a href="#">Copyright</a>
</footer>

<!-- My Account Modal -->
<div class="modal fade" id="myAccountModal" tabindex="-1" aria-labelledby="myAccountModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content rounded-4 shadow">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="myAccountModalLabel">My Account</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="text" class="form-control" value="user@example.com" readonly>
          </div>
          <div class="mb-3">
            <label class="form-label">Mobile</label>
            <input type="text" class="form-control" value="9876543210" readonly>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" class="form-control" value="password123" readonly>
          </div>
        </form>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
</body>
</html>
