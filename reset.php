<?php
include '../db.php'; // adjust path if needed

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $staff_id = $_POST['staff_id']; // hidden input from form

    if ($new_password !== $confirm_password) {
        echo "<script>alert('Passwords do not match!'); window.history.back();</script>";
        exit();
    }

    // ⚠️ Directly storing plain password (NOT recommended for real apps)
    $sql = "UPDATE staff SET password = ? WHERE staff_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $new_password, $staff_id);

    if ($stmt->execute()) {
        echo "<script>alert('Password updated successfully! Please login again.'); 
              window.location.href='login_staff.php';</script>";
    } else {
        echo "Error updating password: " . $conn->error;
    }

    $stmt->close();
    $conn->close();
} else {
    echo "Invalid request.";
}
?>
