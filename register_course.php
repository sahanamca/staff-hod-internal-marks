<?php
include '../../db.php';
session_start();

$dept_code = $_SESSION['dept_id'] ?? '';
$dept_name = $_SESSION['dept_name'] ?? '';
$message = '';

if (!$dept_code || !$dept_name) {
    $message = "❌ Unauthorized access. Please login.";
} else {
    // Fetch numeric department ID
    $stmt = $conn->prepare("SELECT id FROM department WHERE dept_id = ?");
    $stmt->bind_param("s", $dept_code);
    $stmt->execute();
    $result = $stmt->get_result();
    $dept_row = $result->fetch_assoc();
    // $numeric_dept_id = $dept_row['id'] ?? null;
    $stmt->close();

    // if (!$numeric_dept_id) {
    //     $message = "❌ Department not found in database.";
    // }

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $course_name = $_POST['course_name'];
        $course_code = $_POST['course_code'];
        $semester_id = $_POST['semester_id'];
        $regulation_id = $_POST['regulation_id'];

        $theory = isset($_POST['theory']) ? 1 : 0;
        $lab = isset($_POST['lab']) ? 1 : 0;
        $elective = isset($_POST['elective']) ? 1 : 0;
        $integrated = isset($_POST['integrated']) ? 1 : 0;

        // Get semester name
        $stmt = $conn->prepare("SELECT semesters FROM semesters WHERE id = ?");
        $stmt->bind_param("i", $semester_id);
        $stmt->execute();
        $semester = $stmt->get_result()->fetch_assoc()['semesters'] ?? '';
        $stmt->close();

        // Check or insert regulation
        // $reg_stmt = $conn->prepare("SELECT id FROM regulation WHERE dept_id = ? AND regulation = ?");
        // $reg_stmt->bind_param("is", $numeric_dept_id, $regulation);
        // $reg_stmt->execute();
        // $reg_result = $reg_stmt->get_result();

        // if ($reg_result->num_rows === 0) {
        //     $insert_reg = $conn->prepare("INSERT INTO regulation (dept_id, dept_name, regulation, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
        //     $insert_reg->bind_param("iss", $numeric_dept_id, $dept_name, $regulation);
        //     $insert_reg->execute();
        //     $regulation_id = $insert_reg->insert_id;
        //     $insert_reg->close();
        // } else {
        //     $regulation_id = $reg_result->fetch_assoc()['id'];
        // }
        // $reg_stmt->close();


        // Check or insert course
        $check_course = $conn->prepare("SELECT id FROM course WHERE course_code = ?");
        $check_course->bind_param("s", $course_code);
        $check_course->execute();
        $course_result = $check_course->get_result();

        if ($course_result->num_rows === 0) {
            $insert_course = $conn->prepare("INSERT INTO course (semester_id, semester, dept_id, course_code, course_name, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW())");
            $insert_course->bind_param("issss", $semester_id, $semester, $dept_code, $course_code, $course_name);
            $insert_course->execute();
            $course_id = $insert_course->insert_id;
            $insert_course->close();
        } else {
            $course_id = $course_result->fetch_assoc()['id'];
        }
        $check_course->close();
        // Insert course_offered
        $insert_offered = $conn->prepare("INSERT INTO course_offered (course_id, course_name, semester_id, regulation_id, dept_id, theory, lab, elective, integrated, course_code, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $insert_offered->bind_param("isiisiiiis", $course_id, $course_name, $semester_id, $regulation_id, $dept_code, $theory, $lab, $elective, $integrated, $course_code);
        if ($insert_offered->execute()) {
            $message = "✅ Course registered successfully!";
        } else {
            $message = "❌ Error inserting into course_offered.";
        }
        $insert_offered->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
     <title>Course Registration System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0px;
            background-color: #f4f4f9;
            color: #333;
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
    .main-container {
            flex: 1;
            display: flex;
        }
     header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #3498db;
            color: white;
            padding: 11px 30px;
        }

        header h1 {
            margin: none;
            font-size: 24px;
        }
        h1{
            align-items:center;
            text-align:center;
            margin:none;
        }

        form {
            background-color: #ffffff;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
            max-width: 450px;
            margin:none;
            display:flex;
            flex-direction:column;
        }

        .form-group {
            margin-bottom: 10px;
        }

        label {
            font-weight: 600;
            display: block;
            margin-bottom: 8px;
        }

        input[type="text"], select {
            width: 100%;
            padding: 10px 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        input[type="text"]:focus, select:focus {
            border-color: #0275d8;
            outline: none;
        }

        .checkbox-group label {
            font-weight: bold;
            margin-bottom: 10px;
        }

        .checkbox-group input {
            margin-right: 8px;
        }

        .checkbox-group {
            margin-top: 10px;
        }

        button {
            padding: 12px 10px;
            background-color: #0275d8;
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: background-color 0.3s ease;
            margin-left:90px;
            width:50%;
        }

        button:hover {
            background-color: #025aa5;
        }

        .message-box {
            max-width: 600px;
            margin: 20px auto;
            padding: 15px;
            border-radius: 6px;
            font-weight: bold;
            text-align: center;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
        }

        @media (max-width: 600px) {
            form {
                padding: 20px;
            }

            input[type="text"], select {
                font-size: 16px;
            }

            button {
                width: 100%;
            }
        }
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
 .sidebar {
        width: 250px;
        background: linear-gradient(135deg, #ecf0f1, #d0e3f3);
        padding: 40px 20px;
        box-shadow: 2px 0 10px rgba(0, 0, 0, 0.05);
        margin-top:none;
      
    }
    .sidebar a {
        display: flex;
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
       footer {
    background-color: #2c3e50;
    color: white;
    text-align: center;
    padding: 10px;
    position: fixed;
    bottom: 0;
    left: 0;
    width: 100%;   /* ✅ makes it stretch full width */
    z-index: 1000; /* ✅ stays above content */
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
        <img src="../../image/logo.jpeg" alt="Logo" style="width: 45px; height: 45px; margin-right: 15px;">
        <h1>Course Registration </h1>
    </div>
    <div class="dropdown profile-dropdown">
<div class="profile-icon" data-bs-toggle="dropdown" aria-expanded="false">
    <i class="bi bi-person-circle"></i>
</div>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#myAccountModal">My Account</a></li>
            <li><a class="dropdown-item" href="../login_staff.php">Logout</a></li>
        </ul>
    </div>
</header>
<nav class="breadcrumb">
    <a href="../index.php">Home</a> › 
   <a href ="register_course.php">Course Registration / Add</a>
</nav>

<div class="main-container">
    <!-- Sidebar -->
    <div class="sidebar">
        <a href ="register_course.php">Course Registration</a>
        <!-- <a href ="register.php">Student Registration</a> -->
        <a href="../list/view.php">Student Registrations</a>
        <a href="../../internal/internal_marks.php">Enter Internal Marks</a>
    </div>

    <!-- Form Container aligned to top center -->
    <div style="flex:1; display:flex; justify-content:center; align-items:flex-start; padding:20px;">
        <div style="width:100%; max-width:500px; max-height:550;">
            <?php if (!empty($message)) : ?>
                <div class="message-box <?= (str_starts_with($message, '✅')) ? 'success' : 'error' ?>">
                    <?= $message ?>
                </div>
            <?php endif; ?>
            <h1>Course Registration</h1>
            <form method="POST">
                <div class="form-group">
                    <label>Course Name:</label>
                    <input type="text" name="course_name" required>
                </div>

                <div class="form-group">
                    <label>Course Code:</label>
                    <input type="text" name="course_code" required placeholder="e.g., CSE101">
                </div>

                <div class="form-group">
                    <label>Semester:</label>
                    <select name="semester_id" required>
                        <option value="">Select Semester</option>
                        <?php
                        $semResult = $conn->query("SELECT id, semesters FROM semesters");
                        while ($row = $semResult->fetch_assoc()):
                        ?>
                            <option value="<?= $row['id'] ?>"> <?= $row['semesters'] ?> </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                   <label>Regulation</label>
    <select name="regulation_id" required>
        <option value="">-- Select Regulation --</option>
        <?php
                        $semResult = $conn->query("SELECT id, regulation FROM regulation");
                        while ($row = $semResult->fetch_assoc()):
                        ?>
                            <option value="<?= $row['id'] ?>"> <?= $row['regulation'] ?> </option>
                        <?php endwhile; ?>
    </select>
                </div>

                <div class="form-group checkbox-group">
                    <label>Subject Type:</label>
                    <input type="checkbox" name="theory" id="theory"> Theory
                    <input type="checkbox" name="lab" id="lab"> Lab
                    <input type="checkbox" name="elective" id="elective"> Elective
                    <input type="checkbox" name="integrated" id="integrated"> Integrated
                </div>
                 <button type="submit">Register Course</button>
            </form>
        </div>
    </div>
</div>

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

<footer>
    &copy; <?php echo date("Y"); ?> MCA Department | Course Management System
    <a href="#">Copyright</a>
</footer>

   
<script>
    function updateTheoryLab(checkboxId) {
        const isChecked = document.getElementById(checkboxId).checked;
        if (isChecked) {
            document.getElementById("theory").checked = true;
            document.getElementById("lab").checked = true;
        }
    }

    document.getElementById("integrated").addEventListener("change", function () {
        updateTheoryLab("integrated");
    });

    document.getElementById("elective").addEventListener("change", function () {
        updateTheoryLab("elective");
    });
</script>

</body>
</html>
