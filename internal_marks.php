<?php
require '../db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// ✅ Get department of logged-in staff
$dept_id = $_SESSION['dept_id'] ?? 0;

// ✅ Fetch only regulations for this department
$regulations = [];
$stmt = $conn->prepare("SELECT id, regulation FROM regulation WHERE dept_id = ?");
$stmt->bind_param("i", $dept_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $regulations[] = $row;
}
$stmt->close();


// AJAX: Fetch student_id from regno
if (isset($_POST['ajax']) && $_POST['ajax'] == "getStudent") {
    $regno = $_POST['regno'];
    $stmt = $conn->prepare("SELECT id, name FROM students WHERE regno = ?");
    $stmt->bind_param("s", $regno);
    $stmt->execute();
    $stmt->bind_result($student_id, $student_name);
    $res = [];
    if ($stmt->fetch()) {
        $res["student_id"] = $student_id;
        $res["student_name"] = $student_name;
    }
    echo json_encode($res);
    exit;
}


// AJAX: Fetch course_code & course_id from course_name
if (isset($_POST['ajax']) && $_POST['ajax'] == "getCourse") {
    $cname = $_POST['course_name'];
    $stmt = $conn->prepare("SELECT course_code, id FROM course WHERE course_name = ?");
    $stmt->bind_param("s", $cname);
    $stmt->execute();
    $stmt->bind_result($ccode, $cid);
    $res = [];
    if ($stmt->fetch()) {
        $res["course_code"] = $ccode;
        $res["course_id"] = $cid;
    }
    echo json_encode($res);
    exit;
}

