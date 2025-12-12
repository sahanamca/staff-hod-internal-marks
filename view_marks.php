<?php
require '../db.php';
session_start();

// ✅ Get logged-in HOD's department
$hod_dept_id = $_SESSION['dept_id'] ?? 0;
$dept_name       = $_SESSION['dept_name'] ?? '';


// --- Handle AJAX requests first ---
if (isset($_POST['ajax'])) {
    header('Content-Type: application/json');

    $regulation_id = intval($_POST['regulation_id']);
    $semester_id   = intval($_POST['semester_id']);

    // Update Marks
    if ($_POST['ajax'] === 'update') {
        $student_id = intval($_POST['student_id']);
        $course_id  = intval($_POST['course_id']);
        $marks      = intval($_POST['marks']);

        $q = $conn->prepare("SELECT verified, theory, lab, integrated, elective 
                             FROM internal_marks 
                             WHERE student_id=? AND course_id=? AND regulation_id=? AND semester_id=?");
        $q->bind_param("iiii", $student_id, $course_id, $regulation_id, $semester_id);
        $q->execute();
        $cat = $q->get_result()->fetch_assoc();
        $q->close();

        if (!$cat) {
            echo json_encode(["success" => false, "error" => "Record not found"]);
            exit;
        }
        if ($cat['verified']) {
            echo json_encode(["success" => false, "error" => "Marks already verified. Cannot change."]);
            exit;
        }

        // Max marks check
        $maxMarks = 100;
        if ($cat['theory']) $maxMarks = 40;
        elseif ($cat['lab']) $maxMarks = 60;
        elseif ($cat['integrated']) $maxMarks = 50;
        elseif ($cat['elective']) $maxMarks = 100;

        if ($marks > $maxMarks) {
            echo json_encode(["success" => false, "error" => "Max allowed = $maxMarks"]);
            exit;
        }

        $stmt = $conn->prepare("UPDATE internal_marks 
                                SET marks=? 
                                WHERE student_id=? AND course_id=? AND regulation_id=? AND semester_id=?");
        $stmt->bind_param("iiiii", $marks, $student_id, $course_id, $regulation_id, $semester_id);
        $ok = $stmt->execute();
        $stmt->close();

        echo json_encode(["success" => $ok]);
        exit;
    }

    // Verify Marks
    if ($_POST['ajax'] === 'verify') {
        $student_id = intval($_POST['student_id']);
        $course_id  = intval($_POST['course_id']);

        $stmt = $conn->prepare("UPDATE internal_marks 
                                SET verified=1 
                                WHERE student_id=? AND course_id=? AND regulation_id=? AND semester_id=?");
        $stmt->bind_param("iiii", $student_id, $course_id, $regulation_id, $semester_id);
        $ok = $stmt->execute();
        $stmt->close();

        echo json_encode(["success" => $ok]);
        exit;
    }
}

// --- Normal Page Logic (Search) ---

// ✅ Fetch only regulations for HOD's department
$regulations = $conn->query("SELECT id, regulation FROM regulation WHERE dept_id=$hod_dept_id ORDER BY regulation");
$semesters   = $conn->query("SELECT id, semesters FROM semesters ORDER BY id");
$courses     = $conn->query("SELECT DISTINCT course_code, course_name FROM course ORDER BY course_code");

$search_results = [];
$regulation_id = $_REQUEST['regulation_id'] ?? "";
$semester_id   = $_REQUEST['semester_id'] ?? "";
$course_code   = $_REQUEST['course_code'] ?? "";
$regno         = trim($_REQUEST['regno'] ?? "");

if (!empty($regulation_id) && !empty($semester_id)) {
    if (!empty($regno)) {
        $stmt = $conn->prepare("
            SELECT im.student_id, im.course_id, im.regno, s.name, im.course_code, 
                   c.course_name, im.marks, im.theory, im.integrated, im.elective, 
                   im.lab, im.created_at, im.verified
            FROM internal_marks im
            LEFT JOIN course c ON im.course_id = c.id
            LEFT JOIN students s ON im.student_id = s.id
            WHERE im.regulation_id = ? AND im.semester_id = ? AND im.regno = ?
        ");
        $stmt->bind_param("iis", $regulation_id, $semester_id, $regno);
    } elseif (!empty($course_code)) {
        $stmt = $conn->prepare("
            SELECT im.student_id, im.course_id, im.regno, s.name, im.course_code, 
                   c.course_name, im.marks, im.theory, im.integrated, im.elective, 
                   im.lab, im.created_at, im.verified
            FROM internal_marks im
            LEFT JOIN course c ON im.course_id = c.id
            LEFT JOIN students s ON im.student_id = s.id
            WHERE im.regulation_id = ? AND im.semester_id = ? AND im.course_code = ?
        ");
        $stmt->bind_param("iis", $regulation_id, $semester_id, $course_code);
    }

    if (isset($stmt)) {
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $search_results[] = $row;
        }
        $stmt->close();
    }
}

// ✅ Pagination
$total_rows = count($search_results);
if (!empty($regulation_id) && !empty($semester_id) && empty($search_results)) {
    echo "<script>
        document.addEventListener('DOMContentLoaded', () => { 
            let box = document.getElementById('searchMessage');
            box.textContent = 'No records found for the selected subject/Reg No.';
            box.style.color = 'red';
        });
    </script>";
}

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;
$paginated_results = array_slice($search_results, $offset, $limit);
$total_pages = max(1, ceil($total_rows / $limit));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Course Registration System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<style>
body { font-family: Arial, sans-serif; background:#f4f6f9; display:flex; flex-direction:column; min-height:100vh; }
header { display:flex; justify-content:space-between; align-items:center; background:#3498db; color:#fff; padding:15px 30px; }
header h1 { margin:0; font-size:24px; }
.breadcrumb { background:#ecf0f1; padding:10px 20px; font-size:14px; border-bottom:1px solid #ccc; margin:0; }
.breadcrumb a { text-decoration:none; color:#3498db; margin:0 5px; }
.breadcrumb a:hover { text-decoration:underline; }
.main-container { display:flex; flex:1; }
.sidebar { width:250px; background:linear-gradient(135deg,#ecf0f1,#d0e3f3); padding:40px 20px; box-shadow:2px 0 10px rgba(0,0,0,0.05); }
.sidebar a { display:block; font-size:18px; color:#2c3e50; margin:20px 0; text-decoration:none; }
.sidebar a:hover { color:#2980b9; font-size:20px; }
.marks-container { flex:1; padding:25px 30px; }

form {
    background:#fff; padding:25px; border-radius:15px;
    box-shadow:0 0 10px rgba(0,0,0,0.05);
    width:100%; max-width:500px; margin:0 auto 30px;
    display:flex; flex-direction:column;
}
label { font-weight:bold; margin-top:10px; display:block; }
select, input[type="text"] { width:100%; padding:10px 12px; border:1px solid #ccc; border-radius:10px; margin-top:5px; }
#marksTable { width:100%; border-collapse:collapse; margin-top:20px; }
#marksTable th, #marksTable td { border:1px solid #ccc; padding:10px; text-align:center; }
#marksTable th { color:black; }

.top-actions { display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; flex-wrap:wrap; }
.btn-sm { padding:5px 10px; font-size:14px; }

footer { background:#2c3e50; color:#bbb; text-align:center; padding:15px 10px; font-size:14px; margin-top:auto; }
footer a { color:#bbb; text-decoration:underline; }
footer a:hover { color:#fff; }

.profile-dropdown { position: relative; }
.profile-icon { width:45px; height:45px; background:#fff; color:#3498db; border-radius:50%; display:flex; justify-content:center; align-items:center; font-size:24px; cursor:pointer; box-shadow:0 2px 6px rgba(0,0,0,0.15); }
</style>
</head>
<body>
<header>
  <div style="display:flex; align-items:center;">
    <img src="../image/logo.jpeg" alt="Logo" style="width:50px;height:50px;margin-right:15px;">
    <h1>Course Registration System</h1>
  </div>

 <div style="display: flex; align-items: center; gap: 30px;">
        <!-- Department Name -->
        <div class="dept-name" style="font-size:20px;font-weight:600; color:white;">
            Department of <?php echo htmlspecialchars($dept_name); ?>
        </div>

        <div class="dropdown profile-dropdown">
            <div class="profile-icon" data-bs-toggle="dropdown"> <i class="bi bi-person-circle"></i></div>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="#">My Account</a></li>
                <li><a class="dropdown-item" href="../index/index.html">Logout</a></li>
              </ul>
        </div>
</div>
</header>

<nav class="breadcrumb">
  <a href="hod_dashboard.php">Home</a> > <a href="view_marks.php">View Marks</a>
</nav>

<div class="main-container">
  <div class="sidebar">
    <a href="./view_marks.php">View Marks</a>
    <a href="../hod/staff_list.php">Staff List</a>
  </div>

  <div class="marks-container">
     <div id="searchMessage" class="mb-2 fw-bold text-center"></div>
    <?php if (empty($search_results)): ?>
    <h2 class="text-center">Search Internal Marks</h2>
    <form method="GET">
      <label>Regulation</label>
      <select name="regulation_id" required>
        <option value="">-- Select Regulation --</option>
        <?php while($r=$regulations->fetch_assoc()): ?>
        <option value="<?= $r['id'] ?>" <?= ($regulation_id==$r['id']?"selected":"") ?>><?= htmlspecialchars($r['regulation']) ?></option>
        <?php endwhile; ?>
      </select>

      <label>Semester</label>
      <select name="semester_id" required>
        <option value="">-- Select Semester --</option>
        <?php while($s=$semesters->fetch_assoc()): ?>
        <option value="<?= $s['id'] ?>" <?= ($semester_id==$s['id']?"selected":"") ?>><?= htmlspecialchars($s['semesters']) ?></option>
        <?php endwhile; ?>
      </select>

      <label>Course Code</label>
      <select name="course_code">
        <option value="">-- Select Course Code --</option>
        <?php while($c=$courses->fetch_assoc()): ?>
        <option value="<?= $c['course_code'] ?>" <?= ($course_code==$c['course_code']?"selected":"") ?>><?= htmlspecialchars($c['course_code']) ?> - <?= htmlspecialchars($c['course_name']) ?></option>
        <?php endwhile; ?>
      </select>

      <label>Reg No (optional)</label>
      <input type="text" name="regno" placeholder="Enter Reg No" value="<?= htmlspecialchars($regno) ?>">
      <button type="submit" class="btn btn-primary w-100 mt-3">Search</button>
    </form>
    <?php else: ?>
    <div class="top-actions">
      <div class="fw-bold">
    <?php
      $regRow = $conn->query("SELECT regulation FROM regulation WHERE id=".(int)$regulation_id)->fetch_assoc();
      $semRow = $conn->query("SELECT semesters FROM semesters WHERE id=".(int)$semester_id)->fetch_assoc();
      echo "Regulation: " . htmlspecialchars($regRow['regulation'] ?? '') . 
           " | Semester: " . htmlspecialchars($semRow['semesters'] ?? '');
    ?>
  </div>

     <div class="top-actions d-flex justify-content-end mb-2">
  <button class="btn btn-sm btn-success me-2" onclick="downloadExcel()"><i class="bi bi-table"></i></button>
  <button class="btn btn-sm btn-danger" onclick="downloadPDF()"><i class="bi bi-file-earmark-pdf"></i></button>
</div>

      <!-- <nav>
        <ul class="pagination pagination-sm mb-0">
          <li class="page-item <?= ($page<=1?'disabled':'') ?>">
            <a class="page-link" href="?page=<?= $page-1 ?>&regulation_id=<?= $regulation_id ?>&semester_id=<?= $semester_id ?>&course_code=<?= $course_code ?>&regno=<?= $regno ?>">«</a>
          </li>
          <?php for($i=1;$i<=$total_pages;$i++): ?>
          <li class="page-item <?= ($i==$page?'active':'') ?>">
            <a class="page-link" href="?page=<?= $i ?>&regulation_id=<?= $regulation_id ?>&semester_id=<?= $semester_id ?>&course_code=<?= $course_code ?>&regno=<?= $regno ?>"><?= $i ?></a>
          </li>
          <?php endfor; ?>
          <li class="page-item <?= ($page>=$total_pages?'disabled':'') ?>">
            <a class="page-link" href="?page=<?= $page+1 ?>&regulation_id=<?= $regulation_id ?>&semester_id=<?= $semester_id ?>&course_code=<?= $course_code ?>&regno=<?= $regno ?>">»</a>
          </li>
        </ul>
      </nav> -->
    </div>

    <table id="marksTable">
      <tr>
        <th>SL No</th>
        <th>Reg No</th>
        <th>Name</th>
        <th>Course Code</th>
        <th>Course Name</th>
        <th>Marks</th>
        <th>Theory</th>
        <th>Integrated</th>
        <th>Elective</th>
        <th>Lab</th>
        <th>Date</th>
      </tr>
      <?php 
      $slno = $offset+1;
      foreach ($paginated_results as $row): ?>
      <tr>
        <td><?= $slno++ ?></td>
        <td><?= htmlspecialchars($row['regno']) ?></td>
        <td><?= htmlspecialchars($row['name']) ?></td>
        <td><?= htmlspecialchars($row['course_code']) ?></td>
        <td><?= htmlspecialchars($row['course_name']) ?></td>
        <td>
          <?php if ($row['verified']): ?>
            <span style="color:green; font-weight:bold;"><?= $row['marks'] ?></span>
          <?php else: ?>
            <input type="text" value="<?= $row['marks'] ?>" data-student="<?= $row['student_id'] ?>" data-courseid="<?= $row['course_id'] ?>">
          <?php endif; ?>
        </td>
        <td><?= $row['theory'] ? "✔" : "—" ?></td>
        <td><?= $row['integrated'] ? "✔" : "—" ?></td>
        <td><?= $row['elective'] ? "✔" : "—" ?></td>
        <td><?= $row['lab'] ? "✔" : "—" ?></td>
        <td><?= date("Y-m-d", strtotime($row['created_at'])) ?></td>
      </tr>
      <?php endforeach; ?>
    </table>


<!-- ✅ Hidden full table for download (all records, no pagination) -->

<table id="marksTableFull" style="display:none;">
  <tr>
    <th>SL No</th>
    <th>Reg No</th>
    <th>Name</th>
    <th>Course Code</th>
    <th>Course Name</th>
    <th>Marks</th>
    <th>Theory</th>
    <th>Integrated</th>
    <th>Elective</th>
    <th>Lab</th>
    <th>Date</th>
  </tr>
  <?php 
  $slno = 1; // ✅ restart numbering
  foreach ($search_results as $row): ?>
  <tr>
    <td><?= $slno++ ?></td>
<td style="mso-number-format:'\@';"><?= htmlspecialchars($row['regno']) ?></td>    <td><?= htmlspecialchars($row['name']) ?></td>
    <td><?= htmlspecialchars($row['course_code']) ?></td>
    <td><?= htmlspecialchars($row['course_name']) ?></td>
<td data-verified="<?= $row['verified'] ?>"><?= $row['marks'] ?></td>
    <td><?= $row['theory'] ? "✔" : "—" ?></td>
    <td><?= $row['integrated'] ? "✔" : "—" ?></td>
    <td><?= $row['elective'] ? "✔" : "—" ?></td>
    <td><?= $row['lab'] ? "✔" : "—" ?></td>
    <td><?= date("Y-m-d", strtotime($row['created_at'])) ?></td>
  </tr>
  <?php endforeach; ?>
</table>


<!-- 
<div id="actionMessage" class="mb-2 fw-bold text-center"></div> -->
<div class="d-flex justify-content-between align-items-center mt-3">
  <div style="width:150px;"></div>
 <nav class="d-flex justify-content-center mt-3">
        <ul class="pagination pagination-sm mb-0">
          <li class="page-item <?= ($page<=1?'disabled':'') ?>">
            <a class="page-link" href="?page=<?= $page-1 ?>&regulation_id=<?= $regulation_id ?>&semester_id=<?= $semester_id ?>&course_code=<?= $course_code ?>&regno=<?= $regno ?>">«</a>
          </li>
          <?php for($i=1;$i<=$total_pages;$i++): ?>
          <li class="page-item <?= ($i==$page?'active':'') ?>">
            <a class="page-link" href="?page=<?= $i ?>&regulation_id=<?= $regulation_id ?>&semester_id=<?= $semester_id ?>&course_code=<?= $course_code ?>&regno=<?= $regno ?>"><?= $i ?></a>
          </li>
          <?php endfor; ?>
          <li class="page-item <?= ($page>=$total_pages?'disabled':'') ?>">
            <a class="page-link" href="?page=<?= $page+1 ?>&regulation_id=<?= $regulation_id ?>&semester_id=<?= $semester_id ?>&course_code=<?= $course_code ?>&regno=<?= $regno ?>">»</a>
          </li>
        </ul>
      </nav>
      
<!-- <div id="actionMessage" class="mb-2 fw-bold text-center"></div> -->
 <div class="ms-3 text-center">
  <!-- <div id="actionMessage" class="mb-2 fw-bold"></div> -->
    <button class="btn btn-sm btn-success" onclick="saveAll()">Save</button>
    <button class="btn btn-sm btn-warning" onclick="verifyAll()">Verify</button>
    <div id="actionMessage" class="mb-2 fw-bold text-center"></div>
  </div>
          </div>

    <?php endif; ?>
  </div>
</div>



<footer>
  &copy; <?= date("Y") ?> MCA Department | Course Management System <a href="#">Copyright</a>
</footer>

<script>
// function enableEdit() {
//   document.querySelectorAll("#marksTable input:not([disabled])").forEach(input=>{
//     input.removeAttribute("readonly");
//     input.style.backgroundColor = "white";
//   });
// }

function showMessage(msg, type="danger") {
  let box = document.getElementById("actionMessage");
  let color = (type === "success") ? "green" : (type === "warning" ? "red" : "red");
  box.innerHTML = msg;
  box.style.color = color;
}

function saveAll() {
  let btn = document.querySelector(".btn-success[onclick='saveAll()']");
  if (btn.disabled) {
    showMessage("Marks saved successfully.");
    return;
  }

  document.querySelectorAll("#marksTable input").forEach(input=>{
    if (input.disabled) return;
    let student = input.dataset.student;
    let course = input.dataset.courseid;
    let marks = input.value;

    fetch("", {
      method:"POST",
      headers:{"Content-Type":"application/x-www-form-urlencoded"},
      body:"ajax=update&student_id="+student+"&course_id="+course+"&regulation_id=<?= $regulation_id ?>&semester_id=<?= $semester_id ?>&marks="+marks
    }).then(r=>r.json()).then(data=>{
      if(!data.success) {
        showMessage(data.error||"Error saving");
      }
    });
  });

  btn.disabled = true;
  showMessage("Marks already saved successfully.", "success");
}
function verifyAll() {
  let btn = document.querySelector(".btn-warning[onclick='verifyAll()']");
  if (btn.disabled) {
    showMessage("Already verified. Cannot verify again ⚠️", "warning");
    return;
  }

  let total = 0, done = 0;

  document.querySelectorAll("#marksTable input").forEach(input => {
    let student = input.dataset.student;
    let course = input.dataset.courseid;
    let marks = input.value;
    total++;

    fetch("", {
      method:"POST",
      headers:{"Content-Type":"application/x-www-form-urlencoded"},
      body:"ajax=verify&student_id="+student+
           "&course_id="+course+
           "&regulation_id=<?= $regulation_id ?>&semester_id=<?= $semester_id ?>"
    })
    .then(r=>r.json())
    .then(data=>{
      done++;
      if (data.success) {
        // ✅ Replace input with green text
        let td = input.parentElement;
        td.innerHTML = `<span style="color:green; font-weight:bold;">${marks}</span>`;
      }
      if (done === total) {
        btn.disabled = true;
        showMessage("Marks verified successfully ", "success");
      }
    });
  });

  if (total === 0) {
    showMessage("Marks already verified successfully ", "warning");
  }
}




function isAllVerified() {
    let verified = true;
    document.querySelectorAll("#marksTableFull tr").forEach((row, idx) => {
        if (idx === 0) return; // skip header
        let marksCell = row.cells[5]; // ✅ Marks column
        if (marksCell && marksCell.dataset.verified === "0") {
            verified = false;
        }
    });
    return verified;
}

function downloadExcel() {
    if (!isAllVerified()) {
        showMessage("⚠️ Marks still not verified. Please verify all entries before downloading.", "warning");
        return;
    }

    let table = document.getElementById("marksTableFull");
    if (!table || table.rows.length <= 1) {
        showMessage("⚠️ No data available for Excel download.", "warning");
        return;
    }

    // ✅ clone table
    let clone = table.cloneNode(true);
    clone.removeAttribute("style");

    // ✅ Keep only SL No → Marks (first 6 cols)
    for (let row of clone.rows) {
        while (row.cells.length > 6) {
            row.deleteCell(6);
        }
    }

    let tableHTML = clone.outerHTML;
    let excelFile = `
        <html xmlns:o="urn:schemas-microsoft-com:office:office"
              xmlns:x="urn:schemas-microsoft-com:office:excel"
              xmlns="http://www.w3.org/TR/REC-html40">
        <head><meta charset="UTF-8"></head>
        <body>${tableHTML}</body></html>`;

    let blob = new Blob(["\uFEFF" + excelFile], { type: "application/vnd.ms-excel" });
    let a = document.createElement("a");
    a.href = URL.createObjectURL(blob);
    a.download = "marks.xls";
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(a.href);

    showMessage("✅ Excel downloaded successfully.", "success");
}

function downloadPDF() {
    if (!isAllVerified()) {
        showMessage("⚠️ Marks still not verified. Please verify all entries before downloading.", "warning");
        return;
    }

    let table = document.getElementById("marksTableFull");
    if (!table || table.rows.length <= 1) {
        showMessage("⚠️ No data available for PDF download.", "warning");
        return;
    }

    let clone = table.cloneNode(true);
    clone.removeAttribute("style");

    for (let row of clone.rows) {
        while (row.cells.length > 6) {
            row.deleteCell(6);
        }
    }

    let tableHTML = clone.outerHTML;

    let printWin = window.open('', '', 'width=900,height=650');
    printWin.document.write("<html><head><title>Internal Marks</title>");
    printWin.document.write("<style>");
    printWin.document.write("table { border-collapse: collapse; width: 100%; }");
    printWin.document.write("th, td { border: 1px solid #000; padding: 8px; text-align: center; }");
    printWin.document.write("th { background: #f2f2f2; }");
    printWin.document.write("</style></head><body>");
    printWin.document.write("<h3 style='text-align:center;'>Internal Marks Report</h3>");
    printWin.document.write(tableHTML);
    printWin.document.write("</body></html>");
    printWin.document.close();
    printWin.print();

    showMessage("✅ PDF generated successfully.", "success");
}


</script>
</body>
</html>
