<?php
include '../../db.php';
session_start();


// echo "Session dept_id: " . ($_SESSION['dept_id'] ?? 'Not set') . "<br>";

$dept_id = $_SESSION['dept_id'] ?? '';
$dept_name = $_SESSION['dept_name'] ?? '';
$dept_code = $_SESSION['dept_code'] ?? ''; 
$message = '';
$numeric_dept_id = 0;



// $dept_code = $_SESSION['dept_id'] ?? '';
// $message = '';
// $message_class = '';

if (!$dept_id || !$dept_name) {
    $message = "❌ Unauthorized access. Please login.";
}  else {
    // Convert dept_code to numeric dept_id
    $stmt = $conn->prepare("SELECT id FROM department WHERE dept_id = ?");
    $stmt->bind_param("s", $dept_code);
    $stmt->execute();
    $result = $stmt->get_result();
    $dept_row = $result->fetch_assoc();
    $numeric_dept_id = $dept_row['id'] ?? 0;
    $stmt->close();}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $regno = $_POST['regno'] ?? '';
    $name = $_POST['name'] ?? '';
    $semester_id = $_POST['semester_id'] ?? '';
    $regulation_id = $_POST['regulation_id'] ?? '';
    $subjects = $_POST['subjects'] ?? [];  // array of selected subjects
    // $numeric_dept_id = $_SESSION['numeric_dept_id'] ?? 0;

    if ($regno && $name && $semester_id && $regulation_id && !empty($subjects)) {

    // ----- Check if student already exists -----
    $checkStmt = $conn->prepare("SELECT regno FROM students WHERE regno = ?");
    $checkStmt->bind_param("s", $regno);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows > 0) {
        echo "<p style='color:red;'>❌ Student $regno already exists!</p>";
    } else {
        // Insert student
        $stmt = $conn->prepare("INSERT INTO students (regno, name, dept_id, semester_id, regulation_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssiii", $regno, $name, $numeric_dept_id, $semester_id, $regulation_id);
        if ($stmt->execute()) {

            // Insert subjects with duplicate check
            foreach ($subjects as $course_id) {
                $cstmt = $conn->prepare("SELECT course_code, course_name FROM course_offered WHERE id = ?");
                $cstmt->bind_param("i", $course_id);
                $cstmt->execute();
                $cresult = $cstmt->get_result()->fetch_assoc();
                $cstmt->close();

                if ($cresult) {
                    $course_code = $cresult['course_code'];
                    $course_name = $cresult['course_name'];

                    // Check if subject already exists for this student
                    $checkSub = $conn->prepare("SELECT * FROM student_subjects WHERE regno = ? AND course_code = ?");
                    $checkSub->bind_param("ss", $regno, $course_code);
                    $checkSub->execute();
                    $subResult = $checkSub->get_result();

                    if ($subResult->num_rows === 0) {
                        $stmt2 = $conn->prepare("INSERT INTO student_subjects (regno, regulation_id, course_code, course_name) VALUES (?, ?, ?, ?)");
                        $stmt2->bind_param("siss", $regno, $regulation_id, $course_code, $course_name);
                        $stmt2->execute();
                        $stmt2->close();
                    }
                }
            }

            echo "<p style='color:green;'>✅ Student registered with subjects successfully!</p>";
        } else {
            echo "<p style='color:red;'>❌ Error inserting student: " . $stmt->error . "</p>";
        }
        $stmt->close();
    }
}
}


/* ------------------ BULK CSV UPLOAD ------------------ */

// ------------------- Ensure session dept info exists -------------------
if (!isset($_SESSION['dept_id']) || !isset($_SESSION['dept_name']) || !isset($_SESSION['dept_code'])) {
    die("❌ Session department info missing. Please login.");
}

// Get numeric dept ID from department table using dept_code from session
$dept_code = $_SESSION['dept_code'];
$numeric_dept_id = 0;

$stmt = $conn->prepare("SELECT id FROM department WHERE dept_id = ?");
$stmt->bind_param("s", $dept_code);
$stmt->execute();
$result = $stmt->get_result();
$dept_row = $result->fetch_assoc();
$numeric_dept_id = $dept_row['id'] ?? 0;
$stmt->close();

