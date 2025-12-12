<?php
include '../../db.php';

$filter_semester = $_GET['semester'] ?? 1;
$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Base SQL
$sql = "SELECT s.regno, s.name, s.dept_id, s.semester_id, c.course_code, c.course_name
        FROM students s
        JOIN student_subjects ss ON s.regno = ss.regno
        JOIN course c ON ss.course_code = c.course_code";

$count_sql = "SELECT COUNT(DISTINCT s.regno) as total
              FROM students s
              JOIN student_subjects ss ON s.regno = ss.regno
              JOIN course c ON ss.course_code = c.course_code";

$conditions = [];
$params = [];
$types = "";

// Apply filters
if ($filter_semester !== '') {
    $conditions[] = "s.semester_id = ?";
    $params[] = $filter_semester;
    $types .= "i";
}
if (!empty($search)) {
    $conditions[] = "(s.name LIKE ? OR s.regno LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}
if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
    $count_sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY s.regno LIMIT ? OFFSET ?";
$params_with_limit = $params;
$types_with_limit = $types . "ii";
$params_with_limit[] = $records_per_page;
$params_with_limit[] = $offset;

// Count total records
$stmt_count = $conn->prepare($count_sql);
if (!empty($params)) {
    $stmt_count->bind_param($types, ...$params);
}
$stmt_count->execute();
$total_result = $stmt_count->get_result()->fetch_assoc();
$total_records = $total_result['total'];
$total_pages = ceil($total_records / $records_per_page);

// Fetch paginated records
$stmt = $conn->prepare($sql);
$stmt->bind_param($types_with_limit, ...$params_with_limit);
$stmt->execute();
$result = $stmt->get_result();

$students = [];
while ($row = $result->fetch_assoc()) {
    $regno = $row['regno'];
    if (!isset($students[$regno])) {
        $students[$regno] = [
            'name' => $row['name'],
            'semester_id' => $row['semester_id'],
            'course' => []
        ];
    }
    $students[$regno]['course'][] = $row['course_code'];
}
?>


<!DOCTYPE html>
<html>
<head>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <title>View Registrations</title>
    <style>
        * { box-sizing: border-box; }
       body {
    margin: 0;
    font-family: 'Segoe UI', sans-serif;
    display: flex;
    flex-direction: column;
    min-height: 100vh; /* ensures footer goes to bottom */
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
        .logout-button {
            background-color: #e74c3c;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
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

       .content-wrapper {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: flex-start; /* keeps form+table at top center */
    padding: 20px;
}

.content {
    width: 100%;
    max-width: 900px; /* wider so table doesn’t squish */
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 3px 8px rgba(0,0,0,0.1);
}

        h2 { text-align: center; }

        .filter-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin: 20px 0;
        }

        .filter-bar form {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        select, input[type="text"] {
            padding: 8px;
            font-size: 14px;
            /* border-radius: 6px; */
            border: 1px solid #ccc;
        }

        .register-btn {
            background-color:  #0c52b4ff;
            color: white;
            padding: 10px 18px;
            border-radius: 5px;
            border: none;
            font-size: 15px;
            cursor: pointer;
        }

        .register-btn:hover {
            background-color:  #07376fff;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
        }

        th, td {
            border: 1px solid #ccc;
            padding: 10px;
            text-align: center;
        }

        th {
            background: #3498db;
            color: white;
        }

        ul {
            padding-left: 15px;
            text-align: left;
            margin: 0;
        }

        .submit-btn {
            text-align: center;
            margin-top: 20px;
        }

        button {
            background-color: #0c52b4ff;
            color: white;
            padding: 10px 12px;
            border-radius: 5px;
            border: none;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background-color:  #07376fff;
        }

        footer {
            background-color: #2c3e50;
            color: #bbb;
            text-align: center;
            padding: 15px 10px;
            font-size: 14px;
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
    </style>
</head>
<body>

<header>
    <div style="display: flex; align-items: center;">
        <img src="../../image/logo.jpeg" alt="Logo" style="width: 50px; height: 50px; margin-right: 15px;">
        <h1>Registered Students</h1>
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
   <!-- <a href ="../register/register_course.php">Course Registration</a>/
        <a href ="../register/register.php">Student Registration</a>/ -->
        <a href="view.php">View Registrations</a>
        <!-- <a href="../../internal/internal_marks.php">Enter Internal Marks</a> -->
</nav>
<div class="main-container">
    <!-- Sidebar -->
    <div class="sidebar">
        <a href ="../register/register_course.php">Course Registration</a>
        <!-- <a href ="../register/register.php">Student Registration</a> -->
        <a href="../list/view.php">Student Registrations</a>
        <a href="../../internal/internal_marks.php">Enter Internal Marks</a>
    </div>
    <div class="content-wrapper">
    <div class="content">
        <h2>📋 Registered Students</h2>
        <div class="filter-bar">
            <form method="GET">
                <label>Filter by Semester:</label>
                <select name="semester" onchange="this.form.submit()">
                    <?php for ($i = 1; $i <= 6; $i++): ?>
                        <option value="<?= $i ?>" <?= ($filter_semester == $i) ? 'selected' : '' ?>>Semester <?= $i ?></option>
                    <?php endfor; ?>
                </select>

                <input type="text" name="search" placeholder="Search by Reg No or Name" value="<?= htmlspecialchars($search) ?>">
                <button type="submit">Search</button>
            </form>

            <button class="register-btn" onclick="window.location.href='../register/register.php'">➕ Add</button>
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
        <table>
            <tr>
                <th>Reg No</th>
                <th>Name</th>
                <th>Semester</th>
                <th>Subject code</th>
            </tr>
            <?php foreach ($students as $regno => $data): ?>
                <tr>
                    <td><?= htmlspecialchars($regno) ?></td>
                    <td><?= htmlspecialchars($data['name']) ?></td>
                    <td><?= htmlspecialchars($data['semester_id']) ?></td>
                    <td>
                        <ul>
                            <?php foreach ($data['course'] as $sub): ?>
                                <li><?= htmlspecialchars($sub) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
        <!-- Pagination -->
<div class="d-flex justify-content-center mt-3">
    <nav>
        <ul class="pagination">
            <!-- Previous Button -->
            <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                <a class="page-link" href="?semester=<?= $filter_semester ?>&search=<?= urlencode($search) ?>&page=<?= $page-1 ?>">Previous</a>
            </li>

            <!-- Page Numbers -->
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                    <a class="page-link" href="?semester=<?= $filter_semester ?>&search=<?= urlencode($search) ?>&page=<?= $i ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>

            <!-- Next Button -->
            <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
                <a class="page-link" href="?semester=<?= $filter_semester ?>&search=<?= urlencode($search) ?>&page=<?= $page+1 ?>">Next</a>
            </li>
        </ul>
    </nav>
</div>


        <div class="submit-btn">
            <button onclick="window.location.href='../index.php'">Back</button>
        </div>
    </div>
</div>
</div> <!-- Close content -->
<footer>
    &copy; <?php echo date("Y"); ?> MCA Department | Course Management System
    <a href="#">Copyright</a>
</footer>
</body>
</html>