<?php
include '../db.php';
session_start();

// Ensure HOD logged in
if (!isset($_SESSION['dept_id'])) {
    header("Location: ../login.php");
    exit();
}

$dept_code = $_SESSION['dept_code'];  
$dept_name = $_SESSION['dept_name'];

// Handle toggle update via AJAX
if (isset($_POST['toggle']) && isset($_POST['staff_id'])) {
    $staff_id = intval($_POST['staff_id']);
    $toggle   = intval($_POST['toggle']); // 0 or 1

    $stmt = $conn->prepare("UPDATE staff SET can_login = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("ii", $toggle, $staff_id);
    $stmt->execute();
    echo "success";
    exit();
}

// Handle inline edit update via AJAX
if (isset($_POST['ajax']) && $_POST['ajax'] === 'update_staff') {
    $staff_id = intval($_POST['staff_id']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);

    $stmt = $conn->prepare("UPDATE staff SET name=?, email_id=?, phone=?, updated_at=NOW() WHERE id=?");
    $stmt->bind_param("sssi", $name, $email, $phone, $staff_id);
    if ($stmt->execute()) {
        echo "Staff updated successfully!";
    } else {
        echo "Error updating staff.";
    }
    exit();
}

// Pagination setup
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Count total rows
$count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM staff WHERE dept_id = ?");
$count_stmt->bind_param("s", $dept_code);
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_rows = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// Fetch paginated rows
$stmt = $conn->prepare("SELECT id, staff_id, name, email_id, phone, status, created_at, can_login 
                        FROM staff 
                        WHERE dept_id = ?
                        LIMIT ? OFFSET ?");
$stmt->bind_param("sii", $dept_code, $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Course Registration System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<style>
* { box-sizing: border-box; }
body { margin: 0; font-family: 'Segoe UI', sans-serif; display: flex; flex-direction: column; height: 100vh; }
.breadcrumb { background: #ecf0f1; padding: 10px 20px; font-size: 14px; border-bottom: 1px solid #ccc; margin-bottom: 0; }
.breadcrumb a { text-decoration: none; color: #3498db; margin: 0 5px; }
.breadcrumb a:hover { text-decoration: underline; }
.breadcrumb span { color: #7f8c8d; }

header { display: flex; justify-content: space-between; align-items: center; background-color: #3498db; color: white; padding: 15px 30px; }
header h1 { margin: 0; font-size: 24px; }
.main-container { flex: 1; display: flex; }
.sidebar { width: 250px; background: linear-gradient(135deg, #ecf0f1, #d0e3f3); padding: 40px 20px; box-shadow: 2px 0 10px rgba(0, 0, 0, 0.05); }
.sidebar a { display: block; color: #2c3e50; text-decoration: none; font-size: 18px; margin: 20px 0; transition: font-size 0.3s ease, color 0.3s ease; padding: 8px 0; }
.sidebar a:hover { font-size: 20px; color: #2980b9; }

footer { background-color: #2c3e50; color: #bbb; text-align: center; padding: 15px 10px; font-size: 14px; }
footer a { color: #bbb; text-decoration: underline; margin-left: 5px; }
footer a:hover { color: white; }

.profile-dropdown { position: relative; }
.profile-icon { width: 45px; height: 45px; background-color: white; color: #3498db; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-size: 24px; cursor: pointer; box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15); }

.form-check-input:checked { background-color: #28a745 !important; border-color: #28a745 !important; }
.card-header { font-size: 20px; font-weight: 500; }

/* Highlight after saving */
.highlight { background-color: #d4edda !important; transition: background 1.5s ease; }

/* Message box */
#message-box {
    position: fixed;
    top: 80px;
    right: 20px;
    padding: 12px 20px;
    background-color: #28a745;
    color: white;
    border-radius: 5px;
    display: none;
    z-index: 9999;
}
/* Base checkbox */
.form-check-input {
    width: 40px;   /* total size of checkbox */
    height: 20px;  /* total size of checkbox */
    background-color: #dc3545; 
    border-color: #dc3545;
    border-radius: 10px;
    position: relative;
    appearance: none; /* remove default checkbox */
    cursor: pointer;
    transition: background 0.3s;
}

/* Small white circle inside */
.form-check-input::before {
    content: "";
    position: absolute;
    /* top: 2px;
    left: 2px;
    width: 16px;
    height: 16px; */
    background-color: white !important; /* always white */
    border-radius: 50%;
    transition: left 0.3s;
     display: none;
}
.form-check-input::after {
    display: none;
}
/* Move circle when checked */
.form-check-input:checked::after {
    left: 28px; /* move to right inside green background */
}
/* Checked background */
.form-check-input:checked {
    background-color: #28a745 !important;
    border-color: #28a745 !important;
}
/* When checked, keep small circle white and move it right */
/* .form-check-input:checked::before {
    background-color: white  
    left: 22px; 
}


.form-check-input:checked {
    background-color: #28a745 !important;
    border-color: #28a745 !important;
} */

</style>
</head>

<body>
<div id="message-box"></div>

<header>
<div style="display: flex; align-items: center;">
<img src="../image/logo.jpeg" alt="Logo" style="width: 50px; height: 50px; margin-right: 15px;">
<h1>Course Registration System</h1>
</div>

<div style="display: flex; align-items: center; gap: 30px;">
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
<a href="hod_dashboard.php">Home</a> >
<a href="staff_list.php">Staff List</a>
</nav>

<div class="main-container">
<div class="sidebar">
<a href="./view_marks.php">View Marks</a>
<a href="../hod/staff_list.php">Staff list</a>
</div>

<div class="container">
<div class="card">
<div class="card-header d-flex justify-content-between align-items-center">
    <span>Staff List</span>
    <a href="../hod/register_staff.php" class="btn btn-sm btn-primary">  <i class="bi bi-plus"></i> Add Staff</a>
</div>

<div class="card-body">
<table class="table table-hover">
<thead>
<tr>
<th>S.No</th>
<th>Staff ID</th>
<th>Name</th>
<th>Email</th>
<th>Mobile</th>
<th>Status</th>
<th>Created At</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
<?php 
$sno = $offset + 1;
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $checked = $row['can_login'] ? "checked" : "";
        echo "<tr>
                <td>{$sno}</td>
                <td>{$row['staff_id']}</td>
                <td class='edit-name' data-id='{$row['id']}'>{$row['name']}</td>
                <td class='edit-email' data-id='{$row['id']}'>{$row['email_id']}</td>
                <td class='edit-phone' data-id='{$row['id']}'>{$row['phone']}</td>
                <td>
                    <div class='form-check form-switch'>
                        <input class='form-check-input login-toggle' type='checkbox' data-id='{$row['id']}' $checked>
                    </div>
                </td>
                <td>" . date("Y-m-d", strtotime($row['created_at'])) . "</td>
                <td>
                    <button class='btn btn-sm btn-primary edit-btn' data-id='{$row['id']}'>Edit</button>
                    <button class='btn btn-sm btn-success save-btn' data-id='{$row['id']}' disabled>Save</button>
                </td>
              </tr>";
        $sno++;
    }
} else {
    echo "<tr><td colspan='8'>No staff found for this department</td></tr>";
}
?>
</tbody>
</table>

<?php if ($total_pages >= 1): ?>
<div class="d-flex justify-content-center mt-3">
<ul class="pagination pagination-sm mb-0">
<li class="page-item <?php if ($page <= 1) echo 'disabled'; ?>">
<a class="page-link" href="?page=<?php echo $page-1; ?>"><<</a>
</li>
<?php for ($i = 1; $i <= $total_pages; $i++): ?>
<li class="page-item <?php if ($i == $page) echo 'active'; ?>">
<a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
</li>
<?php endfor; ?>
<li class="page-item <?php if ($page >= $total_pages) echo 'disabled'; ?>">
<a class="page-link" href="?page=<?php echo $page+1; ?>">>></a>
</li>
</ul>
</div>
<?php endif; ?>

</div></div></div></div>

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

<script>
$(document).ready(function() {
    // Toggle login status
    $(document).on("change", ".login-toggle", function() {
        let staffId = $(this).data("id");
        let toggle  = $(this).is(":checked") ? 1 : 0;
        $.post("staff_list.php", { staff_id: staffId, toggle: toggle });
    });

    // Click Edit → enable editing
    $(document).on("click", ".edit-btn", function() {
        let row = $(this).closest("tr");
        row.find(".edit-name, .edit-email, .edit-phone").attr("contenteditable", "true"); // no green bg
        row.find(".save-btn").prop("disabled", false);
        $(this).prop("disabled", true);
    });

    // Click Save → send AJAX & disable editing
    $(document).on("click", ".save-btn", function() {
        let row = $(this).closest("tr");
        let id = $(this).data("id");
        let name = row.find(".edit-name").text().trim();
        let email = row.find(".edit-email").text().trim();
        let phone = row.find(".edit-phone").text().trim();

        $.post("staff_list.php", {
            ajax: "update_staff",
            staff_id: id,
            name: name,
            email: email,
            phone: phone
        }, function(response) {
            // Show message instead of alert
            $("#message-box").text(response).fadeIn();
            setTimeout(() => $("#message-box").fadeOut(), 2000);

            // Disable editing
            row.find(".edit-name, .edit-email, .edit-phone").removeAttr("contenteditable");
            row.find(".save-btn").prop("disabled", true);
            row.find(".edit-btn").prop("disabled", false);

            // Highlight row briefly
            row.addClass("highlight");
            setTimeout(() => row.removeClass("highlight"), 1500);
        });
    });
});
</script>

</body>
</html>