// ===============================
// Handle manual form submission
// ===============================
if ($_SERVER["REQUEST_METHOD"] == "POST" 
    && isset($_POST['regulation_id']) 
    && isset($_POST['semester_id']) 
    && isset($_POST['regno'])) {

  $regulation_id = intval($_POST['regulation_id']); // already numeric ID
$semester_id   = intval($_POST['semester_id']);
$regno         = trim($_POST['regno']);




// ✅ 🔍 Validate student exists in DB
    $stmt_stu = $conn->prepare("SELECT id, name FROM students WHERE regno = ?");
    $stmt_stu->bind_param("s", $regno);
    $stmt_stu->execute();
    $res_stu = $stmt_stu->get_result();

    if ($row_stu = $res_stu->fetch_assoc()) {
        $student_id   = $row_stu['id'];
        $student_name = $row_stu['name'];
    } else {
        $_SESSION['toast'] = [
        "type" => "danger",
        "msg"  => "❌ Student with Reg No $regno not found!"
    ];
    header("Location: internal_marks.php");
    exit;
    }
    $stmt_stu->close();



    // $student_id   = $_POST['student_id'];
    // $student_name = $_POST['student_name'];
    $course_name  = $_POST['course_name'];
    $course_code  = $_POST['course_code'];
    $course_id    = $_POST['course_id'];

    $theory     = isset($_POST['theory']) ? 1 : 0;
    $integrated = isset($_POST['integrated']) ? 1 : 0;
    $elective   = isset($_POST['elective']) ? 1 : 0;
    $lab        = isset($_POST['lab']) ? 1 : 0;
    $marks = $_POST['marks'];

    // ✅ Duplicate check: consider subject type also
$check = $conn->prepare("
    SELECT 1 FROM internal_marks 
    WHERE regno = ? 
      AND course_id = ? 
      AND regulation_id = ? 
      AND semester_id = ? 
      AND theory = ? 
      AND integrated = ? 
      AND elective = ? 
      AND lab = ?
");
$check->bind_param(
    "siiiiiii", 
    $regno, $course_id, $regulation_id, $semester_id,
    $theory, $integrated, $elective, $lab
);
$check->execute();
$check->store_result();

if ($check->num_rows == 0) {
    $stmt = $conn->prepare("
        INSERT INTO internal_marks
        (regno, student_id, course_code, course_id, regulation_id, semester_id, marks, theory, integrated, elective, lab, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
    ");
    $stmt->bind_param("sisiiidiiii",
        $regno, $student_id, $course_code, $course_id,
        $regulation_id, $semester_id, $marks,
        $theory, $integrated, $elective, $lab
    );

    if ($stmt->execute()) {
    $_SESSION['toast'] = ["type"=>"success","msg"=>"✅ Record inserted successfully!"];
} else {
    $_SESSION['toast'] = ["type"=>"danger","msg"=>"❌ Error inserting record"];
}
header("Location: internal_marks.php");
exit;
} else {
    // ⚠️ Duplicate found → show toast
    $_SESSION['toast'] = [
        "type" => "warning",
        "msg"  => "⚠️ Duplicate entry not allowed for this subject type"
    ];
    header("Location: internal_marks.php");
    exit;
}

    
$check->close();
}

if (isset($_POST['bulk_upload'])) {
    $_SESSION['bulk_toasts'] = [];
    if (is_uploaded_file($_FILES['csv_file']['tmp_name'])) {
        $file = fopen($_FILES['csv_file']['tmp_name'], 'r');
        $header = fgetcsv($file); // skip header

        $inserted = 0;
        $skipped = 0;

        while (($row = fgetcsv($file)) !== FALSE) {
            // CSV columns
            $regno       = trim($row[0]);
            $course_code = trim($row[1]);
            $regulation  = trim($row[2]);
            $semester    = trim($row[3]);
            $marks       = trim($row[4]);
            $theory      = trim($row[5]);
            $integrated  = trim($row[6]);
            $elective    = trim($row[7]);
            $lab         = trim($row[8]);

            // ✅ Lookup regulation_id
            $stmt = $conn->prepare("SELECT id FROM regulation WHERE regulation = ?");
            $stmt->bind_param("s", $regulation);
            $stmt->execute();
            $stmt->bind_result($regulation_id);
            $regulation_id = ($stmt->fetch()) ? $regulation_id : null;
            $stmt->close();

            // if (!$regulation_id) {
            //     $_SESSION['bulk_toasts'][] = "❌ Skipping $regno: Regulation '$regulation' not found";
            //     $skipped++;
            //     continue;
            // }

            // ✅ Lookup semester_id
            $stmt = $conn->prepare("SELECT id FROM semesters WHERE semester_id = ?");
            $stmt->bind_param("s", $semester);
            $stmt->execute();
            $stmt->bind_result($semester_id);
            $semester_id = ($stmt->fetch()) ? $semester_id : null;
            $stmt->close();

            if (!$semester_id) {
    $_SESSION['bulk_toasts'][] = "❌ Skipping $regno: Semester '$semester' not found";
    $skipped++;
    continue;
}


            // ✅ Lookup course_id
            $stmt = $conn->prepare("SELECT id FROM course WHERE course_code = ?");
            $stmt->bind_param("s", $course_code);
            $stmt->execute();
            $stmt->bind_result($course_id);
            $course_id = ($stmt->fetch()) ? $course_id : null;
            $stmt->close();

           if (!$course_id) {
    $_SESSION['bulk_toasts'][] = "❌ Skipping $regno: Course '$course_code' not found";
    $skipped++;
    continue;
}


            // ✅ Lookup student_id
            $stmt = $conn->prepare("SELECT id FROM students WHERE regno = ?");
            $stmt->bind_param("s", $regno);
            $stmt->execute();
            $stmt->bind_result($student_id);
            $student_id = ($stmt->fetch()) ? $student_id : null;
            $stmt->close();

            if (!$student_id) {
    $_SESSION['bulk_toasts'][] = "❌ Skipping $regno: Student not found";
    $skipped++;
    continue;
}

           $check = $conn->prepare("
    SELECT 1 FROM internal_marks 
    WHERE regno = ? 
      AND course_id = ? 
      AND regulation_id = ? 
      AND semester_id = ?
      AND theory = ? 
      AND integrated = ? 
      AND elective = ? 
      AND lab = ?
");
$check->bind_param("siiiiiii", 
    $regno, $course_id, $regulation_id, $semester_id,
    $theory, $integrated, $elective, $lab
);
$check->execute();
$check->store_result();

            if ($check->num_rows > 0) {
                $_SESSION['bulk_toasts'][] = "⚠️ Skipping $regno: Already exists for course $course_code, semester $semester";
                $skipped++;
                $check->close();
                continue;
            }
            $check->close();

            // ✅ Insert record
            $stmt = $conn->prepare("INSERT INTO internal_marks 
    (regno, student_id, course_code, course_id, regulation_id, semester_id, marks, theory, integrated, elective, lab, created_at, updated_at) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
$stmt->bind_param("sisiiidiiii", 
    $regno, $student_id, $course_code, $course_id, $regulation_id, $semester_id, 
    $marks, $theory, $integrated, $elective, $lab
);


            if ($stmt->execute()) {
    $inserted++;
} else {
    $_SESSION['bulk_toasts'][] = "❌ Error inserting $regno: " . $stmt->error;
    $skipped++;
}

            $stmt->close();
        }

        fclose($file);
        $_SESSION['toast'] = [
        "type" => "success",
        "msg"  => "✅ Bulk Upload Complete: $inserted inserted, $skipped skipped"
    ];
    header("Location: internal_marks.php");
    exit;
} else {
    $_SESSION['toast'] = [
        "type" => "danger",
        "msg"  => "❌ No file uploaded."
    ];
    header("Location: internal_marks.php");
    exit;
}}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Internal Marks Entry</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; }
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
        .form-group {
            margin-bottom: 10px;
        }
         .checkbox-group label {
            font-weight: bold;
            margin-bottom: 10px;
        }

        .checkbox-group input {
            margin-right: 8px;
        }

        .checkbox-group {
            margin-top: 15px;
        }
         form {
            background-color: #ffffff;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
            max-width: 450px;
            margin:auto;
            display:flex;
            flex-direction:column;
        }
        .main-container {
            flex: 1;
            display: flex;
        }

        /* .container { width: 37%; margin: auto; background: white; padding: 25px; margin-top: 0px; border-radius: 12px; box-shadow: 0px 2px 8px rgba(0,0,0,0.2); } */
        label { font-weight: bold; margin-top: 10px; display: block; }
        input[type="text"], input[type="number"] { width: 100%; padding: 8px; margin-top: 5px; border-radius: 5px; border: 1px solid #ccc; }
         input[type="text"], select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 10px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }
        .checkbox-group label { display: inline-block; margin-right: 15px; }
        .btn-submit { margin-top: 20px; background: #007BFF; color: white; border: none; padding: 10px; border-radius: 10px; cursor: pointer; width: 45%; margin-left:120px; font-size: 16px; }
        .btn-submit:hover { background: #0056b3; }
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
.marks-tiles {
    display: flex;
    justify-content: space-between;
    gap: 30px;
    margin: 10px 0;
    width: 100%;
    margin-left: 5%;
}

.tile {
    background: #fff;
    padding: 15px 40px;
    border-radius: 10px;
    box-shadow: 0px 3px 6px rgba(0,0,0,0.1);
    text-align: center;
    font-weight: bold;
    width:150px;
}

.tile h5 {
    margin: 0;
    font-size: 16px;
    color: #3498db;
}

.tile p {
    font-size: 20px;
    font-weight: bold;
    margin-top: 8px;
    color: #333;
}
 .sidebar {
        width: 250px;
        background: linear-gradient(135deg, #ecf0f1, #d0e3f3);
        padding: 40px 20px;
        box-shadow: 2px 0 10px rgba(0, 0, 0, 0.05);
        margin-top:0px;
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
        h1{
            align-items:center;
            text-align:center;
            margin-top:0px;
        }
    </style>
   <script>
        function fetchStudentId() {
    let regno = document.getElementById("regno").value;
    if (regno.trim() === "") return;

    fetch("", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "ajax=getStudent&regno=" + encodeURIComponent(regno)
    })
    .then(res => res.json())
    .then(data => {
        if (data.student_id) {
            document.getElementById("student_id").value = data.student_id; // hidden
        }
        if (data.student_name) {
            document.getElementById("student_name").value = data.student_name; // visible
        }
    });
}

function fetchName() {
    var regno = document.getElementById("student_id").value;

    if(regno !== "") {
        var xhr = new XMLHttpRequest();
        xhr.open("POST", "get_name.php", true);
        xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
        xhr.onreadystatechange = function () {
            if(xhr.readyState == 4 && xhr.status == 200) {
                document.getElementById("student_name").value = xhr.responseText;            }
        };
        xhr.send("regno=" + regno);
    }
}

        function fetchCourseCode() {
            let cname = document.getElementById("course_name").value;
            if (cname.trim() === "") return;
            fetch("", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: "ajax=getCourse&course_name=" + encodeURIComponent(cname)
            })
            .then(res => res.json())
            .then(data => {
                if (data.course_code) {
                    document.getElementById("course_code").value = data.course_code;
                    document.getElementById("course_id").value = data.course_id;
                }
            });
        }

        function confirmSubmit() {
            return confirm("Are you sure?");
        }
    </script>

</head>
<body>
<header>
    <div style="display: flex; align-items: center;">
        <img src="../image/logo.jpeg" alt="Logo" style="width: 50px; height: 50px; margin-right: 15px;">
        <h1>Internal Marks</h1>
    </div>
    <div class="dropdown profile-dropdown">
<div class="profile-icon" data-bs-toggle="dropdown" aria-expanded="false">
    <i class="bi bi-person-circle"></i>
</div>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#myAccountModal">My Account</a></li>
            <li><a class="dropdown-item" href="../staff/login_staff.php">Logout</a></li>
        </ul>
    </div>
</header>
<nav class="breadcrumb">
    <a href="../staff/index.php">Home</a> › 
   <!-- <a href ="../staff/register/register_course.php">Course Registration</a>/
        <a href ="../staff/register/register.php">Student Registration</a>/
        <a href="../staff/list/view.php">View Registrations</a>/ -->
        <a href="internal_marks.php">Enter Internal Marks</a>
</nav>

<div class="main-container">
    <!-- Sidebar -->
    <div class="sidebar">
        <a href ="../staff/register/register_course.php">Course Registration</a>
        <!-- <a href ="../staff/register/register.php">Student Registration</a> -->
        <a href="../staff/list/view.php">Student Registrations</a>
        <a href="../internal/internal_marks.php">Enter Internal Marks</a>
    </div>

    <!-- Form Container aligned to top center -->
    <div style="flex:1; display:flex; justify-content:center; align-items:flex-start; padding:20px;">
        <div style="width:100%; max-width:500px;">
<h1>Internal Marks</h1>
<div class="marks-tiles">
    <div class="tile">
        <h5>Theory</h5>
        <p>40</p>
    </div>
    <div class="tile">
        <h5>Lab</h5>
        <p>60</p>
    </div>
    <div class="tile">
        <h5>Integrated</h5>
        <p>50</p>
    </div>
    <input type="button" name="search" placeholder="Search" action="marks_search.php" value="⌕ Search by Name" onclick="window.location.href='marks_search.php'" 
    style="margin-top:20px; height:20px; padding-bottom: 25px; margin-right:25px; background-color:white; font-size:15px;
    color: black; border: none; border-radius: 5px; cursor: pointer;">
</div>
<div style="display:flex; justify-content:center; gap:30px; margin-top:20px; flex-wrap:wrap;">
    <form method="POST" onsubmit="return confirmSubmit()">
        <div class="form-group">
        <label>Regulation:</label>
        <select name="regulation_id" required>
    <option value="">Select Regulation</option>
    <?php foreach ($regulations as $reg): ?>
        <option value="<?= $reg['id'] ?>"><?= htmlspecialchars($reg['regulation']) ?></option>
    <?php endforeach; ?>
</select>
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

       <label for="student_id">Reg No</label>
        <input type="text" id="regno" name="regno" class="form-control" onblur="fetchStudentId()">
        <input type="hidden" id="student_id" name="student_id">
        <label for="student_name">Name</label>
        <input type="text" id="student_name" name="student_name" class="form-control" readonly>
        <label>Course Name</label>
        <select name="course_name" id="course_name" onchange="fetchCourseCode()" required>
            <option value="">Select Course</option>
        <?php
            $courses = $conn->query("SELECT course_name FROM course");
            while ($c = $courses->fetch_assoc()):
        ?>
        <option value="<?= htmlspecialchars($c['course_name']) ?>"><?= htmlspecialchars($c['course_name']) ?></option>
    <?php endwhile; ?>
</select>

<input type="hidden" name="course_code" id="course_code">
<input type="hidden" name="course_id" id="course_id">

        <label>Subject Type</label>
        <div class="checkbox-group">
            <label><input type="checkbox" name="theory"> Theory</label>
            <label><input type="checkbox" name="integrated"> Integrated</label>
            <label><input type="checkbox" name="elective"> Elective</label>
            <label><input type="checkbox" name="lab"> Lab</label>
        </div>

        <label>Marks</label>
        <input type="text" name="marks" required>

        <button type="submit" class="btn-submit">Submit</button>
    </form>
<!-- Bulk Upload Form -->
    <form method="POST" enctype="multipart/form-data" style="flex:1; max-width: 500px; max-height:300px;">
        <h2>Bulk Upload (CSV)</h2>
        <label>Select CSV File</label>
        <div style="display: flex; align-items: center; gap: 10px;">
            <input type="file" name="csv_file" accept=".csv" required>
            <a href="../file/sample_marks.csv" download style="font-size: 14px; color: #007bff; text-decoration: none;">
                📥 Download Sample CSV
            </a>
        </div>
        <button type="submit" name="bulk_upload">Upload CSV</button>
    </form>
</div>
 </div>
</div>
</div>
</div>
</div>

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
    const marksInput = document.querySelector("input[name='marks']");
    const checkboxes = document.querySelectorAll(".checkbox-group input");

    function validateMarks() {
        let maxMarks = 0;

        if (document.querySelector("input[name='theory']").checked) maxMarks = 40;
        if (document.querySelector("input[name='lab']").checked) maxMarks = 60;
        if (document.querySelector("input[name='integrated']").checked) maxMarks = 50;

        let val = parseInt(marksInput.value);

        if (!isNaN(val)) {
            if (val > maxMarks) {
                marksInput.setCustomValidity("Maximum marks allowed is " + maxMarks);
                marksInput.reportValidity(); // show error popup
            } else {
                marksInput.setCustomValidity("");
            }
        }
    }

    // Trigger when typing or changing marks
    marksInput.addEventListener("input", validateMarks);

    // Reset marks when subject type changes
    checkboxes.forEach(cb => {
        cb.addEventListener("change", () => {
            marksInput.value = "";
            marksInput.setCustomValidity("");
        });
    });
</script>
<?php if(isset($_SESSION['bulk_toasts'])): ?>
  <?php foreach($_SESSION['bulk_toasts'] as $msg): ?>
    <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
      <div class="toast align-items-center text-bg-warning border-0 show" role="alert">
        <div class="d-flex">
          <div class="toast-body"><?= $msg ?></div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
      </div>
    </div>
  <?php endforeach; unset($_SESSION['bulk_toasts']); ?>
<?php endif; ?>

</body>
</html>