if ($numeric_dept_id == 0) {
    die("❌ Unable to resolve numeric dept ID. Check department table.");
}
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['upload_csv'])) {
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] == 0) {
        $fileName = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($fileName, "r");

        if ($handle !== FALSE) {
            $row = 0;
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                $row++;
                if ($row == 1) continue; // Skip header

                // CSV columns: regno,name,semester,regulation,subjects
                $regno = trim($data[0]);
                $name = trim($data[1]);
                $semester_value = trim($data[2]); // e.g. "Semester 3" or "3"
                $regulation_name = trim($data[3]); // e.g. "R2024"
                $subjects = explode(",", $data[4]); // course codes separated by ,

                // ------------------- Get Semester ID -------------------
                $semester_value = str_ireplace('Semester', '', $semester_value);
                $semester_value = intval(trim($semester_value));

                $sem_stmt = $conn->prepare("SELECT id FROM semesters WHERE semester_id = ?");
                $sem_stmt->bind_param("i", $semester_value);
                $sem_stmt->execute();
                $sem_result = $sem_stmt->get_result()->fetch_assoc();
                $semester_id = $sem_result['id'] ?? null;
                $sem_stmt->close();

                if (!$semester_id) {
                    echo "⚠️ Semester '{$semester_value}' not found for student $regno<br>";
                    continue;
                }

                // ------------------- Get Regulation ID -------------------
                echo "Looking for regulation '{$regulation_name}' with dept_id {$numeric_dept_id}<br>";

                $reg_stmt = $conn->prepare("SELECT id FROM regulation WHERE regulation = ? AND dept_id = ?");
                $reg_stmt->bind_param("si", $regulation_name, $numeric_dept_id);
                $reg_stmt->execute();
                $reg_result = $reg_stmt->get_result()->fetch_assoc();
                $regulation_id = $reg_result['id'] ?? null;
                $reg_stmt->close();

                if (!$regulation_id) {
                    echo "⚠️ Regulation '{$regulation_name}' not found for student $regno<br>";
                    continue;
                }

                // ------------------- Insert Student -------------------
    // ----- Check if student already exists -----
$checkStmt = $conn->prepare("SELECT regno FROM students WHERE regno = ?");
$checkStmt->bind_param("s", $regno);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows > 0) {
    echo "⚠️ Student $regno already exists, skipping...<br>";
} else {
    // Insert student
    $stmt = $conn->prepare("INSERT INTO students (regno, name, dept_id, semester_id, regulation_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssiii", $regno, $name, $numeric_dept_id, $semester_id, $regulation_id);
    if ($stmt->execute()) {
        echo "✅ Student $regno inserted<br>";

        // Insert subjects with duplicate check
        foreach ($subjects as $course_code) {
            $course_code = trim($course_code);
            if ($course_code == "") continue;

            $course_stmt = $conn->prepare("SELECT course_code, course_name FROM course_offered 
                                           WHERE course_code = ? AND regulation_id = ? AND semester_id = ? AND dept_id = ?");
            $course_stmt->bind_param("siii", $course_code, $regulation_id, $semester_id, $numeric_dept_id);
            $course_stmt->execute();
            $course_result = $course_stmt->get_result()->fetch_assoc();

            if ($course_result) {
                // Check duplicate subject
                $checkSub = $conn->prepare("SELECT * FROM student_subjects WHERE regno = ? AND course_code = ?");
                $checkSub->bind_param("ss", $regno, $course_result['course_code']);
                $checkSub->execute();
                $subResult = $checkSub->get_result();

                if ($subResult->num_rows === 0) {
                    $insert_stmt = $conn->prepare("INSERT INTO student_subjects (regno, regulation_id, course_code, course_name) VALUES (?, ?, ?, ?)");
                    $insert_stmt->bind_param("siss", $regno, $regulation_id, $course_result['course_code'], $course_result['course_name']);
                    $insert_stmt->execute();
                    $insert_stmt->close();
                    echo "➡️ Subject {$course_result['course_code']} added for $regno<br>";
                }
            } else {
                echo "⚠️ Course $course_code not found for student $regno<br>";
            }
            $course_stmt->close();
        }

    } else {
        echo "❌ Failed inserting student $regno: " . $stmt->error . "<br>";
    }
    $stmt->close();}
}

            fclose($handle);
            $message = "✅ CSV Uploaded & Students Registered Successfully!";
            $message_class = "success";
        } else {
            $message = "❌ Failed to read CSV file.";
            $message_class = "error";
        }
    } else {
        $message = "❌ Please upload a valid CSV file.";
        $message_class = "error";
    }
}




