<?php
include '../db.php'; // Adjust as per your structure

$message = '';

// 1. Fetch Departments from DB
$departments = [];
$dept_query = "SELECT dept_id, dept_name FROM department WHERE dept_name <> '' ORDER BY dept_name ASC";
$result = mysqli_query($conn, $dept_query);
while ($row = mysqli_fetch_assoc($result)) {
    $departments[] = $row;
}

// 2. On Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $dept_id = $_POST['dept_id'];
    $dept_name = $_POST['dept_name'];
    $staff_id = $_POST['staff_id'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password']; // plaintext as you requested
    $phone = $_POST['phone'];

    // Check if staff_id exists
    $check = mysqli_query($conn, "SELECT * FROM staff WHERE staff_id = '$staff_id'");
    if (mysqli_num_rows($check) > 0) {
        $message = "❌ Staff ID already exists!";
    } else {
        $insert = "INSERT INTO staff (dept_id, dept_name, staff_id, name, email_id, password, phone, status)
                   VALUES ('$dept_id', '$dept_name', '$staff_id', '$name', '$email', '$password', '$phone', 'active')";
        if (mysqli_query($conn, $insert)) {
            $message = "✅ Staff registered successfully!";
        } else {
            $message = "❌ Error: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Register Staff</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-6">

      <div class="card shadow">
        <div class="card-header bg-primary text-white text-center">
          <h4>Register Staff</h4>
        </div>
        <div class="card-body">

          <?php if ($message): ?>
            <div class="alert alert-info text-center"><?= $message ?></div>
          <?php endif; ?>

          <form method="POST" autocomplete="off">
            <!-- Department -->
            <div class="mb-3">
              <label class="form-label">Department Name</label>
              <select name="dept_name" class="form-select" required onchange="updateDeptId(this)">
                <option value="" disabled selected>-- Select Department --</option>
                <?php foreach ($departments as $dept): ?>
                  <option value="<?= $dept['dept_name'] ?>" data-id="<?= $dept['dept_id'] ?>">
                    <?= $dept['dept_name'] ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- Hidden Department ID -->
            <input type="hidden" name="dept_id" id="dept_id">

            <!-- Staff ID -->
            <div class="mb-3">
              <label class="form-label">Staff ID</label>
              <input type="text" name="staff_id" class="form-control" required placeholder="e.g. ST001">
            </div>

            <!-- Name -->
            <div class="mb-3">
              <label class="form-label">Staff Name</label>
              <input type="text" name="name" class="form-control" required>
            </div>

            <!-- Email -->
            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" required placeholder="example@email.com">
            </div>

            <!-- Password -->
            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" name="password" class="form-control" required autocomplete="new-password">
            </div>

            <!-- Phone -->
            <div class="mb-3">
              <label class="form-label">Phone</label>
              <input type="tel" name="phone" class="form-control" required
                     pattern="[0-9]{10}" title="Enter a valid 10-digit phone number"
                     placeholder="e.g. 9876543210">
            </div>

            <!-- Submit -->
            <div class="d-grid">
              <button type="submit" class="btn btn-primary">Register Staff</button>
            </div>

       <div class="footer-text">
            <p>Already registered? <a href="login_staff.php">Login here</a></p>
        </div>

          </form>

        </div>
      </div>

    </div>
  </div>
</div>

<!-- JavaScript to auto-fill dept_id -->
<script>
  function updateDeptId(select) {
    const selectedOption = select.options[select.selectedIndex];
    const deptId = selectedOption.getAttribute('data-id');
    document.getElementById('dept_id').value = deptId;
  }
</script>

</body>
</html>