/* ------------------ AJAX SUBJECT LOAD ------------------ */
if (isset($_GET['regulation']) && isset($_GET['semester'])) {
    $regulation_id = $_GET['regulation'];
    $semester_id = $_GET['semester'];

    $stmt = $conn->prepare("SELECT id AS course_id, course_code, course_name FROM course_offered 
                            WHERE regulation_id = ? AND semester_id = ? AND dept_id = ?");
    $stmt->bind_param("iii", $regulation_id, $semester_id, $numeric_dept_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $subjects = [];
    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }

    header('Content-Type: application/json');
    echo json_encode($subjects);
    exit;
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
            background-color: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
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
            margin: 0;
            font-size: 24px;
        }

        form {
            max-width: 500px;
            margin: 0px auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 12px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }
        .form-group {
            margin-bottom: 10px;
        }

        h2 {
            text-align: center;
            font-size: 24px;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            font-size: 14px;
        }

        input[type="text"], select {
            width: 100%;
            padding: 10px 12px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        .subject-item {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
    }

        button {
            width: 150px;
            margin: 20px auto;
            display: block;
            padding: 10px 0;
            background-color: #007bff;
            color: white;
            font-weight: bold;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        button:hover {
            background-color: #0056b3;
        }

        .loading-text {
            font-style: italic;
            color: gray;
        }

        .message {
            max-width: 500px;
            margin: 15px auto;
            padding: 12px;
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
            padding: 15px 20px;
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
        <img src="../../image/logo.jpeg" alt="Logo" style="width: 45px; height: 45px; margin-right: 15px;">
        <h1>Student Registration </h1>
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
   <!-- <a href ="register_course.php">Course Registration</a>/ -->
        <a href ="register.php">Student Registration</a>/
        <!-- <a href="../list/view.php">View Registrations</a>/
        <a href="../../internal/internal_marks.php">Enter Internal Marks</a> -->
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
   <div style="display: flex; gap: 30px;">
    <!-- Manual Form -->
    <form method="POST" style="flex:1; max-width: 500px;">
        <h2>Register Student</h2>
        <label>Register Number</label>
        <input type="text" name="regno" required>
        <label>Name</label>
        <input type="text" name="name" required>

        <label>Regulation</label>
        <select id="regulation_id" name="regulation_id" required>
            <option value="">Select Regulation</option>
            <?php
            if (!empty($numeric_dept_id)) {
                $regResult = $conn->prepare("SELECT id, regulation FROM regulation WHERE dept_id = ?");
                $regResult->bind_param("i", $numeric_dept_id);
                $regResult->execute();
                $result = $regResult->get_result();
                while ($row = $result->fetch_assoc()) {
                    echo "<option value='" . $row['id'] . "'>" . htmlspecialchars($row['regulation']) . "</option>";
                }
                $regResult->close();
            }
            ?>
        </select>

        <label>Semester</label>
        <select name="semester_id" id="semester" onchange="updateSubjects()" required>
            <option value="">-- Select Semester --</option>
            <?php
            $semResult = $conn->query("SELECT id, semesters FROM semesters");
            while ($row = $semResult->fetch_assoc()) {
                echo "<option value='{$row['id']}'>{$row['semesters']}</option>";
            }
            ?>
        </select>

        <label>Subjects</label>
        <div id="subject-container">
            <p class="loading-text">Please select regulation and semester</p>
        </div>

        <button type="submit" name="register_student">Register Student</button>
         <?php if (!empty($message)) { ?>
        <div class="message <?php echo $message_class ?? ''; ?> form-message">
            <?php echo $message; ?>
        </div>
        <?php } ?>
    </form>

    <!-- Bulk Upload Form -->
    <form method="POST" enctype="multipart/form-data" style="flex:1; max-width: 500px; max-height:300px;">
        <h2>Bulk Upload (CSV)</h2>
        <label>Select CSV File</label>
        <div style="display: flex; align-items: center; gap: 10px;">
            <input type="file" name="csv_file" accept=".csv" required>
            <a href="../../file/students_sample.csv" download style="font-size: 14px; color: #007bff; text-decoration: none;">
                📥 Download Sample CSV
            </a>
        </div>
        <button type="submit" name="upload_csv">Upload CSV</button>
    </form>

</div>
</div>
</div>

<script>
function updateSubjects() {
    const regulationId = document.getElementById('regulation_id').value;
    const semesterId = document.getElementById('semester').value;
    const container = document.getElementById('subject-container');

    container.innerHTML = '<p class="loading-text">Loading subjects...</p>';

    if (regulationId && semesterId) {
        fetch(`register.php?regulation=${regulationId}&semester=${semesterId}`)
            .then(response => response.json())
            .then(data => {
                container.innerHTML = '';
                if (data.length === 0) {
                    container.innerHTML = '<p class="loading-text">No subjects found.</p>';
                    return;
                }
                data.forEach(subject => {
                    const item = document.createElement('div');
                    item.className = 'subject-item';
                    const checkbox = document.createElement('input');
                    checkbox.type = 'checkbox';
                    checkbox.name = 'subjects[]';
                    checkbox.value = subject.course_id;
                    checkbox.id = 'subject_' + subject.course_id;
                    const label = document.createElement('label');
                    label.setAttribute('for', checkbox.id);
                    label.textContent = subject.course_code + ' - ' + subject.course_name;
                    item.appendChild(checkbox);
                    item.appendChild(label);
                    container.appendChild(item);
                });
            })
            .catch(error => {
                container.innerHTML = '<p class="loading-text">Error loading subjects.</p>';
                console.error(error);
            });
    } else {
        container.innerHTML = '<p class="loading-text">Please select both regulation and semester.</p>';
    }
}
</script>

</body>
</html>